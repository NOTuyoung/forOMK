<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('user_id')->nullable(); // account в auth (если есть)
            $table->string('first_name');
            $table->string('last_name');
            $table->string('middle_name')->nullable();

            $table->date('birth_date')->nullable();
            $table->string('gender')->nullable();

            $table->string('phone')->nullable();
            $table->string('email')->nullable();

            $table->string('snils')->nullable();
            $table->string('document_type')->nullable();
            $table->string('document_number')->nullable();

            $table->text('comment')->nullable();
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index('user_id');
            $table->index(['last_name', 'first_name']);
            $table->index('phone');
            $table->index('email');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
