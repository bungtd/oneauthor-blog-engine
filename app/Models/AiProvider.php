<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiProvider extends Model
{
    protected $table = 'ai_providers';

    protected $fillable = [
        'name', 'slug', 'type', 'base_url', 'api_key', 'status', 'config_json',
    ];

    protected $casts = [
        'config_json' => 'array',
    ];

    protected $hidden = ['api_key'];

    public function models(): HasMany { return $this->hasMany(AiModel::class, 'provider_id'); }
    public function articleRuns(): HasMany { return $this->hasMany(AiArticleRun::class, 'provider_id'); }

    public function getDecryptedApiKey(): ?string
    {
        if (empty($this->api_key)) {
            return null;
        }
        try {
            return decrypt($this->api_key);
        } catch (\Throwable) {
            return null;
        }
    }

    public function setApiKeyAttribute(?string $value): void
    {
        if (empty($value)) {
            $this->attributes['api_key'] = null;
            return;
        }
        $this->attributes['api_key'] = encrypt($value);
    }
}
