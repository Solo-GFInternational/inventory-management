<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * General-purpose reference data for dropdowns, with the same structure as the
 * tender-management project's ref.types (type_group + type_name, one row per
 * option), on the standard columns. Only for option lists that are genuinely
 * configuration — a list driven by live records (employees, users, categories)
 * doesn't belong here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ref.types', function (Blueprint $table) {
            $table->id();

            // The dropdown this row belongs to, e.g. "location", "department".
            $table->string('type_group', 60);

            // The text shown in the UI — also what a <select> submits as its value,
            // since there is no separate machine code column.
            $table->string('type_name', 255);

            $table->standardColumns();

            $table->index('type_group', 'ix_types_group');
        });

        // No duplicate text within a dropdown among active rows; a deactivated
        // option's name can be reused.
        DB::statement('CREATE UNIQUE INDEX ux_types_group_name ON [ref].[types] (type_group, type_name) WHERE active_yn = 1');
    }

    public function down(): void
    {
        Schema::dropIfExists('ref.types');
    }
};
