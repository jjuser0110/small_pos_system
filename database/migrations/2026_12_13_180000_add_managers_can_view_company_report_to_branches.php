<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Yes: this branch's managers may open the Company Report for their own branch's companies
        Schema::table('branches', function (Blueprint $table) {
            $table->boolean('managers_can_view_company_report')->default(false)->after('managers_can_approve_advance');
        });
    }

    public function down(): void
    {
        Schema::table('branches', fn (Blueprint $t) => $t->dropColumn('managers_can_view_company_report'));
    }
};
