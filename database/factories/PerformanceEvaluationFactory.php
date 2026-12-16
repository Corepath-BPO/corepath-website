<?php

namespace Database\Factories;

use App\Enums\EvaluationStatus;
use App\Models\Employee;
use App\Models\PerformanceEvaluation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PerformanceEvaluation>
 */
class PerformanceEvaluationFactory extends Factory
{
    protected $model = PerformanceEvaluation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            // The mutator pins this to 1 January or 1 July.
            'period' => now()->startOfYear()->toDateString(),
            'status' => EvaluationStatus::Draft,
            'kpi_weight' => 0,
            'competency_weight' => 0,
        ];
    }

    /**
     * The half the appraisal covers. Any date inside it will do.
     */
    public function forPeriod(string $period): static
    {
        return $this->state(fn (array $attributes) => ['period' => $period]);
    }

    public function selfAssessed(): static
    {
        return $this->afterCreating(
            fn (PerformanceEvaluation $evaluation) => $evaluation->markSelfAssessed()
        );
    }

    public function released(float $overallPercent = 80.0): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EvaluationStatus::Released,
            'overall_percent' => $overallPercent,
        ])->afterCreating(
            fn (PerformanceEvaluation $evaluation) => $evaluation
                ->forceFill(['released_at' => now()])
                ->save()
        );
    }

    public function acknowledged(float $overallPercent = 80.0): static
    {
        return $this->released($overallPercent)->afterCreating(
            fn (PerformanceEvaluation $evaluation) => $evaluation->acknowledge()
        );
    }
}
