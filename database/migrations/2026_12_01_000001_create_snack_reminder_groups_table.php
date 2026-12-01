<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('snack_reminder_groups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('daily_meal_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->longText('message');
            $table->unsignedInteger('volunteers_count')->nullable();
            $table->string('delivery_time', 50)->nullable();
            $table->string('location', 255)->nullable();
            $table->string('sender_name', 120)->nullable();
            $table->string('sender_congregation', 120)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique('daily_meal_id');
        });

        Schema::create('snack_reminder_group_congregation', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('snack_reminder_group_id')->constrained('snack_reminder_groups')->cascadeOnDelete();
            $table->foreignId('congregation_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position')->default(0);
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            $table->unique(['snack_reminder_group_id', 'congregation_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('snack_reminder_group_congregation');
        Schema::dropIfExists('snack_reminder_groups');
    }
};
