<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Handles database-specific operations, especially around
 * pgvector extension availability and guarded migration helpers.
 *
 * Development (SQLite):  vector operations are no-ops
 * Production (pgsql):   pgvector extension + vector columns
 */
class DatabaseHelper
{
    /**
     * Check if the current connection supports vector operations.
     */
    public static function supportsVectorSearch(): bool
    {
        if (! config('database.connections.pgsql.vector.enabled', false)) {
            return false;
        }

        if (config('database.default') !== 'pgsql') {
            return false;
        }

        try {
            $result = DB::select("SELECT 1 FROM pg_extension WHERE extname = 'vector'");

            return count($result) > 0;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Ensure the pgvector extension is available in PostgreSQL.
     * Safe to call on SQLite — returns false silently.
     */
    public static function ensureVectorExtensionExists(): bool
    {
        if (! static::isPostgres()) {
            return false;
        }

        try {
            DB::statement('CREATE EXTENSION IF NOT EXISTS vector');

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Create a vector column only if the connection supports it.
     *
     * $table->vector('embedding', 1536)  →  works on pgsql with pgvector
     * On SQLite this is a no-op.
     */
    public static function createVectorColumn($table, string $column, int $dimensions = 1536): void
    {
        if (! static::supportsVectorSearch()) {
            return;
        }

        // Ensure extension before adding column
        static::ensureVectorExtensionExists();

        try {
            DB::statement(
                "ALTER TABLE {$table->getTable()} ADD COLUMN IF NOT EXISTS {$column} vector({$dimensions})"
            );
        } catch (\Throwable) {
            // Column may already exist or vector not available — safe to skip
        }
    }

    /**
     * Check if the current default connection is PostgreSQL.
     */
    public static function isPostgres(): bool
    {
        return config('database.default') === 'pgsql';
    }

    /**
     * Check if the current default connection is SQLite.
     */
    public static function isSqlite(): bool
    {
        return config('database.default') === 'sqlite';
    }

    /**
     * Get the embedding dimensions from config.
     */
    public static function embeddingDimensions(): int
    {
        return (int) config('database.connections.pgsql.vector.dimensions', 1536);
    }

    /**
     * Whether semantic/vector search is enabled at the app level.
     */
    public static function semanticSearchEnabled(): bool
    {
        return (bool) config('database.connections.pgsql.vector.enabled', false);
    }

    /**
     * Get the database driver name for the default connection.
     */
    public static function driverName(): string
    {
        return config('database.default', 'sqlite');
    }
}
