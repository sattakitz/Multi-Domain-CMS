<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\ArticleImage;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Domain;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImportLegacySqlCommand extends Command
{
    protected $signature = 'cms:import-legacy
        {--connection=legacy : ชื่อ database connection ที่ import ไฟล์ backend_articles.sql (sql_new_bk) ไว้แล้ว}
        {--domain-code=legacy-main : รหัสโดเมนปลายทางสำหรับข้อมูลเดิม}
        {--domain-name=Main Legacy Site : ชื่อโดเมนปลายทาง (สร้างให้อัตโนมัติหากยังไม่มี)}
        {--domain-host=legacy.example.com : Host ของโดเมนปลายทาง}
        {--images-dir= : โฟลเดอร์รูปภาพเดิมบนเครื่อง เช่น C:\xampp\htdocs\old-cms\uploads}
        {--dry-run : ทดสอบอ่านและนับข้อมูลโดยไม่บันทึกลงฐานข้อมูลจริง}';

    protected $description = 'นำเข้าข้อมูลจากฐานข้อมูล SQL เดิม (sql_new_bk / backend_articles.sql) เข้าสู่ Multi-Domain CMS';

    public function handle(): int
    {
        $connectionName = (string) $this->option('connection');
        $dryRun = (bool) $this->option('dry-run');
        $imagesDir = $this->option('images-dir');
        $cfg = config('legacy_migration.tables');

        try {
            $legacyDb = DB::connection($connectionName);
            $legacyDb->getPdo();
        } catch (\Throwable $e) {
            $this->error("ไม่สามารถเชื่อมต่อฐานข้อมูลเดิม [{$connectionName}] ได้: {$e->getMessage()}");
            $this->line('คำแนะนำ: สร้างฐานข้อมูลชั่วคราว (เช่น sql_new_bk), import ไฟล์ SQL แล้วตั้งค่า LEGACY_DB_* ใน .env');

            return self::FAILURE;
        }

        $this->info("เชื่อมต่อฐานข้อมูลเดิม [{$connectionName}] สำเร็จ" . ($dryRun ? ' (โหมด Dry-Run)' : ''));

        $domain = Domain::query()->firstOrCreate(
            ['code' => (string) $this->option('domain-code')],
            [
                'name' => (string) $this->option('domain-name'),
                'host' => (string) $this->option('domain-host'),
                'badge_color' => '#4F46E5',
                'badge_label' => 'LEGACY',
                'description' => 'โดเมนหลักที่นำเข้าข้อมูลจาก backend_articles.sql (sql_new_bk)',
                'is_active' => true,
            ]
        );

        $this->info("โดเมนปลายทาง: {$domain->name} (ID: {$domain->id}, Code: {$domain->code})");

        if ($dryRun) {
            foreach (['role_user', 'user', 'category', 'tag', 'articles', 'tag_log', 'image_articles', 'comment'] as $key) {
                $table = $cfg[$key]['table'];
                $count = Schema::connection($connectionName)->hasTable($table)
                    ? $legacyDb->table($table)->count()
                    : 'ไม่พบตาราง';
                $this->line(" - {$table}: {$count}");
            }

            return self::SUCCESS;
        }

        $roleMap = $this->loadLegacyRoles($legacyDb, $connectionName, $cfg['role_user']);
        $userMap = $this->importUsers($legacyDb, $connectionName, $cfg['user'], $roleMap, $domain, $imagesDir);
        $categoryMap = $this->importCategories($legacyDb, $connectionName, $cfg['category'], $domain);
        $tagMap = $this->importTags($legacyDb, $connectionName, $cfg['tag'], $domain);
        $articleMap = $this->importArticles($legacyDb, $connectionName, $cfg['articles'], $domain, $categoryMap, $userMap, $imagesDir);
        $this->importTagLogs($legacyDb, $connectionName, $cfg['tag_log'], $articleMap, $tagMap);
        $this->importImageArticles($legacyDb, $connectionName, $cfg['image_articles'], $domain, $userMap, $imagesDir);
        $this->importComments($legacyDb, $connectionName, $cfg['comment'], $domain, $userMap);

        $this->newLine();
        $this->info('นำเข้าข้อมูลจาก sql_new_bk เสร็จสมบูรณ์!');

        return self::SUCCESS;
    }

    /**
     * @return array<int|string, string>
     */
    private function loadLegacyRoles($legacyDb, string $connection, array $map): array
    {
        $roles = [];
        if (! Schema::connection($connection)->hasTable($map['table'])) {
            return $roles;
        }

        $roleTranslate = config('legacy_migration.role_map', []);

        foreach ($legacyDb->table($map['table'])->get() as $row) {
            $keyword = strtolower(trim((string) ($row->{$map['keyword']} ?? '')));
            $name = strtolower(trim((string) ($row->{$map['name']} ?? '')));

            $roles[$row->{$map['id']}] = $roleTranslate[$keyword]
                ?? $roleTranslate[$name]
                ?? User::ROLE_ADMIN_WEBMASTER;
        }

        $this->info('อ่านตาราง role_user แล้ว ' . count($roles) . ' รายการ');

        return $roles;
    }

    /**
     * @return array<int|string, int>
     */
    private function importUsers($legacyDb, string $connection, array $map, array $roleMap, Domain $domain, ?string $imagesDir): array
    {
        $userMap = [];
        if (! Schema::connection($connection)->hasTable($map['table'])) {
            return $userMap;
        }

        foreach ($legacyDb->table($map['table'])->get() as $row) {
            $legacyId = $row->{$map['id']};
            $username = trim((string) ($row->{$map['username']} ?? "legacy_user_{$legacyId}"));
            $fullName = trim(
                ((string) ($row->{$map['firstname']} ?? '')) . ' ' . ((string) ($row->{$map['lastname']} ?? ''))
            ) ?: $username;

            $email = Str::contains($username, '@') ? $username : "{$username}@legacy.local";
            $normalizedHash = $this->normalizeBcryptHash((string) ($row->{$map['password']} ?? ''));
            $role = $roleMap[$row->{$map['role_id']} ?? null] ?? User::ROLE_ADMIN_WEBMASTER;

            $avatarPath = $this->migrateImageFile(
                $row->{$map['image_path']} ?? null,
                $imagesDir,
                'avatars'
            );

            $existing = User::query()
                ->where('legacy_user_id', $legacyId)
                ->orWhere('username', $username)
                ->orWhere('email', $email)
                ->first();

            if ($existing) {
                $userMap[$legacyId] = $existing->id;
                if ($role === User::ROLE_ADMIN_WEBMASTER) {
                    $existing->domains()->syncWithoutDetaching([$domain->id => ['can_publish' => true]]);
                }
                continue;
            }

            // Insert ตรงผ่าน DB เพื่อรักษา bcrypt hash ($2y$) เดิมไม่ให้ถูก hash ซ้ำ
            $newId = DB::table('users')->insertGetId([
                'name' => $fullName,
                'username' => $username,
                'email' => $email,
                'password' => $normalizedHash,
                'role' => $role,
                'is_active' => true,
                'avatar_path' => $avatarPath,
                'legacy_user_id' => $legacyId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $userMap[$legacyId] = $newId;

            if ($role === User::ROLE_ADMIN_WEBMASTER) {
                DB::table('domain_user')->updateOrInsert(
                    ['domain_id' => $domain->id, 'user_id' => $newId],
                    ['can_publish' => true, 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }

        $this->info('นำเข้าผู้ใช้งาน (user) แล้ว ' . count($userMap) . ' รายการ');

        return $userMap;
    }

    private function normalizeBcryptHash(string $hash): string
    {
        if (Str::startsWith($hash, ['$2y$', '$2a$', '$2b$'])) {
            return preg_replace('/^\$2[ab]\$/', '$2y$', $hash) ?: $hash;
        }

        return bcrypt($hash !== '' ? $hash : Str::random(16));
    }

    /**
     * @return array<int|string, int>
     */
    private function importCategories($legacyDb, string $connection, array $map, Domain $domain): array
    {
        $categoryMap = [];
        if (! Schema::connection($connection)->hasTable($map['table'])) {
            return $categoryMap;
        }

        foreach ($legacyDb->table($map['table'])->get() as $row) {
            $legacyId = $row->{$map['id']};
            $name = trim((string) ($row->{$map['name']} ?? "หมวดหมู่ #{$legacyId}"));
            $slug = $this->uniqueCategorySlug($domain->id, $this->makeSlug($name, "category-{$legacyId}"));

            $category = Category::query()->updateOrCreate(
                ['domain_id' => $domain->id, 'legacy_id' => $legacyId],
                [
                    'name' => $name,
                    'slug' => $slug,
                    'is_active' => true,
                ]
            );

            $categoryMap[$legacyId] = $category->id;
        }

        $this->info('นำเข้าหมวดหมู่ (category) แล้ว ' . count($categoryMap) . ' รายการ');

        return $categoryMap;
    }

    /**
     * @return array<int|string, int>
     */
    private function importTags($legacyDb, string $connection, array $map, Domain $domain): array
    {
        $tagMap = [];
        if (! Schema::connection($connection)->hasTable($map['table'])) {
            return $tagMap;
        }

        foreach ($legacyDb->table($map['table'])->get() as $row) {
            $legacyId = $row->{$map['id']};
            $name = trim((string) ($row->{$map['name']} ?? "tag-{$legacyId}"));
            $rawUrl = trim((string) ($row->{$map['tag_url']} ?? ''));
            $slug = $this->uniqueTagSlug($domain->id, $this->makeSlug($rawUrl !== '' ? $rawUrl : $name, "tag-{$legacyId}"));

            $tag = Tag::query()->updateOrCreate(
                ['domain_id' => $domain->id, 'legacy_id' => $legacyId],
                [
                    'name' => $name,
                    'slug' => $slug,
                ]
            );

            $tagMap[$legacyId] = $tag->id;
        }

        $this->info('นำเข้าแท็ก (tag) แล้ว ' . count($tagMap) . ' รายการ');

        return $tagMap;
    }

    /**
     * @return array<int|string, int>
     */
    private function importArticles(
        $legacyDb,
        string $connection,
        array $map,
        Domain $domain,
        array $categoryMap,
        array $userMap,
        ?string $imagesDir
    ): array {
        $articleMap = [];
        if (! Schema::connection($connection)->hasTable($map['table'])) {
            return $articleMap;
        }

        foreach ($legacyDb->table($map['table'])->cursor() as $row) {
            $legacyId = $row->{$map['id']};
            $title = trim((string) ($row->{$map['topic_name']} ?? "บทความ #{$legacyId}"));
            $content = (string) ($row->{$map['descripion']} ?? '');
            $seoUrl = trim((string) ($row->{$map['url_articles_seo']} ?? ''));
            $slug = $this->uniqueArticleSlug($domain->id, $this->makeSlug($seoUrl !== '' ? $seoUrl : $title, "article-{$legacyId}"));

            $seoDesc = trim((string) ($row->{$map['descripion_seo']} ?? ''));
            $plainText = trim(preg_replace('/\s+/u', ' ', strip_tags($content)) ?? '');
            $excerpt = $seoDesc !== '' ? $seoDesc : Str::limit($plainText, 220);

            $coverImage = $this->migrateImageFile(
                $row->{$map['image_banner']} ?? null,
                $imagesDir,
                "domains/{$domain->code}/covers"
            );

            $createdAt = $row->{$map['create_at']} ?? now();
            $updatedAt = $row->{$map['update_at']} ?? $createdAt;

            $article = Article::query()->updateOrCreate(
                ['domain_id' => $domain->id, 'legacy_id' => $legacyId],
                [
                    'category_id' => $categoryMap[$row->{$map['category_id']} ?? null] ?? null,
                    'author_id' => $userMap[$row->{$map['user_id']} ?? null] ?? null,
                    'updated_by' => $userMap[$row->{$map['update_by']} ?? null] ?? ($userMap[$row->{$map['user_id']} ?? null] ?? null),
                    'title' => $title,
                    'slug' => $slug,
                    'excerpt' => $excerpt,
                    'content' => $content,
                    'cover_image' => $coverImage,
                    'cover_image_alt' => $title,
                    'status' => Article::STATUS_PUBLISHED,
                    'published_at' => $createdAt,
                    'meta_title' => $title,
                    'meta_keywords' => $row->{$map['keyword_seo']} ?? null,
                    'meta_description' => $seoDesc !== '' ? $seoDesc : null,
                    'view_count' => (int) ($row->{$map['view']} ?? 0),
                    'created_at' => $createdAt,
                    'updated_at' => $updatedAt,
                ]
            );

            $articleMap[$legacyId] = $article->id;
        }

        $this->info('นำเข้าบทความ (articles) แล้ว ' . count($articleMap) . ' รายการ');

        return $articleMap;
    }

    private function importTagLogs($legacyDb, string $connection, array $map, array $articleMap, array $tagMap): void
    {
        if (! Schema::connection($connection)->hasTable($map['table'])) {
            return;
        }

        $count = 0;
        foreach ($legacyDb->table($map['table'])->cursor() as $row) {
            $newArticleId = $articleMap[$row->{$map['articles_id']} ?? null] ?? null;
            $newTagId = $tagMap[$row->{$map['tag_id']} ?? null] ?? null;

            if ($newArticleId && $newTagId) {
                DB::table('article_tag')->updateOrInsert(
                    ['article_id' => $newArticleId, 'tag_id' => $newTagId],
                    ['created_at' => now(), 'updated_at' => now()]
                );
                $count++;
            }
        }

        $this->info("เชื่อมแท็กกับบทความ (tag_log -> article_tag) แล้ว {$count} รายการ");
    }

    private function importImageArticles(
        $legacyDb,
        string $connection,
        array $map,
        Domain $domain,
        array $userMap,
        ?string $imagesDir
    ): void {
        if (! Schema::connection($connection)->hasTable($map['table'])) {
            return;
        }

        $count = 0;
        foreach ($legacyDb->table($map['table'])->cursor() as $row) {
            $fileName = trim((string) ($row->{$map['name']} ?? ''));
            if ($fileName === '') {
                continue;
            }

            $storedPath = $this->migrateImageFile(
                $fileName,
                $imagesDir,
                "domains/{$domain->code}/gallery"
            );

            // พยายามจับคู่บทความที่อ้างอิงชื่อไฟล์รูปนี้ในเนื้อหาอัตโนมัติ (ถ้าไม่มีให้เก็บเป็นคลังรูปของโดเมน)
            $matchedArticleId = Article::forDomain($domain)
                ->where('content', 'like', '%' . basename($fileName) . '%')
                ->value('id');

            ArticleImage::query()->updateOrCreate(
                ['domain_id' => $domain->id, 'legacy_id' => $row->{$map['id']}],
                [
                    'article_id' => $matchedArticleId,
                    'uploaded_by' => $userMap[$row->{$map['user_id']} ?? null] ?? null,
                    'file_path' => $storedPath,
                    'original_name' => basename($fileName),
                    'is_cover' => false,
                    'sort_order' => 0,
                ]
            );
            $count++;
        }

        $this->info("นำเข้าคลังรูปภาพบทความ (image_articles) แล้ว {$count} รายการ");
    }

    private function importComments(
        $legacyDb,
        string $connection,
        array $map,
        Domain $domain,
        array $userMap
    ): void {
        if (! Schema::connection($connection)->hasTable($map['table'])) {
            return;
        }

        $count = 0;
        foreach ($legacyDb->table($map['table'])->cursor() as $row) {
            Comment::query()->updateOrCreate(
                ['domain_id' => $domain->id, 'legacy_id' => $row->{$map['id']}],
                [
                    'article_id' => null,
                    'user_id' => $userMap[$row->{$map['user_id']} ?? null] ?? null,
                    'author_name' => trim((string) ($row->{$map['avthur_name']} ?? 'ผู้เยี่ยมชม')),
                    'title' => trim((string) ($row->{$map['title']} ?? '')),
                    'rating_score' => (int) ($row->{$map['rating_score']} ?? 5),
                    'body' => (string) ($row->{$map['comment']} ?? ''),
                    'status' => 'approved',
                    'created_at' => $row->{$map['create_at']} ?? now(),
                ]
            );
            $count++;
        }

        $this->info("นำเข้าความคิดเห็น/รีวิว (comment) แล้ว {$count} รายการ");
    }

    private function migrateImageFile(?string $legacyPath, ?string $imagesDir, string $targetFolder): ?string
    {
        if (empty($legacyPath)) {
            return null;
        }

        if (Str::startsWith($legacyPath, ['http://', 'https://'])) {
            return $legacyPath;
        }

        $cleanRelative = ltrim(str_replace('\\', '/', $legacyPath), '/');
        $targetPath = "{$targetFolder}/" . basename($cleanRelative);

        if ($imagesDir) {
            $sourceFile = rtrim($imagesDir, '\\/') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanRelative);
            if (! File::exists($sourceFile)) {
                $sourceFile = rtrim($imagesDir, '\\/') . DIRECTORY_SEPARATOR . basename($cleanRelative);
            }

            if (File::exists($sourceFile)) {
                Storage::disk('public')->put($targetPath, File::get($sourceFile));

                return $targetPath;
            }
        }

        return $targetPath;
    }

    private function makeSlug(string $source, string $fallback): string
    {
        $slug = Str::slug($source);
        if ($slug !== '') {
            return $slug;
        }

        $cleanThai = preg_replace('/[^\p{L}\p{N}\s-]+/u', '', trim($source)) ?? '';
        $cleanThai = preg_replace('/[\s-]+/u', '-', trim($cleanThai)) ?? '';

        return mb_strtolower(mb_substr($cleanThai, 0, 80)) ?: $fallback;
    }

    private function uniqueCategorySlug(int $domainId, string $base): string
    {
        $slug = $base;
        $i = 2;
        while (Category::withTrashed()->where('domain_id', $domainId)->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    private function uniqueTagSlug(int $domainId, string $base): string
    {
        $slug = $base;
        $i = 2;
        while (Tag::query()->where('domain_id', $domainId)->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    private function uniqueArticleSlug(int $domainId, string $base): string
    {
        $slug = $base;
        $i = 2;
        while (Article::withTrashed()->where('domain_id', $domainId)->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
