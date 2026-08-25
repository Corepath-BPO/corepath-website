<?php

namespace App\Models;

use App\Enums\MarketingTool;
use Database\Factories\ToolUsageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One run of the readiness assessment or the savings calculator.
 *
 * Anonymous until the visitor either asks for their results by email or books
 * a consultation, at which point it is linked to the lead it produced.
 */
#[Fillable([
    'token',
    'tool',
    'score',
    'band',
    'estimated_annual_savings',
    'results',
    'consultation_id',
    'ip_address',
    'user_agent',
])]
class ToolUsage extends Model
{
    /** @use HasFactory<ToolUsageFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tool' => MarketingTool::class,
            'results' => 'array',
            'score' => 'integer',
            'estimated_annual_savings' => 'decimal:2',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'token';
    }

    /**
     * @return BelongsTo<Consultation, $this>
     */
    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    /**
     * Runs that went on to produce a lead.
     *
     * @param  Builder<ToolUsage>  $query
     */
    public function scopeConverted(Builder $query): void
    {
        $query->whereNotNull('consultation_id');
    }
}
