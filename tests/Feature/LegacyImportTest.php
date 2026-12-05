<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticleImage;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Domain;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LegacyImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_imports_exact_sql_new_bk_schema_without_losing_data_or_bcrypt_hash(): void
    {
        // ตั้งค่า connection ชั่วคราวแบบ SQLite in-memory ที่มีโครงสร้างเหมือน sql_new_bk ทุกคอลัมน์
        Config::set('database.connections.legacy_test', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        $schema = Schema::connection('legacy_test');

        $schema->create('role_user', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('keyword');
        });

        $schema->create('user', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('role_id');
            $table->string('firstname');
            $table->string('lastname');
            $table->string('username');
            $table->string('password');
            $table->string('image_path')->nullable();
        });

        $schema->create('category', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
        });

        $schema->create('tag', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('tag_url')->nullable();
            $table->integer('user_id');
            $table->dateTime('create_at');
        });

        $schema->create('articles', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('category_id');
            $table->integer('user_id');
            $table->string('topic_name');
            $table->longText('descripion');
            $table->string('image_banner')->nullable();
            $table->unsignedInteger('view')->default(0);
            $table->string('keyword_seo')->nullable();
            $table->string('descripion_seo')->nullable();
            $table->string('url_articles_seo')->nullable();
            $table->dateTime('create_at');
            $table->dateTime('update_at');
            $table->integer('update_by')->nullable();
        });

        $schema->create('tag_log', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('tag_id');
            $table->integer('articles_id');
            $table->integer('create_by');
        });

        $schema->create('image_articles', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->dateTime('create_at');
            $table->integer('user_id');
        });

        $schema->create('comment', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('user_id')->nullable();
            $table->string('avthur_name');
            $table->integer('rating_score')->default(5);
            $table->string('title');
            $table->text('comment');
            $table->dateTime('create_at');
        });

        $legacyDb = DB::connection('legacy_test');
        $realBcrypt = '$2y$10$KopCrcymPxEG2H0FkO/3guEK7XD4SalMOEq/l94dLHa0yUv0Rmg12';

        $legacyDb->table('role_user')->insert([
            ['id' => 1, 'name' => 'Admin', 'keyword' => 'A'],
            ['id' => 2, 'name' => 'Webmaster', 'keyword' => 'B'],
        ]);

        $legacyDb->table('user')->insert([
            [
                'id' => 1,
                'role_id' => 1,
                'firstname' => 'Admin',
                'lastname' => 'System',
                'username' => 'admin',
                'password' => $realBcrypt,
                'image_path' => '1125451648.jpg',
            ],
            [
                'id' => 2,
                'role_id' => 2,
                'firstname' => 'Nida',
                'lastname' => 'Writer',
                'username' => 'nida_wm',
                'password' => $realBcrypt,
                'image_path' => null,
            ],
        ]);

        $legacyDb->table('category')->insert([
            ['id' => 1, 'name' => 'ข่าวสารและบทความ'],
        ]);

        $legacyDb->table('tag')->insert([
            ['id' => 1, 'name' => 'Laravel', 'tag_url' => 'laravel-php', 'user_id' => 1, 'create_at' => now()],
        ]);

        $legacyDb->table('articles')->insert([
            [
                'id' => 1,
                'category_id' => 1,
                'user_id' => 1,
                'topic_name' => 'บทความเดิมจาก sql_new_bk',
                'descripion' => '<p>เนื้อหาพร้อมรูปภาพ <img src="/uploads/gallery-01.jpg"></p>',
                'image_banner' => 'banner-01.jpg',
                'view' => 125,
                'keyword_seo' => 'laravel,cms,multi-domain',
                'descripion_seo' => 'คำอธิบาย SEO จากฐานข้อมูลเดิม',
                'url_articles_seo' => 'legacy-article-seo-url',
                'create_at' => now()->subDays(5),
                'update_at' => now()->subDays(2),
                'update_by' => 2,
            ],
        ]);

        $legacyDb->table('tag_log')->insert([
            ['id' => 1, 'tag_id' => 1, 'articles_id' => 1, 'create_by' => 1],
        ]);

        $legacyDb->table('image_articles')->insert([
            ['id' => 1, 'name' => 'gallery-01.jpg', 'create_at' => now(), 'user_id' => 1],
            ['id' => 2, 'name' => 'standalone-media.png', 'create_at' => now(), 'user_id' => 1],
        ]);

        $legacyDb->table('comment')->insert([
            [
                'id' => 1,
                'user_id' => 2,
                'avthur_name' => 'คุณสมหญิง',
                'rating_score' => 5,
                'title' => 'บทความดีมาก',
                'comment' => 'อ่านเข้าใจง่ายและมีประโยชน์มากค่ะ',
                'create_at' => now(),
            ],
        ]);

        $this->artisan('cms:import-legacy', [
            '--connection' => 'legacy_test',
            '--domain-code' => 'legacy-main',
            '--domain-name' => 'Legacy Main Site',
            '--domain-host' => 'legacy.example.com',
        ])->assertExitCode(0);

        $domain = Domain::where('code', 'legacy-main')->firstOrFail();

        // 1. ตรวจ Users + bcrypt hash เดิมไม่ถูก hash ซ้ำ + role mapping (A->admin_dev, B->admin_webmaster)
        $admin = User::where('username', 'admin')->firstOrFail();
        $this->assertEquals('Admin System', $admin->name);
        $this->assertEquals(User::ROLE_ADMIN_DEV, $admin->role);
        $this->assertEquals($realBcrypt, $admin->password);
        $this->assertEquals('avatars/1125451648.jpg', $admin->avatar_path);

        $wm = User::where('username', 'nida_wm')->firstOrFail();
        $this->assertEquals(User::ROLE_ADMIN_WEBMASTER, $wm->role);
        $this->assertTrue($wm->canAccessDomain($domain));

        // 2. ตรวจ Category, Tag, Article & tag_log
        $category = Category::forDomain($domain)->where('legacy_id', 1)->firstOrFail();
        $this->assertEquals('ข่าวสารและบทความ', $category->name);

        $tag = Tag::forDomain($domain)->where('legacy_id', 1)->firstOrFail();
        $this->assertEquals('laravel-php', $tag->slug);

        $article = Article::forDomain($domain)->where('legacy_id', 1)->firstOrFail();
        $this->assertEquals('บทความเดิมจาก sql_new_bk', $article->title);
        $this->assertEquals('legacy-article-seo-url', $article->slug);
        $this->assertEquals('laravel,cms,multi-domain', $article->meta_keywords);
        $this->assertEquals('คำอธิบาย SEO จากฐานข้อมูลเดิม', $article->meta_description);
        $this->assertEquals(125, $article->view_count);
        $this->assertEquals($wm->id, $article->updated_by);
        $this->assertTrue($article->tags->contains($tag));

        // 3. ตรวจ image_articles (จับคู่รูปในเนื้อหาให้อัตโนมัติ + เก็บรูปอิสระได้โดยไม่ error)
        $img1 = ArticleImage::where('domain_id', $domain->id)->where('legacy_id', 1)->firstOrFail();
        $this->assertEquals($article->id, $img1->article_id);

        $img2 = ArticleImage::where('domain_id', $domain->id)->where('legacy_id', 2)->firstOrFail();
        $this->assertNull($img2->article_id);

        // 4. ตรวจ comment (avthur_name, rating_score, title)
        $comment = Comment::where('domain_id', $domain->id)->where('legacy_id', 1)->firstOrFail();
        $this->assertEquals('คุณสมหญิง', $comment->author_name);
        $this->assertEquals(5, $comment->rating_score);
        $this->assertEquals('บทความดีมาก', $comment->title);
    }
}
