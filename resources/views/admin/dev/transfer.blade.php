@extends('layouts.app')

@section('title', 'โอนย้ายบทความข้ามโดเมน (admin_dev)')

@section('content')
<div x-data="transferForm()" class="space-y-8">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">โอนย้ายบทความข้ามโดเมน (admin_dev)</h1>
        <p class="text-sm text-slate-500 mt-1">
            ทำงานแบบ Database Transaction พร้อมจัดการหมวดหมู่ แท็ก และ Slug ปลายทางไม่ให้ซ้ำกัน และบันทึกประวัติการโอนย้ายอัตโนมัติ
        </p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <form method="POST" action="{{ route('admin.dev.transfer.execute') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">1. เลือกบทความต้นทาง</label>
                    <select name="article_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white">
                        <option value="">-- เลือกบทความที่ต้องการโอนย้าย --</option>
                        @foreach($articles as $art)
                            <option value="{{ $art->id }}">
                                [{{ $art->domain->badge_label }}] {{ $art->title }} (slug: {{ $art->slug }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">2. เลือกโดเมนปลายทาง</label>
                    <select name="target_domain_id" x-model="targetDomainId" @change="loadTargetTaxonomy()" required
                            class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white">
                        <option value="">-- เลือกโดเมนปลายทาง --</option>
                        @foreach($domains as $dom)
                            <option value="{{ $dom->id }}">[{{ $dom->badge_label }}] {{ $dom->name }} ({{ $dom->host }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">3. หมวดหมู่ปลายทาง</label>
                    <select name="target_category_id" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white">
                        <option value="">-- ไม่ระบุหมวดหมู่ --</option>
                        <template x-for="cat in categories" :key="cat.id">
                            <option :value="cat.id" x-text="cat.name"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">4. Slug ปลายทาง (ปล่อยว่างเพื่อใช้เดิม/กันซ้ำอัตโนมัติ)</label>
                    <input type="text" name="new_slug" placeholder="เช่น my-transferred-article"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">5. แนวทางจัดการแท็กปลายทาง</label>
                    <select name="tag_strategy" x-model="tagStrategy" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white">
                        <option value="match_or_create">จับคู่แท็กชื่อเดิมในโดเมนปลายทาง (สร้างให้อัตโนมัติหากยังไม่มี)</option>
                        <option value="custom">เลือกแท็กของโดเมนปลายทางเอง</option>
                        <option value="clear">ล้างแท็กเดิมออกทั้งหมด</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">หมายเหตุการโอนย้าย</label>
                    <input type="text" name="note" placeholder="เช่น ย้ายบทความสุขภาพไปโดเมน Health Hub"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                </div>
            </div>

            <div x-show="tagStrategy === 'custom'" x-cloak class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-xs font-semibold text-slate-600 mb-2">เลือกแท็กของโดเมนปลายทาง:</div>
                <div class="flex flex-wrap gap-2">
                    <template x-for="tag in tags" :key="tag.id">
                        <label class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white border border-slate-300 text-xs">
                            <input type="checkbox" name="target_tag_ids[]" :value="tag.id">
                            <span x-text="'#' + tag.name"></span>
                        </label>
                    </template>
                </div>
            </div>

            <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm">
                ยืนยันโอนย้ายบทความ
            </button>
        </form>
    </div>

    {{-- ประวัติการโอนย้าย --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 font-semibold text-slate-900">ประวัติการโอนย้ายบทความล่าสุด</div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">วันเวลา</th>
                        <th class="px-4 py-3 text-left">บทความ</th>
                        <th class="px-4 py-3 text-left">ต้นทาง → ปลายทาง</th>
                        <th class="px-4 py-3 text-left">Slug เดิม → ใหม่</th>
                        <th class="px-4 py-3 text-left">ผู้ดำเนินการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $log->transferred_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $log->article?->title ?? '#' . $log->article_id }}</td>
                            <td class="px-4 py-3 text-xs">
                                <span class="font-semibold">{{ $log->fromDomain?->name }}</span>
                                →
                                <span class="font-semibold text-indigo-700">{{ $log->toDomain?->name }}</span>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $log->old_slug }} → <strong>{{ $log->new_slug }}</strong></td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $log->transferredBy?->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-500">ยังไม่มีประวัติการโอนย้ายบทความ</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function transferForm() {
    return {
        targetDomainId: '',
        tagStrategy: 'match_or_create',
        categories: [],
        tags: [],
        async loadTargetTaxonomy() {
            if (!this.targetDomainId) {
                this.categories = [];
                this.tags = [];
                return;
            }
            const res = await fetch(`/admin/dev/domains/${this.targetDomainId}/taxonomy`, {
                headers: { 'Accept': 'application/json' },
            });
            const json = await res.json();
            if (json.success) {
                this.categories = json.categories || [];
                this.tags = json.tags || [];
            }
        },
    };
}
</script>
@endsection
