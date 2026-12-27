<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('duties', function (Blueprint $table): void {
            $table->foreignUlid('base_duty_id')->nullable()->index()->constrained('duties')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('duties', function (Blueprint $table): void {
            $table->dropForeign(['base_duty_id']);
            $table->dropIndex(['base_duty_id']);
            $table->dropColumn('base_duty_id');
        });
    }
};
