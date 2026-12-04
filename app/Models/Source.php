<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Source extends Model
{
    protected $fillable = [
        'site_id', 'type', 'label', 'url', 'file_path', 'mime', 'status', 'raw_text', 'error',
    ];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function facts(): HasMany
    {
        return $this->hasMany(Fact::class);
    }
}
