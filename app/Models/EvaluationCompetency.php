<?php

namespace App\Models;

use Database\Factories\EvaluationCompetencyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'performance_evaluation_id',
    'competency_id',
    'competency_name',
    'competency_weight',
    'indicators',
    'levels',
    'rating',
    'remarks',
    'self_rating',
    'self_remarks',
    'development_self_rating',
    'development_rating',
])]
class EvaluationCompetency extends Model
{
    /** @use HasFactory<EvaluationCompetencyFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'competency_weight' => 'decimal:2',
            'indicators' => 'array',
            'levels' => 'array',
            'rating' => 'integer',
            'self_rating' => 'integer',
            'development_self_rating' => 'integer',
            'development_rating' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<PerformanceEvaluation, $this>
     */
    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(PerformanceEvaluation::class, 'performance_evaluation_id');
    }

    /**
     * The definition this was copied from, if it still exists.
     *
     * @return BelongsTo<Competency, $this>
     */
    public function competency(): BelongsTo
    {
        return $this->belongsTo(Competency::class);
    }
}
