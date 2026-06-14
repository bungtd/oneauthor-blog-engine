# Database Configuration — OneAuthor Blog Engine

## Dual-Database Strategy

| Environment | Database | Search | Vector Search |
|-------------|----------|--------|---------------|
| **Development** | SQLite | Collection (fallback) | Disabled |
| **Production** | PostgreSQL | Scout + database driver | pgvector (optional) |

---

## Development: SQLite

No setup required beyond creating the file:

```bash
touch database/database.sqlite
php artisan migrate
```

Configuration in `.env` (dev):

```env
DB_CONNECTION=sqlite
DB_DATABASE=/home/elnez/blog/database/database.sqlite

CACHE_STORE=file
QUEUE_CONNECTION=database
SESSION_DRIVER=file

SCOUT_DRIVER=collection
AI_SEMANTIC_SEARCH_ENABLED=false
```

### Why SQLite for Dev?

- Zero dependencies — no PostgreSQL or Redis needed
- Instant setup
- Portable — the entire database is one file
- Perfect for single-developer workflows
- Fast enough for development iteration

### Limitations in SQLite

- No vector/embedding columns (pgvector is PostgreSQL-only)
- No full-text search (use LIKE queries or collection Scout driver)
- Semantic search is disabled
- Queue is synchronous by default (database driver)

---

## Production: PostgreSQL + pgvector

### Image

The production Docker Compose uses `pgvector/pgvector:pg16` — official PostgreSQL 16 with the pgvector extension pre-installed.

### Configuration

In `.env.production`:

```env
DB_CONNECTION=pgsql
DB_HOST=oneauthor_postgres
DB_PORT=5432
DB_DATABASE=oneauthor_prod
DB_USERNAME=oneauthor_user
DB_PASSWORD=<strong-unique-password>

SCOUT_DRIVER=database
AI_SEMANTIC_SEARCH_ENABLED=true
AI_EMBEDDING_DIMENSIONS=1536
```

### Enabling pgvector

The extension is automatically created by the migration helper:

```php
use App\Support\DatabaseHelper;

DatabaseHelper::ensureVectorExtensionExists();
```

This runs `CREATE EXTENSION IF NOT EXISTS vector` — safe to call multiple times.

### Vector Columns

Use the guarded helper to create vector columns:

```php
use App\Support\DatabaseHelper;

// Only creates the column on PostgreSQL with pgvector
// On SQLite, this is a no-op
DatabaseHelper::createVectorColumn($table, 'embedding', 1536);
```

Migrations using this helper work identically in both environments:
- **PostgreSQL:** column is added as `vector(1536)`
- **SQLite:** nothing happens (no error)

### Semantic Search

Semantic search uses pgvector's distance operators:
- `<->` — Euclidean distance
- `<=>` — Cosine distance (recommended for embeddings)
- `<#>` — Inner product

Example query:

```sql
SELECT *, 1 - (embedding <=> '[0.1, 0.2, ...]'::vector) AS similarity
FROM articles
WHERE embedding IS NOT NULL
ORDER BY embedding <=> '[0.1, 0.2, ...]'::vector
LIMIT 10;
```

### Embedding Generation

Embeddings are generated via Laravel AI SDK when `AI_SEMANTIC_SEARCH_ENABLED=true`.

- Articles can be published without embeddings
- If embedding generation fails, the article is still published
- Embeddings are generated asynchronously via queue jobs

---

## Migration Patterns

### Guarded Vector Migration

```php
use App\Support\DatabaseHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body');
            $table->timestamps();
        });

        // Vector column — only on PostgreSQL with pgvector
        DatabaseHelper::createVectorColumn(
            Schema::getConnection()->getSchemaBuilder()->getConnection()
                ->table('articles'), // a bit hacky but works
            'embedding',
            1536
        );
    }
};
```

Better approach — use raw SQL in a separate step:

```php
public function up(): void
{
    Schema::create('articles', function (Blueprint $table) {
        $table->id();
        $table->string('title');
        $table->text('body');
        $table->timestamps();
    });

    // Only on PostgreSQL with pgvector enabled
    if (DatabaseHelper::supportsVectorSearch()) {
        DatabaseHelper::ensureVectorExtensionExists();
        DB::statement('ALTER TABLE articles ADD COLUMN embedding vector(1536)');
    }
}
```

---

## Backups

### PostgreSQL

```bash
docker compose -p oneauthor_blog_engine -f docker-compose.production.yml \
  exec oneauthor_postgres pg_dump -U oneauthor_user oneauthor_prod \
  > backup_$(date +%Y%m%d_%H%M%S).sql
```

### SQLite (dev)

```bash
cp database/database.sqlite database/database.sqlite.backup
```

---

## Environment Variable Reference

| Variable | Dev Default | Production Default | Description |
|----------|------------|-------------------|-------------|
| `DB_CONNECTION` | `sqlite` | `pgsql` | Database driver |
| `DB_DATABASE` | `.../database.sqlite` | `oneauthor_prod` | Database name |
| `DB_HOST` | — | `oneauthor_postgres` | PostgreSQL host |
| `DB_PORT` | — | `5432` | PostgreSQL port |
| `DB_USERNAME` | — | `oneauthor_user` | PostgreSQL user |
| `DB_PASSWORD` | — | `<set-me>` | PostgreSQL password |
| `AI_SEMANTIC_SEARCH_ENABLED` | `false` | `true` | Enable pgvector |
| `AI_EMBEDDING_DIMENSIONS` | `1536` | `1536` | Vector dimensions |
| `SCOUT_DRIVER` | `collection` | `database` | Laravel Scout driver |
