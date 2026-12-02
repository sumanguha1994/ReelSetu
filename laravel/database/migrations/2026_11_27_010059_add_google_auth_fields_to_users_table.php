<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Make password nullable for Google-only auth
            $table->string('password')->nullable()->change();

            // Google OAuth fields
            $table->string('google_id')->unique()->nullable()->after('email');
            $table->string('avatar')->nullable()->after('google_id');

            // Registration tracking
            $table->unsignedBigInteger('registration_no')->unique()->nullable()->after('avatar');

            // Stage and trial
            $table->enum('stage', ['beta', 'early', 'stable', 'scalable'])->default('scalable')->after('registration_no');
            $table->boolean('is_forever_free')->default(false)->after('stage');
            $table->timestamp('trial_ends_at')->nullable()->after('is_forever_free');
            $table->boolean('trial_denied')->default(false)->after('trial_ends_at');

            // Role and status
            $table->enum('role', ['user', 'admin'])->default('user')->after('trial_denied');
            $table->boolean('is_disabled')->default(false)->after('role');

            // Device and login tracking
            $table->string('ip_address', 45)->nullable()->after('is_disabled');
            $table->string('device_id')->nullable()->after('ip_address');
            $table->timestamp('last_login_at')->nullable()->after('device_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'google_id', 'avatar', 'registration_no', 'stage',
                'is_forever_free', 'trial_ends_at', 'trial_denied',
                'role', 'is_disabled', 'ip_address', 'device_id', 'last_login_at'
            ]);
            // Note: Can't easily revert password to non-nullable in down()
        });
    }
};