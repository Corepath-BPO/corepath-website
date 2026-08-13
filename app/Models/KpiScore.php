<?php

namespace App\Models;

use Database\Factories\KpiScoreFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'kpi_review_id',
    'kpi_id',
    'kpi_name',
    'kpi_target',
    'kpi_weight',
    'rating',
    'remarks',
    'self_rating',
    'self_remarks',
])]
class KpiScore extends Model
{
    /** @use HasFactory<KpiScoreFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kpi_weight' => 'decimal:2',
            'rating' => 'integer',
            'self_rating' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<KpiReview, $this>
     */
    public function review(): BelongsTo
    {
        return $this->belongsTo(KpiReview::class, 'kpi_review_id');
    }

    /**
     * The definition this was copied from, if it still exists.
     *
     * @return BelongsTo<Kpi, $this>
     */
    public function kpi(): BelongsTo
    {
        return $this->belongsTo(Kpi::class);
    }
}
