<?php

use App\Livewire\InvoiceCreate;
use App\Livewire\InvoiceEdit;
use App\Livewire\InvoiceList;
use App\Livewire\InvoiceRefund;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Support\InvoiceReceipt;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->item = Item::create(['name' => 'Book', 'code' => 'PRINT-1', 'input_date' => now(),
        'quantity' => 0, 'left_stock' => 0, 'each_price' => 0, 'total_cost_price' => 0]);
    foreach ($this->item->unitPrices()->with('unit')->get() as $row) {
        $row->update(['quantity' => 20, 'left_stock' => 20, 'price' => $row->unit->name === 'Dz' ? 1200 : 100]);
    }
    $this->pcs = $this->item->unitPrices()->whereHas('unit', fn ($q) => $q->where('name', 'Pcs'))->firstOrFail();
    $this->dz = $this->item->unitPrices()->whereHas('unit', fn ($q) => $q->where('name', 'Dz'))->firstOrFail();
});

function createPrintableInvoice()
{
    return Livewire::test(InvoiceCreate::class)
        ->set('buyer_name', 'Customer')->set('buyer_phone', '09123456789')
        ->call('selectItem', 0, test()->item->id)->call('selectItemUnit', 0, test()->pcs->unit_id)
        ->set('invoiceItems.0.quantity', 2)->call('addItem')
        ->call('selectItem', 1, test()->item->id)->call('selectItemUnit', 1, test()->dz->unit_id)
        ->set('invoiceItems.1.quantity', 1)->call('save');
}

test('saving a sale opens its preview with both units and printing actions', function () {
    $saved = createPrintableInvoice()->assertHasNoErrors();
    $invoice = Invoice::firstOrFail();
    $saved->assertRedirect(route('invoices.print', $invoice));

    $this->get(route('invoices.print', $invoice))->assertOk()
        ->assertSee($invoice->invoice_number)->assertSee('receipt-browser-print', false)
        ->assertSee('receipt-bluetooth-print', false)->assertSee(route('invoices.create'), false)
        ->assertViewHas('receipt', fn ($data) => count($data['items']) === 2
            && array_column($data['items'], 'unit') === ['Pcs', 'Dz']
            && (float) $data['total'] === 1400.0);
});

test('updating a sale previews the updated values without making another invoice', function () {
    createPrintableInvoice();
    $invoice = Invoice::firstOrFail();
    $number = $invoice->invoice_number;
    Livewire::test(InvoiceEdit::class, ['invoice' => $invoice])
        ->set('buyer_name', 'Updated customer')->set('invoiceItems.0.quantity', 3)
        ->call('save')->assertHasNoErrors()->assertRedirect(route('invoices.print', $invoice));

    expect(Invoice::count())->toBe(1)->and($invoice->fresh()->invoice_number)->toBe($number);
    $this->get(route('invoices.print', $invoice))->assertOk()->assertViewHas('receipt', fn ($data) =>
        $data['buyer_name'] === 'Updated customer' && $data['items'][0]['qty'] === 3 && (float) $data['total'] === 1500.0);
});

test('validation failures stay on the form and do not create a previewable invoice', function () {
    Livewire::test(InvoiceCreate::class)->call('save')->assertHasErrors()->assertNoRedirect();
    expect(Invoice::count())->toBe(0);
});

test('reopening or refreshing a preview leaves invoices and stock unchanged', function () {
    createPrintableInvoice();
    $invoice = Invoice::firstOrFail();
    $stock = $this->item->unitPrices()->pluck('left_stock', 'unit_id')->all();
    $count = Invoice::count();
    $lastNumber = $invoice->invoice_number;
    $this->get(route('invoices.print', $invoice))->assertOk();
    $this->get(route('invoices.print', $invoice))->assertOk();
    expect(Invoice::count())->toBe($count)
        ->and($invoice->fresh()->invoice_number)->toBe($lastNumber)
        ->and($this->item->unitPrices()->pluck('left_stock', 'unit_id')->all())->toBe($stock);
});

test('refund creation opens its own receipt with the original invoice reference', function () {
    createPrintableInvoice();
    $sale = Invoice::firstOrFail();
    $saved = Livewire::test(InvoiceRefund::class, ['invoice' => $sale])
        ->set('lines.0.quantity', 1)->call('save')->assertHasNoErrors();
    $refund = Invoice::where('invoice_type', 'return')->firstOrFail();
    $saved->assertRedirect(route('invoices.print', $refund));
    $this->get(route('invoices.print', $refund))->assertOk()
        ->assertViewHas('receipt', fn ($data) => $data['is_refund'] && $data['original_invoice_number'] === $sale->invoice_number)
        ->assertDontSee(route('invoices.edit', $refund), false);
});

test('previews require sign in, invoice permission and the same shop account', function () {
    createPrintableInvoice();
    $invoice = Invoice::firstOrFail();
    $this->actingAs(User::factory()->create())->get(route('invoices.print', $invoice))->assertNotFound();
    $supervisor = User::factory()->create(['tenant_id' => $this->user->tenant_id,
        'role_id' => Role::firstOrCreate(['name' => 'supervisor'])->id]);
    $this->actingAs($supervisor)->get(route('invoices.print', $invoice))->assertForbidden();
    auth()->logout();
    $this->get(route('invoices.print', $invoice))->assertRedirect(route('login'));
});

test('preview and Bluetooth share receipt settings and safely escape customer text', function () {
    createPrintableInvoice();
    $invoice = Invoice::firstOrFail();
    $invoice->update(['buyer_name' => '<script>alert(1)</script>']);
    Setting::firstOrCreate([])->update(['receipt_fields' => ['customer_phone' => false, 'item_unit' => true]]);
    $data = InvoiceReceipt::data($invoice->fresh());
    expect($data['show']['customer_phone'])->toBeFalse()->and($data['show']['item_unit'])->toBeTrue();
    Livewire::test(InvoiceList::class)->call('prepareInvoicePrint', $invoice->id)
        ->assertDispatched('invoice-data-ready', fn ($name, $params) => json_encode($params[0]) === json_encode($data));
    $this->get(route('invoices.print', $invoice))->assertOk()
        ->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
});
