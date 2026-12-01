<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminCommandPreset extends Model
{
    protected $fillable = ['name', 'command', 'parameters', 'created_by', 'is_enabled'];

    protected function casts(): array
    {
        return [
            'parameters' => 'array',
            'is_enabled' => 'boolean',
        ];
    }
}
