<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdSpace extends Model
{
    protected $table = 'adspaces';

    protected $fillable = ['blog_id', 'label', 'placement_key', 'page_type', 'description', 'is_active'];

    public function adCodes() { return $this->hasMany(AdCode::class, 'adspace_id'); }
}
