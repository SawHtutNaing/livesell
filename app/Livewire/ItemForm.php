<?php

namespace App\Livewire;

use App\Models\{Category, Item, ItemLog};
use App\Support\{Barcodes, DefaultRecords, Permissions, TenantRule};
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\{Layout, Locked};
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class ItemForm extends Component
{
    use WithFileUploads;

    #[Locked]
    public ?Item $editing = null;
    public $name = '';
    public $code = '';
    public $barcode = '';
    public array $stockUnits = [];
    #[Locked]
    public array $savedStocks = [];
    public $low_stock_alert = '';
    public $input_date = '';
    public $category_id = null;
    public $owner_id_form = null;
    public $image = null;

    public function mount(?Item $item = null): void
    {
        Permissions::authorize($item?->exists ? 'items.edit' : 'items.create');
        $this->input_date = now()->toDateString();
        $this->owner_id_form = DefaultRecords::owner()->id;
        $this->resetUnits();
        if ($item?->exists) { $this->loadItem($item->id); }
    }

    public function render()
    {
        return view('livewire.item-form', [
            'categories' => Category::orderBy('name')->get(),
            'defaultOwner' => DefaultRecords::owner(),
            'barcodeToolsEnabled' => \App\Models\Setting::barcodeToolsEnabled(),
            'itemImagesEnabled' => \App\Models\Setting::itemImagesEnabled(),
        ]);
    }

    public function generateBarcode(): void
    {
        Permissions::authorize($this->editing ? 'items.edit' : 'items.create');
        abort_unless(\App\Models\Setting::barcodeToolsEnabled(), 403);
        $this->barcode = Barcodes::generate($this->editing);
        $this->resetErrorBag('barcode');
    }

    private function resetUnits(): void
    {
        $this->stockUnits = [];
        $this->savedStocks = [];
        foreach (['Pcs', 'Dz'] as $name) {
            $this->stockUnits[$name] = ['stock' => 0, 'cost' => 0, 'retail' => 0, 'medium' => '', 'wholesale' => '', 'special' => ''];
        }
    }

    public function save()
    {
        Permissions::authorize($this->editing ? 'items.edit' : 'items.create');
        $id = $this->editing?->id;
        $this->validate([
            'name' => ['required', 'string', 'max:255', TenantRule::unique('items', 'name')->ignore($id)],
            'code' => ['required', 'string', 'max:50', TenantRule::unique('items', 'code')->ignore($id)],
            'barcode' => ['nullable', 'string', 'max:64', TenantRule::unique('items', 'barcode')->ignore($id)],
            'category_id' => ['required', TenantRule::exists('categories')],
            'owner_id_form' => ['required', TenantRule::exists('owners'), \Illuminate\Validation\Rule::in([DefaultRecords::owner()->id])],
            'input_date' => 'required|date',
            'image' => [\Illuminate\Validation\Rule::prohibitedIf(! \App\Models\Setting::itemImagesEnabled()), 'nullable', 'image', 'max:4096'],
            'low_stock_alert' => 'nullable|integer|min:0',
            'stockUnits' => 'required|array:Pcs,Dz|size:2',
            'stockUnits.Pcs' => 'required|array', 'stockUnits.Dz' => 'required|array',
            'stockUnits.*.stock' => 'required|integer|min:0|max:1000000',
            'stockUnits.*.cost' => 'required|numeric|min:0',
            'stockUnits.*.retail' => 'required|numeric|min:0',
            'stockUnits.*.medium' => 'nullable|numeric|min:0',
            'stockUnits.*.wholesale' => 'nullable|numeric|min:0',
            'stockUnits.*.special' => 'nullable|numeric|min:0|max:9999999999.99',
        ]);
        $data = ['name' => trim($this->name), 'code' => trim($this->code),
            'barcode' => trim((string) $this->barcode) ?: null, 'category_id' => $this->category_id,
            'owner_id' => $this->owner_id_form, 'input_date' => $this->input_date,
            'low_stock_alert' => $this->low_stock_alert === '' ? null : $this->low_stock_alert];
        if (is_object($this->image)) { $data['image'] = $this->image->store('items', 'public'); }
        DB::transaction(function () use ($id, $data) {
            $item = $id ? Item::lockForUpdate()->findOrFail($id) : Item::create($data + ['quantity' => 0, 'left_stock' => 0, 'each_price' => 0, 'total_cost_price' => 0]);
            if ($id) { $item->update($data); }
            foreach (['Pcs', 'Dz'] as $name) {
                $unit = \App\Models\Unit::firstOrCreate(['name' => $name]);
                $row = $item->unitPrices()->where('unit_id', $unit->id)->lockForUpdate()->firstOrFail();
                $form = $this->stockUnits[$name];
                $diff = (int) $form['stock'] - (int) ($this->savedStocks[$name] ?? 0);
                if ($row->left_stock + $diff < 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['stockUnits.'.$name.'.stock' => __('Not enough stock for the selected unit.')]);
                }
                $row->update(['price' => $form['retail'], 'medium_price' => $form['medium'] === '' ? null : $form['medium'],
                    'wholesale_price' => $form['wholesale'] === '' ? null : $form['wholesale'], 'cost_price' => $form['cost'],
                    'special_price' => filled($form['special'] ?? null) ? $form['special'] : null,
                    'quantity' => max(0, $row->quantity + $diff), 'left_stock' => $row->left_stock + $diff]);
                if ($diff) {
                    ItemLog::create(['item_id' => $item->id, 'unit_id' => $unit->id, 'user_id' => auth()->id(),
                        'type' => $diff > 0 ? 'in' : 'out', 'quantity' => abs($diff), 'each_price' => $form['cost'],
                        'total_cost_price' => abs($diff) * (float) $form['cost'], 'note' => 'Stock count']);
                }
            }
            \App\Support\Stock::syncItem($item);
        });
        session()->flash('success', __('Item saved successfully!'));
        return $this->redirectRoute('items', navigate: true);
    }

    private function loadItem(int $itemId)
    {
        Permissions::authorize('items.edit');
        $this->editing = Item::with('unitPrices.unit')->findOrFail($itemId);
        foreach (['name', 'code', 'barcode', 'category_id', 'low_stock_alert'] as $field) { $this->$field = $this->editing->$field; }
        $this->owner_id_form = DefaultRecords::owner()->id;
        $this->input_date = $this->editing->input_date?->format('Y-m-d') ?? now()->toDateString();
        $this->image = null;
        $this->resetUnits();
        foreach ($this->editing->unitPrices as $row) {
            $this->savedStocks[$row->unit->name] = $row->left_stock;
            $this->stockUnits[$row->unit->name] = ['stock' => $row->left_stock, 'cost' => $row->cost_price,
                'retail' => $row->price, 'medium' => $row->medium_price ?? '', 'wholesale' => $row->wholesale_price ?? '',
                'special' => $row->special_price ?? ''];
        }
    }

}
