<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Yes: this branch manager may approve / reject staff advances for their own branch
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('can_approve_advance')->default(false)->after('is_active');
        });

        // an earlier draft kept this switch on the branch instead; drop it if it was migrated
        if (Schema::hasColumn('branches', 'managers_can_approve_advance')) {
            Schema::table('branches', fn (Blueprint $t) => $t->dropColumn('managers_can_approve_advance'));
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('can_approve_advance'));
    }
};
