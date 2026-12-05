@extends('layouts.app')

@section('title', 'จัดการโดเมนและสิทธิ์ผู้ใช้ (admin_dev)')

@section('content')
<div class="space-y-8">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">จัดการโดเมนและสิทธิ์ผู้ใช้ (admin_dev)</h1>
        <p class="text-sm text-slate-500 mt-1">สร้าง/เปิด-ปิดโดเมน จัดการ API Key และกำหนดสิทธิ์การเข้าถึงโดเมนของ admin_webmaster</p>
    </div>

    {{-- สร้างโดเมนใหม่ --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="font-semibold text-slate-900 mb-4">สร้างโดเมนใหม่</h2>
        <form method="POST" action="{{ route('admin.dev.domains.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @csrf
            <input type="text" name="name" required placeholder="ชื่อเว็บไซต์ เช่น Food Guide TH" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <input type="text" name="code" required placeholder="Code (เช่น food-guide)" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <input type="text" name="host" required placeholder="Host (เช่น foodguide.example.com)" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <div class="flex items-center gap-2">
                <input type="color" name="badge_color" value="#2563EB" class="h-9 w-14 rounded border border-slate-300">
                <input type="text" name="badge_label" required placeholder="ป้ายสั้น เช่น FOOD" class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <input type="text" name="description" placeholder="คำอธิบายสั้นๆ" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <button type="submit" class="rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold py-2 px-4">
                + เพิ่มโดเมน
            </button>
        </form>
    </div>

    {{-- รายการโดเมน --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 font-semibold text-slate-900">รายการโดเมนทั้งหมด</div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">โดเมน</th>
                        <th class="px-4 py-3 text-left">API Key (สำหรับเว็บปลายทาง)</th>
                        <th class="px-4 py-3 text-center">บทความ</th>
                        <th class="px-4 py-3 text-center">สถานะ</th>
                        <th class="px-4 py-3 text-right">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($domains as $dom)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-xs font-bold text-white" style="background-color: {{ $dom->badge_color }}">
                                        {{ $dom->badge_label }}
                                    </span>
                                    <span class="font-semibold text-slate-900">{{ $dom->name }}</span>
                                </div>
                                <div class="text-xs text-slate-400 mt-0.5">{{ $dom->host }} • code: {{ $dom->code }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <code class="text-xs bg-slate-100 px-2 py-1 rounded text-slate-700">{{ $dom->api_key }}</code>
                            </td>
                            <td class="px-4 py-3 text-center font-semibold">{{ $dom->articles_count }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium {{ $dom->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $dom->is_active ? 'เปิดใช้งาน' : 'ปิดใช้งาน' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                <form method="POST" action="{{ route('admin.dev.domains.toggle', $dom) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg border border-slate-300 text-xs hover:bg-slate-100">
                                        {{ $dom->is_active ? 'ปิดโดเมน' : 'เปิดโดเมน' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.dev.domains.regenerate-key', $dom) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 text-xs hover:bg-amber-100">
                                        รีเซ็ต Key
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- กำหนดสิทธิ์ Webmaster --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
        <h2 class="font-semibold text-slate-900">กำหนดสิทธิ์การเข้าถึงโดเมนของ admin_webmaster</h2>
        <div class="space-y-4">
            @forelse($webmasters as $wm)
                @php $assigned = $wm->domains->pluck('id')->all(); @endphp
                <form method="POST" action="{{ route('admin.dev.users.permissions', $wm) }}"
                      class="p-4 rounded-xl border border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    @csrf
                    <div>
                        <div class="font-semibold text-slate-900">{{ $wm->name }}</div>
                        <div class="text-xs text-slate-500">{{ $wm->email }}</div>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        @foreach($domains as $dom)
                            <label class="inline-flex items-center gap-1.5 text-sm">
                                <input type="checkbox" name="domain_ids[]" value="{{ $dom->id }}"
                                       @checked(in_array($dom->id, $assigned, true))
                                       class="rounded border-slate-300 text-indigo-600">
                                <span>{{ $dom->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 shrink-0">
                        บันทึกสิทธิ์
                    </button>
                </form>
            @empty
                <div class="text-sm text-slate-500">ยังไม่มีบัญชี admin_webmaster</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
