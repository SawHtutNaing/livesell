<?php

namespace App\Livewire;

use App\Models\Setting;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Illuminate\Support\Facades\Storage;

use App\Support\Permissions;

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

    #[Validate('nullable|image|max:2048')] // 2 MB
    public $logo;
    public $current_logo_path;

    #[Validate('nullable|string|max:20')]
    public $phone_number;

    #[Validate('nullable|string|max:500')]
    public $shop_address;

    #[Validate('nullable|string|max:500')]
    public $thank_you_text;

    #[Validate('required|integer|min:0')]
    public $this_month_target;

    /** @var array<string, bool> receipt line => shown */
    public array $receipt_fields = [];

    public string $logo_print_mode = 'bold';
    public string $logo_size = 'medium';

    // Suggest 1 loyalty point for every this many Ks (empty = no suggestion)
    public $points_per_amount = null;
    public bool $loyalty_points_enabled = false;

    // Sizes / colours: which options the shop uses, and its ready-made lists
    public bool $variant_size = false;
    public bool $variant_color = false;
    public string $variant_sizes_text = '';
    public string $variant_colors_text = '';

    public function mount()
    {
        $this->setting = Setting::firstOrCreate([]);
        $this->shop_name_title_one = $this->setting->shop_name_title_one;
        $this->shop_name_title_two = $this->setting->shop_name_title_two;
        $this->currency = $this->setting->currency;
        $this->current_logo_path = $this->setting->logo;
        $this->phone_number = $this->setting->phone_number;
        $this->shop_address = $this->setting->shop_address;
        $this->thank_you_text = $this->setting->thank_you_text;
        $this->this_month_target = $this->setting->this_month_target;
        $this->receipt_fields = $this->setting->receiptFields();
        $this->logo_print_mode = $this->setting->logo_print_mode ?: 'bold';
        $this->logo_size = $this->setting->logo_size ?: 'medium';
        $this->points_per_amount = $this->setting->points_per_amount;
        $this->loyalty_points_enabled = $this->setting->loyalty_points_enabled ?? false;

        $options = $this->setting->variantOptions();
        $this->variant_size = $options['size'];
        $this->variant_color = $options['color'];
        $this->variant_sizes_text = implode(', ', $options['sizes']);
        $this->variant_colors_text = implode(', ', $options['colors']);
    }

    public function render()
    {
        return view('livewire.settings');
    }

    public function save()
    {
        Permissions::authorize('settings.edit');

        $this->validate();
        $this->validate([
            'logo_print_mode' => 'required|in:' . implode(',', array_keys(Setting::LOGO_PRINT_MODES)),
            'logo_size' => 'required|in:' . implode(',', array_keys(Setting::LOGO_SIZES)),
            'loyalty_points_enabled' => 'boolean',
            'points_per_amount' => 'nullable|integer|min:1',
            'variant_sizes_text' => 'nullable|string|max:1000',
            'variant_colors_text' => 'nullable|string|max:1000',
        ]);

        $receiptFields = [];
        foreach (array_keys(Setting::RECEIPT_FIELDS) as $key) {
            $receiptFields[$key] = (bool) ($this->receipt_fields[$key] ?? false);
        }

        $data = [
            'shop_name_title_one' => $this->shop_name_title_one,
            'shop_name_title_two' => $this->shop_name_title_two,
            'currency' => $this->currency,
            'phone_number' => $this->phone_number,
            'shop_address' => filled($this->shop_address) ? trim($this->shop_address) : null,
            'thank_you_text' => $this->thank_you_text,
            'this_month_target' => $this->this_month_target,
            'receipt_fields' => $receiptFields,
            'logo_print_mode' => $this->logo_print_mode,
            'logo_size' => $this->logo_size,
            'points_per_amount' => $this->points_per_amount ?: null,
            'loyalty_points_enabled' => $this->loyalty_points_enabled,
            'variant_size' => $this->variant_size,
            'variant_color' => $this->variant_color,
            'variant_sizes' => $this->variant_size ? Setting::parseList($this->variant_sizes_text) : null,
            'variant_colors' => $this->variant_color ? Setting::parseList($this->variant_colors_text) : null,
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
            'title' => __('Settings updated successfully!'),
        ]);
    }
}
