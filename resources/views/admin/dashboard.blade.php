@extends('layouts.app')

@section('title', 'ภาพรวม - ' . $domain->name)

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">ภาพรวมเว็บไซต์ {{ $domain->name }}</h1>
            <p class="text-sm text-slate-500 mt-1">สรุปจำนวนบทความและรายการที่แก้ไขล่าสุดเฉพาะเว็บไซต์นี้</p>
        </div>
        <a href="{{ route('admin.articles.create') }}"
           class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm transition">
            + เขียนบทความใหม่
        </a>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-medium text-slate-500">เผยแพร่แล้ว</div>
            <div class="text-2xl font-bold text-emerald-600 mt-1">{{ $stats['published'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-medium text-slate-500">ฉบับร่าง</div>
            <div class="text-2xl font-bold text-amber-600 mt-1">{{ $stats['draft'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-medium text-slate-500">ตั้งเวลาเผยแพร่</div>
            <div class="text-2xl font-bold text-sky-600 mt-1">{{ $stats['scheduled'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-medium text-slate-500">อยู่ในถังขยะ</div>
            <div class="text-2xl font-bold text-slate-600 mt-1">{{ $stats['trashed'] }}</div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="font-semibold text-slate-900">บทความล่าสุด</h2>
            <a href="{{ route('admin.articles.index') }}" class="text-xs font-medium text-indigo-600 hover:underline">
                ดูบทความทั้งหมด
            </a>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($recentArticles as $item)
                <div class="px-5 py-3.5 flex items-center justify-between gap-4 hover:bg-slate-50">
                    <div class="min-w-0">
                        <a href="{{ route('admin.articles.edit', $item) }}" class="font-medium text-slate-900 hover:text-indigo-600 truncate block">
                            {{ $item->title }}
                        </a>
                        <div class="text-xs text-slate-500 mt-0.5">
                            หมวดหมู่: {{ $item->category?->name ?? 'ยังไม่ระบุ' }} • อัปเดตล่าสุด {{ $item->updated_at->diffForHumans() }}
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-medium shrink-0
                        {{ $item->status === 'published' ? 'bg-emerald-50 text-emerald-700' : ($item->status === 'scheduled' ? 'bg-sky-50 text-sky-700' : 'bg-amber-50 text-amber-700') }}">
                        {{ $item->status_label }}
                    </span>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">
                    ยังไม่มีบทความในเว็บไซต์นี้ เริ่มต้นด้วยการกดปุ่ม "+ เขียนบทความใหม่"
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
