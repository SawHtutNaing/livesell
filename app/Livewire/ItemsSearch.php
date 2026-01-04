<?php

namespace App\Livewire;

use App\Models\Item;
use Livewire\Component;

class ItemsSearch extends Component
{
    public string $query = '';
    public array $results = [];
    public bool $showDropdown = false;

    public function updatedQuery()
    {
        if (strlen($this->query) < 2) {
            $this->results = [];
            $this->showDropdown = false;
            return;
        }

        $this->results = Item::where('name', 'like', '%' . $this->query . '%')
                             ->orWhere('code', 'like', '%' . $this->query . '%')
                             ->limit(10)
                             ->get()
                             ->toArray();
        $this->showDropdown = true;
    }

    public function selectItem($itemId)
    {
        $this->dispatch('itemAdded', $itemId);
        $this->query = '';
        $this->results = [];
        $this->showDropdown = false;
    }

    public function render()
    {
        return view('livewire.items-search');
    }
}
