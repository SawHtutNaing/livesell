<?php

namespace App\Livewire;

use App\Models\Setting;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Illuminate\Support\Facades\Storage;

use Livewire\Attributes\Authorize;

#[Authorize('manage-settings')]
#[Layout('layouts.app')]
class Settings extends Component
{
    use WithFileUploads;

    public ?Setting $setting = null;

    #[Validate('nullable|string|max:255')]
    public $shop_name_title_one;

    #[Validate('nullable|string|max:255')]
    public $shop_name_title_two;

    #[Validate('nullable|string|max:10')]
    public $currency;

    #[Validate('nullable|image')] // 1MB Max
    public $logo;
    public $current_logo_path;

    #[Validate('nullable|string|max:20')]
    public $phone_number;

    #[Validate('nullable|string|max:500')]
    public $thank_you_text;

    #[Validate('required|integer')]
    public $this_month_target;

    public function mount()
    {
        $this->setting = Setting::firstOrCreate([]);
        $this->shop_name_title_one = $this->setting->shop_name_title_one;
        $this->shop_name_title_two = $this->setting->shop_name_title_two;
        $this->currency = $this->setting->currency;
        $this->current_logo_path = $this->setting->logo;
        $this->phone_number = $this->setting->phone_number;
        $this->thank_you_text = $this->setting->thank_you_text;
        $this->this_month_target = $this->setting->this_month_target;
    }

    public function render()
    {
        return view('livewire.settings');
    }

    public function save()
    {
        $this->validate();

        $data = [
            'shop_name_title_one' => $this->shop_name_title_one,
            'shop_name_title_two' => $this->shop_name_title_two,
            'currency' => $this->currency,
            'phone_number' => $this->phone_number,
            'thank_you_text' => $this->thank_you_text,
            'this_month_target' => $this->this_month_target,
        ];

        if ($this->logo) {
            if ($this->current_logo_path) {
                // Delete old logo if exists
                \Storage::disk('public')->delete($this->current_logo_path);
            }
            $data['logo'] = $this->logo->store('logos', 'public');
        }

        $this->setting->update($data);

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => 'Settings updated successfully!',
        ]);
    }
}
