<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_workout_templates', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });

        Schema::create('daily_workout_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_workout_template_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('revision');
            $table->json('content');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at');
            $table->unique(['daily_workout_template_id', 'revision'], 'daily_workout_template_revision_unique');
        });

        Schema::create('daily_workout_publications', function (Blueprint $table) {
            $table->string('slot', 12)->primary();
            $table->foreignId('daily_workout_version_id')->constrained()->restrictOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at');
            $table->foreignId('withdrawn_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('withdrawn_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_workout_publications');
        Schema::dropIfExists('daily_workout_versions');
        Schema::dropIfExists('daily_workout_templates');
    }
};
