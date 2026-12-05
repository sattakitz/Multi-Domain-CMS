@extends('layouts.app')

@section('title', 'จัดการบทความ - ' . $domain->name)

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">
                {{ $showTrashed ? 'ถังขยะบทความ' : 'บทความทั้งหมด' }}
            </h1>
            <p class="text-sm text-slate-500 mt-0.5">แสดงเฉพาะบทความของเว็บไซต์ {{ $domain->name }}</p>
        </div>

        <div class="flex items-center gap-2">
            @if($showTrashed)
                <a href="{{ route('admin.articles.index') }}"
                   class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50">
                    กลับไปหน้ารายการบทความ
                </a>
            @else
                <a href="{{ route('admin.articles.index', ['trashed' => 1]) }}"
                   class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50">
                    ถังขยะ ({{ $trashCount }})
                </a>
                <a href="{{ route('admin.articles.create') }}"
                   class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm">
                    + เขียนบทความใหม่
                </a>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('admin.articles.index') }}"
          class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap items-center gap-3 shadow-sm">
        @if($showTrashed)
            <input type="hidden" name="trashed" value="1">
        @endif

        <input type="text" name="q" value="{{ request('q') }}" placeholder="ค้นหาจากหัวข้อหรือคำโปรย..."
               class="flex-1 min-w-[200px] rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 outline-none">

        @if(!$showTrashed)
            <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">ทุกสถานะ</option>
                <option value="published" @selected(request('status') === 'published')>เผยแพร่แล้ว</option>
                <option value="draft" @selected(request('status') === 'draft')>ฉบับร่าง</option>
                <option value="scheduled" @selected(request('status') === 'scheduled')>ตั้งเวลาเผยแพร่</option>
                <option value="archived" @selected(request('status') === 'archived')>เก็บถาวร</option>
            </select>
        @endif

        <select name="category_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
            <option value="">ทุกหมวดหมู่</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" @selected((string) request('category_id') === (string) $cat->id)>
                    {{ $cat->name }}
                </option>
            @endforeach
        </select>

        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
            ค้นหา
        </button>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                    <tr>
                        <th class="px-5 py-3 text-left">หัวข้อบทความ</th>
                        <th class="px-4 py-3 text-left">หมวดหมู่</th>
                        <th class="px-4 py-3 text-left">สถานะ</th>
                        <th class="px-4 py-3 text-left">อัปเดตล่าสุด</th>
                        <th class="px-5 py-3 text-right">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($articles as $article)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if($article->cover_image_url)
                                        <img src="{{ $article->cover_image_url }}" alt="" class="w-12 h-9 rounded-lg object-cover border border-slate-200 shrink-0">
                                    @else
                                        <div class="w-12 h-9 rounded-lg bg-slate-100 border border-slate-200 shrink-0 flex items-center justify-center text-[10px] text-slate-400">
                                            ไม่มีปก
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-semibold text-slate-900 truncate max-w-md">{{ $article->title }}</div>
                                        <div class="text-xs text-slate-400 truncate max-w-md">{{ $article->excerpt }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-slate-600">{{ $article->category?->name ?? '-' }}</td>
                            <td class="px-4 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium
                                    {{ $article->status === 'published' ? 'bg-emerald-50 text-emerald-700' : ($article->status === 'scheduled' ? 'bg-sky-50 text-sky-700' : 'bg-amber-50 text-amber-700') }}">
                                    {{ $article->status_label }}
                                </span>
                                @if($article->status === 'scheduled' && $article->scheduled_at)
                                    <div class="text-[11px] text-slate-400 mt-0.5">{{ $article->scheduled_at->format('d/m/Y H:i') }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-500">
                                {{ $article->updated_at->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                                @if($showTrashed)
                                    <form method="POST" action="{{ route('admin.articles.restore', $article->id) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-medium hover:bg-emerald-100">
                                            กู้คืน
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.articles.force-delete', $article->id) }}" class="inline"
                                          onsubmit="return confirm('ยืนยันลบอย่างถาวร? ข้อมูลนี้จะไม่สามารถกู้คืนได้อีก')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 text-xs font-medium hover:bg-rose-100">
                                            ลบถาวร
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('admin.articles.preview', $article) }}" target="_blank"
                                       class="px-2.5 py-1 rounded-lg border border-slate-200 text-slate-600 text-xs font-medium hover:bg-slate-100">
                                        ดูตัวอย่าง
                                    </a>
                                    <a href="{{ route('admin.articles.edit', $article) }}"
                                       class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-medium hover:bg-indigo-100">
                                        แก้ไข
                                    </a>
                                    <form method="POST" action="{{ route('admin.articles.duplicate', $article) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-medium hover:bg-slate-200">
                                            ทำสำเนา
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.articles.destroy', $article) }}" class="inline"
                                          onsubmit="return confirm('ย้ายบทความนี้ไปที่ถังขยะใช่หรือไม่?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 text-xs font-medium hover:bg-rose-100">
                                            ลบ
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-500">
                                {{ $showTrashed ? 'ไม่มีบทความในถังขยะ' : 'ยังไม่พบบทความที่ตรงกับเงื่อนไข' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($articles->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">
                {{ $articles->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
