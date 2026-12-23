<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('coach_profile_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coach_profile_id')->constrained('coach_profiles')->cascadeOnDelete();
            $table->string('title', 150);
            $table->string('issuer', 150)->nullable();
            $table->date('issued_on')->nullable();
            $table->string('file_path');
            $table->string('original_name', 255);
            $table->string('review_status', 20)->default('pending');
            $table->timestamps();
            $table->index(['coach_profile_id', 'review_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coach_profile_credentials');
    }
};
