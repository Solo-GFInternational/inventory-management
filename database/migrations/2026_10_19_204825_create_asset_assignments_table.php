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
        // The hand-out / hand-back log. A row is opened on assign and closed on
        // return; returned_at IS NULL means the employee still has the item.
        Schema::create('inventory.asset_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('asset_id');
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('assigned_by')->nullable();
            $table->timestamp('assigned_at');
            $table->date('expected_return_at')->nullable();
            $table->string('condition_on_assignment', 20);
            $table->text('assignment_notes')->nullable();
            $table->unsignedBigInteger('returned_to')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->string('condition_on_return', 20)->nullable();
            $table->text('return_notes')->nullable();
            $table->standardColumns();

            $table->index(['asset_id', 'returned_at'], 'ix_asset_assignments_asset_returned');
            $table->index(['employee_id', 'returned_at'], 'ix_asset_assignments_employee_returned');

            $table->foreign('asset_id', 'fk_asset_assignments_asset')
                ->references('id')->on('inventory.assets')->noActionOnDelete();
            $table->foreign('employee_id', 'fk_asset_assignments_employee')
                ->references('id')->on('inventory.employees')->noActionOnDelete();
            $table->foreign('assigned_by', 'fk_asset_assignments_assigned_by')
                ->references('id')->on('security.users')->noActionOnDelete();
            $table->foreign('returned_to', 'fk_asset_assignments_returned_to')
                ->references('id')->on('security.users')->noActionOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory.asset_assignments');
    }
};
