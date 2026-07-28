<?php

namespace App\Models;

use App\Enums\IssuanceStatus;
use Database\Factories\IssuanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'employee_id',
    'issued_date',
    'supervisor_id',
    'issued_by_user_id',
    'status',
    'employee_signature_path',
    'employee_signed_at',
    'issuer_signature_path',
    'issuer_signed_at',
    'agreement_pdf_path',
    'notes',
])]
class Issuance extends Model
{
    /** @use HasFactory<IssuanceFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issued_date' => 'date:Y-m-d',
            'status' => IssuanceStatus::class,
            'employee_signed_at' => 'datetime',
            'issuer_signed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'supervisor_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by_user_id');
    }

    /**
     * @return HasMany<IssuanceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(IssuanceItem::class);
    }

    /**
     * @return HasMany<Account, $this>
     */
    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }
}
