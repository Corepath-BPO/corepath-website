<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCompetencyRequest;
use App\Models\Competency;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The company-wide list everyone is appraised on.
 *
 * Every action authorises through App\Policies\CompetencyPolicy. Route-level
 * module access already keeps non-HR admins out; the policy keeps it true if
 * these are ever mounted somewhere else.
 */
class CompetencyController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Competency::class);

        return Inertia::render('admin/competencies/Index', [
            'competencies' => Competency::query()
                ->orderBy('id')
                ->get()
                ->map(fn (Competency $competency): array => [
                    'id' => $competency->id,
                    'name' => $competency->name,
                    'description' => $competency->description,
                    'indicators' => $competency->indicators ?? [],
                    'levels' => $competency->levels ?? [],
                    'weight' => (float) $competency->weight,
                ]),
        ]);
    }

    public function store(StoreCompetencyRequest $request): RedirectResponse
    {
        Competency::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Competency added.')]);

        return back();
    }

    public function update(StoreCompetencyRequest $request, Competency $competency): RedirectResponse
    {
        $this->authorize('update', $competency);

        $competency->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Competency updated.')]);

        return back();
    }

    public function destroy(Competency $competency): RedirectResponse
    {
        $this->authorize('delete', $competency);

        // Appraisals already written keep their own copy of the name and
        // weight, so removing the definition does not disturb them.
        $competency->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Competency removed.')]);

        return back();
    }
}
