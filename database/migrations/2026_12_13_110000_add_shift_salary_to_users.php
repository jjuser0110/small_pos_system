<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // staff pay for one shift (RM); the month page multiplies it by the days present
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('shift_salary', 10, 2)->nullable()->after('shift');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('shift_salary'));
    }
};
