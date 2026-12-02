<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abuse_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type'); // ip_reuse, cookie_reuse, etc.
            $table->string('ip_address', 45)->nullable();
            $table->string('device_id')->nullable();
            $table->json('details')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'type']);
            $table->index('ip_address');
            $table->index('device_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abuse_events');
    }
};