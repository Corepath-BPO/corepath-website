<?php

namespace App\Support;

use App\Models\Kpi;
use App\Models\Position;

/**
 * KPIs shaped for the screens that show them.
 *
 * Four places render the same list -- the position's own KPI page, the
 * position's job description, HR's staff record, and the employee's 201 File
 * -- and an employee reading a different target from the one HR is holding
 * them to is worse than no target at all.
 */
class KpiPayload
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function forPosition(?Position $position): array
    {
        // An employee between roles has no position, and an empty scorecard is
        // the honest answer rather than an error.
        if ($position === null) {
            return [];
        }

        return $position->kpis()
            ->get()
            ->map(fn (Kpi $kpi): array => self::present($kpi))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public static function present(Kpi $kpi): array
    {
        return [
            'id' => $kpi->id,
            'name' => $kpi->name,
            'description' => $kpi->description,
            'target' => $kpi->target,
            // The number for arithmetic (the running total on the manage page)
            // and the string for reading. Formatting it here keeps "12.5%" and
            // "20%" from being decided differently on each of the four screens.
            'weight' => (float) $kpi->weight,
            'weight_label' => self::formatWeight((float) $kpi->weight),
        ];
    }

    /**
     * A weight without its trailing zeros: 20%, not 20.00%.
     */
    private static function formatWeight(float $weight): string
    {
        return rtrim(rtrim(number_format($weight, 2), '0'), '.').'%';
    }
}
