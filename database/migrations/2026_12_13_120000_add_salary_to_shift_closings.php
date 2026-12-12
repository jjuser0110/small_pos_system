<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // pay for this shift, worked out and saved when the shift closes:
        // minutes worked (login -> close, at most one full shift) x salary per minute
        Schema::table('shift_closings', function (Blueprint $table) {
            $table->unsignedInteger('worked_minutes')->nullable()->after('closing_time');
            $table->decimal('salary_per_minute', 10, 3)->nullable()->after('worked_minutes');
            $table->decimal('salary_amount', 10, 2)->nullable()->after('salary_per_minute');
        });
    }

    public function down(): void
    {
        Schema::table('shift_closings', fn (Blueprint $t) => $t->dropColumn(['worked_minutes', 'salary_per_minute', 'salary_amount']));
    }
};
