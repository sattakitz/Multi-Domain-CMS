<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\Category;
use App\Models\Domain;
use App\Models\Tag;
use App\Services\ArticleService;
use App\Services\DomainCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function __construct(
        private readonly ArticleService $articleService,
        private readonly DomainCacheService $cacheService,
    ) {
    }

    public function index(Request $request): View
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('current_domain');
        $showTrashed = $request->boolean('trashed');

        $query = $showTrashed
            ? Article::onlyTrashed()->forDomain($domain)
            : Article::query()->forDomain($domain);

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%");
            });
        }

        if (! $showTrashed && $status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($categoryId = $request->query('category_id')) {
            $query->where('category_id', $categoryId);
        }

        $articles = $query->with(['category', 'author', 'tags'])
            ->latest('updated_at')
            ->paginate(12)
            ->withQueryString();

        $categories = Category::forDomain($domain)->orderBy('name')->get();
        $trashCount = Article::onlyTrashed()->forDomain($domain)->count();

        return view('admin.articles.index', compact(
            'domain',
            'articles',
            'categories',
            'showTrashed',
            'trashCount'
        ));
    }

    public function create(Request $request): View
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('current_domain');
        $categories = Category::forDomain($domain)->active()->orderBy('name')->get();
        $tags = Tag::forDomain($domain)->orderBy('name')->get();

        return view('admin.articles.form', [
            'domain' => $domain,
            'article' => new Article(['status' => Article::STATUS_DRAFT]),
            'categories' => $categories,
            'tags' => $tags,
            'revisions' => collect(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('current_domain');
        $validated = $this->validateArticle($request);

        if (($validated['status'] ?? Article::STATUS_DRAFT) === Article::STATUS_PUBLISHED
            && ! $request->user()->canPublishInDomain($domain)) {
            return back()->withInput()->with('error', 'คุณยังไม่มีสิทธิ์เผยแพร่บทความในเว็บไซต์นี้ กรุณาบันทึกเป็นฉบับร่างแทน');
        }

        $article = $this->articleService->create(
            $domain,
            $request->user(),
            $validated,
            $request->file('cover_image')
        );

        $message = match ($article->status) {
            Article::STATUS_PUBLISHED => 'เผยแพร่บทความเรียบร้อยแล้ว!',
            Article::STATUS_SCHEDULED => 'ตั้งเวลาเผยแพร่บทความเรียบร้อยแล้ว ระบบจะเผยแพร่ให้อัตโนมัติเมื่อถึงเวลา',
            default => 'บันทึกฉบับร่างเรียบร้อยแล้ว',
        };

        return redirect()->route('admin.articles.edit', $article)->with('success', $message);
    }

    public function edit(Request $request, Article $article): View
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('current_domain');
        $this->ensureBelongsToCurrentDomain($article, $domain);

        $article->load(['tags', 'category', 'revisions.user']);
        $categories = Category::forDomain($domain)->active()->orderBy('name')->get();
        $tags = Tag::forDomain($domain)->orderBy('name')->get();

        return view('admin.articles.form', [
            'domain' => $domain,
            'article' => $article,
            'categories' => $categories,
            'tags' => $tags,
            'revisions' => $article->revisions->take(10),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('current_domain');
        $this->ensureBelongsToCurrentDomain($article, $domain);

        $validated = $this->validateArticle($request);

        if (($validated['status'] ?? $article->status) === Article::STATUS_PUBLISHED
            && ! $request->user()->canPublishInDomain($domain)) {
            return back()->withInput()->with('error', 'คุณยังไม่มีสิทธิ์เผยแพร่บทความในเว็บไซต์นี้ กรุณาบันทึกเป็นฉบับร่างแทน');
        }

        $this->articleService->update(
            $article,
            $request->user(),
            $validated,
            $request->file('cover_image'),
            (string) ($request->input('change_note') ?: 'อัปเดตเนื้อหาบทความ')
        );

        return redirect()->route('admin.articles.edit', $article)->with('success', 'บันทึกการแก้ไขบทความเรียบร้อยแล้ว');
    }

    public function autosave(Request $request, Article $article): JsonResponse
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('current_domain');
        $this->ensureBelongsToCurrentDomain($article, $domain);

        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'content' => ['nullable', 'string'],
            'category_id' => ['nullable', 'integer'],
            'tag_ids' => ['nullable', 'array'],
        ]);

        $updated = $this->articleService->autoSave($article, $request->user(), $data);

        return response()->json([
            'success' => true,
            'message' => 'บันทึกร่างอัตโนมัติแล้ว',
            'saved_at' => $updated->last_autosaved_at?->format('H:i:s'),
            'checklist' => $updated->publishChecklist(),
        ]);
    }

    public function preview(Request $request, Article $article): View
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('current_domain');
        $this->ensureBelongsToCurrentDomain($article, $domain);

        $article->load(['category', 'tags', 'author', 'domain']);

        return view('admin.articles.preview', compact('domain', 'article'));
    }

    public function duplicate(Request $request, Article $article): RedirectResponse
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('current_domain');
        $this->ensureBelongsToCurrentDomain($article, $domain);

        $copy = $this->articleService->duplicate($article, $request->user());

        return redirect()
            ->route('admin.articles.edit', $copy)
            ->with('success', 'ทำสำเนาบทความเรียบร้อยแล้ว (บันทึกเป็นฉบับร่าง)');
    }

    public function restoreRevision(Request $request, Article $article, ArticleRevision $revision): RedirectResponse
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('current_domain');
        $this->ensureBelongsToCurrentDomain($article, $domain);

        $this->articleService->restoreRevision($article, $revision, $request->user());

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('success', "ย้อนกลับเนื้อหาไปยังเวอร์ชัน v{$revision->version_number} เรียบร้อยแล้ว");
    }

    public function destroy(Request $request, Article $article): RedirectResponse
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('current_domain');
        $this->ensureBelongsToCurrentDomain($article, $domain);

        $article->delete();
        $this->cacheService->flushDomain($domain);

        return redirect()
            ->route('admin.articles.index')
            ->with('success', 'ย้ายบทความไปที่ถังขยะแล้ว (สามารถกู้คืนได้ทุกเมื่อ)');
    }

    public function restore(Request $request, int $id): RedirectResponse
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('current_domain');

        $article = Article::onlyTrashed()->forDomain($domain)->findOrFail($id);
        $article->restore();
        $this->cacheService->flushDomain($domain);

        return redirect()
            ->route('admin.articles.index', ['trashed' => 1])
            ->with('success', 'กู้คืนบทความจากถังขยะเรียบร้อยแล้ว');
    }

    public function forceDelete(Request $request, int $id): RedirectResponse
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('current_domain');

        $article = Article::onlyTrashed()->forDomain($domain)->findOrFail($id);
        $article->forceDelete();
        $this->cacheService->flushDomain($domain);

        return redirect()
            ->route('admin.articles.index', ['trashed' => 1])
            ->with('success', 'ลบบทความอย่างถาวรเรียบร้อยแล้ว');
    }

    private function ensureBelongsToCurrentDomain(Article $article, Domain $domain): void
    {
        if ($article->domain_id !== $domain->id) {
            abort(403, 'บทความนี้ไม่ได้อยู่ในโดเมนที่คุณกำลังเลือกใช้งานอยู่');
        }
    }

    private function validateArticle(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'content' => ['nullable', 'string'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'cover_image_alt' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:draft,scheduled,published,archived'],
            'scheduled_at' => ['nullable', 'required_if:status,scheduled', 'date'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'is_featured' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'กรุณากรอกหัวข้อบทความ',
            'cover_image.image' => 'ไฟล์รูปภาพปกต้องเป็นไฟล์รูปภาพ (JPG, PNG, WebP) เท่านั้น',
            'cover_image.max' => 'ขนาดรูปภาพปกต้องไม่เกิน 5 MB',
            'scheduled_at.required_if' => 'กรุณาระบุวันและเวลาที่ต้องการให้ระบบเผยแพร่อัตโนมัติ',
        ]);
    }
}
