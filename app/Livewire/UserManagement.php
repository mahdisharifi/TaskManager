<?php

namespace App\Livewire;

use App\Models\Task;
use App\Models\TaskUpdate;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class UserManagement extends Component
{
    use WithPagination;

    public string $search = '';
    public string $roleFilter = '';
    public string $stateFilter = '';
    public bool $showForm = false;
    public ?int $editingId = null;
    public string $name = '';
    public string $email = '';
    public string $role = 'developer';
    public ?string $password = null;

    public function mount(): void { abort_unless(auth()->user()->role === 'admin', 403); }
    public function hydrate(): void { abort_unless(auth()->user()?->role === 'admin', 403); }

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingRoleFilter(): void { $this->resetPage(); }
    public function updatingStateFilter(): void { $this->resetPage(); }

    public function createUser(): void
    {
        $this->reset(['editingId', 'name', 'email', 'password']);
        $this->resetValidation();
        $this->role = 'developer';
        $this->showForm = true;
    }

    public function editUser(int $id): void
    {
        $user = User::findOrFail($id);
        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->role;
        $this->password = null;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function saveUser(): void
    {
        $user = $this->editingId ? User::findOrFail($this->editingId) : new User();
        if ($user->exists && $this->password === '') {
            $this->password = null;
        }

        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', 'in:admin,employer,developer'],
            'password' => [$user->exists ? 'nullable' : 'required', 'string', 'min:8', 'max:255'],
        ]);
        if ($user->id === auth()->id() && $data['role'] !== 'admin') {
            $this->addError('role', 'نمی‌توانید نقش مدیر حساب خودتان را تغییر دهید.');
            return;
        }
        if ($user->exists && $user->role === 'admin' && $data['role'] !== 'admin' && ! User::where('role', 'admin')->where('is_active', true)->whereKeyNot($user->id)->exists()) {
            $this->addError('role', 'برای دسترسی مدیریت، باید دست‌کم یک مدیر فعال باقی بماند.');
            return;
        }
        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->role = $data['role'];
        if (filled($data['password'] ?? null)) $user->password = Hash::make($data['password']);
        $user->save();
        $this->showForm = false;
        session()->flash('notice', $this->editingId ? 'اطلاعات کاربر به‌روزرسانی شد.' : 'کاربر جدید ساخته شد.');
    }

    public function toggleActive(int $id): void
    {
        $user = User::findOrFail($id);
        abort_if($user->id === auth()->id(), 403, 'نمی‌توانید حساب خودتان را غیرفعال کنید.');
        if ($user->role === 'admin' && $user->is_active && ! User::where('role', 'admin')->where('is_active', true)->whereKeyNot($user->id)->exists()) {
            $this->addError('delete', 'امکان غیرفعال‌کردن آخرین مدیر فعال وجود ندارد.');
            return;
        }
        $user->update(['is_active' => ! $user->is_active]);
        session()->flash('notice', $user->is_active ? 'حساب کاربر فعال شد.' : 'حساب کاربر غیرفعال شد.');
    }

    public function deleteUser(int $id): void
    {
        $user = User::findOrFail($id);
        abort_if($user->id === auth()->id(), 403, 'نمی‌توانید حساب خودتان را حذف کنید.');
        if ($user->role === 'admin' && User::where('role', 'admin')->where('is_active', true)->whereKeyNot($user->id)->doesntExist()) {
            $this->addError('delete', 'امکان حذف آخرین مدیر فعال وجود ندارد.');
            return;
        }
        $hasHistory = Task::where('created_by', $id)->orWhere('assignee_id', $id)->exists() || TaskUpdate::where('user_id', $id)->exists();
        if ($hasHistory) {
            $this->addError('delete', 'این کاربر سابقهٔ تسک یا فعالیت دارد؛ برای حفظ تاریخچه، حساب را غیرفعال کنید.');
            return;
        }
        $user->delete();
        session()->flash('notice', 'حساب کاربر حذف شد.');
    }

    public function render()
    {
        $users = User::query()
            ->when($this->search !== '', fn (Builder $query) => $query->where(fn (Builder $q) => $q->where('name', 'like', '%'.$this->search.'%')->orWhere('email', 'like', '%'.$this->search.'%')))
            ->when($this->roleFilter, fn (Builder $query) => $query->where('role', $this->roleFilter))
            ->when($this->stateFilter === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when($this->stateFilter === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->latest()->paginate(10);

        return view('livewire.user-management', [
            'users' => $users,
            'counts' => ['all' => User::count(), 'admins' => User::where('role', 'admin')->count(), 'employers' => User::where('role', 'employer')->count(), 'developers' => User::where('role', 'developer')->count(), 'inactive' => User::where('is_active', false)->count()],
        ])->layout('layouts.app');
    }
}
