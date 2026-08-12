<?php

namespace App\Http\Controllers;

use App\Enums\PolicyCategory;
use App\Models\CompanyPolicy;
use App\Models\CompanyPolicyAttachment;
use App\Models\CompanyProfile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The company handbook as staff read it.
 *
 * Everyone signed in sees the same published policies -- there is no per-role
 * handbook. Drafts stay with the admins who are still writing them.
 */
class CompanyPolicyController extends Controller
{
    public function index(): Response
    {
        $profile = CompanyProfile::current();

        return Inertia::render('company-policies/Index', [
            'profile' => $profile->hasContent() ? [
                'mission' => $profile->mission,
                'vision' => $profile->vision,
                'core_values' => $profile->core_values,
            ] : null,
            'groups' => $this->groupedPolicies(),
        ]);
    }

    public function show(CompanyPolicy $companyPolicy): Response
    {
        abort_unless($companyPolicy->is_published, 404);

        $companyPolicy->load(['attachments', 'author:id,name']);

        return Inertia::render('company-policies/Show', [
            'policy' => [
                'title' => $companyPolicy->title,
                'slug' => $companyPolicy->slug,
                'category_label' => $companyPolicy->category->label(),
                'summary' => $companyPolicy->summary,
                'body' => $companyPolicy->body,
                'effective_date' => $companyPolicy->effective_date?->toDateString(),
                'updated_at' => $companyPolicy->updated_at?->toFormattedDateString(),
                'attachments' => $companyPolicy->attachments
                    ->map(fn (CompanyPolicyAttachment $attachment): array => [
                        'id' => $attachment->id,
                        'name' => $attachment->displayName(),
                        'original_name' => $attachment->original_name,
                        'size' => $attachment->size,
                    ])
                    ->all(),
            ],
            // Lets the reader move to the next policy without going back to
            // the index, the way a handbook's pages follow each other.
            'siblings' => $this->siblings($companyPolicy),
        ]);
    }

    public function attachment(CompanyPolicy $companyPolicy, CompanyPolicyAttachment $attachment): StreamedResponse
    {
        abort_unless($companyPolicy->is_published, 404);
        abort_unless($attachment->company_policy_id === $companyPolicy->id, 404);
        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }

    /**
     * Published policies, grouped into the categories that have any.
     *
     * @return list<array{category: string, label: string, policies: list<array<string, mixed>>}>
     */
    private function groupedPolicies(): array
    {
        /** @var Collection<string, Collection<int, CompanyPolicy>> $byCategory */
        $byCategory = CompanyPolicy::query()
            ->published()
            ->withCount('attachments')
            ->inHandbookOrder()
            ->get()
            ->groupBy(fn (CompanyPolicy $policy): string => $policy->category->value);

        return collect(PolicyCategory::cases())
            ->map(fn (PolicyCategory $category): array => [
                'category' => $category->value,
                'label' => $category->label(),
                'policies' => $byCategory->get($category->value, collect())
                    ->map(fn (CompanyPolicy $policy): array => [
                        'title' => $policy->title,
                        'slug' => $policy->slug,
                        'summary' => $policy->teaser(),
                        'effective_date' => $policy->effective_date?->toDateString(),
                        'attachments_count' => $policy->attachments_count,
                    ])
                    ->all(),
            ])
            ->filter(fn (array $group): bool => $group['policies'] !== [])
            ->values()
            ->all();
    }

    /**
     * The policy before and after this one in handbook order.
     *
     * @return array{previous: array{title: string, slug: string}|null, next: array{title: string, slug: string}|null}
     */
    private function siblings(CompanyPolicy $policy): array
    {
        $ordered = CompanyPolicy::query()
            ->published()
            ->inHandbookOrder()
            ->get(['id', 'title', 'slug', 'category', 'sort_order']);

        $index = $ordered->search(fn (CompanyPolicy $candidate): bool => $candidate->id === $policy->id);

        $at = fn (int $offset): ?array => $index === false || $ordered->get($index + $offset) === null
            ? null
            : [
                'title' => $ordered->get($index + $offset)->title,
                'slug' => $ordered->get($index + $offset)->slug,
            ];

        return [
            'previous' => $index === false || $index === 0 ? null : $at(-1),
            'next' => $at(1),
        ];
    }
}
