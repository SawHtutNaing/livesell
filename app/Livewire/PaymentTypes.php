<?php

namespace App\Livewire;

use App\Support\Permissions;
use App\Models\PaymentType;
use App\Support\TenantRule;
use App\Support\Tenancy;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Payment types a shop offers (COD, ငွေကြိုလွှဲ, ...), chosen on each invoice.
 */
class PaymentTypes extends Component
{
    use WithPagination;

    public $name;
    public $payment_type_id;
    public $isOpen = 0;
    public $search = '';
    public $paymentTypeIdToDelete;

    public function render()
    {
        $paymentTypes = PaymentType::withCount('invoices')
            ->where('name', 'like', '%' . $this->search . '%')
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.payment-types.index', [
            'paymentTypes' => $paymentTypes,
            'defaultPaymentTypeId' => PaymentType::defaultId(),
        ]);
    }

    public function create()
    {
        Permissions::authorize('payment_types.create');
        $this->resetInputFields();
        $this->openModal();
    }

    public function setDefault(int $id): void
    {
        Permissions::authorize('payment_types.edit');
        DB::transaction(function () use ($id) {
            Tenant::whereKey(Tenancy::id())->lockForUpdate()->firstOrFail();
            $paymentType = PaymentType::findOrFail($id);
            PaymentType::where('is_default', true)->update(['is_default' => false]);
            $paymentType->forceFill(['is_default' => true])->save();
        });
    }

    public function openModal()
    {
        $this->isOpen = true;
    }

    public function closeModal()
    {
        $this->isOpen = false;
        $this->resetErrorBag();
    }

    private function resetInputFields()
    {
        $this->name = '';
        $this->payment_type_id = '';
    }

    public function store()
    {
        Permissions::authorize($this->payment_type_id ? 'payment_types.edit' : 'payment_types.create');
        $unique = TenantRule::unique('payment_types', 'name');
        if ($this->payment_type_id) {
            $unique->ignore($this->payment_type_id);
        }

        $this->validate([
            'name' => ['required', 'string', 'max:255', $unique],
        ]);

        PaymentType::updateOrCreate(['id' => $this->payment_type_id ?: null], [
            'name' => $this->name,
        ]);

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => $this->payment_type_id ? __('Payment Type Updated Successfully.') : __('Payment Type Created Successfully.'),
        ]);

        $this->closeModal();
        $this->resetInputFields();
    }

    public function edit($id)
    {
        Permissions::authorize('payment_types.edit');
        $paymentType = PaymentType::findOrFail($id);
        $this->payment_type_id = $id;
        $this->name = $paymentType->name;

        $this->openModal();
    }

    public function delete($id)
    {
        Permissions::authorize('payment_types.delete');
        $this->dispatch('swal:confirm', [
            'title' => __('Are you sure?'),
            'text' => __('Sales that use this payment type will show no payment type.'),
            'icon' => 'warning',
            'confirmButtonText' => __('Yes, delete it!'),
            'onConfirm' => 'paymentTypeDeleteConfirmed',
        ]);
        $this->paymentTypeIdToDelete = $id;
    }

    #[On('paymentTypeDeleteConfirmed')]
    public function deleteConfirmed(): void
    {
        Permissions::authorize('payment_types.delete');
        PaymentType::findOrFail($this->paymentTypeIdToDelete)->delete();
        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Payment Type Deleted Successfully.'),
        ]);
    }
}
