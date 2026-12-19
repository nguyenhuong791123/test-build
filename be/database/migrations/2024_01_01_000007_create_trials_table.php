<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->string('student_name');
            $table->foreignId('branch_id')->constrained('branches');
            $table->datetime('trial_date');
            $table->string('status')->default('scheduled');
            $table->boolean('day0_sent')->default(false);
            $table->boolean('day2_sent')->default(false);
            $table->boolean('day5_sent')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trials');
    }
};