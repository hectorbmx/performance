<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('coach_profiles', function (Blueprint $table) {
            $table->string('whatsapp_phone', 20)->nullable();
            $table->boolean('is_demo')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('coach_profiles', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_phone', 'is_demo']);
        });
    }
};
