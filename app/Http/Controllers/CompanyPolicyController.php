<?php

namespace App\Http\Controllers;

use App\Enums\PolicyCategory;
use App\Models\CompanyPolicy;
use App\Models\CompanyPolicyAttachment;
use App\Models\CompanyProfile;
use Illuminate\Http\Request;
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
    public function index(Request $request): Response
    {
        $profile = CompanyProfile::current();

        return Inertia::render('company-policies/Index', [
            'profile' => $profile->hasContent() ? [
                'mission' => $profile->mission,
                'vision' => $profile->vision,
                'core_values' => $profile->core_values,
            ] : null,
            'groups' => $this->groupedPolicies(),
            // The policy named by ?policy=, for the dialog the list opens in.
            // Fetched as a partial reload rather than shipped with every
            // policy in the handbook -- the bodies are the whole handbook.
            'policy' => $this->requestedPolicy($request),
        ]);
    }

    /**
     * The policy named by ?policy=<slug>, ready for the reading dialog.
     *
     * @return array{policy: array<string, mixed>, siblings: array<string, mixed>}|null
     */
    private function requestedPolicy(Request $request): ?array
    {
        $slug = $request->string('policy')->toString();

        if ($slug === '') {
            return null;
        }

        $policy = CompanyPolicy::query()
            ->published()
            ->where('slug', $slug)
            ->first();

        return $policy === null ? null : [
            'policy' => $this->reading($policy),
            'siblings' => $this->siblings($policy),
        ];
    }

    public function show(CompanyPolicy $companyPolicy): Response
    {
        abort_unless($companyPolicy->is_published, 404);

        return Inertia::render('company-policies/Show', [
            'policy' => $this->reading($companyPolicy),
            // Lets the reader move to the next policy without going back to
            // the index, the way a handbook's pages follow each other.
            'siblings' => $this->siblings($companyPolicy),
        ]);
    }

    /**
     * One policy as it is read -- the whole body, its files, and its dates.
     *
     * @return array<string, mixed>
     */
    private function reading(CompanyPolicy $policy): array
    {
        $policy->load(['attachments', 'author:id,name']);

        return [
            'title' => $policy->title,
            'slug' => $policy->slug,
            'category_label' => $policy->category->label(),
            'summary' => $policy->summary,
            'body' => $policy->body ?? '',
            'effective_date' => $policy->effective_date?->toDateString(),
            'updated_at' => $policy->updated_at?->toFormattedDateString(),
            'attachments' => $policy->attachments
                ->map(fn (CompanyPolicyAttachment $attachment): array => [
                    'id' => $attachment->id,
                    'name' => $attachment->displayName(),
                    'original_name' => $attachment->original_name,
                    'size' => $attachment->size,
                    // 'pdf', 'image' or 'none' -- what the reader can be
                    // shown in place, so the row offers a preview only where
                    // one would actually render.
                    'preview' => $attachment->previewKind(),
                ])
                ->all(),
        ];
    }

    public function attachment(CompanyPolicy $companyPolicy, CompanyPolicyAttachment $attachment): StreamedResponse
    {
        $this->authorizeAttachment($companyPolicy, $attachment);

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }

    /**
     * The same file served for reading in place rather than saving.
     *
     * Restricted to what a browser actually renders. Serving an arbitrary
     * upload inline from the app's own origin is how a file becomes a script
     * running as the signed-in reader; a PDF or an image cannot, and anything
     * else has no inline view worth the risk. nosniff holds the browser to
     * the declared type rather than one it guesses from the bytes.
     */
    public function preview(CompanyPolicy $companyPolicy, CompanyPolicyAttachment $attachment): StreamedResponse
    {
        $this->authorizeAttachment($companyPolicy, $attachment);

        abort_if($attachment->previewKind() === 'none', 404);

        return Storage::disk('local')->response(
            $attachment->file_path,
            $attachment->original_name,
            [
                'Content-Type' => $attachment->mime_type,
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    /**
     * A file is only readable through the published policy that owns it, so a
     * guessed id cannot be fetched against another policy's URL.
     */
    private function authorizeAttachment(CompanyPolicy $companyPolicy, CompanyPolicyAttachment $attachment): void
    {
        abort_unless($companyPolicy->is_published, 404);
        abort_unless($attachment->company_policy_id === $companyPolicy->id, 404);
        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);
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
