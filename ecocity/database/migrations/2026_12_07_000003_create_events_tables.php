<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->foreignId('direction_id')->constrained()->restrictOnDelete();
            $table->text('description');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('address', 255);
            $table->unsignedSmallInteger('capacity');
            $table->dateTime('reg_starts_at');
            $table->dateTime('reg_ends_at');
            $table->enum('status', ['draft', 'open', 'closed', 'finished', 'cancelled'])->default('draft');
            $table->string('image_path')->nullable(); // базовое имя файла (без суффикса версии)
            $table->string('cancel_reason', 500)->nullable();
            $table->unsignedInteger('version')->default(1); // оптимистическая блокировка
            $table->timestamps();
            $table->index(['status', 'starts_at']);
            $table->index('starts_at');
            $table->index('direction_id');
            $table->index('reg_ends_at');
        });
        DB::statement('ALTER TABLE events ADD CONSTRAINT events_capacity_check CHECK (capacity > 0)');
        DB::statement('ALTER TABLE events ADD CONSTRAINT events_dates_check CHECK (ends_at > starts_at)');
        DB::statement('ALTER TABLE events ADD CONSTRAINT events_reg_dates_check CHECK (reg_ends_at >= reg_starts_at)');

        Schema::create('event_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // null = «Система»
            $table->enum('from_status', ['draft', 'open', 'closed', 'finished', 'cancelled'])->nullable();
            $table->enum('to_status', ['draft', 'open', 'closed', 'finished', 'cancelled']);
            $table->string('comment', 500)->nullable();
            $table->dateTime('created_at');
            $table->index('event_id');
        });

        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->enum('status', ['confirmed', 'waitlist', 'cancelled_by_team', 'excluded', 'event_cancelled', 'waitlist_expired']);
            // учитываемый размер команды (денормализация, меняется только в транзакциях сервиса)
            $table->unsignedSmallInteger('team_size');
            $table->timestamp('waitlisted_at', 6)->nullable(); // очередь FIFO
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->string('end_reason', 500)->nullable();
            $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            // не более одной действующей регистрации команды на мероприятие
            $table->unsignedTinyInteger('active_flag')->nullable()
                ->virtualAs("IF(status IN ('confirmed','waitlist'), 1, NULL)");
            $table->unique(['event_id', 'team_id', 'active_flag']);
            $table->index(['event_id', 'status']);
            $table->index(['team_id', 'status']);
        });

        Schema::create('registration_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained('event_registrations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->boolean('attended')->nullable();
            $table->dateTime('attendance_marked_at')->nullable();
            $table->unique(['registration_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_members');
        Schema::dropIfExists('event_registrations');
        Schema::dropIfExists('event_status_histories');
        Schema::dropIfExists('events');
    }
};
