<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adspaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->constrained('blogs')->cascadeOnDelete();
            $table->string('page_type');
            // homepage, article, category, search, static_page
            $table->string('placement_key');
            $table->string('label');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['blog_id', 'page_type', 'placement_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adspaces');
    }
};
