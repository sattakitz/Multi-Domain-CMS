<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\Domain;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        /** @var Domain $domain */
        $domain = $request->attributes->get('current_domain');

        $stats = [
            'published' => Article::forDomain($domain)->where('status', Article::STATUS_PUBLISHED)->count(),
            'draft' => Article::forDomain($domain)->where('status', Article::STATUS_DRAFT)->count(),
            'scheduled' => Article::forDomain($domain)->where('status', Article::STATUS_SCHEDULED)->count(),
            'trashed' => Article::onlyTrashed()->forDomain($domain)->count(),
            'categories' => Category::forDomain($domain)->count(),
            'tags' => Tag::forDomain($domain)->count(),
        ];

        $recentArticles = Article::forDomain($domain)
            ->with(['category', 'author'])
            ->latest('updated_at')
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact('domain', 'stats', 'recentArticles'));
    }
}
