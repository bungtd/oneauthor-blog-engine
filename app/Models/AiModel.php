<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiModel extends Model
{
    protected $table = 'ai_models';

    protected $fillable = [
        'provider_id', 'model_name', 'display_name', 'context_window', 'is_default', 'status',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'context_window' => 'integer',
    ];

    public function provider(): BelongsTo { return $this->belongsTo(AiProvider::class, 'provider_id'); }
}
