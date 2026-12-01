<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class TaskChecklist extends Model { protected $fillable = ['task_id', 'title', 'is_done', 'position', 'is_active']; protected function casts(): array { return ['is_done' => 'boolean', 'is_active' => 'boolean']; } }
