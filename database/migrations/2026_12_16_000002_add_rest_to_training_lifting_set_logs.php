<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('training_lifting_set_logs', function (Blueprint $table) {
            $table->unsignedInteger('actual_rest_seconds')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('training_lifting_set_logs', function (Blueprint $table) {
            $table->dropColumn('actual_rest_seconds');
        });
    }
};
