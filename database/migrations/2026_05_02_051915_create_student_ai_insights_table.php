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
        Schema::create('student_ai_insights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_result_id')->unique()->constrained('test_results')->cascadeOnDelete();
            $table->text('analysis');
            $table->json('weak_topics')->nullable();
            $table->json('strong_topics')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_ai_insights');
    }
};
