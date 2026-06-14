<?php

use App\Support\DatabaseHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Only installs pgvector extension on PostgreSQL.
     * Safe no-op on SQLite and other database drivers.
     */
    public function up(): void
    {
        if (! DatabaseHelper::isPostgres()) {
            // SQLite / other drivers: completely safe no-op
            return;
        }

        // Ensure pgvector extension is available on PostgreSQL
        try {
            DB::statement('CREATE EXTENSION IF NOT EXISTS vector');
        } catch (\Throwable $e) {
            // Extension may not be available — gracefully skip
            report($e);
        }
    }

    /**
     * Reverse the migrations.
     *
     * Does NOT drop the vector extension — it may be used by other applications
     * or subsequent migrations. Extensions are shared at the database level.
     */
    public function down(): void
    {
        // Intentionally left as no-op.
        // Dropping extensions can break other applications sharing the database.
        // If you must remove it: DB::statement('DROP EXTENSION IF EXISTS vector');
    }
};
