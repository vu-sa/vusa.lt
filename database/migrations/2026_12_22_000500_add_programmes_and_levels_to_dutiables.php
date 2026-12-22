<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dutiable_study_program', function (Blueprint $table): void {
            $table->foreignUlid('dutiable_id')->constrained('dutiables')->cascadeOnDelete();
            $table->foreignUlid('study_program_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('position');
            $table->primary(['dutiable_id', 'study_program_id']);
            $table->index('study_program_id');
        });

        DB::table('dutiable_study_program')->insertUsing(
            ['dutiable_id', 'study_program_id', 'position'],
            DB::table('dutiables')->whereNotNull('study_program_id')->select('id', 'study_program_id')->selectRaw('0'),
        );

        Schema::table('dutiables', function (Blueprint $table): void {
            $table->json('study_degrees')->nullable();
            $table->dropForeign(['study_program_id']);
            $table->dropColumn('study_program_id');
        });
    }

    public function down(): void
    {
        Schema::table('dutiables', function (Blueprint $table): void {
            $table->foreignUlid('study_program_id')->nullable()->constrained();
        });

        DB::table('dutiables')->update([
            'study_program_id' => DB::table('dutiable_study_program')
                ->whereColumn('dutiable_id', 'dutiables.id')
                ->orderBy('position')->orderBy('study_program_id')->limit(1)->select('study_program_id'),
            'updated_at' => DB::raw('updated_at'),
        ]);

        Schema::drop('dutiable_study_program');
        Schema::table('dutiables', fn (Blueprint $table) => $table->dropColumn('study_degrees'));
    }
};
