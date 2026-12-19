<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained('households')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches');
            $table->string('name');
            $table->string('name_kana')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('grade')->nullable();
            $table->date('enrollment_date')->nullable();
            $table->date('withdrawal_date')->nullable();
            $table->string('status')->default('enrolled'); // enrolled/trial/withdrawn/pending
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};