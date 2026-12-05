<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Multi-Domain CMS')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col">
    @auth
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('admin.dashboard') }}" class="font-bold text-lg text-slate-900 tracking-tight shrink-0">
                    Multi-Domain CMS
                </a>

                @isset($currentDomain)
                    <span class="text-slate-300">|</span>
                    <div class="flex items-center gap-2 px-3 py-1 rounded-full text-sm font-medium text-white shadow-sm truncate"
                         style="background-color: {{ $currentDomain->badge_color }}">
                        <span class="px-1.5 py-0.5 text-[11px] font-bold bg-black/20 rounded">
                            {{ $currentDomain->badge_label }}
                        </span>
                        <span class="truncate">{{ $currentDomain->name }}</span>
                    </div>
                    <a href="{{ route('admin.domains.select') }}"
                       class="text-xs font-medium px-2.5 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-100 shrink-0 transition">
                        เปลี่ยนโดเมน
                    </a>
                @endisset
            </div>

            <div class="flex items-center gap-3 shrink-0">
                <div class="text-right hidden sm:block">
                    <div class="text-sm font-medium text-slate-900">{{ auth()->user()->name }}</div>
                    <div class="text-xs text-slate-500">
                        {{ auth()->user()->isAdminDev() ? 'ผู้ดูแลระบบ (admin_dev)' : 'ผู้ดูแลเนื้อหา (admin_webmaster)' }}
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="text-xs font-medium px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-rose-50 hover:text-rose-600 text-slate-700 transition">
                        ออกจากระบบ
                    </button>
                </form>
            </div>
        </div>
    </header>
    @endauth

    <div class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col md:flex-row gap-6">
        @auth
            @if(!request()->routeIs('admin.domains.select'))
            <aside class="w-full md:w-60 shrink-0">
                <nav class="bg-white rounded-xl border border-slate-200 p-3 space-y-1 shadow-sm">
                    @isset($currentDomain)
                        <div class="px-3 pt-1 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            จัดการเนื้อหาเว็บไซต์นี้
                        </div>
                        <a href="{{ route('admin.dashboard') }}"
                           class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('admin.dashboard') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-50' }}">
                            <span>ภาพรวม</span>
                        </a>
                        <a href="{{ route('admin.articles.index') }}"
                           class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('admin.articles.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-50' }}">
                            <span>บทความทั้งหมด</span>
                        </a>
                        <a href="{{ route('admin.categories.index') }}"
                           class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('admin.categories.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-50' }}">
                            <span>หมวดหมู่</span>
                        </a>
                        <a href="{{ route('admin.tags.index') }}"
                           class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('admin.tags.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-50' }}">
                            <span>แท็ก</span>
                        </a>
                    @endisset

                    @if(auth()->user()->isAdminDev())
                        <div class="px-3 pt-4 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400 border-t border-slate-100 mt-3">
                            เครื่องมือผู้ดูแลระบบ (Dev)
                        </div>
                        <a href="{{ route('admin.dev.domains.index') }}"
                           class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('admin.dev.domains.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-50' }}">
                            <span>จัดการโดเมนและสิทธิ์</span>
                        </a>
                        <a href="{{ route('admin.dev.transfer.index') }}"
                           class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('admin.dev.transfer.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-50' }}">
                            <span>โอนย้ายบทความข้ามโดเมน</span>
                        </a>
                    @endif
                </nav>
            </aside>
            @endif
        @endauth

        <main class="flex-1 min-w-0">
            @if(session('success'))
                <div class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 flex items-center justify-between">
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                    {{ session('error') }}
                </div>
            @endif
            @if(session('info'))
                <div class="mb-4 rounded-xl bg-sky-50 border border-sky-200 px-4 py-3 text-sm text-sky-800">
                    {{ session('info') }}
                </div>
            @endif
            @if($errors->any())
                <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                    <div class="font-semibold mb-1">กรุณาตรวจสอบข้อมูลอีกครั้ง:</div>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>
