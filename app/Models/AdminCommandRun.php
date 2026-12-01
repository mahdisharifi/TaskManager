<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AdminCommandRun extends Model { protected $fillable = ['user_id', 'command', 'display_name', 'output', 'exit_code']; public function user() { return $this->belongsTo(User::class); } }
