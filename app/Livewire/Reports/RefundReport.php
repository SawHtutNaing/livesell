<?php

namespace App\Livewire\Reports;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PaymentType;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Refunds given in a period: how many, how much money, which items came back.
 */
#[Layout('layouts.app')]
class RefundReport extends Component
{
    use WithPagination;

    public string $startDate = '';
    public string $endDate = '';
    public string $search = '';
    public ?int $paymentTypeId = null;

    public function mount(): void
    {
        $this->startDate = now()->startOfMonth()->toDateString();
        $this->endDate = now()->endOfMonth()->toDateString();
    }

    public function updating($name): void
    {
        if (in_array($name, ['startDate', 'endDate', 'search', 'paymentTypeId'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->mount();
        $this->search = '';
        $this->paymentTypeId = null;
        $this->resetPage();
    }

    private function refunds()
    {
        $start = Carbon::parse($this->startDate ?: now()->startOfMonth())->startOfDay();
        $end = Carbon::parse($this->endDate ?: now()->endOfMonth())->endOfDay();

        return Invoice::query()
            ->where('invoice_type', 'return')
            ->whereBetween('received_date', [$start, $end])
            ->when($this->paymentTypeId, fn ($q) => $q->where('payment_type_id', $this->paymentTypeId))
            ->when($this->search !== '', function ($q) {
                $q->where(function ($q) {
                    $q->where('invoice_number', 'like', "%{$this->search}%")
                        ->orWhere('buyer_name', 'like', "%{$this->search}%")
                        ->orWhere('buyer_phone', 'like', "%{$this->search}%")
                        ->orWhereHas('originalInvoice', fn ($o) => $o->where('invoice_number', 'like', "%{$this->search}%"));
                });
            });
    }

    public function render()
    {
        $refundIds = $this->refunds()->pluck('id');

        $totalRefunded = (float) $this->refunds()->sum('net_total');

        $start = Carbon::parse($this->startDate ?: now()->startOfMonth())->startOfDay();
        $end = Carbon::parse($this->endDate ?: now()->endOfMonth())->endOfDay();
        $sales = (float) Invoice::where('invoice_type', 'sell')->whereBetween('received_date', [$start, $end])->sum('net_total');

        $piecesReturned = (int) InvoiceItem::whereIn('invoice_items.invoice_id', $refundIds)
            ->join('units', 'invoice_items.unit_id', '=', 'units.id')
            ->sum(DB::raw('invoice_items.quantity * units.count'));

        $topItems = InvoiceItem::whereIn('invoice_items.invoice_id', $refundIds)
            ->join('units', 'invoice_items.unit_id', '=', 'units.id')
            ->selectRaw('invoice_items.item_id, sum(invoice_items.quantity * units.count) as pieces, sum(invoice_items.quantity * invoice_items.each_price) as value')
            ->groupBy('invoice_items.item_id')
            ->orderByDesc('pieces')
            ->with('item')
            ->limit(5)
            ->get();

        return view('livewire.reports.refund-report', [
            'refunds' => $this->refunds()
                ->with(['originalInvoice', 'paymentType', 'items.item', 'items.unit'])
                ->latest('received_date')
                ->latest('id')
                ->paginate(20),
            'refundCount' => $refundIds->count(),
            'totalRefunded' => $totalRefunded,
            'piecesReturned' => $piecesReturned,
            'refundRate' => $sales > 0 ? $totalRefunded / $sales * 100 : 0,
            'topItems' => $topItems,
            'paymentTypes' => PaymentType::orderBy('id')->get(),
        ]);
    }
}
