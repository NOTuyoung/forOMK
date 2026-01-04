<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('clinic_user_roles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('clinic_id')
                ->constrained('clinics')
                ->cascadeOnDelete();

            $table->unsignedBigInteger('user_id'); // id пользователя из auth
            $table->string('role');                // clinic_admin, registrar, etc.
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(['clinic_id', 'user_id', 'role']);
            $table->index(['user_id']);
            $table->index(['clinic_id', 'role']);
            $table->index(['clinic_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_user_roles');
    }
};
