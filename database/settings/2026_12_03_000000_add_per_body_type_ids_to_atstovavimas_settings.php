<?php

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $typeIds = DB::table('institution_types')->where('slug', 'spk')->pluck('id')->map(fn ($id): int => (int) $id)->all();

        $this->migrator->add('atstovavimas.per_body_type_ids', $typeIds);
    }

    public function down(): void
    {
        $this->migrator->delete('atstovavimas.per_body_type_ids');
    }
};
