<?php

use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use spawaskar\Tags\Models\Tag;
use spawaskar\Tags\Tests\Fixtures\TestModel;

// Ask for Inertia's JSON page, so the tests don't need the app's root view.
const INERTIA = ['X-Inertia' => 'true'];

it('does not register the tag manager routes unless enabled', function () {
    // Assert
    expect(Route::has('tags.manager.index'))->toBeFalse();
});

it('serves the tag manager page at the configured path', function () {
    // Arrange
    enableTagManager('admin/tags');

    // Act
    $response = $this->get('/admin/tags', INERTIA);

    // Assert
    $response->assertOk()
        ->assertJsonPath('component', 'tags/Manager')
        ->assertJsonPath('props.storeUrl', route('tags.manager.store'));
    expect(route('tags.manager.index'))->toEndWith('/admin/tags');
});

it('renders the configured page component', function () {
    // Arrange
    config(['tags.manager.component' => 'Admin/Tags']);
    enableTagManager();

    // Act
    $response = $this->get(route('tags.manager.index'), INERTIA);

    // Assert
    $response->assertJsonPath('component', 'Admin/Tags');
});

it('lists every tag with its details and how many models use it', function () {
    // Arrange
    useAdvancedMode();
    config(['tags.models' => [TestModel::class]]);
    enableTagManager();
    TestModel::create(['name' => 'First'])->attachTags(['pottery', 'bone']);
    TestModel::create(['name' => 'Second'])->attachTags('pottery');
    Tag::create(['name' => 'unused', 'color' => '#eb5e41', 'icon' => 'star', 'model_type' => (new TestModel)->getMorphClass()]);

    // Act
    $response = $this->get(route('tags.manager.index'), INERTIA);

    // Assert
    $response->assertOk()
        ->assertJsonPath('props.tags.*.name', ['bone', 'pottery', 'unused'])
        ->assertJsonPath('props.tags.*.uses', [1, 2, 0])
        ->assertJsonPath('props.tags.2.color', '#eb5e41')
        ->assertJsonPath('props.tags.2.icon', 'star')
        ->assertJsonPath('props.tags.2.model', 'TestModel')
        ->assertJsonPath('props.tags.2.updateUrl', route('tags.manager.update', Tag::where('name', 'unused')->firstOrFail()->id))
        ->assertJsonPath('props.models.0.label', 'TestModel');
});

it('creates a tag from the new tag popup', function () {
    // Arrange
    useAdvancedMode();
    config(['tags.models' => [TestModel::class]]);
    enableTagManager();
    $modelType = (new TestModel)->getMorphClass();

    // Act
    $response = $this->post(route('tags.manager.store'), [
        'name' => ' Pottery ',
        'description' => 'Ceramic fragments',
        'color' => '#eb5e41',
        'icon' => 'star',
        'modelType' => $modelType,
    ]);

    // Assert
    $response->assertRedirect(route('tags.manager.index'));
    $tag = Tag::where('name', 'pottery')->firstOrFail();
    expect($tag->description)->toBe('Ceramic fragments')
        ->and($tag->color)->toBe('#eb5e41')
        ->and($tag->icon)->toBe('star')
        ->and($tag->model_type)->toBe($modelType);
});

it('refuses a tag name that already exists', function () {
    // Arrange
    enableTagManager();
    Tag::create(['name' => 'pottery']);

    // Act
    $response = $this->post(route('tags.manager.store'), ['name' => 'POTTERY']);

    // Assert
    $response->assertSessionHasErrors('name');
    expect(Tag::count())->toBe(1);
});

it('allows a name another model has, but not one the same model has', function () {
    // Arrange
    useAdvancedMode();
    config(['tags.models' => [TestModel::class]]);
    enableTagManager();
    Tag::create(['name' => 'pottery', 'model_type' => 'App\Models\Other']);
    $tag = ['name' => 'pottery', 'modelType' => (new TestModel)->getMorphClass()];

    // Act and assert: session errors are checked after each request, since they're shared
    $this->post(route('tags.manager.store'), $tag)->assertSessionHasNoErrors();
    $this->post(route('tags.manager.store'), $tag)->assertSessionHasErrors('name');

    expect(Tag::where('name', 'pottery')->count())->toBe(2);
});

it('refuses colors, icons, and models that are not allowed', function () {
    // Arrange
    useAdvancedMode();
    enableTagManager();

    // Act
    $response = $this->post(route('tags.manager.store'), [
        'name' => 'pottery',
        'color' => 'not-a-color',
        'icon' => 'Not an icon!',
        'modelType' => 'App\Models\Unlisted',
    ]);

    // Assert
    $response->assertSessionHasErrors(['color', 'icon', 'modelType']);
    expect(Tag::count())->toBe(0);
});

it('edits a tag\'s name, description, color, and icon', function () {
    // Arrange
    useAdvancedMode();
    enableTagManager();
    $modelType = (new TestModel)->getMorphClass();
    $tag = Tag::create(['name' => 'pottery', 'description' => 'Old', 'color' => 'red', 'icon' => 'flag', 'model_type' => $modelType]);

    // Act
    $response = $this->patch(route('tags.manager.update', $tag->id), [
        'name' => ' Ceramics ',
        'description' => 'Clay fragments',
        'color' => '#eb5e41',
        'icon' => 'star',
    ]);

    // Assert
    $response->assertRedirect(route('tags.manager.index'));
    $tag->refresh();
    expect($tag->name)->toBe('ceramics')
        ->and($tag->description)->toBe('Clay fragments')
        ->and($tag->color)->toBe('#eb5e41')
        ->and($tag->icon)->toBe('star')
        ->and($tag->model_type)->toBe($modelType);
});

