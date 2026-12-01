<?php

return [
    'php_binary' => env('ARTISAN_PHP_BINARY')
        ?: (PHP_OS_FAMILY !== 'Windows' && is_executable('/usr/local/bin/ea-php82')
            ? '/usr/local/bin/ea-php82'
            : PHP_BINARY),
    'timeout' => 55,
    'requires_process' => ['serve', 'queue:work', 'queue:listen', 'schedule:work', 'reverb:start', 'octane:start', 'horizon', 'pail', 'websockets:serve'],
    'commands' => [
        'about' => ['label' => 'اطلاعات برنامه', 'group' => 'اطلاعاتی', 'description' => 'نمایش نسخه و تنظیمات عمومی برنامه.', 'arguments' => []],
        'route:list' => ['label' => 'فهرست مسیرها', 'group' => 'اطلاعاتی', 'description' => 'نمایش مسیرهای ثبت‌شدهٔ برنامه.', 'arguments' => []],
        'migrate:status' => ['label' => 'وضعیت مهاجرت‌ها', 'group' => 'اطلاعاتی', 'description' => 'نمایش migrationهای اجراشده و باقی‌مانده.', 'arguments' => []],
        'schedule:list' => ['label' => 'فهرست زمان‌بندی‌ها', 'group' => 'اطلاعاتی', 'description' => 'نمایش کارهای زمان‌بندی‌شدهٔ Laravel.', 'arguments' => []],
        'event:list' => ['label' => 'فهرست رویدادها', 'group' => 'اطلاعاتی', 'description' => 'نمایش رویدادها و listenerهای برنامه.', 'arguments' => []],
        'cache:clear' => ['label' => 'پاک‌کردن کش برنامه', 'group' => 'نگهداری', 'description' => 'پاک‌کردن کش داده؛ ممکن است درخواست‌های بعدی کندتر شوند.', 'arguments' => [], 'confirm' => true],
        'view:clear' => ['label' => 'پاک‌کردن کش قالب‌ها', 'group' => 'نگهداری', 'description' => 'حذف نسخه‌های کامپایل‌شدهٔ Blade؛ با درخواست بعدی دوباره ساخته می‌شوند.', 'arguments' => [], 'confirm' => true],
        'optimize:clear' => ['label' => 'پاک‌کردن کش‌های Laravel', 'group' => 'نگهداری', 'description' => 'پاک‌کردن کش‌های برنامه برای بازسازی در درخواست بعد.', 'arguments' => [], 'confirm' => true],
    ],
];
