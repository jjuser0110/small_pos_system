<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ticked: this branch's managers may open and edit staff accounts for their own branch
        Schema::table('branches', function (Blueprint $table) {
            $table->boolean('managers_can_add_staff')->default(false)->after('branch_code');
        });
    }

    public function down(): void
    {
        Schema::table('branches', fn (Blueprint $t) => $t->dropColumn('managers_can_add_staff'));
    }
};
