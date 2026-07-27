<?php

namespace App\Console\Commands;

use App\Models\JobPosting;
use App\Models\PartnerLogo;
use App\Models\User;
use App\Support\ImageStorage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Throwable;

#[Signature('images:optimize {--dry-run : Report what would change without writing anything}')]
#[Description('Re-encode previously uploaded images on the public disk as optimized WebP.')]
class OptimizeStoredImages extends Command
{
    /**
     * The models and columns holding public image paths.
     *
     * @var array<class-string<Model>, string>
     */
    private const TARGETS = [
        User::class => 'photo_path',
        PartnerLogo::class => 'logo_path',
        JobPosting::class => 'banner_path',
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $disk = Storage::disk('public');
        $rows = [];
        $bytesBefore = 0;
        $bytesAfter = 0;
        $failed = 0;

        foreach (self::TARGETS as $model => $column) {
            foreach ($model::query()->whereNotNull($column)->lazyById() as $record) {
                if (! $this->needsOptimizing($record->{$column})) {
                    continue;
                }

                $diskPath = ImageStorage::toDiskPath($record->{$column});
                $before = $disk->size($diskPath);
                $bytesBefore += $before;

                if ($dryRun) {
                    $rows[] = [class_basename($model), $diskPath, $this->formatBytes($before), '—'];

                    continue;
                }

                try {
                    $optimized = ImageStorage::optimizeStored($record->{$column});
                } catch (Throwable $e) {
                    $this->components->error("{$diskPath}: {$e->getMessage()}");
                    $failed++;

                    continue;
                }

                $record->forceFill([$column => $optimized])->save();

                $after = $disk->size(ImageStorage::toDiskPath($optimized));
                $bytesAfter += $after;
                $rows[] = [class_basename($model), $diskPath, $this->formatBytes($before), $this->formatBytes($after)];
            }
        }

        if ($rows === []) {
            $this->components->info('No stored images need optimizing.');

            return self::SUCCESS;
        }

        $this->table(['Model', 'Original path', 'Before', 'After'], $rows);

        if ($dryRun) {
            $this->components->info(count($rows).' image(s) would be re-encoded, currently '.$this->formatBytes($bytesBefore).'.');

            return self::SUCCESS;
        }

        $this->components->info(count($rows).' image(s) re-encoded, '.$this->formatBytes($bytesBefore).' to '.$this->formatBytes($bytesAfter).', saving '.$this->formatBytes($bytesBefore - $bytesAfter).'.');

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Determine whether a stored image is a raster file that is not already WebP.
     */
    private function needsOptimizing(?string $publicPath): bool
    {
        if ($publicPath === null || ! str_starts_with($publicPath, '/storage/')) {
            return false;
        }

        $diskPath = ImageStorage::toDiskPath($publicPath);

        if (! array_key_exists(dirname($diskPath), ImageStorage::BOUNDS)) {
            return false;
        }

        if (in_array(strtolower(pathinfo($diskPath, PATHINFO_EXTENSION)), ['webp', 'svg'], true)) {
            return false;
        }

        return Storage::disk('public')->exists($diskPath);
    }

    /**
     * Render a byte count in the largest sensible unit.
     */
    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }

        $units = ['KB', 'MB', 'GB'];
        $value = $bytes / 1024;
        $unit = 0;

        while ($value >= 1024 && $unit < count($units) - 1) {
            $value /= 1024;
            $unit++;
        }

        return round($value, 1).' '.$units[$unit];
    }
}
