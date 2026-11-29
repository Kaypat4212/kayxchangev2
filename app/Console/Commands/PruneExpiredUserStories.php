<?php

namespace App\Console\Commands;

use App\Models\UserStory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneExpiredUserStories extends Command
{
    protected $signature = 'stories:prune-expired';
    protected $description = 'Delete expired user story images and records';

    public function handle(): int
    {
        UserStory::where('status', 'approved')->where('expires_at', '<=', now())->chunkById(100, function ($stories): void {
            foreach ($stories as $story) {
                Storage::disk('local')->delete($story->image_path);
                $story->delete();
            }
        });

        return self::SUCCESS;
    }
}
