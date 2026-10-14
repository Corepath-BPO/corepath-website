<?php

namespace App\Models;

use App\Enums\DocumentMark;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * HR's word on one required document for one employee: they have the paper
 * original, or it does not apply to this person.
 */
#[Fillable(['employee_id', 'document_type_id', 'kind', 'marked_by'])]
class EmployeeDocumentMark extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['kind' => DocumentMark::class];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function markedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
