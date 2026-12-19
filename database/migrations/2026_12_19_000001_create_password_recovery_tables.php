<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('session_version')->default(0);
        });

        Schema::create('password_reset_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('challenge_id', 64)->unique();
            $table->string('subject_key', 64)->index();
            $table->string('binding_hash', 64);
            $table->string('code_hash', 64);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('expires_at')->index();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('resend_at');
            $table->timestamps();
        });

        Schema::create('password_recovery_limits', function (Blueprint $table) {
            $table->string('key', 64)->primary();
            $table->unsignedInteger('hits')->default(0);
            $table->timestamp('window_started_at');
            $table->timestamp('last_hit_at')->nullable();
            $table->timestamp('updated_at')->index();
        });

        Schema::create('password_recovery_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject_key', 64)->nullable();
            $table->string('event', 50);
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_recovery_events');
        Schema::dropIfExists('password_recovery_limits');
        Schema::dropIfExists('password_reset_codes');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('session_version');
        });
    }
};
