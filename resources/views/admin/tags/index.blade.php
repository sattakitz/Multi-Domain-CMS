@extends('layouts.app')

@section('title', 'จัดการแท็ก - ' . $domain->name)

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm h-fit">
        <h2 class="font-semibold text-slate-900 mb-3">เพิ่มแท็กใหม่</h2>
        <form method="POST" action="{{ route('admin.tags.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">ชื่อแท็ก</label>
                <input type="text" name="name" required placeholder="เช่น AI, โปรโมชั่น, ท่องเที่ยว"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="w-full py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold">
                เพิ่มแท็ก
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h1 class="font-bold text-slate-900 mb-4">แท็กทั้งหมดใน {{ $domain->name }}</h1>
        <div class="flex flex-wrap gap-2">
            @forelse($tags as $tag)
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-slate-100 border border-slate-200 text-sm">
                    <span class="font-medium text-slate-800">#{{ $tag->name }}</span>
                    <span class="text-xs text-slate-400">({{ $tag->articles_count }})</span>
                    <form method="POST" action="{{ route('admin.tags.destroy', $tag) }}" class="inline"
                          onsubmit="return confirm('ลบแท็ก #{{ $tag->name }} ใช่หรือไม่?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-rose-500 hover:text-rose-700 text-xs font-bold">×</button>
                    </form>
                </div>
            @empty
                <div class="text-sm text-slate-500">ยังไม่มีแท็กในเว็บไซต์นี้</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
