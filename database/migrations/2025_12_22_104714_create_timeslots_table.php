<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('timeslots', function (Blueprint $table) {
            $table->id();

            $table->foreignId('clinic_id')
                ->constrained('clinics')
                ->cascadeOnDelete();

            $table->foreignId('doctor_id')
                ->constrained('doctors')
                ->cascadeOnDelete();

            $table->dateTime('start_at'); // UTC
            $table->dateTime('end_at');   // UTC

            $table->string('status')->default('free'); // free|booked|blocked

            $table->timestamps();

            $table->unique(['clinic_id', 'doctor_id', 'start_at']); // защита от дублей
            $table->index(['clinic_id', 'doctor_id', 'start_at']);
            $table->index(['clinic_id', 'start_at']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timeslots');
    }
};
