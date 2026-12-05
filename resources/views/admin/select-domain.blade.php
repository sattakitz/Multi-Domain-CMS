@extends('layouts.app')

@section('title', 'เลือกเว็บไซต์ที่ต้องการจัดการ')

@section('content')
<div class="max-w-5xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">เลือกเว็บไซต์ (โดเมน) ที่ต้องการจัดการ</h1>
            <p class="text-sm text-slate-500 mt-1">
                ข้อมูลบทความ หมวดหมู่ และแท็กของแต่ละเว็บไซต์จะแยกออกจากกันโดยสมบูรณ์เพื่อป้องกันการลงผิดเว็บ
            </p>
        </div>

        @if(auth()->user()->isAdminDev())
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.dev.domains.index') }}"
                   class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800 transition">
                    จัดการโดเมนและสิทธิ์
                </a>
                <a href="{{ route('admin.dev.transfer.index') }}"
                   class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-medium hover:bg-slate-50 transition">
                    โอนย้ายบทความ
                </a>
            </div>
        @endif
    </div>

    @if($domains->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center">
            <h2 class="text-lg font-semibold text-slate-800">ยังไม่มีเว็บไซต์ที่ได้รับสิทธิ์</h2>
            <p class="text-sm text-slate-500 mt-2">
                กรุณาติดต่อผู้ดูแลระบบ (admin_dev) เพื่อเปิดสิทธิ์การเข้าถึงเว็บไซต์ให้บัญชีของคุณ
            </p>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($domains as $domain)
                <div class="bg-white rounded-2xl border {{ $currentDomainId === $domain->id ? 'border-indigo-500 ring-2 ring-indigo-100' : 'border-slate-200' }} shadow-sm overflow-hidden flex flex-col hover:shadow-md transition">
                    <div class="h-2.5" style="background-color: {{ $domain->badge_color }}"></div>
                    <div class="p-5 flex-1 flex flex-col">
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold text-white"
                                  style="background-color: {{ $domain->badge_color }}">
                                {{ $domain->badge_label }}
                            </span>
                            @if($currentDomainId === $domain->id)
                                <span class="text-xs font-medium text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-full">
                                    กำลังเลือกอยู่
                                </span>
                            @endif
                        </div>

                        <h2 class="text-lg font-bold text-slate-900">{{ $domain->name }}</h2>
                        <div class="text-xs text-slate-400 mt-0.5">{{ $domain->host }}</div>
                        <p class="text-sm text-slate-600 mt-2 flex-1">
                            {{ $domain->description ?: 'จัดการบทความ หมวดหมู่ และแท็กสำหรับเว็บไซต์นี้' }}
                        </p>

                        <div class="grid grid-cols-3 gap-2 my-4 pt-3 border-t border-slate-100 text-center">
                            <div>
                                <div class="text-base font-bold text-slate-900">{{ $domain->articles_count }}</div>
                                <div class="text-[11px] text-slate-500">บทความ</div>
                            </div>
                            <div>
                                <div class="text-base font-bold text-slate-900">{{ $domain->categories_count }}</div>
                                <div class="text-[11px] text-slate-500">หมวดหมู่</div>
                            </div>
                            <div>
                                <div class="text-base font-bold text-slate-900">{{ $domain->tags_count }}</div>
                                <div class="text-[11px] text-slate-500">แท็ก</div>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('admin.domains.choose', $domain) }}">
                            @csrf
                            <button type="submit"
                                    class="w-full py-2.5 px-4 rounded-xl text-sm font-semibold text-white shadow-sm hover:opacity-95 transition"
                                    style="background-color: {{ $domain->badge_color }}">
                                เข้าจัดการเว็บไซต์นี้
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
