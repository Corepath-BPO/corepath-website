<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLearningMaterialRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LearningMaterial;
use App\Models\LearningMaterialAttachment;
use App\Models\LearningMaterialLink;
use App\Support\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Learning & Development library, as HR manages it. Writing is a full
 * page rather than a dialog: a material is put together over several visits.
 */
class LearningMaterialController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/learning/Index', [
            'materials' => LearningMaterial::query()
                ->with(['author:id,name', 'departments:id,name'])
                ->withCount(['attachments', 'links', 'employees'])
                ->inLibraryOrder()
                ->get()
                ->map(fn (LearningMaterial $material): array => [
                    'id' => $material->id,
                    'title' => $material->title,
                    'slug' => $material->slug,
                    'category' => $material->category,
                    'summary' => $material->teaser(),
                    'has_body' => $material->hasWrittenBody(),
                    'is_published' => $material->is_published,
                    'attachments_count' => $material->attachments_count,
                    'links_count' => $material->links_count,
                    'audience_label' => $this->audienceLabel($material),
                    'author_name' => $material->author?->name,
                    'updated_at' => $material->updated_at?->diffForHumans(),
                ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/learning/Create', [
            'categories' => LearningMaterial::categories(),
            ...$this->audienceOptions(),
        ]);
    }

    public function store(StoreLearningMaterialRequest $request): RedirectResponse
    {
        $material = DB::transaction(function () use ($request): LearningMaterial {
            $data = $this->preparedData($request);

            $material = LearningMaterial::create([
                ...$data,
                'user_id' => $request->user()->id,
                'slug' => LearningMaterial::uniqueSlug($data['title']),
                'sort_order' => $this->nextPosition($data['category']),
            ]);

            foreach ($request->file('files', []) as $file) {
                $material->attachUpload($file);
            }

            $this->syncLinks($material, $request->validated('links', []));
            $this->syncAudience($material, $request);

            return $material;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Material created.')]);

        return to_route('admin.learning.edit', $material);
    }

    public function edit(LearningMaterial $learningMaterial): Response
    {
        $learningMaterial->load(['attachments', 'links', 'departments:id', 'employees:id']);
        $departmentIds = $learningMaterial->departments->modelKeys();
        $employeeIds = $learningMaterial->employees->modelKeys();

        return Inertia::render('admin/learning/Edit', [
            'categories' => LearningMaterial::categories(),
            ...$this->audienceOptions(),
            'material' => [
                'id' => $learningMaterial->id,
                'title' => $learningMaterial->title,
                'slug' => $learningMaterial->slug,
                'category' => $learningMaterial->category,
                'summary' => $learningMaterial->summary,
                'body' => $learningMaterial->body ?? '',
                'is_published' => $learningMaterial->is_published,
                'audience' => $departmentIds === [] && $employeeIds === [] ? 'everyone' : 'specific',
                'department_ids' => $departmentIds,
                'employee_ids' => $employeeIds,
                'updated_at' => $learningMaterial->updated_at?->diffForHumans(),
                // Exact, for the page to remount the form on: "1 second ago"
                // reads the same after every save.
                'saved_at' => $learningMaterial->updated_at?->toISOString(),
                'attachments' => $learningMaterial->attachments
                    ->map(fn (LearningMaterialAttachment $attachment): array => [
                        'id' => $attachment->id,
                        'name' => $attachment->original_name,
                        'size' => $attachment->size,
                        'preview' => $attachment->previewKind(),
                    ])
                    ->all(),
                'links' => $learningMaterial->links
                    ->map(fn (LearningMaterialLink $link): array => ['label' => $link->label, 'url' => $link->url])
                    ->all(),
            ],
        ]);
    }

    public function update(StoreLearningMaterialRequest $request, LearningMaterial $learningMaterial): RedirectResponse
    {
        DB::transaction(function () use ($request, $learningMaterial): void {
            $data = $this->preparedData($request);

            // Moved to another category, it joins the end of that one.
            if ($data['category'] !== $learningMaterial->category) {
                $data['sort_order'] = $this->nextPosition($data['category']);
            }

            $learningMaterial->update($data);
            $this->syncLinks($learningMaterial, $request->validated('links', []));
            $this->syncAudience($learningMaterial, $request);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Material updated.')]);

        return to_route('admin.learning.edit', $learningMaterial);
    }

    public function toggle(LearningMaterial $learningMaterial): RedirectResponse
    {
        $learningMaterial->update(['is_published' => ! $learningMaterial->is_published]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $learningMaterial->is_published
                ? __('Published. Staff can open it now.')
                : __('Hidden from staff.'),
        ]);

        return back();
    }

    /**
     * The whole order arrives at once: a move shifts everything it passed.
     */
    public function reorder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ]);

        $known = LearningMaterial::query()->pluck('id')->all();
        $ordered = array_values(array_intersect($validated['ids'], $known));

        DB::transaction(function () use ($ordered): void {
            foreach ($ordered as $position => $id) {
                LearningMaterial::whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });

        return back();
    }

    public function destroy(LearningMaterial $learningMaterial): RedirectResponse
    {
        $learningMaterial->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Material deleted.')]);

        return to_route('admin.learning.index');
    }

    /**
     * @return array{title: string, category: string, summary: ?string, body: ?string, is_published: bool}
     */
    private function preparedData(StoreLearningMaterialRequest $request): array
    {
        return [
            'title' => $request->string('title')->trim()->value(),
            'category' => LearningMaterial::canonicalCategory($request->string('category')->value()),
            'summary' => $request->validated('summary'),
            'body' => RichText::clean($request->validated('body')),
            'is_published' => $request->boolean('is_published'),
        ];
    }

    /**
     * Links are saved as the list the form holds, so a removed row is gone
     * and the order on screen is the order staff see.
     *
     * @param  list<array{label: string, url: string}>  $links
     */
    private function syncLinks(LearningMaterial $material, array $links): void
    {
        $material->links()->delete();

        foreach (array_values($links) as $position => $link) {
            $material->links()->create([
                'label' => $link['label'],
                'url' => $link['url'],
                'sort_order' => $position + 1,
            ]);
        }
    }

    /**
     * Everyone clears both lists, so a material switched back to Everyone
     * does not quietly keep yesterday's audience.
     */
    private function syncAudience(LearningMaterial $material, StoreLearningMaterialRequest $request): void
    {
        $specific = $request->targetsSpecificPeople();

        $material->departments()->sync($specific ? $request->validated('department_ids', []) : []);
        $material->employees()->sync($specific ? $request->validated('employee_ids', []) : []);
    }

    /**
     * What the audience pickers offer: every department, and current staff
     * listed by legal name.
     *
     * @return array{departmentOptions: list<array{id: int, name: string}>, staffOptions: list<array{id: int, name: string}>}
     */
    private function audienceOptions(): array
    {
        return [
            'departmentOptions' => Department::query()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Department $department): array => ['id' => $department->id, 'name' => $department->name])
                ->all(),
            'staffOptions' => Employee::query()
                ->currentlyEmployed()
                ->with(['user:id,name', 'pds:id,employee_id,surname,first_name,middle_name,name_extension'])
                ->get()
                ->sortBy(fn (Employee $employee): string => $employee->displayName(), SORT_NATURAL)
                ->map(fn (Employee $employee): array => ['id' => $employee->id, 'name' => $employee->displayName()])
                ->values()
                ->all(),
        ];
    }

    /**
     * "Accounting, Sales +2 people" -- or null when the material is for
     * everyone, which the list leaves unlabelled.
     */
    private function audienceLabel(LearningMaterial $material): ?string
    {
        $departments = $material->departments->pluck('name')->sort()->implode(', ');
        $people = $material->employees_count === 0
            ? ''
            : $material->employees_count.' '.($material->employees_count === 1 ? __('person') : __('people'));

        return match (true) {
            $departments === '' && $people === '' => null,
            $departments === '' => $people,
            $people === '' => $departments,
            default => $departments.' +'.$people,
        };
    }

    private function nextPosition(string $category): int
    {
        return (int) LearningMaterial::query()->where('category', $category)->max('sort_order') + 1;
    }
}
