<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePartnerLogoRequest;
use App\Models\PartnerLogo;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PartnerLogoController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/partner-logos/Index', [
            'partnerLogos' => PartnerLogo::query()
                ->orderBy('name')
                ->get()
                ->map(fn (PartnerLogo $logo): array => [
                    'id' => $logo->id,
                    'name' => $logo->name,
                    'logo_path' => $logo->logo_path,
                    'is_active' => $logo->is_active,
                    'created_at' => $logo->created_at?->diffForHumans(),
                ]),
        ]);
    }

    public function store(StorePartnerLogoRequest $request): RedirectResponse
    {
        PartnerLogo::create($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Partner logo created.'),
        ]);

        return to_route('admin.partner-logos.index');
    }

    public function update(StorePartnerLogoRequest $request, PartnerLogo $partnerLogo): RedirectResponse
    {
        $partnerLogo->update($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Partner logo updated.'),
        ]);

        return to_route('admin.partner-logos.index');
    }

    public function destroy(PartnerLogo $partnerLogo): RedirectResponse
    {
        $partnerLogo->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Partner logo deleted.'),
        ]);

        return to_route('admin.partner-logos.index');
    }
}
