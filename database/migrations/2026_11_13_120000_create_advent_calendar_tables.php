<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tree_ornaments', function (Blueprint $table): void {
            // A bauble may blend into a second colour.
            $table->string('second_color', 7)->nullable()->after('color');
            $table->string('finish', 16)->default('plywood')->after('second_color');
            $table->string('cord', 16)->default('twine')->after('finish');
            $table->string('border', 16)->default('straw')->after('cord');
        });

        Schema::create('advent_doors', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->unsignedSmallInteger('year');
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day');
            $table->timestamp('opened_at');
            $table->timestamps();
            $table->unique(['year', 'user_id', 'day']);
        });

        Schema::create('season_unlocks', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->unsignedSmallInteger('year');
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->string('tier', 16);
            $table->unsignedInteger('tenant_id')->nullable();
            $table->foreign('tenant_id')->references('id')->on('tenants')->nullOnDelete();
            $table->timestamp('unlocked_at');
            $table->timestamps();
            $table->unique(['year', 'user_id', 'tier']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('season_unlocks');
        Schema::dropIfExists('advent_doors');

        Schema::table('tree_ornaments', function (Blueprint $table): void {
            $table->dropColumn(['second_color', 'finish', 'cord', 'border']);
        });
    }
};
