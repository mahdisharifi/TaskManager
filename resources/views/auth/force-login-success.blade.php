<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ورود موفق | میزکار</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-[#f5f7fb] px-4 font-sans text-slate-800">
    <main class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-8 text-center shadow-xl shadow-slate-200/60">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m5 12 4 4L19 6"/></svg>
        </div>
        <h1 class="mt-5 text-xl font-extrabold">ورود با موفقیت انجام شد</h1>
        <p class="mt-2 text-sm text-slate-500">وارد حساب {{ $user->name }} شدید.</p>
        <a href="{{ route('dashboard') }}" target="_blank" rel="noopener noreferrer" class="btn-primary mt-7 w-full">باز کردن داشبورد در تب جدید</a>
        <p class="mt-4 text-xs text-slate-400">این صفحه را می‌توانید باز نگه دارید.</p>
    </main>
</body>
</html>
