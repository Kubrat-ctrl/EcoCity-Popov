<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('volunteer_applications', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('email');
            $table->string('phone', 12);
            $table->enum('format', ['individual', 'team']);
            $table->string('team_name', 50)->nullable();
            $table->foreignId('direction_id')->constrained()->restrictOnDelete();
            $table->json('time_slots');
            $table->text('comment')->nullable();
            $table->boolean('consent')->default(false);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->string('ip', 45)->nullable();
            $table->string('reject_reason', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // созданный пользователь
            $table->timestamps();
            // только одна заявка «на рассмотрении» на один email
            $table->string('pending_email')->nullable()->virtualAs("IF(status = 'pending', email, NULL)")->unique();
            $table->index(['status', 'created_at']);
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('volunteer_applications');
    }
};
