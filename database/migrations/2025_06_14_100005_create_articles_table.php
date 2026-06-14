<?php

use App\Support\DatabaseHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->constrained('blogs')->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users');
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->text('excerpt')->nullable();
            $table->longText('content_html');
            $table->foreignId('featured_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('image_caption')->nullable();
            $table->string('image_source_url')->nullable();
            $table->string('status')->default('draft');
            // draft, scheduled, published, private, archived
            $table->timestamp('published_at')->nullable();
            $table->timestamp('updated_content_at')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('canonical_url')->nullable();
            $table->string('robots_meta')->nullable();
            $table->string('schema_type')->default('BlogPosting');
            $table->boolean('toc_enabled')->default(false);
            $table->longText('faq_json')->nullable();
            $table->longText('sources_json')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_editor_pick')->default(false);
            $table->boolean('is_essential')->default(false);
            $table->boolean('exclude_from_popular')->default(false);
            $table->boolean('exclude_from_trending')->default(false);
            $table->decimal('popular_score', 10, 4)->default(0);
            $table->decimal('trending_score', 10, 4)->default(0);
            $table->timestamps();

            $table->unique(['blog_id', 'slug']);
            $table->index(['blog_id', 'category_id']);
            $table->index(['blog_id', 'status', 'published_at']);
            $table->index(['blog_id', 'is_featured']);
            $table->index(['blog_id', 'popular_score']);
            $table->index(['blog_id', 'trending_score']);
        });

        // Guarded vector column — only on PostgreSQL with pgvector
        if (DatabaseHelper::supportsVectorSearch()) {
            DatabaseHelper::ensureVectorExtensionExists();
            try {
                DB::statement('ALTER TABLE articles ADD COLUMN embedding vector(1536)');
                DB::statement('CREATE INDEX IF NOT EXISTS articles_embedding_idx ON articles USING ivfflat (embedding vector_cosine_ops)');
            } catch (\Throwable) {
                // pgvector not available — safe to skip
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
