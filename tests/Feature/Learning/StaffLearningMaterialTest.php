<?php

use App\Models\LearningMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('staff see published materials grouped by category', function () {
    LearningMaterial::factory()->create(['title' => 'Formulas', 'category' => 'Excel']);
    LearningMaterial::factory()->create(['title' => 'Our story', 'category' => 'Culture']);
    LearningMaterial::factory()->draft()->create(['title' => 'Unfinished', 'category' => 'Excel']);

    $this->actingAs(User::factory()->staff()->create())
        ->get(route('learning.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('learning/Index')
            ->has('groups', 2)
            ->where('groups.0.category', 'Culture')
            ->where('groups.1.category', 'Excel')
            ->has('groups.1.materials', 1)
            ->where('groups.1.materials.0.title', 'Formulas'));
});

test('staff open a published material with its files and links, not a draft', function () {
    $material = LearningMaterial::factory()->create(['slug' => 'excel-basics']);
    $material->links()->create(['label' => 'Video', 'url' => 'https://www.youtube.com/watch?v=abc', 'sort_order' => 1]);
    $draft = LearningMaterial::factory()->draft()->create();
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->get(route('learning.show', $material))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('learning/Show')
            ->where('material.slug', 'excel-basics')
            ->where('material.links.0.domain', 'youtube.com'));

    $this->get(route('learning.show', $draft))->assertNotFound();
});

test('guests are sent to log in', function () {
    $material = LearningMaterial::factory()->create();

    $this->get(route('learning.show', $material))->assertRedirect(route('login'));
});

test('staff can open a pdf in place and download it', function () {
    Storage::fake('local');
    $material = LearningMaterial::factory()->create();
    $attachment = $material->attachUpload(UploadedFile::fake()->create('guide.pdf', 10, 'application/pdf'));
    $this->actingAs(User::factory()->staff()->create());

    $inline = $this->get(route('learning.files.show', [$material, $attachment]))->assertOk();
    expect($inline->headers->get('content-disposition'))->toStartWith('inline')
        ->and($inline->headers->get('x-content-type-options'))->toBe('nosniff');

    $download = $this->get(route('learning.files.show', [$material, $attachment, 'download' => 1]))->assertOk();
    expect($download->headers->get('content-disposition'))->toStartWith('attachment');
});

test('a file the browser should not render is always a download', function () {
    Storage::fake('local');
    $material = LearningMaterial::factory()->create();
    $attachment = $material->attachUpload(UploadedFile::fake()->create('deck.pptx', 10));

    $response = $this->actingAs(User::factory()->staff()->create())
        ->get(route('learning.files.show', [$material, $attachment]))
        ->assertOk();

    expect($response->headers->get('content-disposition'))->toStartWith('attachment');
});

test('a draft file, or a file asked for through another material, is not found', function () {
    Storage::fake('local');
    $published = LearningMaterial::factory()->create();
    $draft = LearningMaterial::factory()->draft()->create();
    $draftFile = $draft->attachUpload(UploadedFile::fake()->create('secret.pdf', 10, 'application/pdf'));
    $this->actingAs(User::factory()->staff()->create());

    $this->get(route('learning.files.show', [$draft, $draftFile]))->assertNotFound();
    $this->get(route('learning.files.show', [$published, $draftFile]))->assertNotFound();
});

test('an image is served inline under its own fixed type', function () {
    Storage::fake('local');
    $material = LearningMaterial::factory()->create();
    $attachment = $material->attachUpload(UploadedFile::fake()->image('chart.png'));
    $attachment->update(['mime_type' => 'image/png']);

    $response = $this->actingAs(User::factory()->staff()->create())
        ->get(route('learning.files.show', [$material, $attachment]))
        ->assertOk();

    expect($response->headers->get('content-type'))->toBe('image/png')
        ->and($response->headers->get('content-disposition'))->toStartWith('inline');
});

test('a file stored with a disguised svg type is only ever downloaded', function () {
    Storage::fake('local');
    $material = LearningMaterial::factory()->create();
    $attachment = $material->attachUpload(UploadedFile::fake()->create('trap.pdf', 10, 'application/pdf'));
    $attachment->update(['mime_type' => 'image/svg+xml;x']);

    $response = $this->actingAs(User::factory()->staff()->create())
        ->get(route('learning.files.show', [$material, $attachment]))
        ->assertOk();

    expect($response->headers->get('content-disposition'))->toStartWith('attachment');
});
