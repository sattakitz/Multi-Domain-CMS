<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('username')->nullable()->unique()->after('name');
            $table->string('role', 32)->default('admin_webmaster')->index()->after('password');
            $table->boolean('is_active')->default(true)->after('role');
            $table->unsignedBigInteger('legacy_user_id')->nullable()->unique()->after('is_active');
            $table->timestamp('last_login_at')->nullable()->after('legacy_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'username',
                'role',
                'is_active',
                'legacy_user_id',
                'last_login_at',
            ]);
        });
    }
};
