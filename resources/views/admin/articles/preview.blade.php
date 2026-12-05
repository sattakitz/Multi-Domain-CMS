<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตัวอย่างบทความ: {{ $article->title }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800">
    <div class="bg-amber-50 border-b border-amber-200 px-4 py-3 text-sm text-amber-900 flex items-center justify-between">
        <div>
            <strong>โหมดดูตัวอย่าง (Preview)</strong> — เว็บไซต์: <strong>{{ $domain->name }}</strong>
            • สถานะปัจจุบัน: <span class="underline">{{ $article->status_label }}</span>
        </div>
        <a href="{{ route('admin.articles.edit', $article) }}" class="px-3 py-1 rounded-lg bg-amber-900 text-white text-xs font-medium">
            กลับไปแก้ไข
        </a>
    </div>

    <article class="max-w-3xl mx-auto px-4 py-10">
        <div class="flex items-center gap-2 text-xs text-slate-500 mb-3">
            <span class="px-2 py-0.5 rounded-full text-white font-semibold" style="background-color: {{ $domain->badge_color }}">
                {{ $domain->badge_label }}
            </span>
            <span>{{ $article->category?->name ?? 'ไม่ระบุหมวดหมู่' }}</span>
            <span>•</span>
            <span>โดย {{ $article->author?->name ?? 'ทีมงาน' }}</span>
        </div>

        <h1 class="text-3xl font-bold text-slate-900 leading-tight">{{ $article->title }}</h1>

        @if($article->excerpt)
            <p class="mt-4 text-lg text-slate-600 leading-relaxed">{{ $article->excerpt }}</p>
        @endif

        @if($article->cover_image_url)
            <img src="{{ $article->cover_image_url }}" alt="{{ $article->cover_image_alt ?: $article->title }}"
                 class="mt-6 w-full max-h-[420px] object-cover rounded-2xl shadow-sm border border-slate-200">
        @endif

        <div class="mt-8 prose max-w-none bg-white p-8 rounded-2xl border border-slate-200 leading-relaxed space-y-4">
            {!! $article->content !!}
        </div>

        @if($article->tags->isNotEmpty())
            <div class="mt-6 flex flex-wrap gap-2">
                @foreach($article->tags as $tag)
                    <span class="px-3 py-1 rounded-full bg-slate-200 text-slate-700 text-xs font-medium">#{{ $tag->name }}</span>
                @endforeach
            </div>
        @endif
    </article>
</body>
</html>
