<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Approved refunds / advances / expenses in a date range (Home totals, branch totals,
 * Company Report) and a cashier's held bills newest first. Each index is skipped
 * if one already covers it, so this is safe on any copy of the database.
 */
return new class extends Migration
{
    private const INDEXES = [
        'refunds'       => [['status', 'status_at']],
        'staff_borrows' => [['status', 'status_at']],
        'expenses'      => [['status', 'status_at']],
        'held_bills'    => [['user_id', 'created_at']],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            foreach ($indexes as $columns) {
                $covered = collect(Schema::getIndexes($table))
                    ->contains(fn ($i) => array_slice($i['columns'], 0, count($columns)) === $columns);
                if (!$covered) {
                    Schema::table($table, fn (Blueprint $t) => $t->index($columns, $this->name($table, $columns)));
                }
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            foreach ($indexes as $columns) {
                $name = $this->name($table, $columns);
                if (Schema::hasTable($table) && collect(Schema::getIndexes($table))->contains('name', $name)) {
                    Schema::table($table, fn (Blueprint $t) => $t->dropIndex($name));
                }
            }
        }
    }

    private function name(string $table, array $columns): string
    {
        return substr('speed_' . $table . '_' . implode('_', $columns), 0, 64);
    }
};
