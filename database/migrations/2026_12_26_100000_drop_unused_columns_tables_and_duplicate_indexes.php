<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Table => indexes whose columns lead a longer or unique index on the same table. */
    private const array COVERED_INDEXES = [
        'activity_log' => ['causer', 'root_subject'],
        'approvals' => ['approvals_approvable_type_approvable_id_index'],
        'dutiables' => ['duties_users_duty_id_foreign'],
        'learning_progress' => ['learning_progress_progressable_type_progressable_id_index'],
        'news' => ['news_other_lang_id_index'],
        'notification_digest_queue' => ['notification_digest_queue_notification_id_index'],
        'pages' => ['pages_other_lang_id_index'],
        'public_urls' => ['public_urls_urlable_type_urlable_id_index'],
    ];

    public function up(): void
    {
        // Checked before the first change: MariaDB cannot roll a dropped table back.
        if (Schema::hasColumn('agenda_items', 'matter_id') && DB::table('agenda_items')->whereNotNull('matter_id')->exists()) {
            throw new RuntimeException('agenda_items.matter_id still has values; nothing was dropped.');
        }

        if (Schema::hasTable('websockets_statistics_entries') && DB::table('websockets_statistics_entries')->exists()) {
            throw new RuntimeException('websockets_statistics_entries still has rows; nothing was dropped.');
        }

        foreach (self::COVERED_INDEXES as $table => $indexes) {
            foreach ($indexes as $index) {
                if (Schema::hasIndex($table, $index)) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($index));
                }
            }
        }

        if (Schema::hasColumn('agenda_items', 'matter_id')) {
            Schema::table('agenda_items', function (Blueprint $table): void {
                if (Schema::hasIndex('agenda_items', 'agenda_items_matter_id_foreign')) {
                    $table->dropIndex('agenda_items_matter_id_foreign');
                }

                $table->dropColumn('matter_id');
            });
        }

        Schema::dropIfExists('websockets_statistics_entries');
    }
};
