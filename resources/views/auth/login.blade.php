<x-auth-shell title="ورود به میزکار">
    <div class="mb-8"><div class="mb-5 flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-600 text-white"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m5 12 4 4L19 6"/></svg></div><p class="text-sm font-semibold text-indigo-600">میزکار تیمی</p><h1 class="mt-2 text-2xl font-bold tracking-tight">خوش برگشتی</h1><p class="mt-2 text-sm text-slate-500">برای ادامه وارد حساب کاربری‌ات شو.</p></div>
    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">@csrf
        <label class="block text-sm font-semibold">ایمیل<input name="email" type="email" value="{{ old('email') }}" required autofocus class="form-input mt-2" placeholder="name@example.com"></label>
        <label class="block text-sm font-semibold">رمز عبور<input name="password" type="password" required class="form-input mt-2" placeholder="••••••••"></label>
        @if($errors->any())<p class="text-sm text-rose-600">{{ $errors->first() }}</p>@endif
        <button class="btn-primary w-full">ورود به حساب</button>
    </form>
    <p class="mt-7 text-center text-sm text-slate-500">حساب نداری؟ <a class="font-bold text-indigo-600 hover:text-indigo-700" href="{{ route('register') }}">ثبت‌نام کن</a></p>
</x-auth-shell>
