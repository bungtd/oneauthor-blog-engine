<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->constrained('blogs')->cascadeOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->longText('content_html')->nullable();
            $table->string('status')->default('draft');
            // draft, published, hidden
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('robots_meta')->nullable();
            $table->timestamps();

            $table->unique(['blog_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
