<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Livewire\TaskBoard;
use App\Livewire\UserManagement;
use App\Livewire\AdminCommands;
use App\Http\Controllers\AuthController;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.store');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/force-login/{user}', function (User $user) {
    abort_unless(app()->environment('local'), 404);
    Auth::login($user);
    request()->session()->regenerate();
    return response()->view('auth.force-login-success', ['user' => $user]);
})->whereNumber('user')->name('force-login');
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/', TaskBoard::class)->name('dashboard');
    Route::get('/users', UserManagement::class)->name('users.index');
    Route::get('/admin/commands', AdminCommands::class)->name('admin.commands');
});
