@extends('layouts.app')

@section('title', 'จัดการหมวดหมู่ - ' . $domain->name)

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm h-fit">
        <h2 class="font-semibold text-slate-900 mb-3">เพิ่มหมวดหมู่ใหม่</h2>
        <form method="POST" action="{{ route('admin.categories.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">ชื่อหมวดหมู่</label>
                <input type="text" name="name" required placeholder="เช่น ข่าวสาร, รีวิว"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">คำอธิบาย (ไม่บังคับ)</label>
                <textarea name="description" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <button type="submit" class="w-full py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold">
                เพิ่มหมวดหมู่
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h1 class="font-bold text-slate-900">หมวดหมู่ทั้งหมดใน {{ $domain->name }}</h1>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($categories as $cat)
                <div class="px-5 py-3.5 flex items-center justify-between gap-4">
                    <div>
                        <div class="font-medium text-slate-900">{{ $cat->name }}</div>
                        <div class="text-xs text-slate-500">{{ $cat->description ?: 'ไม่มีคำอธิบาย' }} • {{ $cat->articles_count }} บทความ</div>
                    </div>
                    <form method="POST" action="{{ route('admin.categories.destroy', $cat) }}"
                          onsubmit="return confirm('ยืนยันลบหมวดหมู่นี้?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 text-xs font-medium hover:bg-rose-100">
                            ลบ
                        </button>
                    </form>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">ยังไม่มีหมวดหมู่ในเว็บไซต์นี้</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
