<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('counters', function (Blueprint $table) {
            $table->string('key')->primary(); // e.g., 'user_registration'
            $table->unsignedBigInteger('value')->default(0);
            $table->timestamps();
        });

        // Seed the user_registration counter
        DB::table('counters')->insert([
            'key' => 'user_registration',
            'value' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('counters');
    }
};