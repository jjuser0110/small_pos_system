<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // a branch manager / admin asks to delete an item; the superadmin approves before it is deleted
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('delete_requested_by')->nullable();
            $table->dateTime('delete_requested_at')->nullable();
            $table->string('delete_reason')->nullable();
            $table->index('delete_requested_at');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['delete_requested_at']);
            $table->dropColumn(['delete_requested_by', 'delete_requested_at', 'delete_reason']);
        });
    }
};
