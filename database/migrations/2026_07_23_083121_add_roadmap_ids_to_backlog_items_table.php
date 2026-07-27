<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
     public function up(): void
    {
        Schema::table('backlog_items', function (Blueprint $table) {
            $table->foreignId('theme_id')->nullable()->after('sprint_id')->constrained()->nullOnDelete();
            $table->foreignId('release_id')->nullable()->after('theme_id')->constrained()->nullOnDelete();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('backlog_items', function (Blueprint $table) {
            $table->dropForeign(['theme_id']);
            $table->dropForeign(['release_id']);
            $table->dropColumn(['theme_id', 'release_id']);
        });
    }
};
