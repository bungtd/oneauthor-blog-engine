<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_view_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->constrained('blogs')->cascadeOnDelete();
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
            $table->string('visitor_hash', 64);
            $table->string('session_hash', 64)->nullable();
            $table->string('event_type', 20)->default('view');
            // view, read, engaged_read
            $table->unsignedInteger('read_time')->nullable();
            $table->decimal('scroll_depth', 5, 2)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['article_id', 'date' => 'created_at']);
            $table->index(['blog_id', 'date' => 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_view_events');
    }
};
