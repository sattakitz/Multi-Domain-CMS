<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
            $table->foreignId('domain_id')->constrained('domains')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('title');
            $table->string('slug');
            $table->text('excerpt')->nullable();
            $table->longText('content')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('status', 24)->default('draft');
            $table->string('cover_image')->nullable();
            $table->json('tag_snapshot')->nullable();
            $table->string('change_note')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['article_id', 'version_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_revisions');
    }
};
