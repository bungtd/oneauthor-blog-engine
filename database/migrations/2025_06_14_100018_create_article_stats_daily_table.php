<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_stats_daily', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->constrained('blogs')->cascadeOnDelete();
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('unique_views')->default(0);
            $table->unsignedInteger('reads')->default(0);
            $table->unsignedInteger('engaged_reads')->default(0);
            $table->decimal('avg_read_time', 8, 2)->nullable();
            $table->decimal('avg_scroll_depth', 5, 2)->nullable();
            $table->unsignedInteger('likes')->default(0);
            $table->unsignedInteger('comments')->default(0);
            $table->unsignedInteger('shares')->default(0);
            $table->timestamps();

            $table->unique(['blog_id', 'article_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_stats_daily');
    }
};
