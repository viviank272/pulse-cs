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
        Schema::create('sprints', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('goal')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedSmallInteger('capacity')->default(0);
            $table->string('status')->default('planning');

            // Review tab
            $table->text('review_summary')->nullable();
            $table->text('demo_notes')->nullable();
            $table->text('stakeholder_feedback')->nullable();

            // Retrospective tab
            $table->text('retro_went_well')->nullable();
            $table->text('retro_to_improve')->nullable();
            $table->text('retro_action_items')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sprints');
    }
};
