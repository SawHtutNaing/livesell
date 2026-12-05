<?php
namespace App\Livewire;

use App\Support\{DefaultRecords, Permissions, TenantRule};
use Livewire\Attributes\{Layout, Locked};
use Livewire\Component;

#[Layout('layouts.app')]
class Owners extends Component
{
    public string $name = '';
    #[Locked]
    public int $owner_id;

    public function mount(): void
    {
        $owner = DefaultRecords::owner();
        $this->owner_id = $owner->id;
        $this->name = $owner->name;
    }

    public function store(): void
    {
        Permissions::authorize('owners.edit');
        $owner = DefaultRecords::owner();
        $this->validate(['name' => ['required', 'string', 'max:255', TenantRule::unique('owners', 'name')->ignore($owner->id)]]);
        $owner->update(['name' => trim($this->name)]);
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Owner Updated Successfully.')]);
    }

    public function render()
    {
        return view('livewire.owners.index');
    }
}
