<div class="min-h-screen">
    <aside class="fixed inset-y-0 right-0 hidden w-64 border-l bg-white p-6 lg:block">
        <a href="{{ route('dashboard') }}" class="font-extrabold">میزکار</a>
        <nav class="mt-10 space-y-2">
            <a class="side-filter" href="{{ route('dashboard') }}">همه تسک‌ها</a>
            <a class="side-filter" href="{{ route('users.index') }}">مدیریت کاربران</a>
            <a class="side-filter bg-indigo-50 text-indigo-700" href="{{ route('admin.commands') }}">مرکز فرمان‌ها</a>
        </nav>
        <div class="mt-12 text-xs">
            {{ auth()->user()->name }}
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="mt-3 text-rose-600">خروج</button>
            </form>
        </div>
    </aside>

    <main class="mx-auto max-w-6xl px-4 py-8 lg:mr-64">
        <header class="mb-7">
            <h1 class="text-2xl font-extrabold">مرکز فرمان‌های ادمین</h1>
            <p class="mt-2 text-sm leading-6 text-slate-500">همهٔ {{ $commandCount }} فرمان ثبت‌شدهٔ Artisan این برنامه در این صفحه قابل جست‌وجو و اجرا هستند. خروجی و کد نتیجه در تاریخچه می‌ماند؛ اجرای هر فرمان محدودیت زمانی دارد.</p>
            <p class="mt-2 text-xs text-slate-400" dir="ltr">CLI PHP: {{ $phpBinary }}</p>
        </header>

        @if (session('notice'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('notice') }}</div>
        @endif

        @if ($lastRun)
            <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="font-bold">خروجی: {{ $lastRun->display_name }} <small class="text-xs text-slate-400">کد خروج: {{ $lastRun->exit_code }}</small></h2>
                <pre class="mt-3 max-h-96 overflow-auto rounded-xl bg-slate-950 p-4 text-xs leading-6 text-emerald-100" dir="ltr">{{ $lastRun->output ?: 'فرمان بدون خروجی متنی اجرا شد.' }}</pre>
            </section>
        @endif

        <div class="grid gap-6 xl:grid-cols-2">
            <section class="rounded-2xl border bg-white p-5">
                <h2 class="font-bold">فرمان‌های پرکاربرد</h2>
                <div class="mt-4 space-y-3">
                    @foreach ($catalog as $command => $meta)
                        <article class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 p-3">
                            <div>
                                <b class="text-sm">{{ $meta['label'] }}</b>
                                <p class="mt-1 text-xs text-slate-500">{{ $meta['description'] }}</p>
                                <code dir="ltr" class="mt-1 block text-[10px] text-slate-400">php artisan {{ $command }}</code>
                            </div>
                            <button wire:click="run('{{ $command }}')" @if ($meta['confirm'] ?? false) wire:confirm="این فرمان می‌تواند روی داده‌ها یا کش برنامه اثر بگذارد. ادامه می‌دهید؟" @endif class="btn-primary shrink-0">اجرا</button>
                        </article>
                    @endforeach
                </div>
            </section>

            <section class="rounded-2xl border bg-white p-5">
                <h2 class="font-bold">همهٔ فرمان‌های Artisan</h2>
                <p class="mt-1 text-xs leading-6 text-slate-500">فرمان را جست‌وجو کنید، پارامترهای لازم را به‌شکل JSON بنویسید و اجرا را تأیید کنید.</p>

                <div class="mt-4 space-y-3">
                    <input wire:model.live.debounce.250ms="commandSearch" class="form-input" placeholder="جست‌وجوی نام یا توضیح فرمان، مثل migrate یا queue">
                    <select wire:model="selectedCommand" class="form-input" size="7" aria-label="انتخاب فرمان Artisan">
                        @forelse ($commands as $command => $meta)
                            <option value="{{ $command }}">{{ $meta['label'] }} — {{ $command }}</option>
                        @empty
                            <option disabled>فرمانی با این جست‌وجو پیدا نشد.</option>
                        @endforelse
                    </select>
                    @if (isset($commands[$selectedCommand]))
                        <p class="text-xs leading-6 text-slate-500">{{ $commands[$selectedCommand]['description'] ?: 'توضیحی برای این فرمان ثبت نشده است.' }}</p>
                    @endif
                    <label class="block text-xs font-bold text-slate-600" for="command-parameters">پارامترها (JSON)</label>
                    <textarea id="command-parameters" wire:model="parametersJson" rows="3" class="form-input font-mono text-xs" dir="ltr" placeholder='{"--force": true}'></textarea>
                    @error('parametersJson') <small class="block text-rose-600">{{ $message }}</small> @enderror
                    <p class="text-[11px] leading-5 text-slate-400" dir="ltr">Example: {"--force": true, "--path": "database/migrations"}</p>
                    <button wire:click="runSelected" wire:confirm="فرمان Artisan انتخاب‌شده با پارامترهای فعلی اجرا شود؟ ممکن است داده‌ها یا تنظیمات برنامه تغییر کند." class="btn-primary w-full" @disabled(!$selectedCommand)>اجرای فرمان انتخاب‌شده</button>
                </div>
            </section>
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-2">
            <section class="rounded-2xl border bg-white p-5">
                <h2 class="font-bold">ساخت دستور شخصی</h2>
                <p class="mt-1 text-xs leading-6 text-slate-500">یک میان‌بر ذخیره‌شده برای هر فرمان Artisan بسازید؛ این بخش متن شِل یا دستور سیستم‌عامل اجرا نمی‌کند.</p>
                <form wire:submit="savePreset" class="mt-4 space-y-3">
                    <input wire:model="presetName" class="form-input" placeholder="نام دلخواه، مثلاً بررسی migrationها">
                    @error('presetName') <small class="block text-rose-600">{{ $message }}</small> @enderror
                    <input wire:model="presetCommand" list="artisan-command-options" class="form-input font-mono text-sm" dir="ltr" placeholder="نام فرمان، مثل migrate:status">
                    <datalist id="artisan-command-options">
                        @foreach ($allCommandNames as $command)
                            <option value="{{ $command }}"></option>
                        @endforeach
                    </datalist>
                    @error('presetCommand') <small class="block text-rose-600">{{ $message }}</small> @enderror
                    <label class="block text-xs font-bold text-slate-600" for="preset-parameters">پارامترهای ثابت (JSON)</label>
                    <textarea id="preset-parameters" wire:model="presetParametersJson" rows="3" class="form-input font-mono text-xs" dir="ltr" placeholder='{"--force": true}'></textarea>
                    @error('presetParametersJson') <small class="block text-rose-600">{{ $message }}</small> @enderror
                    <button class="btn-primary">ذخیرهٔ دستور شخصی</button>
                </form>
            </section>

            <section class="rounded-2xl border bg-white p-5">
                <h2 class="font-bold">دستورهای شخصی</h2>
                <div class="mt-3 space-y-2">
                    @forelse ($presets as $preset)
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 p-3">
                            <div class="min-w-0">
                                <b class="text-sm">{{ $preset->name }}</b>
                                <small class="block truncate text-slate-400" dir="ltr">{{ $preset->command }} · {{ $preset->is_enabled ? 'فعال' : 'غیرفعال' }}</small>
                            </div>
                            <div class="flex gap-2">
                                <button wire:click="run('{{ $preset->command }}', {{ $preset->id }})" wire:confirm="دستور شخصی «{{ $preset->name }}» اجرا شود؟ ممکن است داده‌های برنامه تغییر کند." @disabled(!$preset->is_enabled) class="btn-primary">اجرا</button>
                                <button wire:click="togglePreset({{ $preset->id }})" class="btn-secondary">{{ $preset->is_enabled ? 'غیرفعال' : 'فعال' }}</button>
                                <button wire:click="deletePreset({{ $preset->id }})" wire:confirm="دستور حذف شود؟" class="btn-secondary text-rose-600">حذف</button>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">دستور شخصی ثبت نشده است.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <section class="mt-6 rounded-2xl border bg-white p-5">
            <h2 class="font-bold">تاریخچهٔ اجرا (۲۰ مورد آخر)</h2>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full min-w-[600px] text-right text-xs">
                    <thead class="text-slate-400"><tr><th class="p-2">زمان</th><th class="p-2">مدیر</th><th class="p-2">نام</th><th class="p-2">فرمان</th><th class="p-2">کد</th></tr></thead>
                    <tbody>
                        @foreach ($runs as $run)
                            <tr class="border-t"><td class="p-2"><x-jalali-date :date="$run->created_at" format="datetime" /></td><td class="p-2">{{ $run->user?->name ?? 'حذف‌شده' }}</td><td class="p-2">{{ $run->display_name }}</td><td class="p-2" dir="ltr">{{ $run->command }}</td><td class="p-2">{{ $run->exit_code }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
