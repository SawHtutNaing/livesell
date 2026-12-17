<?php

namespace App\Livewire;

use App\Models\PaymentType;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Support\DemoShopData;
use App\Support\HouseholdDemoData;
use App\Support\MotorcycleDemoData;
use App\Support\Tenancy;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Authorize;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Super admin screen: create shop accounts (tenants), renew or suspend them.
 */
#[Authorize('manage-tenants')]
#[Layout('layouts.app')]
class Tenants extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $isOpen = false;
    public ?int $tenantId = null;

    public string $name = '';
    public string $status = 'active';
    public ?string $expires_at = null;

    // First admin user, only when creating a tenant
    public string $admin_name = '';
    public string $admin_email = '';
    public string $admin_password = '';

    // Fill the new shop with sample items, customers and a year of sales
    public bool $with_demo = true;
    public string $demo_catalog = 'motorcycle';

    #[Locked]
    public ?int $demoTenantId = null;
    public bool $demoOpen = false;
    public bool $demoConfirmed = false;
    public string $demoReplacementCatalog = 'household';

    public function updatedDemoReplacementCatalog(): void
    {
        $this->demoConfirmed = false;
        $this->resetErrorBag();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        Gate::authorize('manage-tenants');
        $tenants = Tenant::withCount('users')
            ->with(['users' => fn ($q) => $q->whereHas('role', fn ($r) => $r->where('name', 'admin'))->oldest()])
            ->where('name', 'like', "%{$this->search}%")
            ->latest()
            ->paginate(15);

        return view('livewire.tenants.index', [
            'tenants' => $tenants,
            'demoCatalog' => $this->demoReplacementCatalog === 'motorcycle'
                ? MotorcycleDemoData::catalog()
                : HouseholdDemoData::catalog(),
            'demoTenant' => $this->demoTenantId ? Tenant::find($this->demoTenantId) : null,
        ]);
    }

    public function create(): void
    {
        $this->resetForm();
        $this->expires_at = now()->addDays(Tenant::TRIAL_DAYS)->toDateString();
        $this->isOpen = true;
    }

    public function edit(int $id): void
    {
        $tenant = Tenant::findOrFail($id);
        $this->resetForm();
        $this->tenantId = $tenant->id;
        $this->name = $tenant->name;
        $this->status = $tenant->status;
        $this->expires_at = $tenant->expires_at?->toDateString();
        $this->isOpen = true;
    }

    public function closeModal(): void
    {
        $this->isOpen = false;
        $this->resetForm();
    }

    public function save(): void
    {
        $rules = [
            'name' => 'required|string|max:255',
            'status' => 'required|in:active,suspended',
            'expires_at' => 'nullable|date',
        ];

        if (! $this->tenantId) {
            $rules += [
                'admin_name' => 'required|string|max:255',
                'admin_email' => 'required|string|email|max:255|unique:users,email',
                'admin_password' => 'required|string|min:8',
                'demo_catalog' => 'required|in:clothing,household,motorcycle',
            ];
        }

        $this->validate($rules);

        $data = [
            'name' => $this->name,
            'status' => $this->status,
            'expires_at' => $this->expires_at ? Carbon::parse($this->expires_at)->endOfDay() : null,
        ];

        if ($this->tenantId) {
            Tenant::findOrFail($this->tenantId)->update($data);
            $message = 'Shop account updated.';
        } else {
            DB::transaction(function () use ($data) {
                $tenant = Tenant::create($data);

                $admin = User::create([
                    'name' => $this->admin_name,
                    'email' => $this->admin_email,
                    'password' => Hash::make($this->admin_password),
                    'role_id' => Role::firstOrCreate(['name' => 'admin'])->id,
                    'tenant_id' => $tenant->id,
                ]);

                Tenancy::runAs($tenant->id, function () use ($tenant) {
                    Setting::create([
                        'shop_name_title_one' => $tenant->name,
                    ]);
                    PaymentType::createDefaults();
                });

                if ($this->with_demo) {
                    match ($this->demo_catalog) {
                        'household' => HouseholdDemoData::seed($tenant, $admin),
                        'motorcycle' => MotorcycleDemoData::seed($tenant, $admin),
                        default => DemoShopData::seed($tenant, $admin),
                    };
                }
            });
            $message = 'Shop account created.';
        }

        $this->closeModal();
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => $message]);
    }

    /**
     * Add 30 days, counting from today if the account has already expired.
     */
    public function extend(int $id): void
    {
        $tenant = Tenant::findOrFail($id);
        $from = $tenant->expires_at && $tenant->expires_at->isFuture() ? $tenant->expires_at : now();
        $tenant->update(['expires_at' => $from->copy()->addDays(30)->endOfDay()]);

        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Extended to :date', ['date' => $tenant->expires_at->toDateString()])]);
    }

    public function toggleStatus(int $id): void
    {
        $tenant = Tenant::findOrFail($id);
        $tenant->update(['status' => $tenant->status === 'active' ? 'suspended' : 'active']);
        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => $tenant->status === 'active'
                ? __(':name is active again.', ['name' => $tenant->name])
                : __(':name is suspended.', ['name' => $tenant->name]),
        ]);
    }

    /**
     * Switch a paid extra on or off for a shop (Telegram bot, AI).
     * AI needs Telegram: switching AI on also switches Telegram on; Telegram off also switches AI off.
     */
    public function toggleFeature(int $id, string $feature): void
    {
        abort_unless(in_array($feature, \App\Support\Features::ALL, true), 404);
        $tenant = Tenant::findOrFail($id);

        if ($feature === 'telegram') {
            $on = ! $tenant->telegram_enabled;
            $tenant->update(['telegram_enabled' => $on, 'ai_enabled' => $on && $tenant->ai_enabled]);
        } else {
            $on = ! $tenant->ai_enabled;
            $tenant->update(['ai_enabled' => $on, 'telegram_enabled' => $on || $tenant->telegram_enabled]);
        }
        \App\Support\Features::flush();

        $label = $feature === 'telegram' ? 'Telegram' : 'AI';
        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => $on ? __(':feature is on for :name.', ['feature' => $label, 'name' => $tenant->name]) : __(':feature is off for :name.', ['feature' => $label, 'name' => $tenant->name]),
        ]);
    }

    private function resetForm(): void
    {
        $this->reset(['tenantId', 'name', 'status', 'expires_at', 'admin_name', 'admin_email', 'admin_password', 'with_demo', 'demo_catalog']);
        $this->resetErrorBag();
    }

    public function openDemo(int $id): void
    {
        Gate::authorize('manage-tenants');
        $tenant = Tenant::findOrFail($id);
        $this->isOpen = false;
        $this->demoTenantId = $id;
        $this->demoConfirmed = false;
        $this->demoReplacementCatalog = $tenant->demo_profile === 'motorcycle' ? 'motorcycle' : 'household';
        $this->resetErrorBag();
        $this->demoOpen = true;
    }

    public function closeDemo(): void
    {
        Gate::authorize('manage-tenants');
        $this->reset(['demoTenantId', 'demoOpen', 'demoConfirmed', 'demoReplacementCatalog']);
        $this->resetErrorBag();
    }

    public function changeDemo(): void
    {
        Gate::authorize('manage-tenants');
        abort_unless($this->demoOpen && $this->demoTenantId, 404);
        $this->validate([
            'demoReplacementCatalog' => 'required|in:household,motorcycle',
            'demoConfirmed' => 'accepted',
        ]);
        $tenant = Tenant::findOrFail($this->demoTenantId);
        $admin = $tenant->users()->whereHas('role', fn ($q) => $q->where('name', 'admin'))->oldest()->first();
        if (! $admin) {
            $this->addError('demo', __('This shop needs an admin user before loading demo data.'));
            return;
        }
        $motorcycle = $this->demoReplacementCatalog === 'motorcycle';
        $motorcycle
            ? MotorcycleDemoData::replace($tenant, $admin)
            : HouseholdDemoData::replace($tenant, $admin);
        $this->closeDemo();
        $this->dispatch('swal:message', ['icon' => 'success',
            'title' => $motorcycle ? __('Motorcycle parts demo ready') : __('Household demo ready'),
            'text' => $motorcycle
                ? __('24 motorcycle parts, customers, suppliers and sales history are ready.')
                : __('Five items and their aliases are ready. Download the demo photos next.')]);
    }
}
