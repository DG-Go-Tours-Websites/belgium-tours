<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Two-factor sign-in, passkeys and brute-force protection for the admin. Adds only; existing logins keep working. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_users', function (Blueprint $t) {
            $t->text('two_factor_secret')->nullable();
            $t->text('two_factor_recovery_codes')->nullable();
            $t->timestamp('two_factor_confirmed_at')->nullable();
            $t->unsignedBigInteger('two_factor_last_step')->nullable();
        });

        Schema::create('passkeys', function (Blueprint $t) {
            $t->id();
            $t->foreignId('admin_user_id')->constrained('admin_users')->cascadeOnDelete();
            $t->string('name', 80);
            $t->string('credential_hash', 64)->unique(); // sha-256 of the credential id, which can be longer than an index allows
            $t->text('credential_id');
            $t->text('public_key');
            $t->unsignedBigInteger('sign_count')->default(0);
            $t->timestamp('last_used_at')->nullable();
            $t->timestamps();
        });

        Schema::create('login_failures', function (Blueprint $t) {
            $t->id();
            $t->string('ip', 45)->index();
            $t->string('email', 190)->nullable();
            $t->string('stage', 20); // password, two-factor or passkey
            $t->timestamp('created_at')->nullable()->index();
        });

        Schema::create('ip_blocks', function (Blueprint $t) {
            $t->id();
            $t->string('ip', 45)->unique();
            $t->string('reason', 190);
            $t->unsignedInteger('attempts')->default(0);
            $t->unsignedInteger('times_blocked')->default(1);
            $t->timestamp('blocked_until')->nullable()->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ip_blocks');
        Schema::dropIfExists('login_failures');
        Schema::dropIfExists('passkeys');
        Schema::table('admin_users', function (Blueprint $t) {
            $t->dropColumn(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'two_factor_last_step']);
        });
    }
};
