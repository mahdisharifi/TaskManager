<?php

namespace App\Livewire;

use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskChecklist;
use App\Models\TaskUpdate;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class TaskBoard extends Component
{
    use WithFileUploads;

    public string $search = '';
    public string $statusFilter = '';
    public string $priorityFilter = '';
    public string $assigneeFilter = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public string $sortBy = 'latest';
    public string $sortDirection = 'asc';
    public bool $showCreate = false;
    public bool $showEditTask = false;
    public ?int $activeTaskId = null;
    public ?int $editingTaskId = null;
    public string $title = '';
    public string $description = '';
    public string $priority = 'normal';
    public string $creationStatus = 'todo';
    public ?string $dueDate = null;
    public ?string $estimatedHours = null;
    public string $assigneeId = '';
    public string $checklistText = '';
    public string $linksText = '';
    public array $images = [];
    public array $updateImages = [];
    public string $nextStatus = '';
    public string $message = '';
    public string $editTitle = '';
    public string $editDescription = '';
    public string $editPriority = 'normal';
    public string $editDueDate = '';
    public string $editEstimatedHours = '';
    public string $editChecklistText = '';
    public string $editLinksText = '';
    public array $editImages = [];
    public string $editOriginalUpdatedAt = '';
    public string $editOriginalSnapshotHash = '';

    public function updatedDateFrom(): void
    {
        $this->refreshDateFilterValidation();
    }

    public function updatedDateTo(): void
    {
        $this->refreshDateFilterValidation();
    }

    public function sortByColumn(string $column): void
    {
        abort_unless(in_array($column, ['status', 'priority', 'assignee', 'due', 'progress'], true), 400);

        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }
    }

    private function refreshDateFilterValidation(): void
    {
        $this->resetErrorBag('dateFrom');
        $this->resetErrorBag('dateTo');

        foreach (['dateFrom' => $this->dateFrom, 'dateTo' => $this->dateTo] as $field => $value) {
            if ($value !== '' && ! Validator::make(
                ['date' => $value],
                ['date' => ['required', 'date_format:Y-m-d']],
            )->passes()) {
                $this->addError($field, 'تاریخ فیلتر معتبر نیست.');
            }
        }

        if ($this->dateFrom !== '' && $this->dateTo !== ''
            && ! $this->getErrorBag()->has('dateFrom')
            && ! $this->getErrorBag()->has('dateTo')
            && $this->dateTo < $this->dateFrom) {
            $this->addError('dateTo', 'تاریخ «تا» نمی‌تواند قبل از تاریخ «از» باشد.');
        }
    }

    private function dateFiltersAreValid(): bool
    {
        foreach (['dateFrom' => $this->dateFrom, 'dateTo' => $this->dateTo] as $value) {
            if ($value !== '' && ! Validator::make(
                ['date' => $value],
                ['date' => ['required', 'date_format:Y-m-d']],
            )->passes()) {
                return false;
            }
        }

        return $this->dateFrom === '' || $this->dateTo === '' || $this->dateTo >= $this->dateFrom;
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:1000000'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'creationStatus' => ['required', 'in:todo,needs_development'],
            'dueDate' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'estimatedHours' => ['nullable', 'numeric', 'min:0.25', 'max:8760'],
            'assigneeId' => ['nullable', Rule::exists('users', 'id')->where('role', 'developer')],
            'checklistText' => ['nullable', 'string', 'max:1000000'],
            'linksText' => ['nullable', 'string', 'max:3000'],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['image', 'max:5120'],
        ];
    }

    protected function messages(): array
    {
        return [
            'dueDate.date_format' => 'تاریخ سررسید معتبر نیست.',
            'dueDate.after_or_equal' => 'تاریخ سررسید نمی‌تواند قبل از امروز باشد.',
            'estimatedHours.numeric' => 'زمان پیش‌بینی‌شده را به ساعت وارد کنید.',
            'estimatedHours.min' => 'کمترین زمان پیش‌بینی‌شده ۰٫۲۵ ساعت است.',
            'estimatedHours.max' => 'زمان پیش‌بینی‌شده نمی‌تواند بیشتر از ۸۷۶۰ ساعت باشد.',
        ];
    }

    public function createTask(): void
    {
        abort_unless(auth()->user()->role === 'employer', 403);
        $this->resetErrorBag('taskSave');

        if ($this->dueDate === '') {
            $this->dueDate = null;
        }
        if ($this->estimatedHours === '') {
            $this->estimatedHours = null;
        }

        $data = $this->validate();
        $checklistItems = array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $this->checklistText)),
            static fn (string $item): bool => $item !== '',
        ));
        $taskLinks = array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $this->linksText)),
            static fn (string $link): bool => $link !== '',
        ));

        if (count($checklistItems) > 1000) {
            $this->addError('checklistText', 'حداکثر ۱۰۰۰ مورد قابل انجام می‌توانید ثبت کنید.');

            return;
        }

        if (count($taskLinks) > 20) {
            $this->addError('linksText', 'حداکثر ۲۰ لینک می‌توانید ثبت کنید.');

            return;
        }

        $hasInvalidLink = collect($taskLinks)->contains(static function (string $link): bool {
            $scheme = strtolower((string) parse_url($link, PHP_URL_SCHEME));

            return filter_var($link, FILTER_VALIDATE_URL) === false
                || ! in_array($scheme, ['http', 'https'], true);
        });

        if ($hasInvalidLink) {
            $this->addError('linksText', 'هر لینک باید یک نشانی کامل با http یا https باشد.');

            return;
        }

        $storedImagePaths = [];

        try {
            DB::transaction(function () use ($data, $checklistItems, $taskLinks, &$storedImagePaths): void {
                $task = Task::create([
                    'title' => $data['title'], 'description' => $data['description'] ?? null,
                    'status' => $data['creationStatus'],
                    'priority' => $data['priority'], 'due_date' => $data['dueDate'] ?? null,
                    'estimated_hours' => $data['estimatedHours'] ?? null,
                    'created_by' => auth()->id(), 'assignee_id' => $data['assigneeId'] ?: null,
                ]);

                foreach ($checklistItems as $position => $item) {
                    $task->checklist()->create(['title' => $item, 'position' => $position]);
                }

                foreach ($taskLinks as $link) {
                    $task->attachments()->create(['path' => $link, 'label' => parse_url($link, PHP_URL_HOST), 'kind' => 'link']);
                }

                foreach ($this->images as $image) {
                    $path = $image->store('task-files', 'public');
                    $storedImagePaths[] = $path;
                    $task->attachments()->create([
                        'path' => $path,
                        'label' => mb_substr($image->getClientOriginalName(), 0, 255),
                        'kind' => 'image',
                    ]);
                }

                $task->updates()->create(['user_id' => auth()->id(), 'to_status' => $data['creationStatus'], 'message' => 'تسک ایجاد شد.']);
            });
        } catch (Throwable $exception) {
            if ($storedImagePaths !== []) {
                Storage::disk('public')->delete($storedImagePaths);
            }

            report($exception);
            $this->addError('taskSave', 'ثبت کامل تسک انجام نشد. اطلاعات فرم حفظ شده است؛ لطفاً دوباره تلاش کنید یا با مدیر سامانه تماس بگیرید.');

            return;
        }

        $this->reset(['title', 'description', 'dueDate', 'estimatedHours', 'checklistText', 'linksText', 'images', 'assigneeId']);
        $this->priority = 'normal';
        $this->creationStatus = 'todo';
        $this->showCreate = false;
        session()->flash('notice', 'تسک با موفقیت ثبت شد.');
    }

    public function startEditingTask(int $id): void
    {
        abort_unless(auth()->user()->role === 'employer', 403);

        $task = $this->visibleTasks(Task::with(['checklist', 'attachments']))->findOrFail($id);
        abort_unless($task->status !== 'accepted', 403);

        $this->editingTaskId = $task->id;
        $this->activeTaskId = null;
        $this->editTitle = $task->title;
        $this->editDescription = $task->description ?? '';
        $this->editPriority = $task->priority;
        $this->editDueDate = $task->due_date?->format('Y-m-d') ?? '';
        $this->editEstimatedHours = $task->estimated_hours === null ? '' : (string) $task->estimated_hours;
        $this->editChecklistText = $task->checklist->pluck('title')->implode("\n");
        $this->editLinksText = $task->attachments->where('kind', 'link')->pluck('path')->implode("\n");
        $this->editImages = [];
        $this->editOriginalUpdatedAt = $task->updated_at?->format('Y-m-d H:i:s') ?? '';
        $this->editOriginalSnapshotHash = hash('sha256', json_encode($this->taskSnapshot($task), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $this->showEditTask = true;
        $this->resetValidation();
    }

    public function cancelTaskEdit(): void
    {
        $this->activeTaskId = $this->editingTaskId;
        $this->editingTaskId = null;
        $this->showEditTask = false;
        $this->editImages = [];
        $this->resetValidation();
    }

    public function saveTaskEdits(): void
    {
        abort_unless(auth()->user()->role === 'employer', 403);
        abort_unless($this->editingTaskId !== null, 404);
        $this->resetErrorBag('editSave');

        $data = $this->validate([
            'editTitle' => ['required', 'string', 'max:180'],
            'editDescription' => ['nullable', 'string', 'max:1000000'],
            'editPriority' => ['required', 'in:low,normal,high,urgent'],
            'editDueDate' => ['nullable', 'date_format:Y-m-d'],
            'editEstimatedHours' => ['nullable', 'numeric', 'min:0.25', 'max:8760'],
            'editChecklistText' => ['nullable', 'string', 'max:1000000'],
            'editLinksText' => ['nullable', 'string', 'max:3000'],
            'editImages' => ['nullable', 'array', 'max:8'],
            'editImages.*' => ['image', 'max:5120'],
        ]);

        $checklistItems = array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $this->editChecklistText)),
            static fn (string $item): bool => $item !== '',
        ));
        $taskLinks = array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $this->editLinksText)),
            static fn (string $link): bool => $link !== '',
        ));

        if (count($checklistItems) > 1000) {
            $this->addError('editChecklistText', 'حداکثر ۱۰۰۰ مورد قابل انجام می‌توانید ثبت کنید.');

            return;
        }

        if (count($taskLinks) > 20) {
            $this->addError('editLinksText', 'حداکثر ۲۰ لینک می‌توانید ثبت کنید.');

            return;
        }

        $hasInvalidLink = collect($taskLinks)->contains(static function (string $link): bool {
            $scheme = strtolower((string) parse_url($link, PHP_URL_SCHEME));

            return filter_var($link, FILTER_VALIDATE_URL) === false
                || ! in_array($scheme, ['http', 'https'], true);
        });

        if ($hasInvalidLink) {
            $this->addError('editLinksText', 'هر لینک باید یک نشانی کامل با http یا https باشد.');

            return;
        }

        $taskId = $this->editingTaskId;
        $dueDate = $data['editDueDate'] ?: null;
        $task = $this->visibleTasks(Task::query())->findOrFail($taskId);
        abort_unless($task->status !== 'accepted', 403);
        $currentDueDate = $task->due_date?->format('Y-m-d');

        if ($dueDate !== $currentDueDate && $dueDate !== null && $dueDate < today()->toDateString()) {
            $this->addError('editDueDate', 'تاریخ سررسید جدید نمی‌تواند قبل از امروز باشد.');

            return;
        }

        $estimatedHours = $data['editEstimatedHours'] === '' ? null : $data['editEstimatedHours'];
        $description = trim($data['editDescription'] ?? '') === '' ? null : $data['editDescription'];
        $title = trim($data['editTitle']);
        $storedImagePaths = [];

        try {
            $result = DB::transaction(function () use (
                $taskId,
                $data,
                $title,
                $description,
                $dueDate,
                $estimatedHours,
                $checklistItems,
                $taskLinks,
                &$storedImagePaths,
            ): string {
                $task = $this->visibleTasks(Task::with(['checklist', 'attachments']))->lockForUpdate()->findOrFail($taskId);

                if ($task->status === 'accepted') {
                    return 'closed';
                }

                $currentSnapshotHash = hash('sha256', json_encode($this->taskSnapshot($task), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

                if (($task->updated_at?->format('Y-m-d H:i:s') ?? '') !== $this->editOriginalUpdatedAt
                    || ! hash_equals($this->editOriginalSnapshotHash, $currentSnapshotHash)) {
                    return 'stale';
                }

                $beforeSnapshot = $this->taskSnapshot($task);
                $oldChecklistTitles = array_column($beforeSnapshot['checklist'], 'title');
                $oldLinks = array_values(array_map(
                    static fn (array $attachment): string => $attachment['path'],
                    array_filter($beforeSnapshot['attachments'], static fn (array $attachment): bool => $attachment['kind'] === 'link'),
                ));
                $beforeRevision = max(1, (int) $task->revision);
                $wasAcceptedByDeveloper = $task->assignee_id !== null
                    && (int) $task->accepted_revision === $beforeRevision;
                $checklistChanged = $oldChecklistTitles !== $checklistItems;
                $linksChanged = $oldLinks !== $taskLinks;
                $fieldsChanged = $task->title !== $title
                    || $task->description !== $description
                    || $task->priority !== $data['editPriority']
                    || $task->due_date?->format('Y-m-d') !== $dueDate
                    || (float) ($task->estimated_hours ?? 0) !== (float) ($estimatedHours ?? 0);

                if (! $fieldsChanged && ! $checklistChanged && ! $linksChanged && $this->editImages === []) {
                    return 'unchanged';
                }

                $task->title = $title;
                $task->description = $description;
                $task->priority = $data['editPriority'];
                $task->due_date = $dueDate;
                $task->estimated_hours = $estimatedHours;
                $task->revision = $beforeRevision + 1;

                if ($wasAcceptedByDeveloper) {
                    $task->status = 'in_progress';
                }

                $task->save();

                if ($checklistChanged) {
                    $completionByTitle = [];
                    foreach ($task->checklist as $oldItem) {
                        $completionByTitle[$oldItem->title][] = $oldItem->is_done;
                    }

                    TaskChecklist::where('task_id', $task->id)
                        ->where('is_active', true)
                        ->update(['is_active' => false]);

                    foreach ($checklistItems as $position => $itemTitle) {
                        $isDone = ! empty($completionByTitle[$itemTitle])
                            ? (bool) array_shift($completionByTitle[$itemTitle])
                            : false;

                        $task->checklist()->create([
                            'title' => $itemTitle,
                            'position' => $position,
                            'is_done' => $isDone,
                            'is_active' => true,
                        ]);
                    }
                }

                if ($linksChanged) {
                    TaskAttachment::where('task_id', $task->id)
                        ->whereNull('task_update_id')
                        ->where('kind', 'link')
                        ->where('is_active', true)
                        ->update(['is_active' => false]);

                    foreach ($taskLinks as $link) {
                        $task->attachments()->create([
                            'path' => $link,
                            'label' => parse_url($link, PHP_URL_HOST),
                            'kind' => 'link',
                            'is_active' => true,
                        ]);
                    }
                }

                foreach ($this->editImages as $image) {
                    $path = $image->store('task-files', 'public');
                    $storedImagePaths[] = $path;
                    $task->attachments()->create([
                        'path' => $path,
                        'label' => mb_substr($image->getClientOriginalName(), 0, 255),
                        'kind' => 'image',
                        'is_active' => true,
                    ]);
                }

                $task->unsetRelation('checklist');
                $task->unsetRelation('attachments');
                $task->load(['checklist', 'attachments']);
                $afterSnapshot = $this->taskSnapshot($task);
                $now = now();

                DB::table('task_revisions')->insert([
                    'task_id' => $task->id,
                    'revision' => $task->revision,
                    'created_by' => auth()->id(),
                    'before_snapshot' => json_encode($beforeSnapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'after_snapshot' => json_encode($afterSnapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $task->updates()->create([
                    'user_id' => auth()->id(),
                    'from_status' => $beforeSnapshot['status'],
                    'to_status' => $beforeSnapshot['status'] === $task->status ? null : $task->status,
                    'message' => 'کارفرما نسخه '.$task->revision.' از مشخصات تسک را ویرایش کرد.'
                        .($task->assignee_id !== null ? ' پذیرش برنامه‌نویس پیش از ادامه لازم است.' : ''),
                ]);

                return $task->assignee_id !== null ? 'pending' : 'saved';
            });
        } catch (Throwable $exception) {
            if ($storedImagePaths !== []) {
                try {
                    Storage::disk('public')->delete($storedImagePaths);
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            report($exception);
            $this->addError('editSave', 'تغییرات ذخیره نشد. اطلاعات فرم حفظ شده است؛ لطفاً دوباره تلاش کنید یا با مدیر سامانه تماس بگیرید.');

            return;
        }

        if ($result === 'stale') {
            $this->addError('editSave', 'این تسک هم‌زمان تغییر کرده است. فرم را ببندید و آخرین نسخه را دوباره باز کنید.');

            return;
        }

        if ($result === 'closed') {
            $this->addError('editSave', 'تسک تأیید و بسته شده است و دیگر قابل ویرایش نیست.');

            return;
        }

        if ($result === 'unchanged') {
            $this->addError('editSave', 'تغییری برای ذخیره ثبت نشده است.');

            return;
        }

        $this->showEditTask = false;
        $this->activeTaskId = $taskId;
        $this->editingTaskId = null;
        $this->editImages = [];
        session()->flash('notice', $result === 'pending'
            ? 'تغییرات ذخیره شد؛ برنامه‌نویس باید نسخهٔ جدید را بپذیرد.'
            : 'تغییرات تسک ذخیره شد.');
    }

    private function taskSnapshot(Task $task): array
    {
        $task->loadMissing(['checklist', 'attachments']);

        return [
            'revision' => (int) ($task->revision ?? 1),
            'assignee_id' => $task->assignee_id,
            'accepted_revision' => $task->accepted_revision,
            'status' => $task->status,
            'title' => $task->title,
            'description' => $task->description,
            'priority' => $task->priority,
            'due_date' => $task->due_date?->format('Y-m-d'),
            'estimated_hours' => $task->estimated_hours === null ? null : (string) $task->estimated_hours,
            'checklist' => $task->checklist->map(fn (TaskChecklist $item): array => [
                'title' => $item->title,
                'is_done' => $item->is_done,
            ])->values()->all(),
            'attachments' => $task->attachments->map(fn (TaskAttachment $item): array => [
                'kind' => $item->kind,
                'label' => $item->label,
                'path' => $item->path,
            ])->values()->all(),
        ];
    }

    public function openTask(int $id): void
    {
        $task = $this->visibleTasks(Task::query())->findOrFail($id);
        $this->activeTaskId = $task->id;
        $this->nextStatus = $task->status;
        $this->message = '';
    }

    public function claimTask(int $id): void
    {
        abort_unless(auth()->user()->role === 'developer', 403);
        $user = auth()->user();

        $claimed = DB::transaction(function () use ($id, $user): bool {
            $task = Task::query()->lockForUpdate()->findOrFail($id);
            if ($task->assignee_id !== null || ! in_array($task->status, ['todo', 'needs_development'], true)) {
                return false;
            }

            $from = $task->status;
            $task->assignee_id = $user->id;
            $task->status = 'in_progress';
            $task->accepted_revision = max(1, (int) $task->revision);
            $task->save();
            $task->updates()->create([
                'user_id' => $user->id,
                'from_status' => $from === 'in_progress' ? null : $from,
                'to_status' => $from === 'in_progress' ? null : 'in_progress',
                'message' => $user->name.' تسک آزاد و نسخهٔ '.(int) $task->revision.' از مشخصات آن را پذیرفت و مسئول اجرا شد.',
            ]);

            return true;
        });

        if ($claimed) {
            $this->nextStatus = 'in_progress';
            session()->flash('notice', 'تسک به شما واگذار شد و برای برنامه‌نویس‌های دیگر از دسترس خارج شد.');
        } else {
            session()->flash('warning', 'این تسک پیش‌تر توسط شخص دیگری دریافت شده است.');
        }
    }

    public function acceptTaskRevision(int $id): void
    {
        abort_unless(auth()->user()->role === 'developer', 403);
        $user = auth()->user();

        $accepted = DB::transaction(function () use ($id, $user): bool {
            $task = Task::query()->lockForUpdate()->findOrFail($id);
            abort_unless($task->assignee_id === $user->id, 403);
            abort_unless($task->status !== 'accepted', 403);

            $revision = max(1, (int) $task->revision);
            if ((int) $task->accepted_revision === $revision) {
                return false;
            }

            $from = $task->status;
            $task->accepted_revision = $revision;
            $task->status = 'in_progress';
            $task->save();

            DB::table('task_revisions')
                ->where('task_id', $task->id)
                ->where('revision', $revision)
                ->whereNull('accepted_at')
                ->update([
                    'accepted_by' => $user->id,
                    'accepted_at' => now(),
                    'updated_at' => now(),
                ]);

            $task->updates()->create([
                'user_id' => $user->id,
                'from_status' => $from,
                'to_status' => $from === 'in_progress' ? null : 'in_progress',
                'message' => $user->name.' نسخهٔ '.$revision.' از مشخصات تسک را پذیرفت و ادامهٔ کار را تأیید کرد.',
            ]);

            return true;
        });

        session()->flash($accepted ? 'notice' : 'warning', $accepted
            ? 'نسخهٔ جدید پذیرفته شد؛ اکنون می‌توانید اجرای تسک را ادامه دهید.'
            : 'این نسخه قبلاً پذیرفته شده است.');
    }

    public function releaseTask(int $id): void
    {
        abort_unless(auth()->user()->role === 'developer', 403);
        $user = auth()->user();

        DB::transaction(function () use ($id, $user): void {
            $task = Task::query()->lockForUpdate()->findOrFail($id);
            abort_unless($task->assignee_id === $user->id, 403);
            abort_unless($task->status !== 'accepted', 403);

            $from = $task->status;
            $task->assignee_id = null;
            $task->status = 'todo';
            $task->accepted_revision = null;
            $task->save();
            $task->updates()->create([
                'user_id' => $user->id,
                'from_status' => $from === 'todo' ? null : $from,
                'to_status' => $from === 'todo' ? null : 'todo',
                'message' => $user->name.' تسک را آزاد کرد و به فهرست تسک‌های قابل دریافت برگرداند.',
            ]);
        });

        $this->nextStatus = 'todo';
        session()->flash('notice', 'تسک آزاد شد و دوباره برای همهٔ برنامه‌نویس‌ها قابل مشاهده است.');
    }

    public function closeTask(): void
    {
        $this->activeTaskId = null;
    }

    public function removeCreateImage(int $index): void
    {
        unset($this->images[$index]);
        $this->images = array_values($this->images);
    }

    public function removeUpdateImage(int $index): void
    {
        unset($this->updateImages[$index]);
        $this->updateImages = array_values($this->updateImages);
    }

    public function removeEditImage(int $index): void
    {
        unset($this->editImages[$index]);
        $this->editImages = array_values($this->editImages);
    }

    public function attachmentUrl(string $path): string
    {
        return url('/storage/'.ltrim($path, '/'));
    }

    public function attachmentLinkUrl(string $link): string
    {
        $parts = parse_url($link);
        $localHosts = ['localhost', '127.0.0.1', '::1'];

        if (! is_array($parts) || ! isset($parts['host'])) {
            return $link;
        }

        if (in_array(strtolower($parts['host']), $localHosts, true)
            && in_array(strtolower(request()->getHost()), $localHosts, true)) {
            $normalized = request()->getSchemeAndHttpHost().'/'.ltrim($parts['path'] ?? '', '/');

            if (isset($parts['query'])) {
                $normalized .= '?'.$parts['query'];
            }

            if (isset($parts['fragment'])) {
                $normalized .= '#'.$parts['fragment'];
            }

            return $normalized;
        }

        return $link;
    }

    public function acceptTask(int $id): void
    {
        abort_unless(auth()->user()->role === 'employer', 403);
        $task = $this->visibleTasks(Task::query())->findOrFail($id);
        abort_unless($task->status === 'done', 403);

        $task->update(['status' => 'accepted']);
        $task->updates()->create([
            'user_id' => auth()->id(),
            'from_status' => 'done',
            'to_status' => 'accepted',
            'message' => 'کارفرما تحویل تسک را تأیید و تسک را بست.',
        ]);
        $this->nextStatus = 'accepted';
        session()->flash('notice', 'تحویل تأیید شد؛ تسک قفل شد.');
    }

    public function copyDeveloperPrompt(int $id): void
    {
        abort_unless(auth()->user()->role === 'developer', 403);
        $task = $this->visibleTasks(Task::with(['checklist', 'attachments']))->findOrFail($id);
        abort_unless($task->assignee_id === auth()->id() && ! $task->hasPendingRevision(), 403);
        $prompt = $this->taskPromptHeader($task)."\n\nوظیفه تو: این تسک را در پروژه پیاده‌سازی کن. قبل از تغییر، ساختار و فناوری‌های فعلی پروژه را بررسی کن و با الگوهای موجود هماهنگ بمان. همه موارد زیر را انجام بده و پس از اتمام، نتیجه را با شواهد و مسیر فایل‌های تغییرکرده گزارش کن. اگر اطلاعات یا دسترسی لازم نداری، دقیقاً سؤال بپرس و چیزی را حدس نزن.\n\n";
        $prompt .= $this->taskPromptRequirements($task);
        $prompt .= "\n\nمعیار تحویل:\n- هر مورد چک‌لیست را جداگانه بررسی کن.\n- آدرس صفحه و لینک‌های مرتبط را در پیاده‌سازی لحاظ کن.\n- رفتارهای اصلی و حالت‌های خطا را بررسی کن.\n- موارد انجام‌نشده یا محدودیت‌ها را شفاف اعلام کن.\n- در پایان خلاصه تغییرات، فایل‌ها و روش بررسی را بنویس.\n";
        $this->dispatch('copy-task-prompt', prompt: $prompt, message: 'پرامپت اجرای تسک کپی شد.');
    }

    public function copyEmployerPrompt(int $id): void
    {
        abort_unless(auth()->user()->role === 'employer', 403);
        $task = $this->visibleTasks(Task::with(['checklist', 'attachments', 'updates.user']))->findOrFail($id);
        abort_unless(in_array($task->status, ['done', 'accepted'], true), 403);
        $prompt = $this->taskPromptHeader($task)."\n\nنقش تو: بازبین مستقل تحویل هستی. بررسی کن آیا برنامه‌نویس درخواست کارفرما را کامل و درست انجام داده است یا نه. ادعای انجام کار به‌تنهایی مدرک محسوب نمی‌شود. هر مورد را با شواهد قابل مشاهده از صفحه، فایل، کد یا نتیجه اجرا تطبیق بده؛ اگر دسترسی یا مدرک کافی نیست، آن مورد را «قابل بررسی نیست» علامت بزن و حدس نزن.\n\n";
        $prompt .= $this->taskPromptRequirements($task);
        $claims = $task->updates->filter(fn ($update) => $update->to_status === 'done' || $update->user->role === 'developer')->map(fn ($update) => '- '.$update->user->name.' ('.$update->created_at->format('Y-m-d H:i').'): '.$update->message)->implode("\n");
        $prompt .= "\n\nگزارش‌ها و ادعاهای ثبت‌شده در تاریخچه:\n".($claims ?: 'گزارش جداگانه‌ای ثبت نشده است.')."\n\n";
        $prompt .= "روش بررسی:\n1. به صفحه یا لینک‌های ارائه‌شده دسترسی پیدا کن و سناریوهای مرتبط را اجرا کن.\n2. هر نیازمندی و مورد چک‌لیست را جداگانه با نتیجه واقعی تطبیق بده.\n3. اگر URL محیط تحویل، حساب آزمایشی، تصویر یا دسترسی لازم موجود نیست، موارد وابسته را قابل بررسی نیست اعلام کن و آن را نقص قطعی تلقی نکن.\n4. باگ‌ها را با مراحل بازتولید و شدت توضیح بده.\n\nخروجی نهایی را با این ساختار بده: خلاصه نتیجه؛ جدول «مورد درخواستی / شواهد / نتیجه (تأیید، رد، قابل بررسی نیست)»؛ ایرادهای بازتولیدپذیر؛ موارد نیازمند دسترسی یا اطلاعات بیشتر؛ و پیشنهاد نهایی برای پذیرش یا درخواست اصلاح. درباره پرداخت تصمیم قطعی نگیر؛ فقط شواهد بررسی را ارائه کن تا کارفرما تصمیم بگیرد.\n";
        $this->dispatch('copy-task-prompt', prompt: $prompt, message: 'پرامپت بررسی تحویل کپی شد.');
    }

    private function taskPromptHeader(Task $task): string
    {
        return "عنوان تسک: {$task->title}\nوضعیت: {$task->status}\nمسئول اجرا: ".($task->assignee?->name ?? 'آزاد برای دریافت')."\nاولویت: {$task->priority}\nسررسید: ".($task->due_date?->format('Y-m-d') ?? 'تعیین نشده')."\nپیش‌بینی زمان برای انجام این تسک: ".($task->estimatedTimeLabel() ?? 'ثبت نشده');
    }

    private function taskPromptRequirements(Task $task): string
    {
        $description = $task->description ?: 'توضیحات تکمیلی ثبت نشده است.';
        $checklist = $task->checklist->map(fn ($item) => '- '.$item->title)->implode("\n");
        $attachments = $task->attachments->map(function ($item) {
            $url = $item->kind === 'image'
                ? $this->attachmentUrl($item->path)
                : $this->attachmentLinkUrl($item->path);
            return '- '.($item->label ?: 'پیوست').' ('.$item->kind.'): '.$url;
        })->implode("\n");

        return "شرح و خواسته‌های کارفرما:\n{$description}\n\nموارد چک‌لیست:\n".($checklist ?: 'موردی ثبت نشده است.')."\n\nآدرس صفحه و لینک‌های مرتبط:\n".($attachments ?: 'لینکی ثبت نشده است.');
    }

    public function addUpdate(): void
    {
        $data = $this->validate([
            'message' => ['required', 'string', 'max:3000'],
            'nextStatus' => ['required', 'in:todo,in_progress,review,done,blocked,needs_employer_edit,needs_development,needs_task_review'],
            'updateImages' => ['nullable', 'array', 'max:8'],
            'updateImages.*' => ['image', 'max:5120'],
        ]);
        $task = $this->visibleTasks(Task::query())->findOrFail($this->activeTaskId);
        if (auth()->user()->role === 'developer') {
            abort_unless(in_array($this->nextStatus, ['in_progress', 'review', 'done', 'needs_employer_edit', 'needs_task_review'], true), 403);
        }
        $this->authorizeDeveloperAssignment($task);
        abort_unless($task->status !== 'accepted', 403);
        abort_unless(auth()->user()->role !== 'developer' || ! $task->hasPendingRevision(), 403);
        $from = $task->status;
        $task->status = $this->nextStatus;
        $task->save();
        $update = $task->updates()->create([
            'user_id' => auth()->id(),
            'from_status' => $from,
            'to_status' => $from === $this->nextStatus ? null : $this->nextStatus,
            'message' => $data['message'],
        ]);
        foreach ($this->updateImages as $image) {
            $update->attachments()->create([
                'task_id' => $task->id,
                'path' => $image->store('task-files', 'public'),
                'label' => $image->getClientOriginalName(),
                'kind' => 'image',
            ]);
        }
        $this->message = '';
        $this->updateImages = [];
        session()->flash('notice', 'به‌روزرسانی ثبت شد.');
    }

    public function toggleChecklist(int $id): void
    {
        $task = $this->visibleTasks(Task::query())->findOrFail($this->activeTaskId);
        $this->authorizeDeveloperAssignment($task);
        abort_unless($task->status !== 'accepted', 403);
        abort_unless(auth()->user()->role !== 'developer' || ! $task->hasPendingRevision(), 403);
        $item = TaskChecklist::where('task_id', $this->activeTaskId)
            ->where('is_active', true)
            ->findOrFail($id);
        $item->update(['is_done' => ! $item->is_done]);
    }

    private function authorizeDeveloperAssignment(Task $task): void
    {
        if (auth()->user()->role === 'developer') {
            abort_unless($task->assignee_id === auth()->id(), 403);
        }
    }

    private function visibleTasks(Builder $query): Builder
    {
        $user = auth()->user();

        if ($user->role === 'developer') {
            $query->where(function (Builder $scope) use ($user): void {
                $scope->where('assignee_id', $user->id)
                    ->orWhere(function (Builder $open) {
                        $open->whereNull('assignee_id')->whereIn('status', ['todo', 'needs_development']);
                    });
            });
        } elseif ($user->role === 'employer') {
            $query->where('created_by', $user->id);
        }

        return $query;
    }

    public function render()
    {
        $user = auth()->user();
        $query = $this->visibleTasks(Task::query())
            ->with('assignee')
            ->withCount([
                'checklist',
                'checklist as completed_checklist_count' => fn (Builder $checklistQuery) => $checklistQuery->where('is_done', true),
            ])
            ->when($this->search !== '', function (Builder $q) {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $this->search).'%';
                $q->where(fn (Builder $s) => $s->where('title', 'like', $term)->orWhere('description', 'like', $term)->orWhereHas('updates', fn (Builder $u) => $u->where('message', 'like', $term)));
            })
            ->when($this->statusFilter, fn (Builder $q) => $q->where('status', $this->statusFilter))
            ->when($this->priorityFilter, fn (Builder $q) => $q->where('priority', $this->priorityFilter))
            ->when($user->role !== 'developer' && $this->assigneeFilter, fn (Builder $q) => $q->where('assignee_id', $this->assigneeFilter))
            ->when($this->dateFiltersAreValid() && $this->dateFrom !== '', fn (Builder $q) => $q->whereDate('due_date', '>=', $this->dateFrom))
            ->when($this->dateFiltersAreValid() && $this->dateTo !== '', fn (Builder $q) => $q->whereDate('due_date', '<=', $this->dateTo));
        $query = match ($this->sortBy) {
            'oldest' => $query->oldest(), 'due' => $query->orderByRaw('due_date is null')->orderBy('due_date'),
            'priority' => $query->orderByRaw("case priority when 'urgent' then 1 when 'high' then 2 when 'normal' then 3 else 4 end {$this->sortDirection}"),
            'status' => $query->orderByRaw("case status when 'needs_development' then 1 when 'todo' then 2 when 'in_progress' then 3 when 'needs_task_review' then 4 when 'review' then 5 when 'needs_employer_edit' then 6 when 'done' then 7 when 'accepted' then 8 when 'blocked' then 9 else 10 end {$this->sortDirection}"),
            'assignee' => $query->orderByRaw("(select name from users where users.id = tasks.assignee_id) {$this->sortDirection}"),
            'progress' => $query->orderByRaw("case when (select count(*) from task_checklists where task_checklists.task_id = tasks.id and task_checklists.is_active = 1) = 0 then case when status in ('done','accepted') then 100 else 0 end else (select count(*) from task_checklists where task_checklists.task_id = tasks.id and task_checklists.is_active = 1 and task_checklists.is_done = 1) * 100 / (select count(*) from task_checklists where task_checklists.task_id = tasks.id and task_checklists.is_active = 1) end {$this->sortDirection}"),
            default => $query->latest(),
        };
        $tasks = $query->paginate(10);
        $activeTask = $this->activeTaskId ? $this->visibleTasks(Task::with(['creator', 'assignee', 'checklist', 'attachments', 'updates.user', 'updates.attachments']))->find($this->activeTaskId) : null;
        $statsQuery = $this->visibleTasks(Task::query());
        $statusCounts = (clone $statsQuery)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();
        $stats = [
            'total' => (clone $statsQuery)->count(),
            'progress' => (clone $statsQuery)->whereIn('status', ['in_progress', 'review'])->count(),
            'done' => (clone $statsQuery)->whereIn('status', ['done', 'accepted'])->count(),
            'late' => (clone $statsQuery)->whereNotNull('due_date')->whereDate('due_date', '<', today())->whereNotIn('status', ['done', 'accepted'])->count(),
        ];
        return view('livewire.task-board', ['tasks' => $tasks, 'activeTask' => $activeTask, 'stats' => $stats, 'statusCounts' => $statusCounts, 'developers' => User::where('role', 'developer')->get()])->layout('layouts.app');
    }
}
