<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('news')->where('draft', false)->whereNull('publish_time')->update([
            'publish_time' => DB::raw('created_at'),
            'updated_at' => DB::raw('updated_at'),
        ]);
    }
};
