<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'مدیریت تسک | میزکار' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-[#f5f7fb] font-sans text-slate-800 antialiased">
    {{ $slot }}
    <dialog id="task-image-preview" class="image-preview-dialog" aria-label="نمایش تصویر پیوست">
        <button type="button" data-close-image-preview class="lightbox-close" aria-label="بستن">×</button>
        <img src="" alt="پیش‌نمایش تصویر پیوست" class="lightbox-image">
        <p class="lightbox-hint">برای بستن تصویر، بیرون آن کلیک کنید یا Esc را بزنید</p>
    </dialog>
    @livewireScripts
</body>
</html>
