<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreKpiRequest;
use App\Models\Kpi;
use App\Models\Position;
use App\Support\KpiPayload;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Defining what a position is measured on.
 *
 * Every action authorises through App\Policies\KpiPolicy. Route-level module
 * access already keeps non-HR admins out -- these routes are named under
 * "positions", which Module::Hr claims -- and the policy keeps it true if they
 * are ever mounted somewhere else.
 */
class KpiController extends Controller
{
    public function index(Position $position): Response
    {
        $this->authorize('viewAny', Kpi::class);

        $position->loadMissing('department:id,name');

        return Inertia::render('admin/positions/Kpis', [
            'position' => [
                'id' => $position->id,
                'title' => $position->title,
                'department_name' => $position->department?->name,
                'employees_count' => $position->employees()->count(),
            ],
            'kpis' => KpiPayload::forPosition($position),
        ]);
    }

    public function store(StoreKpiRequest $request, Position $position): RedirectResponse
    {
        $position->kpis()->create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('KPI added.')]);

        return back();
    }

    public function update(StoreKpiRequest $request, Position $position, Kpi $kpi): RedirectResponse
    {
        // Bound separately from the position, so confirm it belongs to it --
        // otherwise a KPI from another position could be edited through this route.
        abort_unless($kpi->position_id === $position->id, 404);

        $this->authorize('update', $kpi);

        $kpi->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('KPI updated.')]);

        return back();
    }

    public function destroy(Position $position, Kpi $kpi): RedirectResponse
    {
        abort_unless($kpi->position_id === $position->id, 404);

        $this->authorize('delete', $kpi);

        $kpi->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('KPI removed.')]);

        return back();
    }
}
