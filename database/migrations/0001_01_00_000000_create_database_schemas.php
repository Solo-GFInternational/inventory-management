<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The tables are split across SQL Server schemas by concern, as in the
 * tender-management project, so permissions can be granted per schema:
 *
 *   security   users, sessions, password reset and API tokens
 *   inventory  categories, assets, asset assignments, employees
 *   ref        general-purpose reference/dropdown data (ref.types)
 *   config     application settings
 *   audit      the append-only audit trail
 *
 * Laravel's own plumbing (migrations, cache, jobs) stays in dbo.
 */
return new class extends Migration
{
    private const SCHEMAS = ['security', 'inventory', 'ref', 'config', 'audit'];

    public function up(): void
    {
        foreach (self::SCHEMAS as $schema) {
            DB::unprepared("IF SCHEMA_ID(N'{$schema}') IS NULL EXEC(N'CREATE SCHEMA [{$schema}]');");
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::SCHEMAS) as $schema) {
            DB::unprepared("IF SCHEMA_ID(N'{$schema}') IS NOT NULL EXEC(N'DROP SCHEMA [{$schema}]');");
        }
    }
};
