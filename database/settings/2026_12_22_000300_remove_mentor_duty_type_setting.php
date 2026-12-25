<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->deleteIfExists('duty_types.mentor_type_id');
    }

    public function down(): void
    {
        $this->migrator->add('duty_types.mentor_type_id', null);
    }
};
