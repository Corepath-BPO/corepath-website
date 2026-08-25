<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MarketingTool;
use App\Http\Controllers\Controller;
use App\Models\ToolUsage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * What the contact page's self-serve tools are actually being used for.
 *
 * Most of these runs are anonymous, and the aggregate is the point: the band
 * most visitors land in tells you who the sales copy should be written for far
 * more reliably than the handful who go on to fill in a form.
 */
class ToolUsageController extends Controller
{
    private const PER_PAGE = 25;

    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'tool' => ['nullable', Rule::enum(MarketingTool::class)],
        ]);

        $tool = isset($validated['tool']) ? MarketingTool::from($validated['tool']) : null;

        return Inertia::render('admin/tool-usage/Index', [
            'runs' => ToolUsage::query()
                ->with('consultation:id,name,company')
                ->when($tool !== null, fn ($query) => $query->where('tool', $tool))
                ->latest('id')
                ->paginate(self::PER_PAGE)
                ->withQueryString()
                ->through(fn (ToolUsage $usage): array => [
                    'id' => $usage->id,
                    'tool' => $usage->tool->value,
                    'tool_label' => $usage->tool->label(),
                    'score' => $usage->score,
                    'band' => $usage->band,
                    'estimated_annual_savings' => $usage->estimated_annual_savings === null
                        ? null
                        : (float) $usage->estimated_annual_savings,
                    'results' => $usage->results,
                    'lead' => $usage->consultation === null ? null : [
                        'id' => $usage->consultation->id,
                        'name' => $usage->consultation->name,
                        'company' => $usage->consultation->company,
                    ],
                    'ran_at' => $usage->created_at?->diffForHumans(),
                ]),
            'filters' => ['tool' => $tool?->value],
            'tools' => array_map(
                fn (MarketingTool $case): array => ['value' => $case->value, 'label' => $case->label()],
                MarketingTool::cases(),
            ),
            'summary' => $this->summary(),
        ]);
    }

    /**
     * The shape of the traffic, which is what these numbers are for.
     *
     * @return array<string, mixed>
     */
    private function summary(): array
    {
        $readiness = ToolUsage::query()->where('tool', MarketingTool::ReadinessAssessment);
        $savings = ToolUsage::query()->where('tool', MarketingTool::SavingsCalculator);

        return [
            'readiness_runs' => (clone $readiness)->count(),
            'readiness_average' => round((float) (clone $readiness)->avg('score'), 1),
            'savings_runs' => (clone $savings)->count(),
            'savings_average' => round((float) (clone $savings)->avg('estimated_annual_savings')),
            'converted' => ToolUsage::query()->converted()->count(),
            'total' => ToolUsage::query()->count(),
            // Which band the traffic actually lands in -- the number that
            // should decide who the page is written for.
            'bands' => (clone $readiness)
                ->selectRaw('band, count(*) as total')
                ->whereNotNull('band')
                ->groupBy('band')
                ->pluck('total', 'band'),
        ];
    }
}
