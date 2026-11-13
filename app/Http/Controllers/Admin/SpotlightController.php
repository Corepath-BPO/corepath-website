<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSpotlightRequest;
use App\Http\Requests\UpdateSpotlightRequest;
use App\Models\Employee;
use App\Models\PageView;
use App\Models\Spotlight;
use App\Support\ImageStorage;
use App\Support\PageSeo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Employee Spotlight, as the site managers keep it: a title, a finished
 * graphic, and one switch for whether the public page shows it.
 */
class SpotlightController extends Controller
{
    public function index(): Response
    {
        $spotlights = Spotlight::query()
            ->with(['employee.user:id,name', 'employee.pds:id,employee_id,surname,first_name,middle_name,name_extension'])
            ->inFeatureOrder()
            ->get();

        $traffic = $this->traffic($spotlights->map(fn (Spotlight $spotlight): string => $spotlight->publicPath())->all());

        return Inertia::render('admin/spotlights/Index', [
            'spotlights' => $spotlights
                ->map(fn (Spotlight $spotlight): array => [
                    'id' => $spotlight->id,
                    'title' => $spotlight->title,
                    'employee_id' => $spotlight->employee_id,
                    'employee_name' => $spotlight->employee?->displayName(),
                    'image' => $spotlight->fullImage(),
                    'thumb' => $spotlight->card()['src'],
                    'has_graphic' => $spotlight->image_path !== null,
                    'video_url' => $spotlight->video_url,
                    'featured_on' => $spotlight->featured_on->format('Y-m-d'),
                    'featured_label' => $spotlight->featured_on->format('F j, Y'),
                    'is_published' => $spotlight->is_published,
                    'url' => $spotlight->publicPath(),
                    'share_url' => PageSeo::canonicalFor($spotlight->publicPath()),
                    'stats' => $traffic[$spotlight->publicPath()] ?? ['views' => 0, 'views_30d' => 0, 'visitors' => 0],
                ])
                ->values()
                ->all(),
            'employees' => $this->employeeOptions(),
        ]);
    }

    public function store(StoreSpotlightRequest $request): RedirectResponse
    {
        Spotlight::create([
            ...$request->safe()->except('image'),
            ...($request->hasFile('image') ? $this->storeImage($request->file('image')) : []),
            'created_by' => $request->user()?->id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Spotlight created.')]);

        return to_route('admin.spotlights.index');
    }

    public function update(UpdateSpotlightRequest $request, Spotlight $spotlight): RedirectResponse
    {
        $data = $request->safe()->except('image');

        if ($request->hasFile('image')) {
            $spotlight->deleteImages();
            $data = [...$data, ...$this->storeImage($request->file('image'))];
        }

        $spotlight->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Spotlight updated.')]);

        return to_route('admin.spotlights.index');
    }

    public function destroy(Spotlight $spotlight): RedirectResponse
    {
        $spotlight->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Spotlight deleted.')]);

        return to_route('admin.spotlights.index');
    }

    /**
     * Public views of each spotlight's own address, in one query.
     *
     * Counted from page_views by path, as PostController does for articles.
     * TrackPageView skips signed-in users and bots, so this is outside
     * traffic only -- the people managing the page do not inflate it.
     *
     * @param  list<string>  $paths
     * @return array<string, array{views: int, views_30d: int, visitors: int}>
     */
    private function traffic(array $paths): array
    {
        if ($paths === []) {
            return [];
        }

        return PageView::query()
            ->whereIn('path', $paths)
            ->selectRaw('path, COUNT(*) as views, SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as views_30d, COUNT(DISTINCT ip_hash) as visitors', [now()->subDays(30)])
            ->groupBy('path')
            ->get()
            ->mapWithKeys(fn (PageView $row): array => [$row->path => [
                'views' => (int) $row->getAttribute('views'),
                'views_30d' => (int) $row->getAttribute('views_30d'),
                'visitors' => (int) $row->getAttribute('visitors'),
            ]])
            ->all();
    }

    /**
     * @return array{image_path: string, thumb_path: string, thumb_width: int, thumb_height: int}
     */
    private function storeImage(UploadedFile $file): array
    {
        $stored = ImageStorage::storeWithThumbnail($file, 'spotlights', 'spotlight-thumbs');

        return [
            'image_path' => $stored['path'],
            'thumb_path' => $stored['thumb_path'],
            'thumb_width' => $stored['width'],
            'thumb_height' => $stored['height'],
        ];
    }

    /**
     * Current staff, by printed name, for the optional "who it features" picker.
     *
     * @return list<array{value: string, label: string}>
     */
    private function employeeOptions(): array
    {
        return Employee::query()
            ->currentlyEmployed()
            ->with(['user:id,name', 'pds:id,employee_id,surname,first_name,middle_name,name_extension'])
            ->whereHas('user')
            ->addSelect(['employee_sort_name' => Employee::displayNameQuery((new Employee)->qualifyColumn('user_id'))])
            ->orderBy('employee_sort_name')
            ->get()
            ->map(fn (Employee $employee): array => ['value' => (string) $employee->id, 'label' => $employee->displayName()])
            ->all();
    }
}
