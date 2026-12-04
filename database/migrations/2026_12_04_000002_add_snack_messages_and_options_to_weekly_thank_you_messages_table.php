<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weekly_thank_you_messages', function (Blueprint $table): void {
            $table->json('snack_messages')->nullable()->after('snacks_message');
            $table->string('tone', 10)->default('cald')->after('snack_messages');
            $table->boolean('include_day_notes')->default(false)->after('tone');
        });
    }

    public function down(): void
    {
        Schema::table('weekly_thank_you_messages', function (Blueprint $table): void {
            $table->dropColumn(['snack_messages', 'tone', 'include_day_notes']);
        });
    }
};
