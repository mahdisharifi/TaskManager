<x-auth-shell title="ساخت حساب کاربری">
    <div class="mb-7"><div class="mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-600 text-white"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14m-7-7h14"/></svg></div><h1 class="text-2xl font-bold">حساب کاربری بساز</h1><p class="mt-2 text-sm text-slate-500">به فضای همکاری پروژه‌ات وارد شو.</p></div>
    <form method="POST" action="{{ route('register.store') }}" class="space-y-3">@csrf
        <label class="block text-sm font-semibold">نام و نام خانوادگی<input name="name" value="{{ old('name') }}" required class="form-input mt-1.5" placeholder="مثلاً سارا محمدی"></label>
        <label class="block text-sm font-semibold">ایمیل<input name="email" type="email" value="{{ old('email') }}" required class="form-input mt-1.5" placeholder="name@example.com"></label>
        <label class="block text-sm font-semibold">نقش شما<select name="role" class="form-input mt-1.5"><option value="employer">کارفرما</option><option value="developer">برنامه‌نویس</option></select></label>
        <label class="block text-sm font-semibold">رمز عبور<input name="password" type="password" required minlength="8" class="form-input mt-1.5"></label>
        <label class="block text-sm font-semibold">تکرار رمز عبور<input name="password_confirmation" type="password" required class="form-input mt-1.5"></label>
        @if($errors->any())<p class="text-sm text-rose-600">{{ $errors->first() }}</p>@endif
        <button class="btn-primary w-full !mt-5">ساخت حساب</button>
    </form>
    <p class="mt-6 text-center text-sm text-slate-500">حساب داری؟ <a class="font-bold text-indigo-600" href="{{ route('login') }}">وارد شو</a></p>
</x-auth-shell>
