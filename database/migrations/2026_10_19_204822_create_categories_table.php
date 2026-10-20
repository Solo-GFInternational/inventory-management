<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Equipment types. The code is embedded in every item code (ICT-LAP-000042),
        // so codes stay reserved even when a category is deactivated.
        Schema::create('inventory.categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 10);
            $table->string('description', 500)->nullable();
            $table->standardColumns();

            $table->unique('name', 'ux_categories_name');
            $table->unique('code', 'ux_categories_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory.categories');
    }
};
