<?php

namespace App\Http\Controllers;

use App\Models\LearningMaterial;
use App\Models\LearningMaterialAttachment;
use App\Models\LearningMaterialLink;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The Learning & Development library as staff browse it. Everyone signed in
 * sees the same published materials; drafts stay with HR.
 *
 * Unlike the handbook, these are meant to be taken away and used -- a
 * workbook to fill in, a deck to revise from -- so files download.
 */
class LearningMaterialController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var Collection<string, Collection<int, LearningMaterial>> $byCategory */
        $byCategory = LearningMaterial::query()
            ->visibleTo($request->user())
            ->withCount(['attachments', 'links'])
            ->inLibraryOrder()
            ->get()
            ->groupBy('category');

        return Inertia::render('learning/Index', [
            'groups' => $byCategory
                ->map(fn (Collection $materials, string $category): array => [
                    'category' => $category,
                    'materials' => $materials
                        ->map(fn (LearningMaterial $material): array => [
                            'title' => $material->title,
                            'slug' => $material->slug,
                            'summary' => $material->teaser(),
                            'has_body' => $material->hasWrittenBody(),
                            'attachments_count' => $material->attachments_count,
                            'links_count' => $material->links_count,
                        ])
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all(),
        ]);
    }

    public function show(Request $request, LearningMaterial $learningMaterial): Response
    {
        $this->ensureVisible($request, $learningMaterial);

        $learningMaterial->load(['attachments', 'links']);

        return Inertia::render('learning/Show', [
            'material' => [
                'title' => $learningMaterial->title,
                'slug' => $learningMaterial->slug,
                'category' => $learningMaterial->category,
                'summary' => $learningMaterial->summary,
                'body' => $learningMaterial->body ?? '',
                'updated_at' => $learningMaterial->updated_at?->toFormattedDateString(),
                'attachments' => $learningMaterial->attachments
                    ->map(fn (LearningMaterialAttachment $attachment): array => [
                        'id' => $attachment->id,
                        'name' => $attachment->original_name,
                        'size' => $attachment->size,
                        'preview' => $attachment->previewKind(),
                    ])
                    ->all(),
                'links' => $learningMaterial->links
                    ->map(fn (LearningMaterialLink $link): array => [
                        'label' => $link->label,
                        'url' => $link->url,
                        'domain' => $link->domain(),
                    ])
                    ->all(),
            ],
        ]);
    }

    /**
     * Open in the browser only what cannot carry script (a PDF or an image);
     * everything else, or anything asked for with ?download=1, arrives as a
     * download. nosniff holds the browser to the declared type.
     */
    public function file(Request $request, LearningMaterial $learningMaterial, LearningMaterialAttachment $attachment): StreamedResponse
    {
        $this->ensureVisible($request, $learningMaterial);
        abort_unless($attachment->learning_material_id === $learningMaterial->id, 404);
        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        $headers = ['X-Content-Type-Options' => 'nosniff'];

        if ($request->boolean('download') || $attachment->previewKind() === 'none') {
            return Storage::disk('local')->download($attachment->file_path, $attachment->original_name, $headers);
        }

        return Storage::disk('local')->response(
            $attachment->file_path,
            $attachment->original_name,
            ['Content-Type' => $attachment->inlineType(), ...$headers],
        );
    }

    /**
     * Not found, rather than forbidden, for a draft or a material meant for
     * someone else: staff outside the audience need not learn it exists.
     */
    private function ensureVisible(Request $request, LearningMaterial $material): void
    {
        abort_unless(
            LearningMaterial::query()->whereKey($material->id)->visibleTo($request->user())->exists(),
            404,
        );
    }
}
