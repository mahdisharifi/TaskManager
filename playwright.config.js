import { defineConfig } from '@playwright/test';
import { existsSync } from 'node:fs';

const baseURL = process.env.APP_E2E_BASE_URL ?? 'http://127.0.0.1:8000';
const chromePath = process.env.PLAYWRIGHT_CHROME_PATH ?? 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const phpPath = process.env.PHP_EXECUTABLE ?? (process.platform === 'win32' ? 'C:/xampp/php/php.exe' : 'php');

export default defineConfig({
    testDir: './tests/e2e',
    fullyParallel: false,
    workers: 1,
    timeout: 90_000,
    expect: { timeout: 10_000 },
    reporter: 'list',
    use: {
        baseURL,
        browserName: 'chromium',
        headless: true,
        viewport: { width: 1440, height: 1000 },
        screenshot: 'only-on-failure',
        trace: 'retain-on-failure',
        launchOptions: existsSync(chromePath) ? { executablePath: chromePath } : {},
    },
    webServer: {
        command: `"${phpPath}" artisan serve --host=127.0.0.1 --port=8000`,
        url: baseURL,
        reuseExistingServer: !process.env.CI,
        timeout: 30_000,
    },
});
