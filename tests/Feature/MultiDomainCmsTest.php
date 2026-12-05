<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Domain;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\CmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MultiDomainCmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CmsDemoSeeder::class);
    }

    public function test_webmaster_is_redirected_to_select_domain_before_dashboard(): void
    {
        $webmaster = User::where('email', 'webmaster@cms.local')->firstOrFail();

        $this->actingAs($webmaster)
            ->get('/admin/dashboard')
            ->assertRedirect(route('admin.domains.select'));
    }

    public function test_webmaster_cannot_select_unassigned_domain_or_access_dev_routes(): void
    {
        $webmaster = User::where('email', 'webmaster@cms.local')->firstOrFail();
        $travelDomain = Domain::where('code', 'travel-story')->firstOrFail();

        $this->actingAs($webmaster)
            ->post(route('admin.domains.choose', $travelDomain))
            ->assertRedirect(route('admin.domains.select'));

        $this->actingAs($webmaster)
            ->get(route('admin.dev.domains.index'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_webmaster_can_create_autosave_duplicate_and_soft_delete_article(): void
    {
        $webmaster = User::where('email', 'webmaster@cms.local')->firstOrFail();
        $techDomain = Domain::where('code', 'tech-daily')->firstOrFail();
        $category = Category::forDomain($techDomain)->firstOrFail();

        $this->actingAs($webmaster)
            ->withSession(['current_domain_id' => $techDomain->id])
            ->post(route('admin.articles.store'), [
                'title' => 'บทความทดสอบระบบ CMS',
                'category_id' => $category->id,
                'content' => '<p>เนื้อหาทดสอบยาวพอสมควรเพื่อให้ผ่านเกณฑ์เช็กลิสต์ความพร้อมก่อนเผยแพร่</p>',
                'status' => 'draft',
            ])
            ->assertRedirect();

        $article = Article::where('title', 'บทความทดสอบระบบ CMS')->firstOrFail();
        $this->assertEquals($techDomain->id, $article->domain_id);
        $this->assertNotEmpty($article->slug);
        $this->assertNotEmpty($article->excerpt);

        // Autosave
        $this->actingAs($webmaster)
            ->withSession(['current_domain_id' => $techDomain->id])
            ->postJson(route('admin.articles.autosave', $article), [
                'title' => 'บทความทดสอบระบบ CMS (Auto-saved)',
                'content' => '<p>อัปเดตเนื้อหาอัตโนมัติ</p>',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        // Duplicate
        $this->actingAs($webmaster)
            ->withSession(['current_domain_id' => $techDomain->id])
            ->post(route('admin.articles.duplicate', $article))
            ->assertRedirect();

        $this->assertDatabaseHas('articles', [
            'domain_id' => $techDomain->id,
            'title' => 'บทความทดสอบระบบ CMS (Auto-saved) (สำเนา)',
        ]);

        // Soft Delete & Restore
        $this->actingAs($webmaster)
            ->withSession(['current_domain_id' => $techDomain->id])
            ->delete(route('admin.articles.destroy', $article))
            ->assertRedirect();

        $this->assertSoftDeleted('articles', ['id' => $article->id]);

        $this->actingAs($webmaster)
            ->withSession(['current_domain_id' => $techDomain->id])
            ->post(route('admin.articles.restore', $article->id))
            ->assertRedirect();

        $this->assertNotSoftDeleted('articles', ['id' => $article->id]);
    }

    public function test_public_content_api_resolves_domain_and_caches_response(): void
    {
        // Missing domain header -> 400
        $this->getJson('/api/v1/public/articles')
            ->assertStatus(400)
            ->assertJsonPath('success', false);

        // Invalid domain key -> 404
        $this->getJson('/api/v1/public/articles', ['X-Domain-Key' => 'invalid-key'])
            ->assertStatus(404);

        // Valid domain key -> 200 (MISS then HIT)
        $res1 = $this->getJson('/api/v1/public/articles', ['X-Domain-Key' => 'dom_tech_daily_demo_key_2026']);
        $res1->assertOk()
            ->assertHeader('X-Domain-Code', 'tech-daily')
            ->assertHeader('X-Cache-Status', 'MISS')
            ->assertJsonPath('success', true);

        $res2 = $this->getJson('/api/v1/public/articles', ['X-Domain-Key' => 'dom_tech_daily_demo_key_2026']);
        $res2->assertOk()
            ->assertHeader('X-Cache-Status', 'HIT');
    }

    public function test_admin_dev_can_transfer_article_cross_domain_and_webmaster_gets_403(): void
    {
        $dev = User::where('email', 'dev@cms.local')->firstOrFail();
        $webmaster = User::where('email', 'webmaster@cms.local')->firstOrFail();

        $techDomain = Domain::where('code', 'tech-daily')->firstOrFail();
        $healthDomain = Domain::where('code', 'health-hub')->firstOrFail();
        $healthCategory = Category::forDomain($healthDomain)->firstOrFail();
        $article = Article::forDomain($techDomain)->where('slug', 'multi-domain-cms-guide')->firstOrFail();

        // Webmaster cannot transfer -> 403
        Sanctum::actingAs($webmaster);
        $this->postJson("/api/v1/admin/dev/articles/{$article->id}/transfer", [
            'target_domain_id' => $healthDomain->id,
            'target_category_id' => $healthCategory->id,
        ])->assertStatus(403);

        // Admin Dev transfers article -> 200 + log + tags mapped
        Sanctum::actingAs($dev);
        $this->postJson("/api/v1/admin/dev/articles/{$article->id}/transfer", [
            'target_domain_id' => $healthDomain->id,
            'target_category_id' => $healthCategory->id,
            'tag_strategy' => 'match_or_create',
            'note' => 'ย้ายบทความทดสอบข้ามโดเมน',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.to_domain.code', 'health-hub');

        $article->refresh();
        $this->assertEquals($healthDomain->id, $article->domain_id);
        $this->assertEquals($healthCategory->id, $article->category_id);
        $this->assertDatabaseHas('article_transfer_logs', [
            'article_id' => $article->id,
            'from_domain_id' => $techDomain->id,
            'to_domain_id' => $healthDomain->id,
        ]);
        $this->assertTrue(Tag::forDomain($healthDomain)->where('slug', 'ai')->exists());
    }

    public function test_sanctum_auth_login_and_me_endpoints(): void
    {
        // Wrong credentials -> 401
        $this->postJson('/api/v1/auth/login', [
            'login' => 'dev@cms.local',
            'password' => 'wrong-password',
        ])->assertStatus(401);

        // Valid login -> 200 with token
        $login = $this->postJson('/api/v1/auth/login', [
            'login' => 'dev@cms.local',
            'password' => 'password123',
        ])->assertOk();

        $token = $login->json('data.access_token');
        $this->assertNotEmpty($token);

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.role', 'admin_dev');
    }
}
