<?php

namespace App\Livewire;

use App\Support\Permissions;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Admin screen: which pages supervisors and staff may open, and whether they may
 * create, edit or delete on them. Admins always have every permission.
 */
#[Layout('layouts.app')]
class RolePermissions extends Component
{
    public string $role = 'staff';

    /** @var array<string, array<string, array<string, bool>>> role => page => action => allowed */
    public array $grid = [];

    public function mount(): void
    {
        abort_unless(Gate::allows('manage-users'), 403);
        $this->loadGrid();
    }

    private function loadGrid(): void
    {
        $this->grid = [];
        foreach (Permissions::ROLES as $role) {
            $granted = Permissions::forRole($role);
            foreach (Permissions::pages() as $page => $config) {
                foreach ($config['actions'] as $action) {
                    $this->grid[$role][$page][$action] = in_array("$page.$action", $granted, true);
                }
            }
        }
    }

    public function updatedGrid($value, $key): void
    {
        // key = "staff.items.list"
        [$role, $page, $action] = explode('.', $key);

        if ($action === 'list' && ! $value) {
            // Closing a page also takes away create / edit / delete on it
            foreach ($this->grid[$role][$page] as $a => $_) {
                $this->grid[$role][$page][$a] = false;
            }
        } elseif ($action !== 'list' && $value) {
            // Create / edit / delete need the page to be open
            $this->grid[$role][$page]['list'] = true;
        }
    }

    public function toggleAll(string $page, bool $on): void
    {
        foreach ($this->grid[$this->role][$page] ?? [] as $action => $_) {
            $this->grid[$this->role][$page][$action] = $on;
        }
    }

    public function save(): void
    {
        abort_unless(Gate::allows('manage-users'), 403);

        $byRole = [];
        foreach (Permissions::ROLES as $role) {
            $byRole[$role] = [];
            foreach ($this->grid[$role] ?? [] as $page => $actions) {
                foreach ($actions as $action => $allowed) {
                    if ($allowed) {
                        $byRole[$role][] = "$page.$action";
                    }
                }
            }
        }

        Permissions::save($byRole);
        $this->loadGrid();

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Permissions saved.'),
        ]);
    }

    public function resetDefaults(): void
    {
        abort_unless(Gate::allows('manage-users'), 403);

        Permissions::reset();
        $this->loadGrid();

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('Permissions reset to default.'),
        ]);
    }

    public function render()
    {
        // Pages of extras the shop does not have (Telegram, AI) are not shown
        $groups = collect(Permissions::pages())
            ->filter(fn ($config) => empty($config['feature']) || \App\Support\Features::enabled($config['feature']))
            ->groupBy('group', preserveKeys: true);

        return view('livewire.role-permissions', [
            'groups' => $groups,
            'actions' => Permissions::ACTIONS,
        ]);
    }
}
