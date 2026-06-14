<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blogs', function (Blueprint $table) {
            $table->id();
            $table->string('blog_key')->unique();
            $table->string('name');
            $table->string('domain')->nullable();
            $table->string('language', 10)->default('en');
            $table->string('country_target', 10)->nullable();
            $table->string('timezone')->default('UTC');
            $table->string('theme_key')->default('default');
            $table->string('status')->default('active'); // active, inactive, maintenance
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blogs');
    }
};
