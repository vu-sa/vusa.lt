<?php

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $typeIds = DB::table('institution_types')->where('slug', 'spk')->pluck('id')->map(fn ($id): int => (int) $id)->all();

        $this->migrator->add('atstovavimas.study_program_committee_type_ids', $typeIds);
    }

    public function down(): void
    {
        $this->migrator->delete('atstovavimas.study_program_committee_type_ids');
    }
};
