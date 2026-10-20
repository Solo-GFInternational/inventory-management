<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // One row per physical item. active_yn = 0 means removed from the inventory.
        Schema::create('inventory.assets', function (Blueprint $table) {
            $table->id();
            // The text code printed under the QR. Null only for the instant between
            // insert and code generation (the code embeds the new row's id).
            $table->string('asset_tag', 50)->nullable();
            $table->unsignedBigInteger('category_id');
            $table->string('name', 255);
            $table->string('manufacturer', 150)->nullable();
            $table->string('model', 150)->nullable();
            $table->string('serial_number', 150)->nullable();
            $table->string('status', 20)->default('available');
            $table->string('condition', 20)->default('good');
            $table->string('location', 150)->nullable();
            $table->date('purchased_at')->nullable();
            $table->decimal('purchase_cost', 12, 2)->nullable();
            $table->date('warranty_expires_at')->nullable();
            $table->json('specifications')->nullable();
            $table->text('notes')->nullable();
            $table->standardColumns();

            $table->index('category_id', 'ix_assets_category_id');
            $table->index('status', 'ix_assets_status');

            $table->foreign('category_id', 'fk_assets_category')
                ->references('id')->on('inventory.categories')
                ->noActionOnDelete();
        });

        DB::statement('CREATE UNIQUE INDEX ux_assets_asset_tag ON [inventory].[assets] (asset_tag) WHERE asset_tag IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX ux_assets_serial_number ON [inventory].[assets] (serial_number) WHERE serial_number IS NOT NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory.assets');
    }
};
