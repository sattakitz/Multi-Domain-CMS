<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ - Multi-Domain CMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-lg border border-slate-200 p-8">
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold text-slate-900">Multi-Domain CMS</h1>
            <p class="text-sm text-slate-500 mt-1">ระบบจัดการบทความหลายเว็บไซต์ในที่เดียว</p>
        </div>

        @if(session('success'))
            <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-2 text-sm text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">อีเมล หรือ ชื่อผู้ใช้งาน</label>
                <input type="text" name="login" value="{{ old('login') }}" required autofocus
                       placeholder="เช่น webmaster@cms.local"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">รหัสผ่าน</label>
                <input type="password" name="password" required
                       placeholder="กรอกรหัสผ่านของคุณ"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600">
                <span>จดจำการเข้าสู่ระบบ</span>
            </label>

            <button type="submit"
                    class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2.5 rounded-lg text-sm shadow-sm transition">
                เข้าสู่ระบบ
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-100 text-xs text-slate-500 space-y-1.5">
            <div class="font-semibold text-slate-700">บัญชีทดสอบ (จาก Seeder):</div>
            <div>• <strong>admin_dev:</strong> dev@cms.local / password123</div>
            <div>• <strong>admin_webmaster:</strong> webmaster@cms.local / password123</div>
        </div>
    </div>
</body>
</html>
