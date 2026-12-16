<?php

namespace App\Console\Commands;

use App\Models\DigitalProduct;
use App\Models\Job;
use App\Models\OpportunityCandidate;
use App\Models\ProfessionalService;
use App\Services\ListingContactExtractor;
use Illuminate\Console\Command;

class ExtractListingContacts extends Command
{
    protected $signature = 'feeds:extract-contacts {--dry-run : Count only, change nothing} {--dismiss-queue : Dismiss queued crawled records that have no direct contact}';
    protected $description = 'Find the email, phone or WhatsApp posters published in crawled listings';

    public function handle(ListingContactExtractor $extractor): int
    {
        $dry = (bool) $this->option('dry-run');

        foreach ([Job::class => 'jobs', ProfessionalService::class => 'services', DigitalProduct::class => 'products'] as $model => $label) {
            $found = 0;
            $total = 0;
            $model::where('listing_origin', '!=', 'native')->chunkById(300, function ($rows) use ($extractor, $dry, &$found, &$total) {
                foreach ($rows as $row) {
                    $total++;
                    $metadata = $extractor->enrich($row->source_metadata ?? [], $row->description);
                    if ($metadata === null) {
                        continue;
                    }
                    $found++;
                    if (!$dry) {
                        $changes = ['source_metadata' => $metadata];
                        if ($row instanceof Job) {
                            // Paused only for lacking a contact: it can go live again now.
                            $changes['has_contact'] = true;
                            if ($row->status === 'paused') {
                                $changes['status'] = 'active';
                            }
                        }
                        $row->forceFill($changes)->saveQuietly();
                    }
                }
            });
            $this->line("{$label}: {$found} of {$total} crawled listings have a direct contact");
        }

        if ($this->option('dismiss-queue')) {
            $dismissed = 0;
            OpportunityCandidate::where('status', 'pending')->chunkById(300, function ($rows) use ($extractor, $dry, &$dismissed) {
                foreach ($rows as $row) {
                    if ($extractor->extract(($row->payload['description'] ?? '') . ' ' . $row->summary)) {
                        continue;
                    }
                    $dismissed++;
                    if (!$dry) {
                        $row->update(['status' => 'rejected', 'review_note' => 'Dismissed automatically: no direct email, phone or WhatsApp in the listing.']);
                    }
                }
            });
            $this->line("queue: {$dismissed} pending records without direct contact " . ($dry ? 'would be dismissed' : 'dismissed'));
        }

        return 0;
    }
}
