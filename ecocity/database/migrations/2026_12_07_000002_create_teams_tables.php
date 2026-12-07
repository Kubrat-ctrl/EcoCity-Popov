<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ON DELETE: пользователи и команды физически не удаляются, поэтому RESTRICT (история сохраняется).
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            // нормализованное название: нижний регистр, схлопнутые пробелы (заполняет модель)
            $table->string('name_key', 50);
            $table->text('description')->nullable();
            $table->dateTime('disbanded_at')->nullable();
            $table->timestamps();
            // уникальность только среди нерасформированных команд (замена частичного индекса)
            $table->string('active_name_key', 50)->nullable()
                ->virtualAs('IF(disbanded_at IS NULL, name_key, NULL)')->unique();
            $table->index('disbanded_at');
        });

        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->boolean('is_captain')->default(false);
            $table->dateTime('joined_at');
            $table->dateTime('left_at')->nullable();
            $table->enum('end_reason', ['left', 'kicked_captain', 'kicked_admin', 'blocked', 'disbanded'])->nullable();
            $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            // не более одного активного членства у пользователя
            $table->unsignedBigInteger('active_user_id')->nullable()
                ->virtualAs('IF(left_at IS NULL, user_id, NULL)')->unique();
            // не более одного активного капитана в команде
            $table->unsignedBigInteger('active_captain_team_id')->nullable()
                ->virtualAs('IF(left_at IS NULL AND is_captain = 1, team_id, NULL)')->unique();
            $table->index(['team_id', 'left_at']);
        });

        Schema::create('join_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->enum('status', ['pending', 'approved', 'rejected', 'withdrawn', 'voided'])->default('pending');
            $table->string('comment', 500)->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            // одна заявка «на рассмотрении» пользователя в одну команду
            $table->unsignedTinyInteger('pending_flag')->nullable()
                ->virtualAs("IF(status = 'pending', 1, NULL)");
            $table->unique(['team_id', 'user_id', 'pending_flag']);
            $table->index(['team_id', 'status']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('team_invites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->char('token_hash', 64)->unique(); // SHA-256, сам токен не хранится
            $table->dateTime('expires_at');
            $table->unsignedSmallInteger('max_uses');
            $table->unsignedSmallInteger('uses')->default(0);
            $table->dateTime('revoked_at')->nullable();
            $table->timestamps();
            $table->index('team_id');
        });
        DB::statement('ALTER TABLE team_invites ADD CONSTRAINT team_invites_uses_check CHECK (uses <= max_uses)');
    }

    public function down(): void
    {
        Schema::dropIfExists('team_invites');
        Schema::dropIfExists('join_requests');
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('teams');
    }
};
