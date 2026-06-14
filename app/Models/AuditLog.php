<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $table = 'audit_logs';

    protected $fillable = [
        'blog_id', 'user_id', 'action', 'subject_type',
        'subject_id', 'data_json',
    ];

    /**
     * Accessor: derive a human-readable description from data_json or action.
     */
    public function getDescriptionAttribute(): string
    {
        if ($this->data_json) {
            $data = json_decode($this->data_json, true);
            if (is_array($data) && isset($data['description'])) {
                return $data['description'];
            }
        }
        return $this->action;
    }

    public function blog(): BelongsTo { return $this->belongsTo(Blog::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