it('keeps an edited tag on its items and on its model', function () {
    // Arrange
    useAdvancedMode();
    config(['tags.models' => [TestModel::class]]);
    enableTagManager();
    $model = TestModel::create(['name' => 'Example'])->attachTags('pottery');
    $tag = Tag::where('name', 'pottery')->firstOrFail();
    $modelType = $tag->model_type;

    // Act
    $this->patch(route('tags.manager.update', $tag->id), ['name' => 'ceramics', 'modelType' => 'App\Models\Other'])
        ->assertSessionHasNoErrors();

    // Assert
    expect($model->tags()->pluck('name')->all())->toBe(['ceramics'])
        ->and($tag->refresh()->model_type)->toBe($modelType);
});

it('clears a description that is left blank', function () {
    // Arrange
    enableTagManager();
    $tag = Tag::create(['name' => 'pottery', 'description' => 'Old']);

    // Act
    $this->patch(route('tags.manager.update', $tag->id), ['name' => 'pottery', 'description' => '  '])
        ->assertSessionHasNoErrors();

    // Assert
    expect($tag->refresh()->description)->toBeNull();
});

it('lets a tag keep its own name when other details change', function () {
    // Arrange
    enableTagManager();
    $tag = Tag::create(['name' => 'pottery']);

    // Act
    $response = $this->patch(route('tags.manager.update', $tag->id), ['name' => 'Pottery', 'color' => 'blue']);

    // Assert
    $response->assertSessionHasNoErrors();
    expect($tag->refresh()->color)->toBe('blue');
});

it('refuses to rename a tag to a name its model already has', function () {
    // Arrange
    useAdvancedMode();
    enableTagManager();
    $modelType = (new TestModel)->getMorphClass();
    Tag::create(['name' => 'pottery', 'model_type' => $modelType]);
    $bone = Tag::create(['name' => 'bone', 'model_type' => $modelType]);

    // Act
    $response = $this->patch(route('tags.manager.update', $bone->id), ['name' => 'POTTERY']);

    // Assert
    $response->assertSessionHasErrors('name');
    expect($bone->refresh()->name)->toBe('bone');
});

it('lets a tag take a name another model has', function () {
    // Arrange
    useAdvancedMode();
    enableTagManager();
    Tag::create(['name' => 'pottery', 'model_type' => 'App\Models\Other']);
    $bone = Tag::create(['name' => 'bone', 'model_type' => (new TestModel)->getMorphClass()]);

    // Act
    $response = $this->patch(route('tags.manager.update', $bone->id), ['name' => 'pottery']);

    // Assert
    $response->assertSessionHasNoErrors();
    expect($bone->refresh()->name)->toBe('pottery');
});

it('refuses a blank name, and colors and icons that are not allowed, when editing', function () {
    // Arrange
    useAdvancedMode();
    enableTagManager();
    $tag = Tag::create(['name' => 'pottery', 'model_type' => (new TestModel)->getMorphClass()]);

    // Act
    $response = $this->patch(route('tags.manager.update', $tag->id), [
        'name' => '   ',
        'color' => 'not-a-color',
        'icon' => 'Not an icon!',
    ]);

    // Assert
    $response->assertSessionHasErrors(['name', 'color', 'icon']);
    expect($tag->refresh()->name)->toBe('pottery');
});

it('returns not found when editing a tag that does not exist', function () {
    // Arrange
    enableTagManager();

    // Act
    $response = $this->patch(route('tags.manager.update', 999), ['name' => 'pottery']);

    // Assert
    $response->assertNotFound();
});

it('only edits the logged-in user\'s team\'s tags', function () {
    // Arrange
    useTeams();
    enableTagManager();
    $this->actingAs(new GenericUser(['id' => 1, 'current_team_id' => 1]));
    $mine = Tag::create(['name' => 'pottery', 'team_id' => 1]);
    $theirs = Tag::create(['name' => 'pottery', 'team_id' => 2]);

    // Act and assert
    $this->patch(route('tags.manager.update', $theirs->id), ['name' => 'ceramics'])->assertNotFound();
    $this->patch(route('tags.manager.update', $mine->id), ['name' => 'ceramics'])->assertSessionHasNoErrors();

    expect($theirs->refresh()->name)->toBe('pottery')
        ->and($mine->refresh()->name)->toBe('ceramics');
});

it('deletes a tag and removes it from every model', function () {
    // Arrange
    enableTagManager();
    $model = TestModel::create(['name' => 'Example'])->attachTags(['pottery', 'bone']);
    $tag = Tag::where('name', 'pottery')->firstOrFail();

    // Act
    $response = $this->delete(route('tags.manager.destroy', $tag->id));

    // Assert
    $response->assertRedirect(route('tags.manager.index'));
    expect(Tag::pluck('name')->all())->toBe(['bone'])
        ->and(DB::table('taggables')->where('tag_id', $tag->id)->count())->toBe(0)
        ->and($model->tags()->pluck('name')->all())->toBe(['bone']);
});

it('returns not found when deleting a tag that does not exist', function () {
    // Arrange
    enableTagManager();

    // Act
    $response = $this->delete(route('tags.manager.destroy', 999));

    // Assert
    $response->assertNotFound();
});
