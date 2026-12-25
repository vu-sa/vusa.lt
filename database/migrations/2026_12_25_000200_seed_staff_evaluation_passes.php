<?php

use App\Services\InstitutionRelationService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $types = DB::table('institution_types')
            ->whereJsonContains('extra_attributes->agenda_templates', 'staff_evaluation')
            ->select('id');

        $updated = DB::table('institution_type_links')
            ->whereColumn('source_type_id', 'target_type_id')
            ->whereIn('source_type_id', $types)
            ->where('scope', 'main_to_units')
            ->whereNull('passes')
            ->update(['passes' => $this->passes(), 'updated_at' => DB::raw('updated_at')]);

        if ($updated > 0) {
            InstitutionRelationService::flush();
        }
    }

    public function down(): void
    {
        $updated = DB::table('institution_type_links')
            ->whereColumn('source_type_id', 'target_type_id')
            ->where('scope', 'main_to_units')
            ->where('passes', $this->passes())
            ->update(['passes' => null, 'updated_at' => DB::raw('updated_at')]);

        if ($updated > 0) {
            InstitutionRelationService::flush();
        }
    }

    private function passes(): string
    {
        return '{"staff_evaluation":{"position":["professor","chief_researcher"]}}';
    }
};
