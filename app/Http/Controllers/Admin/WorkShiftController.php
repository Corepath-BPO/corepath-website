<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWorkShiftRequest;
use App\Models\WorkShift;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The schedules punches are measured against.
 *
 * Kept as a short list HR maintains by hand rather than generated: a company
 * runs a handful of shifts, and the DST pair is two of them.
 */
class WorkShiftController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/shifts/Index', [
            'shifts' => WorkShift::query()
                ->withCount('assignments')
                ->orderBy('starts_at')
                ->orderBy('name')
                ->get()
                ->map(fn (WorkShift $shift): array => self::payload($shift))
                ->all(),
        ]);
    }

    public function store(StoreWorkShiftRequest $request): RedirectResponse
    {
        WorkShift::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Shift created.')]);

        return back();
    }

    public function update(StoreWorkShiftRequest $request, WorkShift $workShift): RedirectResponse
    {
        // Editing the times re-judges every day this shift already covers.
        // That is the point when a start time was typed wrong, and it is why
        // the DST change is a second shift rather than an edit to this one --
        // see the assignments migration.
        $workShift->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Shift updated.')]);

        return back();
    }

    public function destroy(WorkShift $workShift): RedirectResponse
    {
        // A shift that has judged a punch is never deleted: the days it
        // judged would lose their schedule and silently stop reporting
        // lateness. Retiring it keeps the history and takes it off the picker.
        if ($workShift->assignments()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('This shift has been assigned to staff. Retire it instead so the days it already covers keep their schedule.'),
            ]);

            return back();
        }

        $workShift->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Shift removed.')]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    public static function payload(WorkShift $shift): array
    {
        return [
            'id' => $shift->id,
            'name' => $shift->name,
            // H:i for the form, and the spoken window for the table.
            'starts_at' => substr($shift->starts_at, 0, 5),
            'ends_at' => substr($shift->ends_at, 0, 5),
            'window' => $shift->window(),
            'break_minutes' => $shift->break_minutes,
            'span_minutes' => $shift->spanMinutes(),
            'is_overnight' => $shift->isOvernight(),
            'is_active' => $shift->is_active,
            'assignments_count' => $shift->assignments_count ?? $shift->assignments()->count(),
        ];
    }
}
