<?php

namespace App\Services;

use App\Models\Site;
use App\Support\LinkClassifier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Turns the raw form submission into a Site + Source rows.
 * Nothing is read or fetched here; extraction is a later, queued step.
 */
class SiteIntake
{
    /**
     * @param  array<string,mixed>  $data  validated form data
     * @param  string[]  $links  raw links from the textarea
     * @param  UploadedFile[]  $files
     */
    public function create(string $ownerToken, array $data, array $links, ?string $gbpUrl, array $files): Site
    {
        $site = DB::transaction(function () use ($ownerToken, $data, $links, $gbpUrl) {
            $site = Site::create([
                'owner_token' => $ownerToken,
                'business_name' => trim((string) ($data['business_name'] ?? '')) ?: 'Untitled business',
                'city' => trim((string) ($data['city'] ?? '')) ?: null,
                'status' => 'draft',
                'status_message' => 'Waiting to start',
            ]);

            $seen = [];
            $all = $links;
            if (filled($gbpUrl)) {
                array_unshift($all, $gbpUrl);
            }

            foreach ($all as $raw) {
                $url = LinkClassifier::normalize($raw);
                if ($url === null || isset($seen[strtolower($url)])) {
                    continue;
                }
                $seen[strtolower($url)] = true;

                [$type, $label] = LinkClassifier::classify($url);
                // A link given in the dedicated Google Business field is always a GBP source.
                if (filled($gbpUrl) && $raw === $gbpUrl) {
                    [$type, $label] = ['gbp', 'google-business'];
                }

                $site->sources()->create([
                    'type' => $type,
                    'label' => $label,
                    'url' => $url,
                    'status' => 'pending',
                ]);
            }

            return $site;
        });

        foreach ($files as $file) {
            $this->storeFile($site, $file);
        }

        return $site;
    }

    private function storeFile(Site $site, UploadedFile $file): void
    {
        $path = $file->store('sites/'.$site->uuid);

        $site->sources()->create([
            'type' => 'file',
            'label' => Str::limit($file->getClientOriginalName(), 200, ''),
            'file_path' => $path,
            'mime' => $file->getMimeType(),
            'status' => 'pending',
        ]);
    }
}
