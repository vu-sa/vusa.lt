<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('notification_digest_queue')
            ->whereNotNull('notification_id')
            ->select('notification_id', 'user_id')
            ->selectRaw('MIN(id) as first_id')
            ->groupBy('notification_id', 'user_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            DB::table('notification_digest_queue')
                ->where('notification_id', $duplicate->notification_id)
                ->where('user_id', $duplicate->user_id)
                ->where('id', '>', $duplicate->first_id)
                ->delete();
        }

        Schema::table('notification_digest_queue', function (Blueprint $table): void {
            $table->unique(['notification_id', 'user_id'], 'notification_digest_recipient_unique');
        });
    }

    public function down(): void
    {
        Schema::table('notification_digest_queue', function (Blueprint $table): void {
            $table->dropUnique('notification_digest_recipient_unique');
        });
    }
};
