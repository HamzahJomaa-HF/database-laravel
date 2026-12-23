<?php

namespace App\Console\Commands;

use App\Support\Venues;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Fills activities.parent_venue from config/venues.php. Venues not in the list are left as they are. */
class SyncParentVenues extends Command
{
    protected $signature = 'venues:sync-parents';

    protected $description = 'Set the parent venue of existing activities from config/venues.php';

    public function handle(): int
    {
        $updated = 0;

        foreach (DB::table('activities')->whereNotNull('venue')->where('venue', '!=', '')->distinct()->pluck('venue') as $venue) {
            $parent = Venues::parentOf($venue);

            if ($parent === null) {
                $this->warn("Not in the list: {$venue}");
                continue;
            }

            $updated += DB::table('activities')->where('venue', $venue)
                ->where(fn ($q) => $q->whereNull('parent_venue')->orWhere('parent_venue', '!=', $parent))
                ->update(['parent_venue' => $parent]);
        }

        $this->info("Parent venue set on {$updated} activities.");

        return self::SUCCESS;
    }
}
