<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AwardType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAwardRequest;
use App\Http\Requests\UpdateAwardRequest;
use App\Models\Award;
use App\Models\Employee;
use App\Support\ImageStorage;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Wall of Fame, as HR writes it.
 *
 * HR decides who is recognised, words the citation, and says whether it is
 * public. Whoever manages the site sees the same awards and can take one down
 * -- see Admin\WallOfFameController -- but there is no hand-off step: one
 * switch, and is_published is the only truth.
 */
class AwardController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/awards/Index', [
            'types' => AwardType::options(),
            'employees' => $this->employeeOptions(),
            'awards' => Award::query()
                ->with(['employee.user:id,name,photo_path'])
                ->inWallOrder()
                ->get()
                ->map(fn (Award $award): array => $this->card($award))
                ->all(),
        ]);
    }

    public function store(StoreAwardRequest $request): RedirectResponse
    {
        $award = Award::create([
            ...$this->preparedData($request),
            'created_by' => $request->user()->id,
        ]);

        if ($request->hasFile('photo')) {
            $award->update([
                'photo_path' => ImageStorage::storePublicly($request->file('photo'), 'awards'),
            ]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Award added.')]);

        return to_route('admin.awards.index');
    }

    public function update(UpdateAwardRequest $request, Award $award): RedirectResponse
    {
        $data = $this->preparedData($request, $award);

        if ($request->hasFile('photo')) {
            ImageStorage::deletePublicly($award->photo_path);
            $data['photo_path'] = ImageStorage::storePublicly($request->file('photo'), 'awards');
        } elseif ($request->boolean('remove_photo')) {
            ImageStorage::deletePublicly($award->photo_path);
            $data['photo_path'] = null;
        }

        $award->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Award updated.')]);

        return to_route('admin.awards.index');
    }

    public function destroy(Award $award): RedirectResponse
    {
        ImageStorage::deletePublicly($award->photo_path);
        $award->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Award deleted.')]);

        return to_route('admin.awards.index');
    }

    /**
     * Validated fields, with the recipient's name and title snapshotted.
     *
     * The snapshot is what the public page prints. Reading through to the
     * employee record instead would rewrite a 2024 award the day that person
     * changes job title -- or erase it when they leave.
     *
     * @return array<string, mixed>
     */
    private function preparedData(StoreAwardRequest|UpdateAwardRequest $request, ?Award $award = null): array
    {
        $data = $request->safe()->except(['photo', 'remove_photo', 'consent_confirmed', 'is_published', 'type']);
        $data['type'] = AwardType::from($request->string('type')->value());
        $data['consent_confirmed'] = $request->boolean('consent_confirmed');
        $data['custom_title'] = $data['type'] === AwardType::Other ? $data['custom_title'] ?? null : null;

        // Consent is the gate on the switch, not a second step: a name and a
        // face go onto the open internet, and nobody but the recipient can
        // agree to that. Withdrawing it takes a live award straight back down.
        $data['is_published'] = $data['consent_confirmed'] && $request->boolean('is_published');
        // Kept on republish, so an award taken down and put back does not
        // claim to be new.
        $data['published_at'] = $data['is_published']
            ? ($award?->published_at ?? now())
            : null;

        $employee = $request->filled('employee_id')
            ? Employee::with(['user:id,name', 'position:id,title'])->find($request->integer('employee_id'))
            : null;

        $data['recipient_name'] = trim((string) ($data['recipient_name'] ?? '')) ?: (string) $employee?->user?->name;
        $data['recipient_title'] = trim((string) ($data['recipient_title'] ?? '')) ?: $employee?->position?->title;

        return $data;
    }

    /**
     * The shape every award row is rendered from.
     *
     * @return array<string, mixed>
     */
    private function card(Award $award): array
    {
        return [
            'id' => $award->id,
            'employee_id' => $award->employee_id,
            'recipient_name' => $award->recipient_name,
            'recipient_title' => $award->recipient_title,
            'type' => $award->type->value,
            'custom_title' => $award->custom_title,
            'title' => $award->title(),
            'awarded_on' => $award->awarded_on->toDateString(),
            'period_label' => $award->periodLabel(),
            'year' => $award->awarded_on->year,
            'citation' => $award->citation,
            'photo' => $award->photo(),
            'own_photo' => $award->photo_path,
            'consent_confirmed' => $award->consent_confirmed,
            'is_published' => $award->is_published,
            'status_label' => $award->statusLabel(),
        ];
    }

    /**
     * Staff who can be picked as a recipient — active first, since that is who
     * a monthly award usually goes to, but everyone stays selectable.
     *
     * Listed by legal name so HR can find people, while `name` stays the
     * everyday name that is copied onto the public award.
     *
     * @return list<array{id: int, name: string, display_name: string, title: ?string, photo: ?string, has_left: bool}>
     */
    private function employeeOptions(): array
    {
        return Employee::query()
            ->with(['user:id,name,photo_path', 'position:id,title', 'pds:id,employee_id,surname,first_name,middle_name,name_extension'])
            ->whereHas('user')
            ->get()
            ->sortBy([
                fn (Employee $a, Employee $b): int => (int) $a->employment_status->hasLeft() <=> (int) $b->employment_status->hasLeft(),
                fn (Employee $a, Employee $b): int => strnatcmp($a->displayName(), $b->displayName()),
            ])
            ->map(fn (Employee $employee): array => [
                'id' => $employee->id,
                'name' => (string) $employee->user?->name,
                'display_name' => $employee->displayName(),
                'title' => $employee->position?->title,
                'photo' => $employee->user?->photo_path,
                'has_left' => $employee->employment_status->hasLeft(),
            ])
            ->values()
            ->all();
    }
}
