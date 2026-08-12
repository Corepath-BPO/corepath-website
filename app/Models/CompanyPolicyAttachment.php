<?php

namespace App\Models;

use Database\Factories\CompanyPolicyAttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'company_policy_id',
    'title',
    'file_path',
    'original_name',
    'mime_type',
    'size',
])]
class CompanyPolicyAttachment extends Model
{
    /** @use HasFactory<CompanyPolicyAttachmentFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::deleting(function (CompanyPolicyAttachment $attachment): void {
            Storage::disk('local')->delete($attachment->file_path);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    /**
     * The name to show staff: the admin's label if there is one, else the
     * filename they uploaded.
     */
    public function displayName(): string
    {
        $title = trim((string) $this->title);

        return $title !== '' ? $title : $this->original_name;
    }

    /**
     * @return BelongsTo<CompanyPolicy, $this>
     */
    public function policy(): BelongsTo
    {
        return $this->belongsTo(CompanyPolicy::class, 'company_policy_id');
    }
}
