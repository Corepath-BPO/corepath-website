<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePostCategoryRequest;
use App\Http\Requests\UpdatePostCategoryRequest;
use App\Models\PostCategory;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PostCategoryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/post-categories/Index', [
            'categories' => PostCategory::query()
                ->withCount('posts')
                ->orderBy('name')
                ->get()
                ->map(fn (PostCategory $category): array => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'description' => $category->description,
                    'posts_count' => $category->posts_count,
                ]),
        ]);
    }

    public function store(StorePostCategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = PostCategory::uniqueSlug($data['name']);

        PostCategory::create($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category created.')]);

        return to_route('admin.post-categories.index');
    }

    public function update(UpdatePostCategoryRequest $request, PostCategory $postCategory): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = PostCategory::uniqueSlug($data['name'], $postCategory->id);

        $postCategory->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category updated.')]);

        return to_route('admin.post-categories.index');
    }

    /**
     * Delete a category. Posts filed under it are kept and simply lose the
     * label -- a taxonomy change must never take articles down with it.
     */
    public function destroy(PostCategory $postCategory): RedirectResponse
    {
        $postCategory->posts()->detach();
        $postCategory->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category deleted.')]);

        return to_route('admin.post-categories.index');
    }
}
