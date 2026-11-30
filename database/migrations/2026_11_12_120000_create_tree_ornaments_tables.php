<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tree_ornaments', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->unsignedSmallInteger('year');
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 32);
            $table->string('color', 7)->nullable();
            $table->unsignedSmallInteger('string_length');
            $table->decimal('x', 6, 5);
            $table->decimal('y', 6, 5);
            $table->string('greeting', 140)->nullable();
            $table->timestamp('greeting_hidden_at')->nullable();
            $table->timestamp('hung_at');
            $table->timestamps();
            $table->unique(['year', 'user_id']);
        });

        Schema::create('tree_ornament_hearts', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tree_ornament_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['tree_ornament_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tree_ornament_hearts');
        Schema::dropIfExists('tree_ornaments');
    }
};
