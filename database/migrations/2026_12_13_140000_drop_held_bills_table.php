<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // the "Hold Bill" feature was removed; drop its table if an earlier migration created it
    public function up(): void
    {
        Schema::dropIfExists('held_bills');
    }

    public function down(): void
    {
        // not restored: the feature no longer exists
    }
};
