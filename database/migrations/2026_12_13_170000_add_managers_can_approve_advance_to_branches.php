<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Yes: this branch's managers may approve / reject staff advances for their own branch
        if (!Schema::hasColumn('branches', 'managers_can_approve_advance')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->boolean('managers_can_approve_advance')->default(false)->after('managers_can_add_staff');
            });
        }

        // an earlier draft kept this switch on each branch manager instead; drop it if it was migrated
        if (Schema::hasColumn('users', 'can_approve_advance')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn('can_approve_advance'));
        }
    }

    public function down(): void
    {
        Schema::table('branches', fn (Blueprint $t) => $t->dropColumn('managers_can_approve_advance'));
    }
};
