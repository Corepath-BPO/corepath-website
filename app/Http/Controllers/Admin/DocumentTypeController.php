<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDocumentTypeRequest;
use App\Http\Requests\UpdateDocumentTypeRequest;
use App\Models\DocumentType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DocumentTypeController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/document-types/Index', [
            'types' => DocumentType::query()
                ->withCount(['documents', 'marks'])
                ->ordered()
                ->get()
                ->map(fn (DocumentType $type): array => [
                    'id' => $type->id,
                    'name' => $type->name,
                    'is_required' => $type->is_required,
                    'sort_order' => $type->sort_order,
                    'documents_count' => $type->documents_count,
                    'marks_count' => $type->marks_count,
                ]),
        ]);
    }

    public function store(StoreDocumentTypeRequest $request): RedirectResponse
    {
        DocumentType::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Document type added.')]);

        return to_route('admin.document-types.index');
    }

    public function update(UpdateDocumentTypeRequest $request, DocumentType $documentType): RedirectResponse
    {
        $documentType->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Document type updated.')]);

        return to_route('admin.document-types.index');
    }

    /**
     * Refused while files are filed under it: deleting would orphan them, and
     * switching Required off already takes it off every checklist.
     */
    public function destroy(DocumentType $documentType): RedirectResponse
    {
        if ($documentType->documents()->exists()) {
            throw ValidationException::withMessages([
                'type' => __('Files are filed under :name. Switch Required off instead.', ['name' => $documentType->name]),
            ]);
        }

        $documentType->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Document type deleted.')]);

        return to_route('admin.document-types.index');
    }
}
