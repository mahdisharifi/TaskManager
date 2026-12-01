@props([
    'wireModel',
    'value' => '',
    'inputClass' => 'form-input',
    'placeholder' => 'انتخاب تاریخ شمسی',
    'title' => 'انتخاب تاریخ',
    'minDate' => '',
])

<div data-jalali-picker data-placeholder="{{ $placeholder }}" data-min-date="{{ $minDate }}" class="relative min-w-0">
    <button type="button" data-jalali-toggle aria-haspopup="dialog" aria-expanded="false" class="{{ $inputClass }} flex items-center justify-between gap-2 text-right">
        <span data-jalali-display class="truncate text-slate-500">{{ $placeholder }}</span>
        <svg class="h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>
    </button>
    <input type="hidden" wire:model.live="{{ $wireModel }}" data-jalali-value value="{{ $value }}">

    <div data-jalali-calendar role="dialog" aria-label="{{ $title }}" hidden class="jalali-calendar-panel rounded-2xl border border-slate-200 bg-white p-3 shadow-xl shadow-slate-900/10">
        <div class="flex items-center justify-between gap-2">
            <button type="button" data-jalali-nav="-1" aria-label="ماه قبل" class="flex h-9 w-9 items-center justify-center rounded-lg text-lg text-slate-500 hover:bg-slate-100">‹</button>
            <p data-jalali-heading class="text-sm font-bold text-slate-800"></p>
            <button type="button" data-jalali-nav="1" aria-label="ماه بعد" class="flex h-9 w-9 items-center justify-center rounded-lg text-lg text-slate-500 hover:bg-slate-100">›</button>
        </div>
        <div data-jalali-weekdays class="mt-3 grid grid-cols-7 text-center text-[10px] font-bold text-slate-400"></div>
        <div data-jalali-days class="mt-1 grid grid-cols-7 gap-1 text-center"></div>
        <div class="mt-3 flex justify-between border-t border-slate-100 pt-2">
            <button type="button" data-jalali-today class="rounded-lg px-2 py-1.5 text-[11px] font-bold text-indigo-600 hover:bg-indigo-50">امروز</button>
            <button type="button" data-jalali-clear class="rounded-lg px-2 py-1.5 text-[11px] font-bold text-slate-500 hover:bg-slate-100">پاک کردن</button>
        </div>
    </div>
</div>
