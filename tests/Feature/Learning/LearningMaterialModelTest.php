<?php

use App\Models\LearningMaterial;
use App\Models\LearningMaterialAttachment;
use App\Models\LearningMaterialLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('categories are the distinct ones in use, A to Z', function () {
    LearningMaterial::factory()->create(['category' => 'Onboarding']);
    LearningMaterial::factory()->create(['category' => 'Excel']);
    LearningMaterial::factory()->create(['category' => 'Excel']);

    expect(LearningMaterial::categories())->toBe(['Excel', 'Onboarding']);
});

test('a category typed in another case adopts the existing spelling', function () {
    LearningMaterial::factory()->create(['category' => 'Customer Service']);

    expect(LearningMaterial::canonicalCategory('customer service'))->toBe('Customer Service')
        ->and(LearningMaterial::canonicalCategory('  Excel  '))->toBe('Excel');
});

test('the library orders by category, then position, then title', function () {
    LearningMaterial::factory()->create(['category' => 'Excel', 'sort_order' => 2, 'title' => 'Pivot tables']);
    LearningMaterial::factory()->create(['category' => 'Excel', 'sort_order' => 1, 'title' => 'Formulas']);
    LearningMaterial::factory()->create(['category' => 'Culture', 'sort_order' => 9, 'title' => 'Our story']);

    expect(LearningMaterial::query()->inLibraryOrder()->pluck('title')->all())
        ->toBe(['Our story', 'Formulas', 'Pivot tables']);
});

test('slugs stay unique', function () {
    LearningMaterial::factory()->create(['slug' => 'excel-basics']);

    expect(LearningMaterial::uniqueSlug('Excel Basics'))->toBe('excel-basics-1');
});

test('an upload is stored privately and its file leaves with it', function () {
    Storage::fake('local');
    $material = LearningMaterial::factory()->create();

    $attachment = $material->attachUpload(UploadedFile::fake()->create('deck.pptx', 100));

    Storage::disk('local')->assertExists($attachment->file_path);
    expect($attachment->original_name)->toBe('deck.pptx')
        ->and($attachment->file_path)->toStartWith('learning-materials/');

    $material->delete();

    Storage::disk('local')->assertMissing($attachment->file_path);
    expect(LearningMaterialAttachment::count())->toBe(0);
});

test('only pdfs and images have an inline preview', function (string $mime, string $kind) {
    $attachment = LearningMaterialAttachment::factory()->make(['mime_type' => $mime]);

    expect($attachment->previewKind())->toBe($kind);
})->with([
    ['application/pdf', 'pdf'],
    ['image/png', 'image'],
    ['video/mp4', 'none'],
    ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'none'],
    ['image/svg+xml', 'none'],
    ['image/svg+xml;x', 'none'],
    ['image/x-icon', 'none'],
]);

test('the stored type is the one read from the file, not the one the browser claimed', function () {
    Storage::fake('local');
    $material = LearningMaterial::factory()->create();
    $png = UploadedFile::fake()->image('chart.png');
    $disguised = new UploadedFile($png->getPathname(), 'chart.png', 'image/svg+xml', null, true);

    expect($material->attachUpload($disguised)->mime_type)->toBe('image/png');
});

test('a link names the site it goes to', function () {
    $link = LearningMaterialLink::factory()->make(['url' => 'https://www.youtube.com/watch?v=abc']);

    expect($link->domain())->toBe('youtube.com');
});
