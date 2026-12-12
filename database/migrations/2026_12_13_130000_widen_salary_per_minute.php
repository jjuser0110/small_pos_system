<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // salary per minute is kept to 6 decimals (RM 50 / 720 = 0.069444)
        Schema::table('shift_closings', function (Blueprint $table) {
            $table->decimal('salary_per_minute', 12, 6)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('shift_closings', function (Blueprint $table) {
            $table->decimal('salary_per_minute', 10, 3)->nullable()->change();
        });
    }
};
