<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('schedule_rules', function (Blueprint $table) {
            $table->id();

            $table->foreignId('clinic_id')
                ->constrained('clinics')
                ->cascadeOnDelete();

            $table->foreignId('doctor_id')
                ->constrained('doctors')
                ->cascadeOnDelete();

            $table->unsignedTinyInteger('weekday'); // 0..6 или 1..7 (зафиксируем позже в коде)
            $table->string('timezone')->nullable(); // если null => clinics.timezone

            $table->time('work_start_time');
            $table->time('work_end_time');

            $table->smallInteger('slot_duration_minutes')->default(30);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // допускаем несколько "окон" в день => уникальность на окно
            $table->unique([
                'clinic_id',
                'doctor_id',
                'weekday',
                'work_start_time',
                'work_end_time'
            ]);

            $table->index(['clinic_id', 'doctor_id', 'is_active']);
            $table->index(['clinic_id', 'doctor_id', 'weekday']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_rules');
    }
};
