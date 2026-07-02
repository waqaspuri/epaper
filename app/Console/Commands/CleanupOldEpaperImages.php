<?php

namespace App\Console\Commands;

use App\Models\Epaper;
use App\Models\EpaperLink;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class CleanupOldEpaperImages extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'epaper:cleanup-old-images';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove epaper images and large images older than 6 months, keeping recent ones';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting cleanup of old epaper images...');

        // Calculate the cutoff date (6 months ago)
        $cutoffDate = Carbon::now()->subMonths(6);
        
        $this->info("Cutoff date: {$cutoffDate->toDateString()}");

        // Find epapers older than 6 months
        $oldEpapers = Epaper::where('datetime', '<', $cutoffDate)->get();
        
        $this->info("Found {$oldEpapers->count()} epaper records older than 6 months");

        $deletedImages = 0;
        $deletedLargeImages = 0;
        $keptImages = 0;

        foreach ($oldEpapers as $epaper) {
            // Check if this epaper has any associated links that are still recent
            $hasRecentLinks = $epaper->epaperLinks()
                ->whereHas('mainPaper', function($query) use ($cutoffDate) {
                    $query->where('datetime', '>=', $cutoffDate);
                })
                ->exists();

            // Skip deletion if there are recent links associated
            if ($hasRecentLinks) {
                $this->line("Keeping epaper {$epaper->id} ({$epaper->image}) - has recent associations");
                $keptImages++;
                continue;
            }

            // Delete the main epaper image
            if ($epaper->image) {
                $imagePath = "images/e-paper/{$epaper->image}";
                if (Storage::disk('public')->exists($imagePath)) {
                    Storage::disk('public')->delete($imagePath);
                    $deletedImages++;
                    $this->line("Deleted: {$imagePath}");
                }

                // Delete the large version if it exists
                $largeImagePath = "images/e-paper-larg/{$epaper->image}";
                if (Storage::disk('public')->exists($largeImagePath)) {
                    Storage::disk('public')->delete($largeImagePath);
                    $deletedLargeImages++;
                    $this->line("Deleted: {$largeImagePath}");
                }
            }
        }

        $this->info('Cleanup completed!');
        $this->info("Images deleted: {$deletedImages}");
        $this->info("Large images deleted: {$deletedLargeImages}");
        $this->info("Images kept: {$keptImages}");

        return Command::SUCCESS;
    }
}
