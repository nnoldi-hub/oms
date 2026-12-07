<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weeks', function (Blueprint $table): void {
            $table->timestamp('recipes_reminded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('weeks', function (Blueprint $table): void {
            $table->dropColumn('recipes_reminded_at');
        });
    }
};
