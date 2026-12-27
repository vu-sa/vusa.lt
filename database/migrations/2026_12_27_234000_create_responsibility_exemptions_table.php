<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('responsibility_exemptions', function (Blueprint $table): void {
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_lithuanian_ci');
            $table->ulid('id')->primary();
            $table->foreignUlid('duty_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('role_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['duty_id', 'role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('responsibility_exemptions');
    }
};
