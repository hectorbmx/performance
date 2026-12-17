<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('workout_execution_sets', function (Blueprint $table) {
            $table->boolean('pain_reported')->default(false);
            $table->boolean('technique_issue')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('workout_execution_sets', fn (Blueprint $table) => $table->dropColumn(['pain_reported', 'technique_issue']));
    }
};
