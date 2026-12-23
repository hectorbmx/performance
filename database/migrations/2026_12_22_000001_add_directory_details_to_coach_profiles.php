<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('coach_profiles', function (Blueprint $table) {
            $table->string('headline', 120)->nullable();
            $table->text('bio')->nullable();
            $table->json('specialties')->nullable();
            $table->string('city', 120)->nullable();
            $table->string('state', 120)->nullable();
            $table->string('service_mode', 20)->nullable();
            $table->unsignedTinyInteger('years_experience')->nullable();
            $table->string('photo_path')->nullable();
            $table->boolean('wants_directory_listing')->default(false);
            $table->string('directory_status', 20)->default('draft');
        });
    }

    public function down(): void
    {
        Schema::table('coach_profiles', function (Blueprint $table) {
            $table->dropColumn(['headline', 'bio', 'specialties', 'city', 'state', 'service_mode',
                'years_experience', 'photo_path', 'wants_directory_listing', 'directory_status']);
        });
    }
};
