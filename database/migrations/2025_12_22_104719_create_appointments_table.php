<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('clinic_id')
                ->constrained('clinics')
                ->cascadeOnDelete();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->restrictOnDelete();

            $table->foreignId('doctor_id')
                ->constrained('doctors')
                ->restrictOnDelete();

            $table->foreignId('timeslot_id')
                ->constrained('timeslots')
                ->restrictOnDelete();

            $table->string('status')->default('created'); // created|cancelled|completed
            $table->string('reason')->nullable();
            $table->text('comment')->nullable();

            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->unsignedBigInteger('cancelled_by_user_id')->nullable();
            $table->text('cancelled_reason')->nullable();
            $table->dateTime('cancelled_at')->nullable();

            $table->timestamps();

            // один слот = одна активная запись (физически одна запись вообще)
            $table->unique('timeslot_id');

            $table->index(['clinic_id', 'patient_id', 'created_at']);
            $table->index(['clinic_id', 'doctor_id', 'created_at']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
