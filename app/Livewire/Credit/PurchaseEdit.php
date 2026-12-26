<?php

namespace App\Livewire\Credit;

use App\Models\Item;
use App\Models\ItemLog;
use App\Models\Purchase;
use App\Support\Permissions;
use App\Support\Stock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class PurchaseEdit extends Component
{
    #[Locked]
    public int $purchaseId;

    #[Locked]
    public array $original;

    public array $lines = [];
    public bool $adjustPayment = false;
    public ?string $rate = null;
    public ?string $note = null;

    private function snapshot(Purchase $purchase): array
    {
        return [
            $purchase->only(['supplier_id', 'paid_amount', 'total', 'note', 'baht_exchange_rate']),
            $purchase->items->sortBy('id')->map->only(['id', 'quantity', 'unit_cost', 'item_log_id'])->values()->all(),
            $purchase->payments->sortBy('id')->map->only(['id', 'amount'])->values()->all(),
        ];
    }

    public function mount(Purchase $purchase): void
    {
        Permissions::authorize('purchases.edit');
        $this->purchaseId = $purchase->id;
        $this->original = $this->snapshot($purchase);
        $this->rate = $purchase->baht_exchange_rate;
        $this->note = $purchase->note;
        foreach ($purchase->items as $line) {
            $this->lines[$line->id] = $line->only(['quantity', 'unit_cost']);
        }
    }

    private function canAdjust(Purchase $purchase): bool
    {
        return auth()->user()->can('payables.create') && auth()->user()->can('payables.delete')
            && $purchase->payments->count() === 1 && $purchase->payments->first()->note === 'Paid at purchase'
            && $purchase->paid_amount === $purchase->total;
    }

    private function total(): float
    {
        return round(collect($this->lines)->sum(fn ($row) =>
            (int) ($row['quantity'] ?? 0) * (float) ($row['unit_cost'] ?? 0)), 2);
    }

    public function save()
    {
        Permissions::authorize('purchases.edit');
        $this->validate([
            'lines' => 'required|array',
            'lines.*.quantity' => 'required|integer|min:1|max:2147483647',
            'lines.*.unit_cost' => 'required|numeric|min:0|max:99999999.99|decimal:0,2',
            'rate' => 'nullable|numeric|gt:0|max:9999999999|decimal:0,6',
            'note' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () {
            $purchase = Purchase::lockForUpdate()->findOrFail($this->purchaseId);
            $purchase->setRelation('items', $purchase->items()->lockForUpdate()->get());
            $purchase->setRelation('payments', $purchase->payments()->lockForUpdate()->get());
            $stale = ValidationException::withMessages(['purchase' => __('Purchase changed. Reload before editing.')]);
            if ($this->snapshot($purchase) !== $this->original ||
                count($this->lines) !== $purchase->items->count() ||
                array_diff($purchase->items->modelKeys(), array_keys($this->lines))) {
                throw $stale;
            }

            $total = $this->total();
            if ($total > 999999999999.99) {
                throw ValidationException::withMessages(['purchase' => __('Check the quantity and price.')]);
            }
            if ($this->adjustPayment) {
                abort_unless($this->canAdjust($purchase), 403);
                if ($total <= 0) {
                    throw ValidationException::withMessages(['purchase' => __('Paid amount exceeds the new total. Correct the payment first.')]);
                }
                $purchase->payments->first()->update(['amount' => $total]);
                $purchase->paid_amount = $total;
            } elseif ($total < (float) $purchase->paid_amount) {
                throw ValidationException::withMessages(['purchase' => __('Paid amount exceeds the new total. Correct the payment first.')]);
            }

            $rate = filled($this->rate) ? $this->rate : null;
            foreach ($purchase->items->sortBy('item_id') as $line) {
                $row = $this->lines[$line->id];
                $qty = (int) $row['quantity'];
                $cost = (float) $row['unit_cost'];
                $subtotal = round($qty * $cost, 2);
                if ($subtotal > 9999999999.99) {
                    throw ValidationException::withMessages(['purchase' => __('Check the quantity and price.')]);
                }
                $item = Item::lockForUpdate()->findOrFail($line->item_id);
                $log = ItemLog::where('item_id', $item->id)->where('type', 'in')
                    ->where('item_variant_id', $line->item_variant_id)->lockForUpdate()->find($line->item_log_id);
                if (! $log || (int) $log->quantity !== (int) $line->quantity || (float) $log->each_price !== (float) $line->unit_cost) {
                    throw $stale;
                }
                $delta = $qty - $line->quantity;
                $available = Stock::available($item->id, $line->item_variant_id);
                if ($available + $delta < 0) {
                    throw ValidationException::withMessages(["lines.$line->id.quantity" =>
                        __('Not enough stock available. Only :n left.', ['n' => $available])]);
                }
                Stock::move($item->id, $line->item_variant_id, $delta);
                if ($cost !== (float) $line->unit_cost && ! ItemLog::where('item_id', $item->id)->where('type', 'in')
                    ->when($item->has_variants, fn ($q) => $q->where('item_variant_id', $line->item_variant_id))
                    ->where('id', '>', $log->id)->lockForUpdate()->first()) {
                    Stock::setCost($item->id, $line->item_variant_id, $cost);
                }
                $log->update(['quantity' => $qty, 'each_price' => $cost, 'total_cost_price' => $subtotal, 'baht_exchange_rate' => $rate]);
                $line->update(['quantity' => $qty, 'unit_cost' => $cost]);
            }
            $purchase->update(['total' => $total, 'baht_exchange_rate' => $rate, 'note' => $this->note]);
        });

        session()->flash('swal', ['icon' => 'success', 'title' => __('Purchase updated.')]);
        return $this->redirectRoute('purchases.index', navigate: true);
    }

    public function render()
    {
        $purchase = Purchase::with('items.item', 'items.variant', 'supplier', 'payments')->findOrFail($this->purchaseId);
        return view('livewire.credit.purchase-edit', [
            'purchase' => $purchase, 'total' => $this->total(), 'canAdjust' => $this->canAdjust($purchase),
        ]);
    }
}
