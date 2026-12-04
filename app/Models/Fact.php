<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fact extends Model
{
    /** Fields where only ONE value can be true; two different values = conflict. */
    public const SINGLE_VALUE_FIELDS = ['phone', 'email', 'address', 'hours', 'tagline', 'whatsapp'];

    /** Fields that may hold many values (one fact per item). */
    public const MULTI_VALUE_FIELDS = ['service', 'price', 'social', 'about', 'review', 'photo', 'faq'];

    protected $fillable = ['site_id', 'source_id', 'field', 'value', 'status', 'evidence'];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    /** Facts the generator is allowed to use. */
    public function scopeUsable($query)
    {
        return $query->whereIn('status', ['auto', 'confirmed']);
    }
}
