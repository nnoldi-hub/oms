<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_thank_you_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('week_id')->constrained()->cascadeOnDelete()->unique();
            $table->longText('cooks_message');
            $table->longText('snacks_message');
            $table->string('sender_name', 120)->nullable();
            $table->string('sender_congregation', 120)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cooks_sent_at')->nullable();
            $table->timestamp('snacks_sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_thank_you_messages');
    }
};
