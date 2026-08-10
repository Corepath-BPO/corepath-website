<?php

namespace Database\Seeders;

use App\Models\GalleryAlbum;
use App\Models\User;
use App\Support\ImageStorage;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

/**
 * Sample albums for "Life at CorePath", with real photo files behind them.
 *
 * The images are drawn here rather than shipped as fixtures: a repository
 * carrying a few megabytes of stock photography to make a demo page look
 * populated is a bad trade. They go through the same upload path as a real
 * photo, so the thumbnails, dimensions, and WebP encoding are all genuine.
 */
class GallerySeeder extends Seeder
{
    /**
     * Brand-adjacent gradients, so the demo page looks like the site rather
     * than like a test fixture.
     *
     * @var list<array{0: array{int, int, int}, 1: array{int, int, int}}>
     */
    private const PALETTES = [
        [[11, 37, 69], [30, 96, 122]],
        [[123, 192, 67], [30, 110, 80]],
        [[27, 60, 96], [123, 192, 67]],
        [[46, 38, 84], [176, 92, 120]],
        [[13, 78, 92], [200, 168, 84]],
        [[70, 32, 48], [214, 122, 84]],
    ];

    public function run(): void
    {
        if (GalleryAlbum::exists()) {
            $this->command?->info('Life at CorePath: albums already exist, leaving them alone.');

            return;
        }

        $author = User::where('is_admin', true)->first();

        $albums = [
            [
                'title' => 'Christmas Party 2025',
                'description' => 'Dinner, games, and far too much karaoke. The whole floor turned out.',
                'event_date' => '2025-12-19',
                'photos' => 9,
                'captions' => ['Opening remarks', 'The raffle', 'Team of the year', 'Karaoke, inevitably'],
            ],
            [
                'title' => 'Team Building — Camotes Islands',
                'description' => 'Two days off the floor: beach games, boat rides, and a lot of sunburn.',
                'event_date' => '2026-04-11',
                'photos' => 8,
                'captions' => ['Morning briefing', 'Beach games', 'The boat over', 'Sunset on day one'],
            ],
            [
                'title' => 'Inside the Office',
                'description' => 'Our workspace — the floor, the meeting rooms, and the coffee that keeps it running.',
                'event_date' => '2026-02-03',
                'photos' => 6,
                'captions' => ['The main floor', 'Meeting room', 'The pantry'],
            ],
            [
                'title' => 'Monthly Town Hall',
                'description' => 'Where the quarter gets explained and the recognition gets handed out.',
                'event_date' => '2026-07-25',
                'photos' => 5,
                'captions' => ['Q2 numbers', 'Recognition awards'],
            ],
        ];

        foreach ($albums as $index => $definition) {
            $this->seedAlbum($definition, $index, $author);
        }

        $this->command?->info('Life at CorePath: seeded '.count($albums).' albums.');
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function seedAlbum(array $definition, int $albumIndex, ?User $author): void
    {
        $album = GalleryAlbum::create([
            'title' => $definition['title'],
            'slug' => GalleryAlbum::uniqueSlug($definition['title']),
            'description' => $definition['description'],
            'event_date' => $definition['event_date'],
            // One album is left as a draft so the published/draft distinction
            // is visible in the admin without anyone having to make it.
            'is_published' => $definition['title'] !== 'Monthly Town Hall',
            'created_by' => $author?->id,
        ]);

        foreach (range(1, $definition['photos']) as $position) {
            // Alternating shapes, because a real album is a mix of landscape,
            // portrait, and square -- which is what the masonry grid is for.
            [$width, $height] = match ($position % 3) {
                0 => [1400, 1400],
                1 => [1800, 1200],
                default => [1200, 1600],
            };

            $file = $this->drawPhoto(
                $width,
                $height,
                self::PALETTES[($albumIndex * 2 + $position) % count(self::PALETTES)],
                Carbon::parse($definition['event_date'])->format('M Y'),
            );

            $stored = ImageStorage::storeWithThumbnail($file, 'gallery', 'gallery-thumbs');

            $album->images()->create([
                ...$stored,
                'caption' => $definition['captions'][$position - 1] ?? null,
                'sort_order' => $position,
            ]);

            @unlink($file->getPathname());
        }
    }

    /**
     * Draw a gradient photo to a temporary file and hand it back as an upload.
     *
     * @param  array{0: array{int, int, int}, 1: array{int, int, int}}  $palette
     */
    private function drawPhoto(int $width, int $height, array $palette, string $label): UploadedFile
    {
        $canvas = imagecreatetruecolor($width, $height);
        [$from, $to] = $palette;

        // A diagonal gradient, drawn a row at a time. Cheap, and enough to
        // make each photo distinguishable from the next at thumbnail size.
        for ($y = 0; $y < $height; $y++) {
            $ratio = $y / max(1, $height - 1);
            $color = imagecolorallocate(
                $canvas,
                (int) ($from[0] + ($to[0] - $from[0]) * $ratio),
                (int) ($from[1] + ($to[1] - $from[1]) * $ratio),
                (int) ($from[2] + ($to[2] - $from[2]) * $ratio),
            );
            imagefilledrectangle($canvas, 0, $y, $width, $y, $color);
        }

        // A few translucent circles so the thumbnails are not flat bands.
        $highlight = imagecolorallocatealpha($canvas, 255, 255, 255, 105);
        foreach ([[0.25, 0.3, 0.22], [0.7, 0.65, 0.16], [0.5, 0.15, 0.1]] as [$x, $y, $size]) {
            imagefilledellipse(
                $canvas,
                (int) ($width * $x),
                (int) ($height * $y),
                (int) ($width * $size),
                (int) ($width * $size),
                $highlight,
            );
        }

        $text = imagecolorallocate($canvas, 255, 255, 255);
        imagestring($canvas, 5, (int) ($width * 0.06), (int) ($height * 0.86), $label, $text);

        $path = tempnam(sys_get_temp_dir(), 'gallery').'.jpg';
        imagejpeg($canvas, $path, 88);
        imagedestroy($canvas);

        // Marked as a test upload so the constructor skips is_uploaded_file(),
        // which is only ever true inside a real request.
        return new UploadedFile($path, basename($path), 'image/jpeg', null, true);
    }
}
