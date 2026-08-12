<?php

namespace App\Http\Controllers;

use App\Models\Award;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public Wall of Fame.
 *
 * Only published awards are here, and an award is published only after HR has
 * recorded the recipient's consent -- see Admin\WallOfFameController.
 */
class WallOfFameController extends Controller
{
    public function __invoke(): Response
    {
        $awards = Award::query()
            ->published()
            ->with(['employee.user:id,name,photo_path'])
            ->inWallOrder()
            ->get();

        return Inertia::render('public/WallOfFame', [
            // The page leads with the most recent honoree.
            'latest' => $awards->first() !== null ? $this->card($awards->first()) : null,
            'years' => $this->byYear($awards->skip(1)),
            'total' => $awards->count(),
        ]);
    }

    /**
     * The rest of the wall, newest year first.
     *
     * @param  Collection<int, Award>  $awards
     * @return list<array{year: int, awards: list<array<string, mixed>>}>
     */
    private function byYear(Collection $awards): array
    {
        return $awards
            ->groupBy(fn (Award $award): int => $award->awarded_on->year)
            ->map(fn (Collection $group, int|string $year): array => [
                'year' => (int) $year,
                'awards' => $group->map(fn (Award $award): array => $this->card($award))->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function card(Award $award): array
    {
        return [
            'id' => $award->id,
            'name' => $award->recipient_name,
            'role' => $award->recipient_title,
            'title' => $award->title(),
            'period' => $award->periodLabel(),
            'citation' => $award->citation,
            'photo' => $award->photo(),
        ];
    }
}
