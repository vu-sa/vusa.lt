<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The wide layout never showed a contents list, whatever the switch said.
        $contentIds = DB::table('pages')->where('layout', 'wide')->pluck('content_id');
        DB::table('pages')->where('layout', 'wide')
            ->update(['show_table_of_contents' => false, 'updated_at' => DB::raw('updated_at')]);

        // Its text column was 58rem; the "content" block width (56rem) keeps the text about as wide.
        DB::table('content_parts')->whereIn('content_id', $contentIds)->where('type', 'tiptap')->orderBy('id')
            ->get(['id', 'options'])
            ->each(function (object $part): void {
                $options = json_decode($part->options ?? '{}', true) ?: [];
                if (($options['width'] ?? 'prose') !== 'prose') {
                    return;
                }

                DB::table('content_parts')->where('id', $part->id)->update([
                    'options' => json_encode([...$options, 'width' => 'content'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'updated_at' => DB::raw('updated_at'),
                ]);
            });

        Schema::table('pages', function (Blueprint $table): void {
            $table->dropColumn('layout');
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->string('layout', 20)->default('default');
        });
    }
};
