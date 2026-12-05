<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('avatar_path')->nullable()->after('is_active');
        });

        Schema::table('articles', function (Blueprint $table): void {
            $table->string('meta_keywords', 500)->nullable()->after('meta_title');
        });

        Schema::table('article_images', function (Blueprint $table): void {
            $table->unsignedBigInteger('article_id')->nullable()->change();
            $table->foreignId('uploaded_by')->nullable()->after('domain_id')->constrained('users')->nullOnDelete();
        });

        Schema::table('comments', function (Blueprint $table): void {
            $table->unsignedBigInteger('article_id')->nullable()->change();
            $table->string('title')->nullable()->after('author_email');
            $table->unsignedTinyInteger('rating_score')->default(5)->after('title');
        });
    }

    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table): void {
            $table->dropColumn(['title', 'rating_score']);
        });

        Schema::table('article_images', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('uploaded_by');
        });

        Schema::table('articles', function (Blueprint $table): void {
            $table->dropColumn('meta_keywords');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('avatar_path');
        });
    }
};
