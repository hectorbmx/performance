<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('user_apps', function (Blueprint $table) {
            $table->foreignId('promoted_coach_id')->nullable()->unique()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('user_apps', function (Blueprint $table) {
            $table->dropForeign(['promoted_coach_id']);
            $table->dropUnique(['promoted_coach_id']);
            $table->dropColumn('promoted_coach_id');
        });
    }
};
