<?php

namespace App\Livewire;

use App\Support\TenantRule;

use App\Support\Permissions;
use App\Models\Buyer;
use App\Support\LoyaltyPoints;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\On; // Added this line

class Buyers extends Component
{
    use WithPagination;

    public $name, $address, $phone, $buyer_id;
    public $isOpen = 0;
    public $search = '';
    public $buyerIdToDelete; // Added public property for deletion

    // Points panel: history and manual add / take off
    public ?int $pointsBuyerId = null;
    public $pointsChange = null;
    public string $pointsNote = '';

    public function render()
    {
        $buyers = Buyer::where(function ($q) {
            $q->where('name', 'like', '%' . $this->search . '%')
                ->orWhere('phone', 'like', '%' . $this->search . '%');
        })->paginate(10);

        $pointsBuyer = $this->pointsBuyerId ? Buyer::find($this->pointsBuyerId) : null;

        return view('livewire.buyers.index', [
            'buyers' => $buyers,
            'loyaltyEnabled' => LoyaltyPoints::enabled(),
            'pointsBuyer' => $pointsBuyer,
            'pointLogs' => $pointsBuyer
                ? $pointsBuyer->pointLogs()->with('user')->latest('id')->limit(100)->get()
                : collect(),
        ]);
    }

    public function create()
    {
        Permissions::authorize('buyers.create');
        $this->resetInputFields();
        $this->openModal();
    }

    public function openModal()
    {
        $this->isOpen = true;
    }

    public function closeModal()
    {
        $this->isOpen = false;
    }

    private function resetInputFields()
    {
        $this->name = '';
        $this->address = '';
        $this->phone = '';
        $this->buyer_id = '';
    }

    public function store()
    {
        Permissions::authorize($this->buyer_id ? 'buyers.edit' : 'buyers.create');
        $this->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:500',
            // The phone finds the customer when selling, so two customers cannot share one
            'phone' => ['nullable', 'string', 'max:20', TenantRule::unique('buyers', 'phone')->ignore($this->buyer_id)],
        ]);

        Buyer::updateOrCreate(['id' => $this->buyer_id], [
            'name' => $this->name,
            'address' => $this->address,
            'phone' => $this->phone,
        ]);

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => $this->buyer_id ? __('Customer Updated Successfully.') : __('Customer Created Successfully.'),
        ]);

        $this->closeModal();
        $this->resetInputFields();
    }

    public function edit($id)
    {
        Permissions::authorize('buyers.edit');
        $buyer = Buyer::findOrFail($id);
        $this->buyer_id = $id;
        $this->name = $buyer->name;
        $this->address = $buyer->address;
        $this->phone = $buyer->phone;

        $this->openModal();
    }

    public function delete($id)
    {
        Permissions::authorize('buyers.delete');
        $this->dispatch('swal:confirm', [
            'title' => __('Are you sure?'),
            'text' => __('You will not be able to recover this customer!'),
            'icon' => 'warning',
            'confirmButtonText' => __('Yes, delete it!'),
            'onConfirm' => 'deleteConfirmed', // This event will be dispatched if confirmed
        ]);
        $this->buyerIdToDelete = $id;
    }

    #[On('deleteConfirmed')]
    public function deleteConfirmed(): void
    {
        Permissions::authorize('buyers.delete');
        if (\App\Models\Invoice::where('buyer_id', $this->buyerIdToDelete)->outstanding()->exists()) {
            $this->dispatch('swal:message', ['icon' => 'error', 'title' => __('Cannot delete'), 'text' => __('This customer still owes money, so they cannot be deleted.')]);
            return;
        }
        Buyer::findOrFail($this->buyerIdToDelete)->delete();
        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Customer Deleted Successfully.'),
        ]);
    }

    public function openPoints(int $id): void
    {
        Permissions::authorize('buyers.list');
        abort_unless(LoyaltyPoints::enabled(), 403);
        $this->pointsBuyerId = Buyer::findOrFail($id)->id;
        $this->reset(['pointsChange', 'pointsNote']);
        $this->resetErrorBag();
    }

    public function closePoints(): void
    {
        $this->reset(['pointsBuyerId', 'pointsChange', 'pointsNote']);
    }

    /**
     * Add (e.g. 50) or take off (e.g. -20) points by hand, with a reason.
     */
    public function adjustPoints(): void
    {
        Permissions::authorize('buyers.edit');
        abort_unless(LoyaltyPoints::enabled(), 403);
        $this->validate([
            'pointsChange' => 'required|integer|not_in:0',
            'pointsNote' => 'required|string|max:255',
        ], [
            'pointsChange.not_in' => __('Enter a number other than 0.'),
            'pointsNote.required' => 'Write why the points change.',
        ]);

        $buyer = Buyer::findOrFail($this->pointsBuyerId);
        LoyaltyPoints::change($buyer, (int) $this->pointsChange, 'adjust', $this->pointsNote, null, 'pointsChange');

        $this->reset(['pointsChange', 'pointsNote']);
        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Points updated. New balance: :n', ['n' => number_format($buyer->points)]),
        ]);
    }
}
