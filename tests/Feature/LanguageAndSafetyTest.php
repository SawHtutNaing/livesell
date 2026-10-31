<?php

use App\Livewire\Buyers;
use App\Livewire\ExpenseGroups\ExpenseGroupCreate;
use App\Livewire\Owners;
use App\Livewire\Shops;
use App\Livewire\Townships;
use App\Livewire\Units;
use App\Livewire\Users\UserList;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\Owner;
use App\Models\Role;
use App\Models\Shop;
use App\Models\Tenant;
use App\Models\Township;
use App\Models\Unit;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Role::firstOrCreate(['name' => 'admin']);
    $this->user = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $this->actingAs($this->user);
});

test('the language switch is saved on the user and translates the screens', function () {
    $this->get(route('locale.switch', 'my'))->assertRedirect();
    expect($this->user->fresh()->locale)->toBe('my');

    $this->get(route('dashboard'))->assertOk()->assertSee('ပင်မစာမျက်နှာ')->assertSee('မြန်မာ');

    $this->get(route('locale.switch', 'en'));
    $this->get(route('dashboard'))->assertOk()->assertSee('Dashboard');

    $this->get(route('locale.switch', 'fr'))->assertNotFound();
});

test('every translation keeps its placeholders', function () {
    $my = json_decode(file_get_contents(lang_path('my.json')), true);
    foreach ($my as $en => $mm) {
        preg_match_all('/:\w+/', $en, $a);
        preg_match_all('/:\w+/', $mm, $b);
        $x = $a[0]; $y = $b[0]; sort($x); sort($y);
        expect($y)->toBe($x, "Placeholders differ for: $en");
    }
});

test('validation messages come in Myanmar', function () {
    $this->user->forceFill(['locale' => 'my'])->save();
    app()->setLocale('my');

    $page = Livewire::test(Townships::class)->set('name', '')->call('store')
        ->assertHasErrors(['name' => 'required']);
    expect($page->errors()->first('name'))->toBe('အမည် ကို ဖြည့်ပါ။');
});

test('duplicate names are refused', function () {
    Township::create(['name' => 'Bago']);
    Livewire::test(Townships::class)->set('name', 'Bago')->call('store')->assertHasErrors(['name' => 'unique']);

    Unit::create(['name' => 'ထည်', 'count' => 1]);
    Livewire::test(Units::class)->set('name', 'ထည်')->set('count', 1)->call('save')->assertHasErrors(['name' => 'unique']);
});

test('records still in use cannot be deleted', function () {
    $shop = Shop::create(['name' => 'Main']);
    $township = Township::create(['name' => 'Bago']);
    Invoice::create([
        'invoice_type' => 'sell', 'buyer_name' => 'A', 'buyer_phone' => '09', 'seller_id' => $this->user->id,
        'received_date' => now()->toDateString(), 'total_price' => 1, 'discount' => 0, 'net_total' => 1,
        'order_status' => 'completed', 'shop_id' => $shop->id, 'township_id' => $township->id,
    ]);

    Livewire::test(Shops::class)->set('shopIdToDelete', $shop->id)->call('deleteConfirmed')->assertDispatched('swal:message');
    Livewire::test(Townships::class)->set('townshipIdToDelete', $township->id)->call('deleteConfirmed');
    expect(Shop::count())->toBe(1)->and(Township::count())->toBe(1)->and(Invoice::count())->toBe(1);

    $owner = Owner::create(['name' => 'Ko Ko']);
    Item::create(['name' => 'Tee', 'code' => 'T1', 'input_date' => now(), 'quantity' => 1, 'each_price' => 1,
        'total_cost_price' => 1, 'left_stock' => 1, 'owner_id' => $owner->id]);
    Livewire::test(Owners::class)->set('ownerIdToDelete', $owner->id)->call('deleteConfirmed');
    expect(Owner::count())->toBe(1)->and(Item::count())->toBe(1);

    // A user cannot delete themself, nor someone who made invoices
    Livewire::test(UserList::class)->set('userIdToDelete', $this->user->id)->call('deleteConfirmed');
    expect(User::whereKey($this->user->id)->exists())->toBeTrue();
});

test('a message saved before a redirect is shown on the next page', function () {
    Livewire::test(ExpenseGroupCreate::class)->set('name', 'Rent')->call('store')->assertRedirect();
    expect(session('swal.title'))->toBe('Expense Group created successfully!');
});
