import './bootstrap';
import { toGregorian, toJalaali, jalaaliMonthLength } from 'jalaali-js';

const persianDigits = (value) => String(value).replace(/\d/g, (digit) => '۰۱۲۳۴۵۶۷۸۹'[Number(digit)]);
const monthNames = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
const weekdayNames = ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'];
const calendarStates = new WeakMap();

function isoFromGregorian(year, month, day) {
    return `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
}

function jalaliPartsFromIso(iso) {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
    if (!match) return null;
    const [, year, month, day] = match.map(Number);
    return toJalaali(year, month, day);
}

function todayIso() {
    const parts = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Tehran', year: 'numeric', month: '2-digit', day: '2-digit',
    }).formatToParts(new Date()).reduce((result, part) => {
        if (part.type !== 'literal') result[part.type] = part.value;
        return result;
    }, {});

    return `${parts.year}-${parts.month}-${parts.day}`;
}

function formatJalaliDate(iso) {
    const parts = jalaliPartsFromIso(iso);
    return parts ? `${persianDigits(parts.jy)}/${persianDigits(String(parts.jm).padStart(2, '0'))}/${persianDigits(String(parts.jd).padStart(2, '0'))}` : '';
}

function updateDateDisplays(root = document) {
    root.querySelectorAll?.('[data-jalali-date]').forEach((element) => {
        const value = element.dataset.jalaliDate;
        if (element.dataset.jalaliFormat === 'datetime') {
            const date = new Date(value);
            if (!Number.isNaN(date.valueOf())) {
                element.textContent = new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
                    timeZone: 'Asia/Tehran', year: 'numeric', month: '2-digit', day: '2-digit',
                    hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
                }).format(date);
            }
        } else {
            element.textContent = formatJalaliDate(value);
        }
    });
}

function renderJalaliCalendar(picker) {
    const state = calendarStates.get(picker);
    if (!state) return;

    const { year, month } = state;
    const days = picker.querySelector('[data-jalali-days]');
    const selected = picker.querySelector('[data-jalali-value]').value;
    const currentToday = todayIso();
    const minDate = picker.dataset.minDate === 'today' ? currentToday : picker.dataset.minDate;
    const minParts = jalaliPartsFromIso(minDate);
    const selectedParts = jalaliPartsFromIso(selected);
    const todayParts = jalaliPartsFromIso(currentToday);
    const { gy, gm, gd } = toGregorian(year, month, 1);
    const firstDayOffset = (new Date(Date.UTC(gy, gm - 1, gd)).getUTCDay() + 1) % 7;
    const fragment = document.createDocumentFragment();

    picker.querySelector('[data-jalali-heading]').textContent = `${monthNames[month - 1]} ${persianDigits(year)}`;
    picker.querySelector('[data-jalali-weekdays]').innerHTML = weekdayNames.map((name) => `<span class="py-2">${name}</span>`).join('');

    const previousMonth = picker.querySelector('[data-jalali-nav="-1"]');
    const atMinimumMonth = minParts && (year < minParts.jy || (year === minParts.jy && month <= minParts.jm));
    previousMonth.disabled = Boolean(atMinimumMonth);
    previousMonth.classList.toggle('cursor-not-allowed', previousMonth.disabled);
    previousMonth.classList.toggle('opacity-40', previousMonth.disabled);

    for (let index = 0; index < firstDayOffset; index++) {
        const blank = document.createElement('span');
        blank.className = 'h-9';
        fragment.append(blank);
    }

    for (let day = 1; day <= jalaaliMonthLength(year, month); day++) {
        const gregorian = toGregorian(year, month, day);
        const iso = isoFromGregorian(gregorian.gy, gregorian.gm, gregorian.gd);
        const button = document.createElement('button');
        button.type = 'button';
        button.dataset.jalaliDay = iso;
        button.textContent = persianDigits(day);
        button.setAttribute('aria-label', `${persianDigits(day)} ${monthNames[month - 1]} ${persianDigits(year)}`);
        button.className = 'h-9 rounded-lg text-xs font-medium text-slate-700 hover:bg-indigo-50 hover:text-indigo-700';

        if (minDate && iso < minDate) {
            button.disabled = true;
            button.setAttribute('aria-disabled', 'true');
            button.className = 'h-9 cursor-not-allowed rounded-lg text-xs text-slate-300';
        }

        if (selectedParts?.jy === year && selectedParts?.jm === month && selectedParts?.jd === day) {
            button.className = 'h-9 rounded-lg bg-indigo-600 text-xs font-bold text-white';
            button.setAttribute('aria-pressed', 'true');
        } else if (todayParts?.jy === year && todayParts?.jm === month && todayParts?.jd === day) {
            button.className = 'h-9 rounded-lg border border-indigo-200 text-xs font-bold text-indigo-700 hover:bg-indigo-50';
        }

        fragment.append(button);
    }

    days.replaceChildren(fragment);
}

function syncJalaliPicker(picker) {
    const input = picker.querySelector('[data-jalali-value]');
    const display = picker.querySelector('[data-jalali-display]');
    const toggle = picker.querySelector('[data-jalali-toggle]');
    if (!input || !display || !toggle) return;

    display.textContent = formatJalaliDate(input.value) || picker.dataset.placeholder || 'انتخاب تاریخ شمسی';
    display.classList.toggle('text-slate-500', !input.value);
    display.classList.toggle('text-slate-800', !!input.value);
}

function closeJalaliPicker(picker) {
    const calendar = picker.querySelector('[data-jalali-calendar]');
    if (!calendar) return;
    calendar.hidden = true;
    picker.querySelector('[data-jalali-toggle]')?.setAttribute('aria-expanded', 'false');
}

function positionJalaliCalendar(picker) {
    const calendar = picker.querySelector('[data-jalali-calendar]');
    const toggle = picker.querySelector('[data-jalali-toggle]');
    if (!calendar || !toggle) return;

    const anchor = toggle.getBoundingClientRect();
    const roomAbove = Math.max(0, anchor.top - 12);
    const roomBelow = Math.max(0, window.innerHeight - anchor.bottom - 12);
    const openAbove = roomBelow < 390 && roomAbove > roomBelow;
    const availableHeight = openAbove ? roomAbove : roomBelow;
    const height = Math.max(160, Math.min(480, availableHeight));
    const width = calendar.getBoundingClientRect().width;
    const left = Math.max(8, Math.min(anchor.right - width, window.innerWidth - width - 8));

    calendar.style.left = `${left}px`;
    calendar.style.right = 'auto';
    calendar.style.maxHeight = `${height}px`;
    calendar.style.top = openAbove ? 'auto' : `${anchor.bottom + 8}px`;
    calendar.style.bottom = openAbove ? `${window.innerHeight - anchor.top + 8}px` : 'auto';
}

function openJalaliPicker(picker) {
    document.querySelectorAll('[data-jalali-picker] [data-jalali-calendar]:not([hidden])').forEach((calendar) => {
        if (!picker.contains(calendar)) closeJalaliPicker(calendar.closest('[data-jalali-picker]'));
    });

    const input = picker.querySelector('[data-jalali-value]');
    const selected = jalaliPartsFromIso(input.value) || jalaliPartsFromIso(todayIso());
    calendarStates.set(picker, { year: selected.jy, month: selected.jm });
    const calendar = picker.querySelector('[data-jalali-calendar]');
    calendar.hidden = false;
    picker.querySelector('[data-jalali-toggle]')?.setAttribute('aria-expanded', 'true');
    positionJalaliCalendar(picker);
    renderJalaliCalendar(picker);
}

function initializeJalaliPickers(root = document) {
    const picker = root.matches?.('[data-jalali-picker]') ? root : root.closest?.('[data-jalali-picker]');
    if (picker) syncJalaliPicker(picker);
    root.querySelectorAll?.('[data-jalali-picker]').forEach(syncJalaliPicker);
    updateDateDisplays(root);
}

document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-jalali-toggle]');
    if (toggle) {
        const picker = toggle.closest('[data-jalali-picker]');
        const calendar = picker.querySelector('[data-jalali-calendar]');
        if (calendar.hidden) openJalaliPicker(picker);
        else closeJalaliPicker(picker);
        return;
    }

    const picker = event.target.closest('[data-jalali-picker]');
    if (!picker) {
        document.querySelectorAll('[data-jalali-picker] [data-jalali-calendar]:not([hidden])').forEach((calendar) => closeJalaliPicker(calendar.closest('[data-jalali-picker]')));
        return;
    }

    const navigation = event.target.closest('[data-jalali-nav]');
    if (navigation) {
        const state = calendarStates.get(picker);
        if (!state || navigation.disabled) return;
        state.month += Number(navigation.dataset.jalaliNav);
        if (state.month < 1) { state.month = 12; state.year--; }
        if (state.month > 12) { state.month = 1; state.year++; }
        renderJalaliCalendar(picker);
        return;
    }

    const dayButton = event.target.closest('[data-jalali-day]');
    const clearButton = event.target.closest('[data-jalali-clear]');
    const todayButton = event.target.closest('[data-jalali-today]');
    if (dayButton || clearButton || todayButton) {
        const input = picker.querySelector('[data-jalali-value]');
        const minimumDate = picker.dataset.minDate === 'today' ? todayIso() : picker.dataset.minDate;
        if (dayButton && minimumDate && dayButton.dataset.jalaliDay < minimumDate) return;
        if (dayButton) input.value = dayButton.dataset.jalaliDay;
        else if (todayButton) input.value = todayIso();
        else input.value = '';

        input.dispatchEvent(new Event('input', { bubbles: true }));
        syncJalaliPicker(picker);
        closeJalaliPicker(picker);
        picker.querySelector('[data-jalali-toggle]')?.focus({ preventScroll: true });
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') document.querySelectorAll('[data-jalali-picker] [data-jalali-calendar]:not([hidden])').forEach((calendar) => closeJalaliPicker(calendar.closest('[data-jalali-picker]')));
});

window.addEventListener('resize', () => {
    document.querySelectorAll('[data-jalali-picker] [data-jalali-calendar]:not([hidden])').forEach((calendar) => positionJalaliCalendar(calendar.closest('[data-jalali-picker]')));
});

document.addEventListener('input', (event) => {
    if (event.target.matches?.('[data-jalali-value]')) syncJalaliPicker(event.target.closest('[data-jalali-picker]'));
});

document.addEventListener('DOMContentLoaded', () => initializeJalaliPickers());
document.addEventListener('livewire:navigated', () => initializeJalaliPickers());
document.addEventListener('livewire:init', () => {
    Livewire.hook('morph.updated', ({ el }) => initializeJalaliPickers(el));
    Livewire.hook('morphed', ({ el }) => initializeJalaliPickers(el));
});

const jalaliObserver = new MutationObserver((mutations) => {
    for (const mutation of mutations) {
        mutation.addedNodes.forEach((node) => {
            if (node.nodeType === Node.ELEMENT_NODE) initializeJalaliPickers(node);
        });
    }
});
jalaliObserver.observe(document.documentElement, { childList: true, subtree: true });
initializeJalaliPickers();

const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
let activeRecognition = null;
let activeButton = null;

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-voice-target]');
    if (!button) return;

    if (!Recognition) {
        alert('تشخیص گفتار در این مرورگر در دسترس نیست. لطفاً از Chrome یا Safari به‌روز استفاده کنید.');
        return;
    }

    if (activeRecognition) {
        activeRecognition.stop();
        if (activeButton === button) return;
    }

    const textarea = document.getElementById(button.dataset.voiceTarget);
    if (!textarea) return;

    const recognition = new Recognition();
    recognition.lang = 'fa-IR';
    recognition.continuous = true;
    recognition.interimResults = true;
    let finalTranscript = '';
    const originalText = textarea.value.trim();
    activeRecognition = recognition;
    activeButton = button;
    button.classList.add('is-listening');
    button.querySelector('span:last-child').textContent = 'در حال گوش‌دادن… برای توقف لمس کنید';

    recognition.onresult = (resultEvent) => {
        let interim = '';
        for (let index = resultEvent.resultIndex; index < resultEvent.results.length; index++) {
            const text = resultEvent.results[index][0].transcript;
            if (resultEvent.results[index].isFinal) finalTranscript += `${text} `;
            else interim += text;
        }
        const combined = [originalText, finalTranscript.trim(), interim.trim()].filter(Boolean).join(' ');
        const setter = Object.getOwnPropertyDescriptor(window.HTMLTextAreaElement.prototype, 'value').set;
        setter.call(textarea, combined);
        textarea.dispatchEvent(new Event('input', { bubbles: true }));
    };
    recognition.onerror = (errorEvent) => {
        if (errorEvent.error === 'not-allowed') alert('دسترسی میکروفون را در مرورگر فعال کنید.');
    };
    recognition.onend = () => {
        button.classList.remove('is-listening');
        button.querySelector('span:last-child').textContent = 'تبدیل صوت به متن';
        if (activeRecognition === recognition) {
            activeRecognition = null;
            activeButton = null;
        }
    };
    try { recognition.start(); } catch { recognition.stop(); }
});

document.addEventListener('livewire:init', () => {
    Livewire.on('copy-task-prompt', async ({ prompt, message }) => {
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(prompt);
            } else {
                const helper = document.createElement('textarea');
                helper.value = prompt;
                helper.style.position = 'fixed';
                helper.style.opacity = '0';
                document.body.appendChild(helper);
                helper.select();
                document.execCommand('copy');
                helper.remove();
            }
            const toast = document.createElement('div');
            toast.textContent = message;
            toast.className = 'copy-toast';
            document.body.appendChild(toast);
            window.setTimeout(() => toast.remove(), 2600);
        } catch {
            window.prompt('کپی خودکار ممکن نشد؛ متن پرامپت را کپی کنید:', prompt);
        }
    });
});

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;

    const dialog = document.getElementById('task-image-preview');
    const previewButton = event.target.closest('[data-image-preview]');

    if (previewButton && dialog) {
        const image = dialog.querySelector('img');
        image.src = previewButton.dataset.imagePreview;
        image.alt = previewButton.dataset.imageAlt || 'پیش‌نمایش تصویر پیوست';
        if (!dialog.open) dialog.showModal();
        return;
    }

    if (dialog?.open && (event.target === dialog || event.target.closest('[data-close-image-preview]'))) {
        dialog.close();
    }
});

document.getElementById('task-image-preview')?.addEventListener('close', (event) => {
    const image = event.currentTarget.querySelector('img');
    image.removeAttribute('src');
    image.alt = 'پیش‌نمایش تصویر پیوست';
});
