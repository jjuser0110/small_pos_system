<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // a short number per company (1, 2, 3 ...) that staff can type at the counter
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('item_code')->nullable()->after('product_name');
        });

        // number the existing items of each company in the order they were added (deleted ones too,
        // so a code is never reused)
        $companies = DB::table('products')->whereNotNull('company_id')->distinct()->pluck('company_id');
        foreach ($companies as $companyId) {
            $next = 1;
            foreach (DB::table('products')->where('company_id', $companyId)->orderBy('id')->pluck('id') as $id) {
                DB::table('products')->where('id', $id)->update(['item_code' => $next++]);
            }
        }

        Schema::table('products', function (Blueprint $table) {
            $table->unique(['company_id', 'item_code']);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['company_id', 'item_code']);
            $table->dropColumn('item_code');
        });
    }
};
