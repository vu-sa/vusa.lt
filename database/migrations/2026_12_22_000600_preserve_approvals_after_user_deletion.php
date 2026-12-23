<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('approvals', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreignUlid('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->string('user_name')->nullable();
            $table->string('reverted_by_name')->nullable();
        });
    }

    public function down(): void
    {
        // The old schema requires an author, so discard approvals whose author has been deleted.
        DB::table('approvals')->whereNull('user_id')->delete();

        Schema::table('approvals', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreignUlid('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->dropColumn(['user_name', 'reverted_by_name']);
        });
    }
};
