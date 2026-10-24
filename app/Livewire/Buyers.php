<?php

namespace App\Livewire;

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
            'name' => 'required',
            'address' => 'nullable',
            'phone' => 'nullable',
        ]);

        Buyer::updateOrCreate(['id' => $this->buyer_id], [
            'name' => $this->name,
            'address' => $this->address,
            'phone' => $this->phone,
        ]);

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => $this->buyer_id ? 'Customer Updated Successfully.' : 'Customer Created Successfully.',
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
            'title' => 'Are you sure?',
            'text' => 'You will not be able to recover this customer!',
            'icon' => 'warning',
            'confirmButtonText' => 'Yes, delete it!',
            'onConfirm' => 'deleteConfirmed', // This event will be dispatched if confirmed
        ]);
        $this->buyerIdToDelete = $id;
    }

    #[On('deleteConfirmed')]
    public function deleteConfirmed(): void
    {
        Permissions::authorize('buyers.delete');
        Buyer::find($this->buyerIdToDelete)->delete();
        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => 'Customer Deleted Successfully.',
        ]);
    }

    public function openPoints(int $id): void
    {
        Permissions::authorize('buyers.list');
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
        $this->validate([
            'pointsChange' => 'required|integer|not_in:0',
            'pointsNote' => 'required|string|max:255',
        ], [
            'pointsChange.not_in' => 'Enter a number other than 0.',
            'pointsNote.required' => 'Write why the points change.',
        ]);

        $buyer = Buyer::findOrFail($this->pointsBuyerId);
        LoyaltyPoints::change($buyer, (int) $this->pointsChange, 'adjust', $this->pointsNote, null, 'pointsChange');

        $this->reset(['pointsChange', 'pointsNote']);
        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => 'Points updated. New balance: ' . number_format($buyer->points),
        ]);
    }
}
