<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('daily_workout_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_workout_version_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_app_id')->constrained('user_apps')->cascadeOnDelete();
            $table->date('workout_date');
            $table->string('item_kind', 12);
            $table->unsignedTinyInteger('item_index');
            $table->string('result_type', 20);
            $table->decimal('value_number', 12, 3)->nullable();
            $table->unsignedInteger('value_time_seconds')->nullable();
            $table->text('value_text')->nullable();
            $table->string('unit', 20)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('recorded_at');
            $table->timestamps();
            $table->unique(['daily_workout_version_id', 'user_app_id', 'workout_date', 'item_kind', 'item_index'], 'daily_wod_result_unique');
            $table->index(['daily_workout_version_id', 'workout_date', 'item_kind', 'item_index'], 'daily_wod_ranking_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_workout_results');
    }
};
