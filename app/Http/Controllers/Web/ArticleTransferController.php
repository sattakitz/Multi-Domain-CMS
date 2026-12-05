<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleTransferLog;
use App\Models\Category;
use App\Models\Domain;
use App\Models\Tag;
use App\Services\ArticleTransferService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArticleTransferController extends Controller
{
    public function __construct(private readonly ArticleTransferService $transferService)
    {
    }

    public function index(Request $request): View
    {
        $domains = Domain::query()->active()->orderBy('name')->get();
        $articles = Article::query()
            ->with(['domain', 'category', 'tags'])
            ->latest('updated_at')
            ->limit(100)
            ->get();

        $logs = ArticleTransferLog::query()
            ->with(['article', 'fromDomain', 'toDomain', 'fromCategory', 'toCategory', 'transferredBy'])
            ->latest('transferred_at')
            ->paginate(15);

        return view('admin.dev.transfer', compact('domains', 'articles', 'logs'));
    }

    public function domainTaxonomy(Domain $domain): JsonResponse
    {
        return response()->json([
            'success' => true,
            'categories' => Category::forDomain($domain)->active()->orderBy('name')->get(['id', 'name']),
            'tags' => Tag::forDomain($domain)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function transfer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'article_id' => ['required', 'integer', 'exists:articles,id'],
            'target_domain_id' => ['required', 'integer', 'exists:domains,id'],
            'target_category_id' => ['nullable', 'integer'],
            'new_slug' => ['nullable', 'string', 'max:255'],
            'tag_strategy' => ['required', 'in:match_or_create,custom,clear'],
            'target_tag_ids' => ['nullable', 'array'],
            'target_tag_ids.*' => ['integer'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'article_id.required' => 'กรุณาเลือกบทความต้นทางที่ต้องการโอนย้าย',
            'target_domain_id.required' => 'กรุณาเลือกโดเมนปลายทาง',
        ]);

        $article = Article::query()->with(['domain', 'tags'])->findOrFail($validated['article_id']);

        $log = $this->transferService->transfer($article, $request->user(), $validated);

        return redirect()
            ->route('admin.dev.transfer.index')
            ->with(
                'success',
                "โอนย้ายบทความ \"{$article->title}\" จาก {$log->fromDomain->name} ไปยัง {$log->toDomain->name} สำเร็จ (Slug ใหม่: {$log->new_slug})"
            );
    }
}
