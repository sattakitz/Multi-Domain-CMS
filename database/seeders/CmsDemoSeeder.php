<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Models\Domain;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CmsDemoSeeder extends Seeder
{
    public function run(): void
    {
        $adminDev = User::query()->updateOrCreate(
            ['email' => 'dev@cms.local'],
            [
                'name' => 'Dev Administrator',
                'username' => 'admin_dev',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_ADMIN_DEV,
                'is_active' => true,
            ]
        );

        $webmaster = User::query()->updateOrCreate(
            ['email' => 'webmaster@cms.local'],
            [
                'name' => 'Somchai Content Team',
                'username' => 'webmaster01',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_ADMIN_WEBMASTER,
                'is_active' => true,
            ]
        );

        $domainsData = [
            [
                'name' => 'Tech Daily Thailand',
                'code' => 'tech-daily',
                'host' => 'techdaily.example.com',
                'api_key' => 'dom_tech_daily_demo_key_2026',
                'badge_color' => '#2563EB',
                'badge_label' => 'TECH',
                'description' => 'ข่าวสารเทคโนโลยี AI และรีวิวแก็ดเจ็ตประจำวัน',
                'allowed_origins' => ['http://localhost:3000', 'http://localhost:5173', 'https://techdaily.example.com'],
            ],
            [
                'name' => 'Health & Wellness Hub',
                'code' => 'health-hub',
                'host' => 'healthhub.example.com',
                'api_key' => 'dom_health_hub_demo_key_2026',
                'badge_color' => '#059669',
                'badge_label' => 'HEALTH',
                'description' => 'บทความสุขภาพ โภชนาการ และการออกกำลังกาย',
                'allowed_origins' => ['http://localhost:3000', 'http://localhost:5173', 'https://healthhub.example.com'],
            ],
            [
                'name' => 'Travel Story Asia',
                'code' => 'travel-story',
                'host' => 'travelstory.example.com',
                'api_key' => 'dom_travel_story_demo_key_2026',
                'badge_color' => '#D97706',
                'badge_label' => 'TRAVEL',
                'description' => 'รีวิวที่พัก คาเฟ่ และแผนเที่ยวทั่วเอเชีย',
                'allowed_origins' => ['http://localhost:3000', 'http://localhost:5173', 'https://travelstory.example.com'],
            ],
        ];

        $domains = [];
        foreach ($domainsData as $item) {
            $domains[$item['code']] = Domain::query()->updateOrCreate(
                ['code' => $item['code']],
                $item + ['is_active' => true]
            );
        }

        // ให้ admin_webmaster เข้าถึงได้เฉพาะ 2 โดเมน (tech-daily และ health-hub)
        $webmaster->domains()->sync([
            $domains['tech-daily']->id => ['can_publish' => true, 'assigned_by' => $adminDev->id],
            $domains['health-hub']->id => ['can_publish' => true, 'assigned_by' => $adminDev->id],
        ]);

        // สร้างหมวดหมู่ แท็ก และบทความตัวอย่างแยกตามโดเมน
        $techCat = Category::query()->firstOrCreate(
            ['domain_id' => $domains['tech-daily']->id, 'slug' => 'ai-trends'],
            ['name' => 'AI & นวัตกรรม', 'description' => 'อัปเดตเทคโนโลยี AI และเครื่องมือใหม่ๆ', 'is_active' => true]
        );
        $techCat2 = Category::query()->firstOrCreate(
            ['domain_id' => $domains['tech-daily']->id, 'slug' => 'gadget-review'],
            ['name' => 'รีวิวแก็ดเจ็ต', 'description' => 'รีวิวอุปกรณ์ไอทีน่าใช้', 'is_active' => true]
        );

        $tagAi = Tag::query()->firstOrCreate(['domain_id' => $domains['tech-daily']->id, 'slug' => 'ai'], ['name' => 'AI']);
        $tagLaravel = Tag::query()->firstOrCreate(['domain_id' => $domains['tech-daily']->id, 'slug' => 'laravel'], ['name' => 'Laravel']);

        $article1 = Article::query()->firstOrCreate(
            ['domain_id' => $domains['tech-daily']->id, 'slug' => 'multi-domain-cms-guide'],
            [
                'category_id' => $techCat->id,
                'author_id' => $webmaster->id,
                'updated_by' => $webmaster->id,
                'title' => 'แนวทางการจัดการบทความหลายเว็บไซต์จากศูนย์กลางเดียว',
                'excerpt' => 'รวมเทคนิคการวางโครงสร้าง Multi-Domain CMS เพื่อให้ทีมคอนเทนต์ทำงานง่าย แยกข้อมูลชัดเจน และกระจายเนื้อหาผ่าน API ได้รวดเร็ว',
                'content' => '<p>การบริหารหลายเว็บไซต์พร้อมกันจะง่ายขึ้นมากเมื่อมีระบบ CMS กลางที่แยกข้อมูลตามโดเมนอย่างชัดเจน</p><p>ผู้ดูแลเนื้อหาสามารถสลับโดเมนได้ทันที พร้อมระบบบันทึกร่างอัตโนมัติและตรวจสอบความพร้อมก่อนเผยแพร่</p>',
                'status' => Article::STATUS_PUBLISHED,
                'published_at' => now()->subHours(3),
                'is_featured' => true,
            ]
        );
        $article1->tags()->syncWithoutDetaching([$tagAi->id, $tagLaravel->id]);

        $article2 = Article::query()->firstOrCreate(
            ['domain_id' => $domains['tech-daily']->id, 'slug' => 'upcoming-gadget-2026'],
            [
                'category_id' => $techCat2->id,
                'author_id' => $webmaster->id,
                'updated_by' => $webmaster->id,
                'title' => 'รวม 5 แก็ดเจ็ตน่าจับตามองประจำปีนี้ (ฉบับร่าง)',
                'excerpt' => 'สรุปอุปกรณ์ไอทีที่ช่วยให้การทำงานและชีวิตประจำวันสะดวกขึ้น',
                'content' => '<p>นี่คือบทความตัวอย่างในสถานะฉบับร่างสำหรับทดสอบระบบแก้ไข บันทึกอัตโนมัติ และดูตัวอย่างก่อนเผยแพร่</p>',
                'status' => Article::STATUS_DRAFT,
            ]
        );
        $article2->tags()->syncWithoutDetaching([$tagAi->id]);

        // Health Hub
        $healthCat = Category::query()->firstOrCreate(
            ['domain_id' => $domains['health-hub']->id, 'slug' => 'nutrition'],
            ['name' => 'โภชนาการและการกิน', 'description' => 'เคล็ดลับการเลือกอาหารเพื่อสุขภาพ', 'is_active' => true]
        );
        $tagHealth = Tag::query()->firstOrCreate(['domain_id' => $domains['health-hub']->id, 'slug' => 'healthy-food'], ['name' => 'อาหารสุขภาพ']);

        $article3 = Article::query()->firstOrCreate(
            ['domain_id' => $domains['health-hub']->id, 'slug' => 'morning-habits-for-energy'],
            [
                'category_id' => $healthCat->id,
                'author_id' => $webmaster->id,
                'updated_by' => $webmaster->id,
                'title' => '7 นิสัยตอนเช้าที่ช่วยเพิ่มพลังและสมาธิตลอดทั้งวัน',
                'excerpt' => 'เริ่มต้นวันใหม่ด้วยกิจวัตรเล็กๆ ที่ทำได้จริง เช่น การดื่มน้ำ รับแสงแดดอ่อนๆ และวางแผนงานสำคัญ',
                'content' => '<p>การเริ่มต้นเช้าวันใหม่อย่างมีคุณภาพส่งผลโดยตรงต่อระดับพลังงานและอารมณ์ตลอดทั้งวัน</p><p>ลองปรับทีละข้ออย่างต่อเนื่องเป็นเวลา 21 วันเพื่อสร้างนิสัยสุขภาพดีที่ยั่งยืน</p>',
                'status' => Article::STATUS_PUBLISHED,
                'published_at' => now()->subDay(),
            ]
        );
        $article3->tags()->syncWithoutDetaching([$tagHealth->id]);

        // Travel Story (admin_dev เท่านั้นที่เห็น จนกว่าจะมอบสิทธิ์)
        $travelCat = Category::query()->firstOrCreate(
            ['domain_id' => $domains['travel-story']->id, 'slug' => 'chiang-mai'],
            ['name' => 'เที่ยวเชียงใหม่', 'description' => 'รวมจุดเช็กอินและคาเฟ่เชียงใหม่', 'is_active' => true]
        );
        $tagCafe = Tag::query()->firstOrCreate(['domain_id' => $domains['travel-story']->id, 'slug' => 'cafe'], ['name' => 'คาเฟ่']);

        $article4 = Article::query()->firstOrCreate(
            ['domain_id' => $domains['travel-story']->id, 'slug' => 'chiang-mai-3-days-trip'],
            [
                'category_id' => $travelCat->id,
                'author_id' => $adminDev->id,
                'updated_by' => $adminDev->id,
                'title' => 'แจกแพลนเที่ยวเชียงใหม่ 3 วัน 2 คืน ฉบับชิลล์ๆ',
                'excerpt' => 'เส้นทางเที่ยวธรรมชาติ คาเฟ่วิวภูเขา และร้านอาหารพื้นเมืองที่ต้องแวะเมื่อมาเชียงใหม่',
                'content' => '<p>เชียงใหม่เป็นจุดหมายปลายทางยอดนิยมที่เที่ยวได้ทุกฤดู ทั้งโซนแม่ริม ม่อนแจ่ม และนิมมาน</p>',
                'status' => Article::STATUS_PUBLISHED,
                'published_at' => now()->subDays(2),
            ]
        );
        $article4->tags()->syncWithoutDetaching([$tagCafe->id]);
    }
}
