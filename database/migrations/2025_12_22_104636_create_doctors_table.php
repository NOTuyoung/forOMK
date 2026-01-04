<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('user_id')->nullable(); // account в auth (если есть)
            $table->string('first_name');
            $table->string('last_name');
            $table->string('middle_name')->nullable();
            $table->text('description')->nullable();
            $table->smallInteger('experience_years')->nullable();
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index('user_id');
            $table->index(['is_active', 'last_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctors');
    }
};
