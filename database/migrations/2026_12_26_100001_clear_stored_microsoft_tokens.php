<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereNotNull('microsoft_token')->update([
            'microsoft_token' => null,
            'updated_at' => DB::raw('updated_at'),
        ]);
    }
};
