<?php

namespace App\Models;

use App\Enums\ChangeRequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class EmployeeChangeRequest extends Model
{
    protected $fillable = [
        'employee_id',
        'requested_by',
        'section',
        'body',
        'attachment_path',
        'attachment_name',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ChangeRequestStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Attachments are personal documents; deleting the request must not
        // leave them orphaned on the private disk.
        static::deleting(function (EmployeeChangeRequest $request): void {
            if ($request->attachment_path !== null) {
                Storage::disk('local')->delete($request->attachment_path);
            }
        });
    }

    /**
     * @param  Builder<EmployeeChangeRequest>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', ChangeRequestStatus::Pending);
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
