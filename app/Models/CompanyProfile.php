<?php

namespace App\Models;

use Database\Factories\CompanyProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'mission',
    'vision',
    'core_values',
    'updated_by',
])]
class CompanyProfile extends Model
{
    /** @use HasFactory<CompanyProfileFactory> */
    use HasFactory;

    /**
     * The one and only profile row, created empty the first time it is asked
     * for so neither the editor nor the staff page has to handle its absence.
     */
    public static function current(): self
    {
        return self::query()->firstOrCreate([]);
    }

    /**
     * Whether anything has been written yet -- an untouched profile is hidden
     * from staff rather than shown as three empty headings.
     */
    public function hasContent(): bool
    {
        return collect([$this->mission, $this->vision, $this->core_values])
            ->contains(fn (?string $value): bool => trim(strip_tags((string) $value)) !== '');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
