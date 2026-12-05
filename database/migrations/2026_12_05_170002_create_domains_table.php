<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domains', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('code', 64)->unique();
            $table->string('host')->unique();
            $table->string('api_key', 80)->unique();
            $table->string('badge_color', 20)->default('#2563EB');
            $table->string('badge_label', 32)->default('SITE');
            $table->text('description')->nullable();
            $table->string('logo_path')->nullable();
            $table->json('allowed_origins')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('domains');
    }
};
