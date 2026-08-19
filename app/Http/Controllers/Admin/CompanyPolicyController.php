<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Module;
use App\Enums\PolicyCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCompanyPolicyRequest;
use App\Http\Requests\UpdateCompanyPolicyRequest;
use App\Models\CompanyPolicy;
use App\Models\CompanyPolicyAttachment;
use App\Models\CompanyProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Stevebauman\Purify\Facades\Purify;

/**
 * The company handbook, as an admin manages it.
 *
 * Writing and editing are full pages rather than dialogs -- a policy is
 * written over several sittings, and a modal cannot survive a page reload.
 */
class CompanyPolicyController extends Controller
{
    public function index(): Response
    {
        $profile = CompanyProfile::current();

        return Inertia::render('admin/company-policies/Index', [
            'profile' => [
                'mission' => $profile->mission,
                'vision' => $profile->vision,
                'core_values' => $profile->core_values,
                'updated_by' => $profile->editor?->name,
                'updated_at' => $profile->updated_at?->diffForHumans(),
            ],
            'categories' => PolicyCategory::options(),
            'policies' => CompanyPolicy::query()
                ->with('author:id,name')
                ->withCount('attachments')
                ->inHandbookOrder()
                ->get()
                ->map(fn (CompanyPolicy $policy): array => [
                    'id' => $policy->id,
                    'title' => $policy->title,
                    'slug' => $policy->slug,
                    'category' => $policy->category->value,
                    'category_label' => $policy->category->label(),
                    'summary' => $policy->teaser(),
                    'effective_date' => $policy->effective_date?->toDateString(),
                    'is_published' => $policy->is_published,
                    'attachments_count' => $policy->attachments_count,
                    'author_name' => $policy->author?->name,
                    'updated_at' => $policy->updated_at?->diffForHumans(),
                ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/company-policies/Create', [
            'categories' => PolicyCategory::options(),
        ]);
    }

    public function store(StoreCompanyPolicyRequest $request): RedirectResponse
    {
        $policy = CompanyPolicy::create([
            ...$this->preparedData($request),
            'user_id' => $request->user()->id,
            'slug' => CompanyPolicy::uniqueSlug($request->string('title')->value()),
            // Appended after whatever is already in its category, so a new
            // policy never reshuffles an order somebody arranged by hand.
            'sort_order' => $this->nextPosition($request->string('category')->value()),
        ]);

        // A handbook that already exists as a file is added in one step: the
        // alternative is saving an empty policy and then remembering to come
        // back and upload the thing it was created for.
        if ($request->hasFile('document')) {
            $policy->attachUpload($request->file('document'), $request->validated('document_title'));
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Policy created.')]);

        return to_route('admin.company-policies.edit', $policy);
    }

    public function edit(CompanyPolicy $companyPolicy): Response
    {
        $companyPolicy->load('attachments');

        return Inertia::render('admin/company-policies/Edit', [
            'categories' => PolicyCategory::options(),
            'policy' => [
                'id' => $companyPolicy->id,
                'title' => $companyPolicy->title,
                'slug' => $companyPolicy->slug,
                'category' => $companyPolicy->category->value,
                'summary' => $companyPolicy->summary,
                'body' => $companyPolicy->body ?? '',
                'effective_date' => $companyPolicy->effective_date?->toDateString(),
                'is_published' => $companyPolicy->is_published,
                'updated_at' => $companyPolicy->updated_at?->diffForHumans(),
                'attachments' => $companyPolicy->attachments
                    ->map(fn (CompanyPolicyAttachment $attachment): array => [
                        'id' => $attachment->id,
                        'name' => $attachment->displayName(),
                        'original_name' => $attachment->original_name,
                        'size' => $attachment->size,
                    ])
                    ->all(),
            ],
        ]);
    }

    public function update(UpdateCompanyPolicyRequest $request, CompanyPolicy $companyPolicy): RedirectResponse
    {
        $data = $this->preparedData($request);

        // A policy moved to another category joins the end of it, rather than
        // landing on whatever position it happened to hold in the old one.
        if ($companyPolicy->category->value !== $data['category']->value) {
            $data['sort_order'] = $this->nextPosition($data['category']->value);
        }

        $companyPolicy->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Policy updated.')]);

        return to_route('admin.company-policies.edit', $companyPolicy);
    }

    /**
     * Publish or unpublish straight from the list -- opening the editor to flip
     * one switch is a lot of clicks.
     */
    public function toggle(CompanyPolicy $companyPolicy): RedirectResponse
    {
        $companyPolicy->update(['is_published' => ! $companyPolicy->is_published]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $companyPolicy->is_published
                ? __('Policy published. Staff can read it now.')
                : __('Policy hidden from staff.'),
        ]);

        return back();
    }

    /**
     * Save the order the policies were arranged into.
     *
     * The whole category's order arrives at once rather than one move at a
     * time: moving a policy changes the position of everything it passed.
     */
    public function reorder(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->canAccessModule(Module::Company) === true, 403);

        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ]);

        // Only policies that exist: a stale tab could otherwise renumber one
        // that has since been deleted.
        $known = CompanyPolicy::query()->pluck('id')->all();
        $ordered = array_values(array_intersect($validated['ids'], $known));

        DB::transaction(function () use ($ordered): void {
            foreach ($ordered as $position => $id) {
                CompanyPolicy::whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });

        return back();
    }

    public function destroy(CompanyPolicy $companyPolicy): RedirectResponse
    {
        $companyPolicy->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Policy deleted.')]);

        return to_route('admin.company-policies.index');
    }

    /**
     * Validated fields with the body sanitized and the category resolved.
     *
     * @return array<string, mixed>
     */
    private function preparedData(StoreCompanyPolicyRequest|UpdateCompanyPolicyRequest $request): array
    {
        $data = $request->safe()->except(['body', 'category', 'is_published', 'document', 'document_title']);
        $body = $request->input('body');
        // Null rather than empty markup when nothing was written: the policy
        // is its document, and the reader shows files instead of a blank page.
        $data['body'] = $body === null ? null : Purify::config('policy')->clean((string) $body);
        $data['category'] = PolicyCategory::from($request->string('category')->value());
        $data['is_published'] = $request->boolean('is_published');

        return $data;
    }

    /**
     * The position at the end of a category.
     */
    private function nextPosition(string $category): int
    {
        return (int) CompanyPolicy::query()->where('category', $category)->max('sort_order') + 1;
    }
}
