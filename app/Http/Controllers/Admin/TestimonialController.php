<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTestimonialRequest;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TestimonialController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/testimonials/Index', [
            'testimonials' => Testimonial::query()
                ->orderBy('sort_order')
                ->latest()
                ->get()
                ->map(fn (Testimonial $testimonial): array => [
                    'id' => $testimonial->id,
                    'name' => $testimonial->name,
                    'title' => $testimonial->title,
                    'company' => $testimonial->company,
                    'quote' => $testimonial->quote,
                    'avatar_url' => $testimonial->avatar_url,
                    'rating' => $testimonial->rating,
                    'is_published' => $testimonial->is_published,
                    'created_at' => $testimonial->created_at?->diffForHumans(),
                ]),
        ]);
    }

    public function store(StoreTestimonialRequest $request): RedirectResponse
    {
        Testimonial::create($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Testimonial created.'),
        ]);

        return to_route('admin.testimonials.index');
    }

    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Testimonial deleted.'),
        ]);

        return to_route('admin.testimonials.index');
    }
}
