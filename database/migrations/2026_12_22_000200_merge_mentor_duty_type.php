<?php

use App\Actions\ProjectDutyResponsibilities;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $this->backfillProgrammes();

            $settings = DB::table('settings')->where('group', 'duty_types')->pluck('payload', 'name');
            $curator = (int) json_decode((string) $settings->get('curator_type_id'), true);
            $mentor = (int) json_decode((string) $settings->get('mentor_type_id'), true);

            if ($curator === 0 || $mentor === 0 || $curator === $mentor) {
                return;
            }

            $this->mergeTypes($mentor, $curator);

            if ((int) json_decode((string) $settings->get('coordinator_type_id'), true) === $mentor) {
                DB::table('settings')->where('group', 'duty_types')->where('name', 'coordinator_type_id')
                    ->update(['payload' => json_encode($curator, JSON_THROW_ON_ERROR), 'updated_at' => DB::raw('updated_at')]);
            }
        });
    }

    private function backfillProgrammes(): void
    {
        DB::table('study_programs')->whereNull('languages')->eachById(function (object $programme): void {
            $name = mb_strtolower(trim(json_decode($programme->name, true)['lt'] ?? ''));
            $languages = match (true) {
                str_contains($name, '(anglų k.)'), str_ends_with($name, ' en') => '["en"]',
                str_contains($name, '(lietuvių k.)') => '["lt"]',
                default => null,
            };

            if ($languages !== null) {
                DB::table('study_programs')->where('id', $programme->id)
                    ->update(['languages' => $languages, 'updated_at' => DB::raw('updated_at')]);
            }
        });
    }

    private function mergeTypes(int $mentor, int $curator): void
    {
        DB::table('dutiables')->whereNull('languages')
            ->whereIn('duty_id', DB::table('duty_duty_type')->where('duty_type_id', $mentor)->select('duty_id'))
            ->update(['languages' => '["en"]', 'updated_at' => DB::raw('updated_at')]);

        $this->mergePivot('duty_duty_type', 'duty_id', $mentor, $curator);
        $this->mergePivot('role_can_attach_duty_types', 'role_id', $mentor, $curator, timestamps: true);
        $this->mergePivot('duty_type_role', 'role_id', $mentor, $curator, timestamps: true);
        $this->mergeReferences('responsibility_grants', ['grantee_type' => 'duty_type'], 'grantee_id',
            ['role_id', 'scope_type', 'scope_id'], $mentor, $curator);

        $this->reparent($mentor, $curator);
        $this->mergeReferences('learning_audiences', ['type' => 'duty_type'], 'source_id',
            ['audienceable_type', 'audienceable_id', 'tenant_id', 'importance', 'stage', 'description'], $mentor, $curator);
        $this->updateMailingFilters($mentor, $curator);
        $this->mergeReferences('mailing_list_sources', ['type' => 'duty_type'], 'source_id',
            ['mailing_list_id', 'address_mode', 'filters', 'email', 'display_name', 'note', 'expires_on'], $mentor, $curator);

        DB::table('duty_types')->where('id', $mentor)->whereNull('deleted_at')
            ->update(['deleted_at' => now(), 'updated_at' => DB::raw('updated_at')]);

        // Type links and ancestry both affect the live duty-role projection.
        ProjectDutyResponsibilities::forDuties(DB::table('duty_duty_type')->distinct()->pluck('duty_id'));
    }

    private function mergePivot(string $table, string $owner, int $mentor, int $curator, bool $timestamps = false): void
    {
        $pivot = DB::table($table);
        $old = (clone $pivot)->where('duty_type_id', $mentor);
        $old->whereIn($owner, (clone $pivot)->where('duty_type_id', $curator)->pluck($owner))->delete();

        $values = ['duty_type_id' => $curator];
        if ($timestamps) {
            $values['updated_at'] = DB::raw('updated_at');
        }

        $pivot->where('duty_type_id', $mentor)->update($values);
    }

    private function mergeReferences(string $table, array $scope, string $column, array $keys, int $mentor, int $curator): void
    {
        $rows = DB::table($table)->where($scope);

        (clone $rows)->where($column, (string) $mentor)->eachById(function (object $row) use ($table, $rows, $column, $keys, $curator): void {
            $duplicate = (clone $rows)->where($column, (string) $curator)->where(Arr::only((array) $row, $keys))->exists();
            $source = DB::table($table)->where('id', $row->id);

            if ($duplicate) {
                $source->delete();
            } else {
                $source->update([$column => (string) $curator, 'updated_at' => DB::raw('updated_at')]);
            }
        });
    }

    private function reparent(int $mentor, int $curator): void
    {
        $types = DB::table('duty_types');
        $parents = (clone $types)->pluck('parent_id', 'id');
        $seen = [];

        for ($parent = $parents->get($curator); $parent !== null && ! isset($seen[$parent]); $parent = $parents->get($parent)) {
            if ((int) $parent === $mentor) {
                // Detach the curator before making the mentor's children point to it.
                (clone $types)->where('id', $curator)
                    ->update(['parent_id' => $parents->get($mentor), 'updated_at' => DB::raw('updated_at')]);

                break;
            }
            $seen[$parent] = true;
        }

        $types->where('parent_id', $mentor)->whereNotIn('id', [$mentor, $curator])
            ->update(['parent_id' => $curator, 'updated_at' => DB::raw('updated_at')]);
    }

    private function updateMailingFilters(int $mentor, int $curator): void
    {
        DB::table('mailing_list_sources')->whereNotNull('filters')->eachById(function (object $row) use ($mentor, $curator): void {
            $filters = json_decode($row->filters, true, flags: JSON_THROW_ON_ERROR);
            $ids = $filters['duty_type_ids'] ?? [];
            if (! in_array($mentor, array_map(intval(...), $ids), true)) {
                return;
            }

            $filters['duty_type_ids'] = array_values(array_unique(array_map(
                fn (int|string $id): int => (int) $id === $mentor ? $curator : (int) $id,
                $ids,
            )));
            DB::table('mailing_list_sources')->where('id', $row->id)->update([
                'filters' => json_encode($filters, JSON_THROW_ON_ERROR),
                'updated_at' => DB::raw('updated_at'),
            ]);
        });
    }

    public function down(): void
    {
        // The surviving rows cannot distinguish the two original types.
    }
};
