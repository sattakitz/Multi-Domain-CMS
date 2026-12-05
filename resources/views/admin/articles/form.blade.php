@extends('layouts.app')

@section('title', ($isEdit ? 'แก้ไขบทความ' : 'เขียนบทความใหม่') . ' - ' . $domain->name)

@section('content')
@php
    $selectedTagIds = old('tag_ids', $article->exists ? $article->tags->pluck('id')->all() : []);
@endphp

<div x-data="articleEditor({
        isEdit: {{ $isEdit ? 'true' : 'false' }},
        autosaveUrl: '{{ $isEdit ? route('admin.articles.autosave', $article) : '' }}',
        quickCategoryUrl: '{{ route('admin.categories.quick-store') }}',
        quickTagUrl: '{{ route('admin.tags.quick-store') }}',
        title: @js(old('title', $article->title ?? '')),
        excerpt: @js(old('excerpt', $article->excerpt ?? '')),
        content: @js(old('content', $article->content ?? '')),
        categoryId: @js((string) old('category_id', $article->category_id ?? '')),
        status: @js(old('status', $article->status ?? 'draft')),
        hasCover: {{ $article->cover_image ? 'true' : 'false' }},
        categories: @js($categories->map(fn($c) => ['id' => (string) $c->id, 'name' => $c->name])->values()),
        tags: @js($tags->map(fn($t) => ['id' => (int) $t->id, 'name' => $t->name])->values()),
        selectedTags: @js(array_map('intval', $selectedTagIds)),
    })"
    class="space-y-5">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">
                {{ $isEdit ? 'แก้ไขบทความ' : 'เขียนบทความใหม่' }}
            </h1>
            <div class="text-xs text-slate-500 mt-1 flex items-center gap-3">
                <span>เว็บไซต์: <strong>{{ $domain->name }}</strong></span>
                <span x-show="autosaveStatus" x-text="autosaveStatus" class="text-emerald-600 font-medium"></span>
            </div>
        </div>

        <div class="flex items-center gap-2">
            @if($isEdit)
                <a href="{{ route('admin.articles.preview', $article) }}" target="_blank"
                   class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50">
                    ดูตัวอย่างก่อนเผยแพร่
                </a>
            @endif
            <a href="{{ route('admin.articles.index') }}"
               class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50">
                กลับหน้ารายการ
            </a>
        </div>
    </div>

    <form method="POST"
          action="{{ $isEdit ? route('admin.articles.update', $article) : route('admin.articles.store') }}"
          enctype="multipart/form-data"
          class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        {{-- คอลัมน์ซ้าย: เนื้อหาบทความ --}}
        <div class="lg:col-span-2 space-y-5">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">
                        หัวข้อบทความ <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="title" x-model="title" required
                           placeholder="พิมพ์หัวข้อบทความที่น่าสนใจ..."
                           class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-base focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">
                        คำโปรยสรุปบทความ
                        <span class="text-xs font-normal text-slate-400">(เว้นว่างได้ ระบบจะสร้างสรุปให้จากเนื้อหาอัตโนมัติ)</span>
                    </label>
                    <textarea name="excerpt" x-model="excerpt" rows="2"
                              placeholder="สรุปสั้นๆ 1-2 ประโยคสำหรับแสดงหน้ารวมบทความ..."
                              class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-indigo-500 outline-none"></textarea>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">
                        เนื้อหาบทความ <span class="text-rose-500">*</span>
                    </label>
                    <textarea name="content" x-model="content" rows="14"
                              placeholder="เขียนเนื้อหาบทความที่นี่..."
                              class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm leading-relaxed focus:border-indigo-500 outline-none"></textarea>
                </div>

                {{-- รูปภาพปก --}}
                <div class="pt-2 border-t border-slate-100">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">
                        รูปภาพปกบทความ
                        <span class="text-xs font-normal text-slate-400">(ระบบปรับขนาดและบีบอัดรูปให้อัตโนมัติ รองรับ JPG, PNG, WebP ไม่เกิน 5MB)</span>
                    </label>
                    <input type="file" name="cover_image" accept="image/*" @change="onCoverSelected($event)"
                           class="block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">

                    <div class="mt-3 flex items-center gap-4">
                        <template x-if="coverPreviewUrl">
                            <img :src="coverPreviewUrl" class="h-32 rounded-xl border border-slate-200 object-cover">
                        </template>
                        @if($article->cover_image_url)
                            <img x-show="!coverPreviewUrl" src="{{ $article->cover_image_url }}" class="h-32 rounded-xl border border-slate-200 object-cover">
                        @endif
                    </div>
                </div>

                {{-- ตั้งค่าเพิ่มเติม (ซ่อนรายละเอียดเทคนิคสำหรับ Webmaster) --}}
                <details class="pt-3 border-t border-slate-100">
                    <summary class="text-xs font-semibold text-slate-500 cursor-pointer hover:text-slate-700">
                        ตั้งค่าเพิ่มเติม (ลิงก์บทความ / SEO) — ไม่จำเป็นต้องกรอก ระบบสร้างให้อัตโนมัติ
                    </summary>
                    <div class="mt-3 space-y-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">ลิงก์บทความ (Slug)</label>
                            <input type="text" name="slug" value="{{ old('slug', $article->slug) }}"
                                   placeholder="ปล่อยว่างเพื่อให้ระบบสร้างจากหัวข้ออัตโนมัติ"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">คำอธิบายรูปภาพปก (Alt Text)</label>
                            <input type="text" name="cover_image_alt" value="{{ old('cover_image_alt', $article->cover_image_alt) }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">หมายเหตุการแก้ไข (สำหรับประวัติเวอร์ชัน)</label>
                            <input type="text" name="change_note" placeholder="เช่น ปรับหัวข้อและเพิ่มรูปภาพปก"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                        </div>
                    </div>
                </details>
            </div>
        </div>

        {{-- คอลัมน์ขวา: สถานะ, หมวดหมู่/แท็กด่วน, เช็กลิสต์, ประวัติการแก้ไข --}}
        <div class="space-y-5">
            {{-- การเผยแพร่ --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
                <h2 class="font-semibold text-slate-900">การบันทึกและเผยแพร่</h2>

                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">สถานะบทความ</label>
                    <select name="status" x-model="status"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="draft">บันทึกเป็นฉบับร่าง (ยังไม่แสดงหน้าเว็บ)</option>
                        <option value="scheduled">ตั้งเวลาเผยแพร่อัตโนมัติ</option>
                        <option value="published">เผยแพร่ทันที</option>
                        <option value="archived">เก็บถาวร</option>
                    </select>
                </div>

                <div x-show="status === 'scheduled'" x-cloak>
                    <label class="block text-xs font-medium text-slate-600 mb-1">วันและเวลาที่ต้องการเผยแพร่</label>
                    <input type="datetime-local" name="scheduled_at"
                           value="{{ old('scheduled_at', $article->scheduled_at?->format('Y-m-d\TH:i')) }}"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>

                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $article->is_featured))
                           class="rounded border-slate-300 text-indigo-600">
                    <span>ปักหมุดเป็นบทความแนะนำ</span>
                </label>

                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm transition">
                    {{ $isEdit ? 'บันทึกการแก้ไข' : 'บันทึกบทความ' }}
                </button>
            </div>

            {{-- เช็กลิสต์ก่อนเผยแพร่ --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
                <h2 class="font-semibold text-slate-900 text-sm">เช็กลิสต์ความพร้อมก่อนเผยแพร่</h2>
                <ul class="space-y-2 text-xs">
                    <li class="flex items-center gap-2" :class="title.trim().length >= 5 ? 'text-emerald-700' : 'text-slate-500'">
                        <span x-text="title.trim().length >= 5 ? '✓' : '○'" class="font-bold"></span>
                        <span>กรอกหัวข้อบทความแล้ว (อย่างน้อย 5 ตัวอักษร)</span>
                    </li>
                    <li class="flex items-center gap-2" :class="categoryId !== '' ? 'text-emerald-700' : 'text-slate-500'">
                        <span x-text="categoryId !== '' ? '✓' : '○'" class="font-bold"></span>
                        <span>เลือกหมวดหมู่ของเว็บไซต์นี้แล้ว</span>
                    </li>
                    <li class="flex items-center gap-2" :class="plainContentLength() >= 50 ? 'text-emerald-700' : 'text-slate-500'">
                        <span x-text="plainContentLength() >= 50 ? '✓' : '○'" class="font-bold"></span>
                        <span>มีเนื้อหาบทความเพียงพอ (อย่างน้อย 50 ตัวอักษร)</span>
                    </li>
                    <li class="flex items-center gap-2" :class="hasCover ? 'text-emerald-700' : 'text-slate-500'">
                        <span x-text="hasCover ? '✓' : '○'" class="font-bold"></span>
                        <span>อัปโหลดรูปภาพปกแล้ว (แนะนำ)</span>
                    </li>
                    <li class="flex items-center gap-2" :class="selectedTags.length > 0 ? 'text-emerald-700' : 'text-slate-500'">
                        <span x-text="selectedTags.length > 0 ? '✓' : '○'" class="font-bold"></span>
                        <span>ติดแท็กอย่างน้อย 1 แท็ก (แนะนำ)</span>
                    </li>
                </ul>
            </div>

            {{-- หมวดหมู่ + สร้างหมวดหมู่ด่วน --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold text-slate-900 text-sm">หมวดหมู่</h2>
                    <button type="button" @click="showQuickCat = !showQuickCat"
                            class="text-xs font-medium text-indigo-600 hover:underline">
                        + สร้างหมวดหมู่ด่วน
                    </button>
                </div>

                <select name="category_id" x-model="categoryId"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">-- เลือกหมวดหมู่ --</option>
                    <template x-for="cat in categories" :key="cat.id">
                        <option :value="cat.id" x-text="cat.name"></option>
                    </template>
                </select>

                <div x-show="showQuickCat" x-cloak class="flex gap-2 pt-1">
                    <input type="text" x-model="newCatName" placeholder="ชื่อหมวดหมู่ใหม่..."
                           class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                    <button type="button" @click="createQuickCategory()"
                            class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-medium">
                        เพิ่ม
                    </button>
                </div>
            </div>

            {{-- แท็ก + สร้างแท็กด่วน --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold text-slate-900 text-sm">แท็ก (Tags)</h2>
                    <button type="button" @click="showQuickTag = !showQuickTag"
                            class="text-xs font-medium text-indigo-600 hover:underline">
                        + สร้างแท็กด่วน
                    </button>
                </div>

                <div x-show="showQuickTag" x-cloak class="flex gap-2">
                    <input type="text" x-model="newTagName" placeholder="ชื่อแท็กใหม่..."
                           class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                    <button type="button" @click="createQuickTag()"
                            class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-medium">
                        เพิ่ม
                    </button>
                </div>

                <div class="flex flex-wrap gap-2 max-h-44 overflow-y-auto pt-1">
                    <template x-for="tag in tags" :key="tag.id">
                        <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border text-xs cursor-pointer transition"
                               :class="selectedTags.includes(tag.id) ? 'bg-indigo-50 border-indigo-300 text-indigo-700 font-medium' : 'bg-slate-50 border-slate-200 text-slate-600'">
                            <input type="checkbox" name="tag_ids[]" :value="tag.id"
                                   :checked="selectedTags.includes(tag.id)"
                                   @change="toggleTag(tag.id)"
                                   class="hidden">
                            <span x-text="'#' + tag.name"></span>
                        </label>
                    </template>
                </div>
            </div>

            {{-- ประวัติการแก้ไขและย้อนกลับ --}}
            @if($isEdit && $revisions->isNotEmpty())
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
                    <h2 class="font-semibold text-slate-900 text-sm">ประวัติการแก้ไข (ย้อนกลับได้)</h2>
                    <div class="space-y-2 max-h-60 overflow-y-auto">
                        @foreach($revisions as $rev)
                            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 text-xs flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-semibold text-slate-800">v{{ $rev->version_number }} • {{ $rev->change_note ?: 'แก้ไขบทความ' }}</div>
                                    <div class="text-slate-400">{{ $rev->created_at?->format('d/m/Y H:i') }} โดย {{ $rev->user?->name ?? 'ระบบ' }}</div>
                                </div>
                                <form method="POST" action="{{ route('admin.articles.revisions.restore', [$article, $rev]) }}"
                                      onsubmit="return confirm('ต้องการย้อนเนื้อหากลับไปเป็นเวอร์ชัน v{{ $rev->version_number }} ใช่หรือไม่?')">
                                    @csrf
                                    <button type="submit" class="px-2 py-1 rounded bg-white border border-slate-300 text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 shrink-0">
                                        ย้อนกลับ
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </form>
</div>

<script>
function articleEditor(config) {
    return {
        ...config,
        showQuickCat: false,
        showQuickTag: false,
        newCatName: '',
        newTagName: '',
        coverPreviewUrl: null,
        autosaveStatus: '',
        init() {
            if (this.isEdit && this.autosaveUrl) {
                setInterval(() => this.runAutoSave(), 20000);
            }
        },
        plainContentLength() {
            return (this.content || '').replace(/<[^>]*>/g, '').trim().length;
        },
        onCoverSelected(event) {
            const file = event.target.files[0];
            if (!file) return;
            this.hasCover = true;
            this.coverPreviewUrl = URL.createObjectURL(file);
        },
        toggleTag(id) {
            if (this.selectedTags.includes(id)) {
                this.selectedTags = this.selectedTags.filter(t => t !== id);
            } else {
                this.selectedTags.push(id);
            }
        },
        async runAutoSave() {
            try {
                const res = await fetch(this.autosaveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        title: this.title,
                        excerpt: this.excerpt,
                        content: this.content,
                        category_id: this.categoryId || null,
                        tag_ids: this.selectedTags,
                    }),
                });
                const json = await res.json();
                if (json.success) {
                    this.autosaveStatus = 'บันทึกร่างอัตโนมัติแล้วเมื่อ ' + json.saved_at;
                }
            } catch (e) {}
        },
        async createQuickCategory() {
            if (!this.newCatName.trim()) return;
            const res = await fetch(this.quickCategoryUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ name: this.newCatName }),
            });
            const json = await res.json();
            if (json.success) {
                const idStr = String(json.data.id);
                this.categories.push({ id: idStr, name: json.data.name });
                this.categoryId = idStr;
                this.newCatName = '';
                this.showQuickCat = false;
            }
        },
        async createQuickTag() {
            if (!this.newTagName.trim()) return;
            const res = await fetch(this.quickTagUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ name: this.newTagName }),
            });
            const json = await res.json();
            if (json.success) {
                const tagId = Number(json.data.id);
                if (!this.tags.find(t => t.id === tagId)) {
                    this.tags.push({ id: tagId, name: json.data.name });
                }
                if (!this.selectedTags.includes(tagId)) {
                    this.selectedTags.push(tagId);
                }
                this.newTagName = '';
                this.showQuickTag = false;
            }
        },
    };
}
</script>
@endsection
