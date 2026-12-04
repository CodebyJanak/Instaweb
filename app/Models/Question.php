<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Question extends Model
{
    protected $fillable = ['site_id', 'kind', 'field', 'prompt', 'options', 'answer', 'resolved_at'];

    protected $casts = [
        'options' => 'array',
        'resolved_at' => 'datetime',
    ];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function isResolved(): bool
    {
        return $this->resolved_at !== null;
    }
}
