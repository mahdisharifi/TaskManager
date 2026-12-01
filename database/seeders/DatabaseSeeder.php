<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@example.com'], [
            'name' => 'مدیر سیستم', 'role' => 'admin', 'password' => 'password', 'is_active' => true,
        ]);
        $employer = User::updateOrCreate(['email' => 'employer@example.com'], [
            'name' => 'کارفرمای نمونه', 'role' => 'employer', 'password' => 'password', 'is_active' => true,
        ]);
        $developer = User::updateOrCreate(['email' => 'developer@example.com'], [
            'name' => 'برنامه‌نویس نمونه', 'role' => 'developer', 'password' => 'password', 'is_active' => true,
        ]);

        $task = \App\Models\Task::firstOrCreate(['title' => 'تسک نمونه: آماده‌سازی داشبورد'], [
            'description' => 'این تسک برای آشنایی با فضای کاری ایجاد شده است.',
            'status' => 'in_progress', 'priority' => 'normal', 'due_date' => now()->addDays(7)->toDateString(),
            'created_by' => $employer->id, 'assignee_id' => $developer->id,
        ]);
        $task->checklist()->firstOrCreate(['title' => 'بررسی نیازمندی‌ها'], ['position' => 0]);
        $task->checklist()->firstOrCreate(['title' => 'پیاده‌سازی رابط کاربری'], ['position' => 1]);
        $task->updates()->firstOrCreate(['user_id' => $employer->id, 'message' => 'تسک نمونه برای شروع همکاری.'], ['to_status' => 'in_progress']);
    }
}
