<?php

use App\Models\LearningMaterial;
use App\Models\LearningMaterialAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function learningAdmin(): User
{
    return User::factory()->withModules(['hr'])->create();
}

test('hr admins see every material, drafts included', function () {
    LearningMaterial::factory()->create(['title' => 'Excel basics', 'category' => 'Excel']);
    LearningMaterial::factory()->draft()->create(['title' => 'Unfinished', 'category' => 'Excel']);

    $this->actingAs(learningAdmin())
        ->get(route('admin.learning.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/learning/Index')
            ->has('materials', 2));
});

test('an admin without the hr module and staff are kept out', function () {
    $this->actingAs(User::factory()->withModules(['company'])->create())
        ->get(route('admin.learning.index'))
        ->assertForbidden();

    $this->actingAs(User::factory()->staff()->create())
        ->get(route('admin.learning.index'))
        ->assertForbidden();
});

test('an admin can create a material with text, files and links', function () {
    Storage::fake('local');
    $admin = learningAdmin();

    $this->actingAs($admin)
        ->post(route('admin.learning.store'), [
            'title' => 'Excel basics',
            'category' => 'Excel',
            'summary' => 'Start here.',
            'body' => '<p>Read this first.</p><script>alert(1)</script>',
            'is_published' => true,
            'files' => [UploadedFile::fake()->create('workbook.xlsx', 200)],
            'links' => [['label' => 'Video walkthrough', 'url' => 'https://www.youtube.com/watch?v=abc']],
        ])
        ->assertRedirect();

    $material = LearningMaterial::sole();

    expect($material->body)->toBe('<p>Read this first.</p>')
        ->and($material->user_id)->toBe($admin->id)
        ->and($material->slug)->toBe('excel-basics')
        ->and($material->attachments)->toHaveCount(1)
        ->and($material->links->sole()->label)->toBe('Video walkthrough');
    Storage::disk('local')->assertExists($material->attachments->sole()->file_path);
});

test('a link alone or a file alone is enough', function () {
    Storage::fake('local');

    $this->actingAs(learningAdmin())
        ->post(route('admin.learning.store'), [
            'title' => 'Only a link',
            'category' => 'Culture',
            'links' => [['label' => 'Handbook', 'url' => 'https://example.com/handbook']],
        ])
        ->assertSessionHasNoErrors();

    $this->post(route('admin.learning.store'), [
        'title' => 'Only a file',
        'category' => 'Culture',
        'files' => [UploadedFile::fake()->create('guide.pdf', 50, 'application/pdf')],
    ])->assertSessionHasNoErrors();

    expect(LearningMaterial::count())->toBe(2);
});

test('a material with nothing in it is refused', function () {
    $this->actingAs(learningAdmin())
        ->post(route('admin.learning.store'), [
            'title' => 'Empty',
            'category' => 'Culture',
            'body' => '<p></p>',
        ])
        ->assertSessionHasErrors(['body' => 'Add some text, a file, or a link.']);
});

test('only http and https links are accepted', function (string $url) {
    $this->actingAs(learningAdmin())
        ->post(route('admin.learning.store'), [
            'title' => 'Sneaky',
            'category' => 'Culture',
            'links' => [['label' => 'Click me', 'url' => $url]],
        ])
        ->assertSessionHasErrors('links.0.url');
})->with(['javascript:alert(1)', 'ftp://example.com/file', 'data:text/html,hi']);

test('blank link rows are dropped, half-filled ones are not', function () {
    $this->actingAs(learningAdmin())
        ->post(route('admin.learning.store'), [
            'title' => 'Tidy',
            'category' => 'Culture',
            'body' => '<p>Text.</p>',
            'links' => [['label' => '', 'url' => ''], ['label' => 'No url', 'url' => '']],
        ])
        ->assertSessionHasErrors('links.0.url')
        ->assertSessionDoesntHaveErrors('links.1.url');
});

test('a file over 20 MB is sent to OneDrive or Google Drive', function () {
    Storage::fake('local');

    $this->actingAs(learningAdmin())
        ->post(route('admin.learning.store'), [
            'title' => 'Big',
            'category' => 'Culture',
            'files' => [UploadedFile::fake()->create('long.mp4', 20481, 'video/mp4')],
        ])
        ->assertSessionHasErrors(['files.0' => 'This file is over 20 MB. Save it to OneDrive or Google Drive and add the share link under Links instead.']);
});

