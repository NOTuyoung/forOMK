<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('outbox_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('event_id')->unique();
            $table->string('event_type', 190)->index();
            $table->string('routing_key', 190)->index();
            $table->unsignedSmallInteger('version')->default(1);

            $table->jsonb('payload');
            $table->jsonb('meta')->nullable();

            $table->timestampTz('occurred_at')->useCurrent();

            $table->timestampTz('published_at')->nullable()->index();
            $table->unsignedInteger('attempts')->default(0);
            $table->text('last_error')->nullable();

            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outbox_events');
    }
};
