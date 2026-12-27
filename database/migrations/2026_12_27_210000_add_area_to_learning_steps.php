<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array PLATFORM_KEYS = ['install_app', 'browser_push', 'check_access', 'review_contacts', 'notification_settings', 'orientation'];

    public function up(): void
    {
        Schema::table('learning_steps', function (Blueprint $table): void {
            $table->string('area', 125)->default('representation')->after('kind');
        });

        DB::table('learning_steps')->whereIn('key', self::PLATFORM_KEYS)->update(['area' => 'platform']);
    }

    public function down(): void
    {
        Schema::table('learning_steps', function (Blueprint $table): void {
            $table->dropColumn('area');
        });
    }
};
