<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fact extends Model
{
    /** If two sources give different values for these, we must ask the user (never pick silently). */
    public const CONFLICT_FIELDS = ['phone', 'whatsapp', 'email', 'address', 'hours', 'year_established'];

    /** Single-value fields where a slightly different wording is not worth a question: first one wins. */
    public const SOFT_FIELDS = ['business_name', 'category', 'tagline', 'website'];

    /** Fields that may hold many values (one fact per item). */
    public const MULTI_FIELDS = ['service', 'price', 'social', 'about', 'review', 'faq'];

    public const FIELDS = [
        'business_name', 'category', 'tagline', 'website', 'phone', 'whatsapp', 'email', 'address', 'hours',
        'year_established', 'service', 'price', 'social', 'about', 'review', 'faq',
    ];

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
