<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('churn_predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('household_id')->nullable()->constrained('households')->nullOnDelete();
            $table->float('risk_score'); // 0.0〜1.0
            $table->string('risk_level'); // high/medium/low
            $table->jsonb('shap_values')->nullable();
            $table->jsonb('nba_actions')->nullable();
            $table->timestamp('predicted_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('churn_predictions');
    }
};