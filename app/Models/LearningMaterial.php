<?php

namespace App\Models;

use Database\Factories\LearningMaterialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
    'is_published',
    'sort_order',
])]
class LearningMaterial extends Model
{
    /** @use HasFactory<LearningMaterialFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        // One at a time rather than by the database's cascade, so each
        // attachment's deleting hook takes its file with it.
        static::deleting(function (LearningMaterial $material): void {
            $material->attachments->each->delete();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @param  Builder<LearningMaterial>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * Published materials this person may open: those for everyone, and those
     * for their department or for them by name.
     *
     * The one audience check -- the library, the material page and its files
     * all go through it, so they cannot disagree about who sees what.
     *
     * @param  Builder<LearningMaterial>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $employee = $user->employee;

        $query->published()->where(function (Builder $audience) use ($employee): void {
            $audience->where(fn (Builder $everyone) => $everyone->doesntHave('departments')->doesntHave('employees'));

            if ($employee === null) {
                return;
            }

            if ($employee->department_id !== null) {
                $audience->orWhereHas('departments', fn (Builder $departments) => $departments->whereKey($employee->department_id));
            }

            $audience->orWhereHas('employees', fn (Builder $employees) => $employees->whereKey($employee->id));
        });
    }

    /**
     * Category A to Z, then the position HR arranged, then title so two
     * untouched materials never swap places between page loads.
     *
     * @param  Builder<LearningMaterial>  $query
     */
    public function scopeInLibraryOrder(Builder $query): void
    {
        $query->orderBy('category')->orderBy('sort_order')->orderBy('title');
    }

    public function teaser(int $limit = 160): string
    {
        $summary = trim((string) $this->summary);

        if ($summary !== '') {
            return Str::limit($summary, $limit);
        }

        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($this->body ?? '')) ?? ''), $limit);
    }

    public function hasWrittenBody(): bool
    {
        return trim(strip_tags((string) $this->body)) !== '';
    }

    /**
     * Files land on the private disk and are streamed through a route, so a
     * training deck is not handed to anyone holding a guessed URL.
     */
    public function attachUpload(UploadedFile $file): LearningMaterialAttachment
    {
        return $this->attachments()->create([
            'file_path' => $file->store('learning-materials', 'local'),
            'original_name' => $file->getClientOriginalName(),
            // Read from the bytes, not the browser's claim, which the uploader
            // controls and which decides whether the file is shown inline.
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'sort_order' => (int) $this->attachments()->max('sort_order') + 1,
        ]);
    }

    public static function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source);

        if ($base === '') {
            $base = 'material';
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
     * Every category in use, A to Z, for the editor's suggestions.
     *
     * @return list<string>
     */
    public static function categories(): array
    {
        return self::query()->distinct()->orderBy('category')->pluck('category')->values()->all();
    }

    /**
     * The spelling already in use when one matches ignoring case, so "excel"
     * joins "Excel" rather than starting a second group.
     */
    public static function canonicalCategory(string $category): string
    {
        $category = Str::squish($category);

        return collect(self::categories())
            ->first(fn (string $existing): bool => Str::lower($existing) === Str::lower($category)) ?? $category;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsToMany<Department, $this>
     */
    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'learning_material_department');
    }

    /**
     * @return BelongsToMany<Employee, $this>
     */
    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'learning_material_employee');
    }

    /**
     * @return HasMany<LearningMaterialAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(LearningMaterialAttachment::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<LearningMaterialLink, $this>
     */
    public function links(): HasMany
    {
        return $this->hasMany(LearningMaterialLink::class)->orderBy('sort_order')->orderBy('id');
    }
}
