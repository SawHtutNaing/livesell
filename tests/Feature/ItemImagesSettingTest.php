<?php

use App\Livewire\{ItemForm, Settings};
use App\Models\{Category, Item, Owner, Setting, User};
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    $this->admin = User::factory()->create();
    $this->actingAs($this->admin);
    $this->category = Category::create(['name' => 'Brand']);
    $this->owner = Owner::create(['name' => 'Shop']);
    $this->item = Item::create(['name' => 'Book', 'code' => 'BOOK', 'category_id' => $this->category->id, 'owner_id' => $this->owner->id,
        'input_date' => now(), 'quantity' => 1, 'left_stock' => 1, 'each_price' => 0, 'total_cost_price' => 0, 'image' => 'items/existing.jpg']);
});

test('item image UI is off by default and existing photos are retained', function () {
    $this->get('/items')->assertOk()->assertDontSee('storage/items/existing.jpg', false);
    $this->get('/items/create')->assertOk()->assertDontSee('id="image"', false);
    Livewire::test(ItemForm::class, ['item' => $this->item])->set('name', 'Updated Book')->call('save')->assertHasNoErrors();
    expect($this->item->fresh()->image)->toBe('items/existing.jpg');
});

test('a submitted upload is rejected while item images are off', function () {
    Storage::fake('public');
    Livewire::test(ItemForm::class, ['item' => $this->item])->set('image', UploadedFile::fake()->image('book.jpg'))
        ->call('save')->assertHasErrors('image');
    expect(Storage::disk('public')->allFiles('items'))->toBe([])
        ->and($this->item->fresh()->image)->toBe('items/existing.jpg');
});

test('shop settings enable uploads and list images only for that account', function () {
    Storage::fake('public');
    Livewire::test(Settings::class)->set('item_images_enabled', true)->call('save')->assertHasNoErrors();
    $this->get('/items/create')->assertOk()->assertSee('id="image"', false);
    $this->get('/items')->assertOk()->assertSee('storage/items/existing.jpg', false);
    Livewire::test(ItemForm::class, ['item' => $this->item])->set('image', UploadedFile::fake()->image('new-book.jpg'))
        ->call('save')->assertHasNoErrors();
    Storage::disk('public')->assertExists($this->item->fresh()->image);
    $this->actingAs(User::factory()->create());
    expect(Setting::itemImagesEnabled())->toBeFalse();
    $this->get('/items/create')->assertOk()->assertDontSee('id="image"', false);
});
