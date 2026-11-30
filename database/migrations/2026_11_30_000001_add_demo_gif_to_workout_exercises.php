<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('workout_exercises', fn (Blueprint $table) => $table->string('demo_gif_path')->nullable());
    }

    public function down(): void
    {
        Schema::table('workout_exercises', fn (Blueprint $table) => $table->dropColumn('demo_gif_path'));
    }
};
