<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdCode extends Model
{
    protected $table = 'ad_codes';

    protected $fillable = [
        'blog_id', 'adspace_id', 'page_type', 'page_id', 'category_id',
        'provider', 'device', 'ad_code', 'status', 'start_at', 'end_at', 'notes',
    ];

    protected function casts(): array
    {
        return ['start_at' => 'datetime', 'end_at' => 'datetime'];
    }

    public function adSpace() { return $this->belongsTo(AdSpace::class, 'adspace_id'); }
}
