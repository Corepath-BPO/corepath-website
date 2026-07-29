<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePartnerLogoRequest;
use App\Http\Requests\UpdatePartnerLogoRequest;
use App\Models\PartnerLogo;
use App\Support\ImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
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
                    'website_url' => $logo->website_url,
                    'is_active' => $logo->is_active,
                    'created_at' => $logo->created_at?->diffForHumans(),
                ]),
        ]);
    }

    public function store(StorePartnerLogoRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('logo');
        $data['logo_path'] = $this->storeLogo($request);

        PartnerLogo::create($data);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Partner logo created.'),
        ]);

        return to_route('admin.partner-logos.index');
    }

    public function update(UpdatePartnerLogoRequest $request, PartnerLogo $partnerLogo): RedirectResponse
    {
        $data = $request->safe()->except('logo');

        if ($request->hasFile('logo')) {
            $this->deleteStoredLogo($partnerLogo->logo_path);
            $data['logo_path'] = $this->storeLogo($request);
        }

        $partnerLogo->update($data);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Partner logo updated.'),
        ]);

        return to_route('admin.partner-logos.index');
    }

    public function destroy(PartnerLogo $partnerLogo): RedirectResponse
    {
        $this->deleteStoredLogo($partnerLogo->logo_path);
        $partnerLogo->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Partner logo deleted.'),
        ]);

        return to_route('admin.partner-logos.index');
    }

    private function storeLogo(StorePartnerLogoRequest|UpdatePartnerLogoRequest $request): string
    {
        return ImageStorage::storePublicly($request->file('logo'), 'partner-logos');
    }

    private function deleteStoredLogo(?string $logoPath): void
    {
        if ($logoPath === null || ! str_starts_with($logoPath, '/storage/')) {
            return;
        }

        Storage::disk('public')->delete(str_replace('/storage/', '', $logoPath));
    }
}
