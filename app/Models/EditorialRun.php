<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EditorialRun extends Model
{
    protected $table = 'editorial_runs';
    protected $fillable = ['blog_id', 'run_type', 'status', 'started_at', 'completed_at', 'summary_json', 'error_message'];
    protected $casts = ['summary_json' => 'array', 'started_at' => 'datetime', 'completed_at' => 'datetime'];
}
