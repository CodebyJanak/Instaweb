<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Site extends Model
{
    public const STATUSES = [
        'draft', 'resolving', 'extracting', 'needs_input', 'generating', 'ready', 'published', 'failed',
    ];

    protected $fillable = [
        'owner_token', 'business_name', 'city', 'status', 'status_message',
        'candidate', 'slug', 'theme', 'published_at',
    ];

    protected $casts = [
        'candidate' => 'array',
        'published_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Site $site) {
            $site->uuid ??= (string) Str::uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function sources(): HasMany
    {
        return $this->hasMany(Source::class);
    }

    public function facts(): HasMany
    {
        return $this->hasMany(Fact::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class)->orderBy('position');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    public function openQuestions(): HasMany
    {
        return $this->questions()->whereNull('resolved_at');
    }

    public function setStatus(string $status, ?string $message = null): void
    {
        $this->update(['status' => $status, 'status_message' => $message]);
    }

    public function isPublished(): bool
    {
        return $this->status === 'published' && $this->slug !== null;
    }
}
