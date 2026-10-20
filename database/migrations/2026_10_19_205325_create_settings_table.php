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
        // Key/value settings edited on the Settings page. Defaults live in config/inventory.php.
        Schema::create('config.settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100);
            $table->json('value')->nullable();
            $table->standardColumns();

            $table->unique('key', 'ux_settings_key');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('config.settings');
    }
};
