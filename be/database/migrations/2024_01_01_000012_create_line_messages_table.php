<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('line_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->nullable()->constrained('households')->nullOnDelete();
            $table->foreignId('parent_contact_id')->nullable()->constrained('parent_contacts')->nullOnDelete();
            $table->string('line_user_id');
            $table->string('direction'); // inbound/outbound
            $table->text('message');
            $table->string('message_type')->default('text'); // text/image/sticker
            $table->string('status')->default('open'); // open/resolved
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('line_messages');
    }
};