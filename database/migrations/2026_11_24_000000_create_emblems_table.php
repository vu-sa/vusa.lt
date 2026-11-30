<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emblems', function (Blueprint $table): void {
            $table->id();
            $table->string('alias')->unique();
            $table->json('name');
            $table->json('description');
            $table->json('hung_line')->nullable();
            $table->unsignedInteger('tenant_id')->nullable();
            $table->foreign('tenant_id')->references('id')->on('tenants')->nullOnDelete();
            $table->unsignedSmallInteger('used_from')->nullable();
            $table->unsignedSmallInteger('used_until')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emblems');
    }
};
