<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // each company (domain) can have its own logo; empty = the default FsMart logo
        Schema::table('companies', function (Blueprint $table) {
            $table->string('logo')->nullable()->after('domain');
        });
    }

    public function down(): void
    {
        Schema::table('companies', fn (Blueprint $t) => $t->dropColumn('logo'));
    }
};
