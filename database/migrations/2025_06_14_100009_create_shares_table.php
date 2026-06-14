<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->constrained('blogs')->cascadeOnDelete();
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
            $table->string('provider', 50); // facebook, twitter, whatsapp, linkedin, copy_link, native
            $table->unsignedInteger('count')->default(0);
            $table->timestamps();

            $table->unique(['blog_id', 'article_id', 'provider']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shares');
    }
};
