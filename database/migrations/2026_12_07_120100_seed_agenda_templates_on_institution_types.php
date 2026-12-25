<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('institution_types')
            ->where('slug', 'pak')
            ->whereJsonDoesntContainKey('extra_attributes->agenda_templates')
            ->update([
                'extra_attributes' => DB::raw("json_insert(coalesce(extra_attributes, '{}'), '$.agenda_templates', json_array('staff_evaluation'))"),
                'updated_at' => DB::raw('updated_at'),
            ]);
    }
};
