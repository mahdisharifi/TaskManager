import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';

const phpPath = process.env.PHP_EXECUTABLE ?? (process.platform === 'win32' ? 'C:/xampp/php/php.exe' : 'php');
const runId = `${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
const registeredEmails = [];

test.afterAll(async () => {
    if (registeredEmails.length === 0) return;

    const emailList = JSON.stringify(registeredEmails);
    const cleanup = `$ids = DB::table('users')->whereIn('email', ${emailList})->pluck('id'); $taskIds = DB::table('tasks')->whereIn('created_by', $ids)->pluck('id'); foreach (DB::table('task_attachments')->whereIn('task_id', $taskIds)->pluck('path') as $path) app('filesystem')->disk('public')->delete($path); DB::table('users')->whereIn('id', $ids)->delete();`;
    execFileSync(phpPath, ['artisan', 'tinker', '--execute', cleanup], {
        cwd: process.cwd(),
        stdio: 'pipe',
    });
});

async function register(page, { name, email, role }) {
    await page.goto('/register');
    await page.getByLabel('نام و نام خانوادگی').fill(name);
    await page.getByLabel('ایمیل').fill(email);
    await page.getByLabel('نقش شما').selectOption(role);
    await page.getByLabel('رمز عبور', { exact: true }).fill('e2e-test-password');
    await page.getByLabel('تکرار رمز عبور').fill('e2e-test-password');
    await page.getByRole('button', { name: 'ساخت حساب' }).click();
    await expect(page).toHaveURL(/\/$/);
    await expect(page.getByRole('heading', { name: /سلام،/ })).toBeVisible();
}

test('employer creates a task, developer completes it, and employer accepts and locks it', async ({ browser, baseURL }) => {
    const employerEmail = `e2e-run-${runId}-employer@example.test`;
    const developerEmail = `e2e-run-${runId}-developer@example.test`;
    const title = `تست انتها به انتها ${runId}`;
    const description = 'ساخت یک مسیر آزمایشی برای سنجش چرخهٔ کامل تسک.';
    const checklistItem = 'پیاده‌سازی مسیر آزمایشی';
    const deliveryMessage = 'مسیر پیاده‌سازی و بررسی نهایی شد.';
    const imageBuffer = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC', 'base64');
    const referenceImages = ['reference-one.png', 'reference-two.png'].map((name) => ({ name, mimeType: 'image/png', buffer: imageBuffer }));
    const deliveryImages = ['delivery-one.png', 'delivery-two.png'].map((name) => ({ name, mimeType: 'image/png', buffer: imageBuffer }));
    registeredEmails.push(employerEmail, developerEmail);

    const employerContext = await browser.newContext({ permissions: ['clipboard-read', 'clipboard-write'] });
    const developerContext = await browser.newContext();
    const employer = await employerContext.newPage();
    const developer = await developerContext.newPage();
    const browserErrors = [];
    employer.on('pageerror', (error) => browserErrors.push(error.message));
    developer.on('pageerror', (error) => browserErrors.push(error.message));

    try {
        await register(employer, {
            name: `کارفرمای آزمایشی ${runId}`,
            email: employerEmail,
            role: 'employer',
        });

        await register(developer, {
            name: `برنامه‌نویس آزمایشی ${runId}`,
            email: developerEmail,
            role: 'developer',
        });

        await employer.getByRole('button', { name: 'تسک جدید' }).click();
        await employer.getByPlaceholder('مثلاً طراحی صفحه ورود').fill(title);
        await employer.locator('#voice-description').fill(description);
        await employer.locator('.modal-card select').first().selectOption('high');
        await employer.locator('#voice-checklist').fill(checklistItem);
        await employer.locator('#voice-links').fill('https://example.test/task-reference');
        await employer.locator('.modal-card input[type="file"]').setInputFiles(referenceImages);
        await expect(employer.locator('.modal-card img[alt="پیش‌نمایش تصویر"]')).toHaveCount(2);
        await employer.getByRole('button', { name: 'ثبت تسک' }).click();
        await expect(employer.getByText('تسک با موفقیت ثبت شد.')).toBeVisible();
        const employerTaskRow = employer.getByRole('row').filter({ hasText: title });
        await expect(employerTaskRow).toBeVisible();
        await expect(employerTaskRow).toContainText('آزاد برای دریافت');
        await employerTaskRow.click();
        const referenceCard = employer.locator('.modal-card article').filter({ hasText: 'reference-one.png' });
        await expect(referenceCard).toBeVisible();
        const imageLightbox = employer.locator('#task-image-preview');
        await expect(imageLightbox).toBeAttached();
        await expect(imageLightbox).toBeHidden();
        const openImageLink = referenceCard.getByRole('link', { name: /نمایش/ });
        const downloadImageLink = referenceCard.getByRole('link', { name: /دانلود/ });
        await expect(openImageLink).toHaveAttribute('target', '_blank');
        await expect(downloadImageLink).toHaveAttribute('download', /.+/);
        await referenceCard.getByRole('button', { name: 'بزرگ‌نمایی تصویر' }).click();
        await expect(imageLightbox).toBeVisible();
        await expect(imageLightbox.locator('img')).toHaveAttribute('src', /\/storage\/task-files\//);
        await employer.getByRole('button', { name: 'بستن' }).click();
        await expect(imageLightbox).toBeHidden();
        await employer.locator('.modal-card .close-btn').click();

        await developer.goto('/');
        const developerTaskRow = developer.getByRole('row').filter({ hasText: title });
        await expect(developerTaskRow).toBeVisible();
        await developerTaskRow.click();
        await developer.getByRole('button', { name: 'قبول تسک و شروع انجام' }).click();
        await expect(developer.getByText('این تسک به شما واگذار شده است.')).toBeVisible();
        await expect(developer.locator('.modal-card .status-in_progress')).toHaveText('در حال انجام');

        await developer.getByRole('checkbox').check();
        await expect(developer.getByText(/1 از 1 انجام شد/)).toBeVisible();
        await developer.locator('select[wire\\:model="nextStatus"]').selectOption('done');
        await developer.locator('#voice-message').fill(deliveryMessage);
        await developer.locator('.modal-card input[type="file"]').setInputFiles(deliveryImages);
        await expect(developer.locator('.modal-card img[alt="پیش‌نمایش تصویر"]')).toHaveCount(2);
        await developer.getByRole('button', { name: 'ثبت به‌روزرسانی' }).click();
        await expect(developer.locator('.modal-card .status-done')).toHaveText('انجام شده');
        await expect(developer.getByText(deliveryMessage)).toBeVisible();
        await expect(developer.locator('.modal-card article').filter({ hasText: 'delivery-one.png' })).toBeVisible();

        await employer.goto('/');
        const readyForReview = employer.getByRole('row').filter({ hasText: title });
        await expect(readyForReview).toContainText('انجام شده');
        await readyForReview.click();
        await expect(employer.getByRole('button', { name: 'کپی پرامپت بررسی تحویل' })).toBeVisible();
        await expect(employer.getByRole('button', { name: 'تأیید تحویل و بستن تسک' })).toBeVisible();

        await employer.getByRole('button', { name: 'کپی پرامپت بررسی تحویل' }).click();
        await expect(employer.getByText('پرامپت بررسی تحویل کپی شد.')).toBeVisible();
        const reviewPrompt = await employer.evaluate(() => navigator.clipboard.readText());
        expect(reviewPrompt).toContain(title);
        expect(reviewPrompt).toContain(description);
        expect(reviewPrompt).toContain(checklistItem);
        expect(reviewPrompt).toContain('https://example.test/task-reference');

        const confirmation = employer.waitForEvent('dialog').then((dialog) => dialog.accept());
        await employer.getByRole('button', { name: 'تأیید تحویل و بستن تسک' }).click();
        await confirmation;

        await expect(employer.locator('.modal-card .status-accepted')).toHaveText('تأیید و بسته شده');
        await expect(employer.getByText('این تسک توسط کارفرما تأیید و بسته شده است.')).toBeVisible();
        await expect(employer.getByText('تسک بسته شده است و امکان ثبت پیام یا تغییر وضعیت وجود ندارد.')).toBeVisible();
        await expect(employer.getByRole('button', { name: 'ثبت به‌روزرسانی' })).toHaveCount(0);
        await expect(employer.getByRole('button', { name: 'تأیید تحویل و بستن تسک' })).toHaveCount(0);
        await expect(employerTaskRow).toContainText('تأیید و بسته شده');
        expect(browserErrors).toEqual([]);
    } finally {
        await employerContext.close();
        await developerContext.close();
    }
});
