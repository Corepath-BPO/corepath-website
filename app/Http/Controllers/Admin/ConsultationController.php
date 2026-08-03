<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ConsultationController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/consultations/Index', [
            'requests' => Consultation::query()
                ->latest()
                ->get()
                ->map(fn (Consultation $consultation): array => [
                    'id' => $consultation->id,
                    'name' => $consultation->name,
                    'email' => $consultation->email,
                    'phone' => $consultation->phone,
                    'company' => $consultation->company,
                    'position_wanted' => $consultation->position_wanted,
                    'message' => $consultation->message,
                    'status' => $consultation->status,
                    'created_at' => $consultation->created_at?->diffForHumans(),
                ]),
        ]);
    }

    public function destroy(Consultation $consultation): RedirectResponse
    {
        $consultation->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Consultation deleted.'),
        ]);

        return to_route('admin.consultations.index');
    }
}
