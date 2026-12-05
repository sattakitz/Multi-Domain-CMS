<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_transfer_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
            $table->foreignId('transferred_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('from_domain_id')->constrained('domains')->cascadeOnDelete();
            $table->foreignId('to_domain_id')->constrained('domains')->cascadeOnDelete();
            $table->unsignedBigInteger('from_category_id')->nullable();
            $table->unsignedBigInteger('to_category_id')->nullable();
            $table->string('old_slug');
            $table->string('new_slug');
            $table->json('tag_mapping_summary')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('transferred_at')->useCurrent();

            $table->index(['from_domain_id', 'to_domain_id']);
            $table->index('transferred_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_transfer_logs');
    }
};
