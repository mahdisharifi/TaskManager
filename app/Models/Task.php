<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    protected $fillable = ['title', 'description', 'status', 'priority', 'due_date', 'estimated_hours', 'created_by', 'assignee_id'];
    protected function casts(): array { return ['due_date' => 'date', 'estimated_hours' => 'decimal:2', 'revision' => 'integer', 'accepted_revision' => 'integer']; }

    public function hasPendingRevision(): bool
    {
        return $this->assignee_id !== null
            && (int) $this->accepted_revision !== (int) $this->revision;
    }

    public function estimatedTimeLabel(): ?string
    {
        if ($this->estimated_hours === null) {
            return null;
        }

        $hours = rtrim(rtrim(number_format((float) $this->estimated_hours, 2, '.', ''), '0'), '.');

        return strtr($hours, [
            '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
            '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹', '.' => '٫',
        ]).' ساعت';
    }

    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assignee_id'); }
    public function updates(): HasMany { return $this->hasMany(TaskUpdate::class)->latest(); }
    public function checklist(): HasMany { return $this->hasMany(TaskChecklist::class)->where('is_active', true)->orderBy('position'); }
    public function attachments(): HasMany { return $this->hasMany(TaskAttachment::class)->whereNull('task_update_id')->where('is_active', true); }
}
