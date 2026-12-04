<?php

namespace App\Jobs;

use App\Models\Site;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Entry point of the build pipeline for one site.
 * Intake (this phase) only moves the site into "extracting";
 * the extraction and generation stages are attached here in the next phases.
 */
class ProcessSite implements ShouldQueue
{
    use Queueable;

    public int $timeout = 280;

    public int $tries = 1;

    public function __construct(public int $siteId)
    {
    }

    public function handle(): void
    {
        $site = Site::find($this->siteId);
        if (! $site) {
            return;
        }

        $site->setStatus('extracting', 'Reading your sources...');
    }
}
