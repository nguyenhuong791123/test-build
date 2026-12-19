<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parent_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained('households')->cascadeOnDelete();
            $table->string('name');
            $table->string('name_kana')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('line_user_id')->nullable();
            $table->string('relationship')->nullable(); // 父・母・祖父母など
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parent_contacts');
    }
};