<?php

namespace App\Http\Controllers\Admin;

use App\Enums\HrMetric;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Support\HrAnalytics;
use App\Support\HrBreakdown;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The records behind one slice of one HR chart.
 *
 * Reached from the dashboard: a chart answers "how many", and HR then needs
 * the names. The filter chips are the chart's own rows, counts and all, so
 * the page always adds up to the slice it was opened from.
 */
class HrBreakdownController extends Controller
{
    public function __invoke(Request $request, HrMetric $metric): Response
    {
        $departmentId = $request->integer('department') ?: null;

        // The whole analytics payload rather than just this metric's rows:
        // it is one pass over the workforce either way, and the scope wording
        // and the chip counts both have to come from the same figures the
        // chart was drawn from.
        $analytics = HrAnalytics::for($departmentId);
        $buckets = $this->buckets($metric, $analytics);

        $bucket = $this->resolveBucket($request->string('bucket')->toString() ?: null, $metric, $buckets);

        return Inertia::render('admin/hr/Breakdown', [
            'metric' => [
                'value' => $metric->value,
                'label' => $metric->label(),
                'bucketLabel' => $metric->bucketLabel(),
                'description' => $metric->description(),
            ],
            'bucket' => $bucket,
            'buckets' => $buckets,
            'breakdown' => HrBreakdown::for($metric, $bucket, $departmentId),
            'scope' => $analytics['scope'],
            'departmentOptions' => Department::query()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Department $department): array => [
                    'value' => (string) $department->id,
                    'label' => $department->name,
                ])
                ->all(),
        ]);
    }

    /**
     * The chart's own rows, as selectable buckets.
     *
     * Zero-count buckets are kept rather than dropped: "nobody is 55 or over"
     * is an answer, and a chip that disappears when it empties looks like a
     * band that was never offered.
     *
     * @param  array<string, mixed>  $analytics
     * @return list<array{key: string, label: string, value: float}>
     */
    private function buckets(HrMetric $metric, array $analytics): array
    {
        return collect(data_get($analytics, $metric->rowsPath(), []))
            ->map(fn (array $row): array => [
                'key' => (string) $row['key'],
                'label' => (string) $row['label'],
                // Hires and departures are two series on one quarter, and the
                // list holds both, so the chip counts the movements together.
                'value' => (float) ($row['value'] ?? ($row['hired'] ?? 0) + ($row['left'] ?? 0)),
            ])
            ->values()
            ->all();
    }

    /**
     * The bucket to list, having checked it is one this chart actually drew.
     *
     * An unknown bucket falls back to the whole metric rather than 404ing: a
     * link written down before a department was renamed should still land on
     * something readable.
     *
     * @param  list<array{key: string, label: string, value: float}>  $buckets
     */
    private function resolveBucket(?string $requested, HrMetric $metric, array $buckets): ?string
    {
        $keys = array_column($buckets, 'key');

        if ($requested !== null && in_array($requested, $keys, true)) {
            return $requested;
        }

        return $metric->defaultsToLatestBucket() ? (end($keys) ?: null) : null;
    }
}
