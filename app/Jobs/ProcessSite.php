<?php

namespace App\Jobs;

use App\Models\Site;
use App\Services\SitePipeline;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

/**
 * Runs the build pipeline for one site. Dispatched on intake and again after each answered question.
 * When every fact is verified and no question is open, it hands over to GenerateSite.
 */
class ProcessSite implements ShouldQueue
{
    use Queueable;

    public int $timeout = 280;

    public int $tries = 1;

    public function __construct(public int $siteId)
    {
    }

    public function handle(SitePipeline $pipeline): void
    {
        $site = Site::find($this->siteId);
        if (! $site) {
            return;
        }

        try {
            $pipeline->run($site);

            $site->refresh();
            if ($site->status === 'generating') {
                GenerateSite::dispatch($site->id);
            }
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
