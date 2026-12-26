<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Old table => the tables that replaced it, in an order the foreign keys allow. */
    private const array REPLACED_BY = [
        'typeables' => ['institution_institution_type', 'duty_duty_type'],
        'role_type' => ['responsibility_grants'],
        'role_can_attach_types' => ['role_can_attach_duty_types'],
        'duty_type_role' => ['responsibility_grants'],
        'duty_responsibilities' => ['responsibility_grants'],
        'types' => ['institution_types', 'duty_types'],
    ];

    public function up(): void
    {
        // Checked before the first drop: MariaDB cannot roll a dropped table back.
        foreach (self::REPLACED_BY as $table => $replacements) {
            if (! Schema::hasTable($table) || DB::table($table)->doesntExist()) {
                continue;
            }

            foreach ($replacements as $replacement) {
                if (DB::table($replacement)->doesntExist()) {
                    throw new RuntimeException("{$table} still has rows but {$replacement} is empty; nothing was dropped.");
                }
            }
        }

        foreach (array_keys(self::REPLACED_BY) as $table) {
            Schema::dropIfExists($table);
        }
    }
};
