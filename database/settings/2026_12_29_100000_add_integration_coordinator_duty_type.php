<?php

use App\Services\SystemDutyTypes;
use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Adds the setting and, where coordinators are configured, the type with the duties already named for it. */
return new class extends SettingsMigration
{
    private const string SETTING = 'duty_types.integration_coordinator_type_id';

    public function up(): void
    {
        if ($this->migrator->exists(self::SETTING)) {
            return;
        }

        $this->migrator->add(self::SETTING, $this->createType());
        app(SystemDutyTypes::class)->flush();
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists(self::SETTING);
        app(SystemDutyTypes::class)->flush();
    }

    private function createType(): ?int
    {
        $payload = DB::table('settings')->where(['group' => 'duty_types', 'name' => 'coordinator_type_id'])->value('payload');
        $coordinatorId = json_decode($payload ?? 'null', true);

        if ($coordinatorId === null || DB::table('duty_types')->where('id', $coordinatorId)->whereNull('deleted_at')->doesntExist()) {
            return null;
        }

        $duties = DB::table('duties')
            ->join('duty_duty_type', 'duty_duty_type.duty_id', '=', 'duties.id')
            ->where('duty_duty_type.duty_type_id', $coordinatorId)
            ->pluck('duties.name', 'duties.id')
            ->filter(fn (?string $name): bool => str_starts_with(
                mb_strtolower(trim((string) (json_decode($name ?? 'null', true)['lt'] ?? ''))),
                'integracijos proces',
            ));

        if ($duties->isEmpty()) {
            return null;
        }

        $typeId = (int) DB::table('duty_types')->insertGetId([
            'parent_id' => $coordinatorId,
            'title' => json_encode(['lt' => 'Integracijos koordinatorius (-ė)', 'en' => 'Integration coordinator'], JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Beside the coordinator type, which may carry responsibilities.
        DB::table('duty_duty_type')->insert(
            $duties->keys()->map(fn (string $id): array => ['duty_id' => $id, 'duty_type_id' => $typeId])->all(),
        );
        DB::table('role_can_attach_duty_types')->insert(
            DB::table('role_can_attach_duty_types')->where('duty_type_id', $coordinatorId)->pluck('role_id')
                ->map(fn (string $id): array => ['role_id' => $id, 'duty_type_id' => $typeId, 'created_at' => now(), 'updated_at' => now()])->all(),
        );

        return $typeId;
    }
};
