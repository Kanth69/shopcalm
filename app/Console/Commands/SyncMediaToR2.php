<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class SyncMediaToR2 extends Command
{
    protected $signature = 'media:sync-r2 {--dry-run : List files without uploading}';
    protected $description = 'Upload existing storage/app/public media and public/images/stickers to Cloudflare R2';

    public function handle(): int
    {
        if (empty(config('filesystems.disks.r2.key')) || empty(config('filesystems.disks.r2.secret')) || empty(config('filesystems.disks.r2.endpoint'))) {
            $this->error('R2 credentials are missing. Set R2_ACCESS_KEY_ID, R2_SECRET_ACCESS_KEY, R2_BUCKET, R2_ENDPOINT, and R2_URL in .env first.');
            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $r2 = Storage::disk('r2');
        $uploaded = 0;
        $skipped = 0;

        // 1. Sync storage/app/public files
        $publicDisk = Storage::disk('public');
        foreach ($publicDisk->allFiles() as $relativePath) {
            if ($relativePath === '.gitignore') {
                continue;
            }
            if ($r2->exists($relativePath)) {
                $skipped++;
                continue;
            }
            if ($dryRun) {
                $this->line("[DRY RUN] Would upload: {$relativePath}");
                $uploaded++;
                continue;
            }
            $ok = $r2->put($relativePath, $publicDisk->get($relativePath), 'public');
            if (!$ok) {
                $this->error("Failed to upload: {$relativePath} (check R2 token Write permissions)");
                return self::FAILURE;
            }
            $this->info("Uploaded: {$relativePath}");
            $uploaded++;
        }

        // 2. Sync public/images/stickers/*.webp
        $stickerDir = public_path('images/stickers');
        if (File::isDirectory($stickerDir)) {
            foreach (File::files($stickerDir) as $file) {
                $targetKey = 'stickers/' . $file->getFilename();
                if ($r2->exists($targetKey)) {
                    $skipped++;
                    continue;
                }
                if ($dryRun) {
                    $this->line("[DRY RUN] Would upload: {$targetKey}");
                    $uploaded++;
                    continue;
                }
                $ok = $r2->put($targetKey, File::get($file->getPathname()), 'public');
                if (!$ok) {
                    $this->error("Failed to upload: {$targetKey} (check R2 token Write permissions)");
                    return self::FAILURE;
                }
                $this->info("Uploaded: {$targetKey}");
                $uploaded++;
            }
        }

        $this->newLine();
        $this->info("R2 sync complete. Uploaded: {$uploaded}, Already present: {$skipped}");
        return self::SUCCESS;
    }
}