test('a new category spelling joins the existing one', function () {
    LearningMaterial::factory()->create(['category' => 'Customer Service']);

    $this->actingAs(learningAdmin())
        ->post(route('admin.learning.store'), [
            'title' => 'Calls',
            'category' => 'customer service',
            'body' => '<p>Text.</p>',
        ]);

    expect(LearningMaterial::where('title', 'Calls')->value('category'))->toBe('Customer Service');
});

test('the editor offers the categories already in use', function () {
    LearningMaterial::factory()->create(['category' => 'Excel']);

    $this->actingAs(learningAdmin())
        ->get(route('admin.learning.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/learning/Create')
            ->where('categories', ['Excel']));
});

test('updating replaces the links', function () {
    $material = LearningMaterial::factory()->create();
    $material->links()->create(['label' => 'Old', 'url' => 'https://old.example.com']);

    $this->actingAs(learningAdmin())
        ->put(route('admin.learning.update', $material), [
            'title' => $material->title,
            'category' => $material->category,
            'body' => '<p>Still here.</p>',
            'links' => [['label' => 'New', 'url' => 'https://new.example.com']],
        ])
        ->assertRedirect(route('admin.learning.edit', $material));

    expect($material->links()->pluck('label')->all())->toBe(['New']);
});

test('files are added and removed from the edit page', function () {
    Storage::fake('local');
    $material = LearningMaterial::factory()->create();

    $this->actingAs(learningAdmin())
        ->post(route('admin.learning.files.store', $material), [
            'files' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')],
        ])
        ->assertSessionHasNoErrors();

    $attachment = $material->attachments()->sole();

    $this->delete(route('admin.learning.files.destroy', [$material, $attachment]));

    expect($material->attachments()->count())->toBe(0);
    Storage::disk('local')->assertMissing($attachment->file_path);
});

test('the last file cannot be removed from a material with nothing else in it', function () {
    Storage::fake('local');
    $material = LearningMaterial::factory()->create(['body' => null]);
    $attachment = $material->attachUpload(UploadedFile::fake()->create('only.pdf', 10, 'application/pdf'));

    $this->actingAs(learningAdmin())
        ->delete(route('admin.learning.files.destroy', [$material, $attachment]))
        ->assertSessionHasErrors(['file' => 'Add some text, a file, or a link.']);

    expect($material->attachments()->count())->toBe(1);
});

test('a file cannot be removed through another material', function () {
    $material = LearningMaterial::factory()->create();
    $other = LearningMaterialAttachment::factory()->create();

    $this->actingAs(learningAdmin())
        ->delete(route('admin.learning.files.destroy', [$material, $other]))
        ->assertNotFound();
});

test('publishing flips from the list and reorder saves positions', function () {
    $first = LearningMaterial::factory()->draft()->create(['category' => 'Excel']);
    $second = LearningMaterial::factory()->create(['category' => 'Excel']);

    $this->actingAs(learningAdmin())->post(route('admin.learning.toggle', $first));
    expect($first->fresh()->is_published)->toBeTrue();

    $this->post(route('admin.learning.reorder'), ['ids' => [$second->id, $first->id]]);
    expect($second->fresh()->sort_order)->toBe(1)
        ->and($first->fresh()->sort_order)->toBe(2);
});

test('deleting a material deletes its files', function () {
    Storage::fake('local');
    $material = LearningMaterial::factory()->create();
    $attachment = $material->attachUpload(UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'));

    $this->actingAs(learningAdmin())
        ->delete(route('admin.learning.destroy', $material))
        ->assertRedirect(route('admin.learning.index'));

    expect(LearningMaterial::count())->toBe(0);
    Storage::disk('local')->assertMissing($attachment->file_path);
});

test('the editor is told exactly when the material was saved, so it reloads after every save', function () {
    $material = LearningMaterial::factory()->create();
    $material->forceFill(['updated_at' => '2026-10-01 09:30:15'])->saveQuietly();

    $this->actingAs(learningAdmin())
        ->get(route('admin.learning.edit', $material))
        ->assertInertia(fn (Assert $page) => $page
            ->where('material.saved_at', $material->fresh()->updated_at->toISOString()));
});
