<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Services\DomainCacheService;
use Illuminate\Console\Command;

class PublishScheduledArticlesCommand extends Command
{
    protected $signature = 'cms:publish-scheduled';

    protected $description = 'เผยแพร่บทความที่ตั้งเวลาไว้ (scheduled) โดยอัตโนมัติเมื่อถึงเวลาที่กำหนด';

    public function handle(DomainCacheService $cacheService): int
    {
        $articles = Article::query()
            ->dueForPublish()
            ->with('domain')
            ->get();

        if ($articles->isEmpty()) {
            $this->info('ไม่มีบทความที่ถึงกำหนดเผยแพร่ในขณะนี้');

            return self::SUCCESS;
        }

        $touchedDomains = [];

        foreach ($articles as $article) {
            $article->update([
                'status' => Article::STATUS_PUBLISHED,
                'published_at' => $article->scheduled_at ?? now(),
            ]);

            if ($article->domain) {
                $touchedDomains[$article->domain->id] = $article->domain;
            }
        }

        foreach ($touchedDomains as $domain) {
            $cacheService->flushDomain($domain);
        }

        $this->info("เผยแพร่บทความตามเวลาสำเร็จทั้งหมด {$articles->count()} บทความ");

        return self::SUCCESS;
    }
}
