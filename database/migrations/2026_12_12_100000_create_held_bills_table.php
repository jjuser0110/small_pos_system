<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // a cart parked at checkout ("on hold") so the cashier can serve the next customer,
        // then bring it back to the cart later. Lines are a snapshot of the cart rows.
        Schema::create('held_bills', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');               // cashier who held it
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->string('label', 100)->nullable();            // customer name / table / note
            $table->json('items');                               // [{product_id, product_unit_id, quantity, single_price, total_price}]
            $table->unsignedInteger('total_item')->default(0);
            $table->decimal('total_price', 15, 2)->default(0);
            $table->timestamps();

            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('held_bills');
    }
};
