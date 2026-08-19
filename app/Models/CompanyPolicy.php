<?php

namespace App\Models;

use App\Enums\PolicyCategory;
use Database\Factories\CompanyPolicyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

#[Fillable([
    'user_id',
    'title',
    'slug',
    'category',
    'summary',
    'body',
    'effective_date',
    'is_published',
    'sort_order',
])]
class CompanyPolicy extends Model
{
    /** @use HasFactory<CompanyPolicyFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        // Deleted one at a time rather than by the database's cascade, so each
        // attachment's own deleting hook runs and takes its file with it.
        static::deleting(function (CompanyPolicy $policy): void {
            $policy->attachments->each->delete();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => PolicyCategory::class,
            'effective_date' => 'date:Y-m-d',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Policies staff may read.
     *
     * An effective date in the future does not hide a policy: staff are told
     * about a change before it lands, and the date is printed next to it.
     *
     * @param  Builder<CompanyPolicy>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * Handbook order: by category, then by the position an admin arranged,
     * then alphabetically so two untouched policies never swap places between
     * page loads.
     *
     * @param  Builder<CompanyPolicy>  $query
     */
    public function scopeInHandbookOrder(Builder $query): void
    {
        $order = array_map(fn (PolicyCategory $category): string => $category->value, PolicyCategory::cases());

        $query->orderByRaw('FIELD(category, '.implode(', ', array_fill(0, count($order), '?')).')', $order)
            ->orderBy('sort_order')
            ->orderBy('title');
    }

    /**
     * A teaser for the list, falling back to the body with its markup stripped
     * so a policy saved without a summary still reads as a sentence.
     */
    public function teaser(int $limit = 160): string
    {
        $summary = trim((string) $this->summary);

        if ($summary !== '') {
            return Str::limit($summary, $limit);
        }

        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($this->body ?? '')) ?? ''), $limit);
    }

    /**
     * True when something was actually typed into the editor.
     *
     * A policy may instead be a document -- an uploaded handbook chapter that
     * nobody retyped -- in which case the body is empty and the file carries
     * the text.
     */
    public function hasWrittenBody(): bool
    {
        return trim(strip_tags((string) $this->body)) !== '';
    }

    /**
     * Store an upload as one of this policy's files.
     *
     * Files land on the private disk and are streamed through a route: a
     * handbook is internal, and a guessable public URL would hand it to
     * anyone who asked.
     */
    public function attachUpload(UploadedFile $file, ?string $title = null): CompanyPolicyAttachment
    {
        return $this->attachments()->create([
            'title' => $title,
            'file_path' => $file->store('company-policies', 'local'),
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize(),
        ]);
    }

    /**
     * A slug unique across every policy, ignoring one policy by id when updating.
     */
    public static function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source);

        if ($base === '') {
            $base = 'policy';
        }

        $slug = $base;
        $suffix = 1;

        while (self::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists()
        ) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return HasMany<CompanyPolicyAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(CompanyPolicyAttachment::class);
    }
}
