<?php

namespace App\Models;

use Database\Factories\LearningMaterialLinkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'learning_material_id',
    'label',
    'url',
    'sort_order',
])]
class LearningMaterialLink extends Model
{
    /** @use HasFactory<LearningMaterialLinkFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * The site the link opens, shown beside it so staff know where a click
     * will take them before they make it.
     */
    public function domain(): string
    {
        return Str::after((string) parse_url($this->url, PHP_URL_HOST), 'www.');
    }

    /**
     * @return BelongsTo<LearningMaterial, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(LearningMaterial::class, 'learning_material_id');
    }
}
