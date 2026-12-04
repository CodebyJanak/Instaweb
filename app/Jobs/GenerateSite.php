<?php

namespace App\Jobs;

use App\Models\Site;
use App\Services\Generation\SiteGenerator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

/** Writes the website sections from the verified facts. */
class GenerateSite implements ShouldQueue
{
    use Queueable;

    public int $timeout = 280;

    public int $tries = 1;

    public function __construct(public int $siteId)
    {
    }

    public function handle(SiteGenerator $generator): void
    {
        $site = Site::find($this->siteId);
        if (! $site) {
            return;
        }

        try {
            $generator->generate($site);
        } catch (Throwable $e) {
            report($e);
            $site->setStatus('failed', Str::limit($e->getMessage(), 240, ''));
        }
    }

    public function failed(Throwable $e): void
    {
        Site::find($this->siteId)?->setStatus('failed', Str::limit($e->getMessage(), 240, ''));
    }
}
