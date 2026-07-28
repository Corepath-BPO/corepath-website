<?php

namespace App\Models;

use App\Enums\AccountSystem;
use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'employee_id',
    'issuance_id',
    'system',
    'label',
    'username_or_email',
    'date_granted',
    'date_revoked',
    'notes',
])]
class Account extends Model
{
    /** @use HasFactory<AccountFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'system' => AccountSystem::class,
            'date_granted' => 'date:Y-m-d',
            'date_revoked' => 'date:Y-m-d',
        ];
    }

    /**
     * Accounts that have not been revoked.
     *
     * @param  Builder<Account>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('date_revoked');
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * @return BelongsTo<Issuance, $this>
     */
    public function issuance(): BelongsTo
    {
        return $this->belongsTo(Issuance::class);
    }
}
