<?php

use App\Livewire\BookCatalog;
use App\Livewire\BookPos;
use App\Livewire\Books;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\ItemLog;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Bookshop;
use App\Support\Tenancy;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Role::firstOrCreate(['name' => 'admin']);
    $this->tenant = Tenant::factory()->create(['status' => 'active']);
    $this->user = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->actingAs($this->user);

    $this->genki = Bookshop::createBook(['title' => 'GENKI I', 'author' => 'Eri Banno', 'language' => 'Japanese', 'level' => 'N5', 'price' => 55000, 'cost' => 40000, 'stock' => 3, 'shelf' => 'D2']);
    $this->orwell = Bookshop::createBook(['title' => 'Animal Farm', 'author' => 'George Orwell', 'language' => 'English', 'price' => 15000, 'cost' => 10000, 'stock' => 0]);
});

test('a new book gets its price, an in-store barcode, a code and its opening stock in the log', function () {
    expect(Bookshop::price($this->genki))->toBe(55000.0)
        ->and($this->genki->barcode)->toHaveLength(13)
        ->and($this->genki->code)->toBe('BK-0001')
        ->and(ItemLog::where('item_id', $this->genki->id)->value('quantity'))->toBe(3);
});

test('anyone can search the books on the website, only this shop\'s books', function () {
    auth()->logout();
    $other = Tenant::factory()->create();
    Tenancy::runAs($other->id, fn () => Bookshop::createBook(['title' => 'Secret other shop book', 'price' => 1, 'stock' => 1]));
    config(['bookshop.tenant_id' => $this->tenant->id]);

    $this->get('/')->assertOk()->assertSee('GENKI I')->assertSee('Animal Farm')->assertDontSee('Secret other shop book');

    Livewire::test(BookCatalog::class)->set('search', 'orwell')->assertSee('Animal Farm')->assertDontSee('GENKI I');
    Livewire::test(BookCatalog::class)->set('level', 'N5')->assertSee('GENKI I')->assertDontSee('Animal Farm');
    Livewire::test(BookCatalog::class)->set('inStock', true)->assertSee('GENKI I')->assertDontSee('Animal Farm');
});

test('the POS sells by scanning the barcode, takes stock and records the payment', function () {
    Livewire::test(BookPos::class)
        ->set('search', $this->genki->barcode)->call('scanOrSearch')
        ->set('search', $this->genki->barcode)->call('scanOrSearch')
        ->assertSet('cart.0.quantity', 2)
        ->set('discount', 10000)
        ->call('checkout')->assertHasNoErrors()
        ->assertDispatched('sale-done');

    $sale = Invoice::first();
    expect($sale->invoice_number)->toBe('BK' . str_pad($sale->id, 6, '0', STR_PAD_LEFT))
        ->and((float) $sale->net_total)->toBe(100000.0)
        ->and((float) $sale->paid_amount)->toBe(100000.0)
        ->and($sale->buyer_name)->toBe('Walk-in customer')
        ->and($this->genki->fresh()->left_stock)->toBe(1);

    $this->get(route('pos.receipt', $sale))->assertOk()->assertSee('GENKI I')->assertSee($sale->invoice_number);
});

test('the POS will not sell more than is in stock, and part payment needs a customer phone', function () {
    Livewire::test(BookPos::class)->call('add', $this->orwell->id)->assertHasErrors('search');

    Livewire::test(BookPos::class)
        ->call('add', $this->genki->id)->set('paid', 20000)
        ->call('checkout')->assertHasErrors('customer_phone')
        ->set('customer_phone', '0911')->set('customer_name', 'Ma Hla')
        ->call('checkout')->assertHasNoErrors();

    expect(Invoice::first()->balance())->toBe(35000.0);
});

test('staff add and edit books on the Books page', function () {
    Livewire::test(Books::class)
        ->call('create')
        ->set('title', 'Shin Kanzen Master N2 Grammar')->set('author', '3A')->set('form_language', 'Japanese')
        ->set('level', 'N2')->set('price', 34000)->set('cost', 25000)->set('stock', 5)
        ->call('save')->assertHasNoErrors();

    $book = Item::where('name', 'Shin Kanzen Master N2 Grammar')->first();
    expect($book->left_stock)->toBe(5)->and(Bookshop::price($book))->toBe(34000.0);

    Livewire::test(Books::class)->call('edit', $book->id)->set('price', 36000)->set('shelf', 'D4')->call('save')->assertHasNoErrors();
    expect(Bookshop::price($book->fresh()))->toBe(36000.0)->and($book->fresh()->shelf)->toBe('D4');

    Livewire::test(Books::class)->call('create')->set('title', '')->set('price', '')->call('save')->assertHasErrors(['title', 'price']);
});

test('the setup command creates the shop, the admin and the books', function () {
    $this->artisan('app:bookshop-setup', ['--name' => 'Yangon Books', '--email' => 'owner@books.test'])
        ->expectsQuestion('Admin password (min 8 characters)', 'secret123')
        ->assertSuccessful();

    $shop = Tenant::where('name', 'Yangon Books')->first();
    expect(User::where('email', 'owner@books.test')->value('tenant_id'))->toBe($shop->id)
        ->and(Tenancy::runAs($shop->id, fn () => Item::count()))->toBe(count(\App\Support\BookCatalog::BOOKS))
        ->and(Tenancy::runAs($shop->id, fn () => Item::where('level', 'N5')->count()))->toBeGreaterThan(3);
});
