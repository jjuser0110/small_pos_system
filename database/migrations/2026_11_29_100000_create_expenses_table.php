<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // shop expenses paid from the counter cash (e.g. toilet cleaner); approved by the superadmin,
        // then cut from that shift's sales. Not an advance: it is the shop's cost, not money owed by staff.
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');               // staff who paid it
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('shift_closing_id')->nullable();
            $table->string('description', 500);
            $table->decimal('amount', 15, 2);
            $table->dateTime('spent_at');                        // when it was submitted
            $table->string('status', 20)->default('pending');    // pending / approved / rejected
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('status_at')->nullable();
            $table->string('reject_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['branch_id', 'status']);
            $table->index(['company_id', 'status']);
            $table->index('user_id');
            $table->index('shift_closing_id');
            $table->index('status');
        });

        Schema::table('shift_closings', function (Blueprint $table) {
            $table->decimal('expense_amount', 15, 2)->default(0)->after('advance_amount');
        });
    }

    public function down(): void
    {
        Schema::table('shift_closings', fn (Blueprint $t) => $t->dropColumn('expense_amount'));
        Schema::dropIfExists('expenses');
    }
};
