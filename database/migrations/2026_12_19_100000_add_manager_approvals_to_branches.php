<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-branch switches: when Yes, that branch's managers may approve or reject
 * expenses, refunds and damage reports of their own branch (like advances).
 * When No, only the superadmin can.
 */
return new class extends Migration
{
    private const COLUMNS = [
        'managers_can_approve_expense',
        'managers_can_approve_refund',
        'managers_can_approve_damage',
    ];

    public function up(): void
    {
        $after = 'managers_can_approve_advance';
        foreach (self::COLUMNS as $column) {
            if (!Schema::hasColumn('branches', $column)) {
                Schema::table('branches', function (Blueprint $table) use ($column, $after) {
                    $table->boolean($column)->default(false)->after($after);
                });
            }
            $after = $column;
        }
    }

    public function down(): void
    {
        foreach (self::COLUMNS as $column) {
            if (Schema::hasColumn('branches', $column)) {
                Schema::table('branches', fn (Blueprint $t) => $t->dropColumn($column));
            }
        }
    }
};
