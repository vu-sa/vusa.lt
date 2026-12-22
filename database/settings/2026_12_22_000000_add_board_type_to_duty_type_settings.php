<?php

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add(
            'duty_types.board_institution_type_id',
            DB::table('institution_types')->where('slug', 'vu-sa-p-kvo')->whereNull('deleted_at')->value('id'),
        );
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('duty_types.board_institution_type_id');
    }
};
