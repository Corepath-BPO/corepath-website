<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobPostingRequest;
use App\Http\Requests\UpdateJobPostingRequest;
use App\Models\Department;
use App\Models\JobPosting;
use App\Models\Position;
use App\Support\ImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Stevebauman\Purify\Facades\Purify;

class CareerController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/careers/Index', [
            'postings' => JobPosting::query()
                ->with('department:id,name')
                ->withCount('applications')
                ->latest()
                ->get()
                ->map(fn (JobPosting $posting): array => [
                    'id' => $posting->id,
                    'title' => $posting->title,
                    'slug' => $posting->slug,
                    'location' => $posting->location,
                    'employment_type' => $posting->employment_type,
                    'department_id' => $posting->department_id,
                    'department_name' => $posting->department?->name,
                    'position_id' => $posting->position_id,
                    'description' => $posting->description,
                    'banner_path' => $posting->banner_path,
                    'is_published' => $posting->is_published,
                    'closes_at' => $posting->closes_at?->toDateString(),
                    'applications_count' => $posting->applications_count,
                ]),
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
            'positions' => Position::query()
                ->where('is_active', true)
                ->withCount('employees')
                ->orderBy('title')
                ->get()
                ->map(fn (Position $position): array => [
                    'id' => $position->id,
                    'title' => $position->title,
                    'department_id' => $position->department_id,
                    'is_vacant' => $position->employees_count === 0,
                ]),
        ]);
    }

    public function store(StoreJobPostingRequest $request): RedirectResponse
    {
        $data = $this->preparedData($request);
        $data['slug'] = $this->uniqueSlug($request->string('title')->value());
        $data['created_by'] = $request->user()->id;

        if ($request->hasFile('banner')) {
            $data['banner_path'] = $this->storeBanner($request);
        }

        JobPosting::create($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Job posting created.')]);

        return to_route('admin.careers.index');
    }

    public function update(UpdateJobPostingRequest $request, JobPosting $jobPosting): RedirectResponse
    {
        $data = $this->preparedData($request);

        if ($request->hasFile('banner')) {
            $this->deleteBanner($jobPosting->banner_path);
            $data['banner_path'] = $this->storeBanner($request);
        }

        $jobPosting->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Job posting updated.')]);

        return to_route('admin.careers.index');
    }

    public function destroy(JobPosting $jobPosting): RedirectResponse
    {
        $this->deleteBanner($jobPosting->banner_path);
        $jobPosting->applications()->get()->each->delete();
        $jobPosting->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Job posting deleted.')]);

        return to_route('admin.careers.index');
    }

    /**
     * Validated fields with the body sanitized and publish timestamp resolved.
     *
     * @return array<string, mixed>
     */
    private function preparedData(StoreJobPostingRequest|UpdateJobPostingRequest $request): array
    {
        $data = $request->safe()->except(['banner', 'description']);
        $data['description'] = Purify::clean($request->string('description')->value());
        $data['is_published'] = $request->boolean('is_published');
        $data['published_at'] = $data['is_published'] ? now() : null;

        return $data;
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $i = 1;

        while (JobPosting::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private function storeBanner(StoreJobPostingRequest|UpdateJobPostingRequest $request): string
    {
        return ImageStorage::storePublicly($request->file('banner'), 'job-banners');
    }

    private function deleteBanner(?string $bannerPath): void
    {
        if ($bannerPath === null || ! str_starts_with($bannerPath, '/storage/')) {
            return;
        }

        Storage::disk('public')->delete(str_replace('/storage/', '', $bannerPath));
    }
}
