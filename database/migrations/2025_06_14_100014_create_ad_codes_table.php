<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_id')->constrained('blogs')->cascadeOnDelete();
            $table->foreignId('adspace_id')->constrained('adspaces')->cascadeOnDelete();
            $table->string('page_type');
            $table->foreignId('page_id')->nullable()->constrained('pages')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('provider');
            // adsense, adsterra, monetag, media_net, propellerads,
            // custom_html, direct_sponsor, affiliate_banner, internal_promo
            $table->string('device')->default('all');
            // all, desktop, mobile
            $table->longText('ad_code');
            $table->string('status')->default('active');
            // active, inactive
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['blog_id', 'adspace_id', 'status']);
            $table->index(['blog_id', 'page_type', 'page_id']);
            $table->index(['blog_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_codes');
    }
};
