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
        // People who can be issued equipment. They don't sign in.
        Schema::create('inventory.employees', function (Blueprint $table) {
            $table->id();
            $table->string('employee_number', 50)->nullable();
            $table->string('name', 150);
            $table->string('email', 255)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('department', 100)->nullable();
            $table->string('job_title', 150)->nullable();
            $table->standardColumns();
        });

        // SQL Server treats NULLs as equal in a plain unique index, so these are filtered.
        DB::statement('CREATE UNIQUE INDEX ux_employees_employee_number ON [inventory].[employees] (employee_number) WHERE employee_number IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX ux_employees_email ON [inventory].[employees] (email) WHERE email IS NOT NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory.employees');
    }
};
