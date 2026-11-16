<?php

namespace App\Livewire;

use App\Models\Setting;
use App\Support\Menu;
use App\Support\Permissions;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Settings → Sidebar Menu: drag the shop's sidebar links into the order it wants and
 * hide the ones it does not use. Saved per shop.
 */
#[Layout('layouts.app')]
class SidebarMenu extends Component
{
    public function mount(): void
    {
        Permissions::authorize('settings.edit');
    }

    /** Rows for the editor: key, label, icon, shown or hidden. */
    private function rows(array $layout): array
    {
        // Links of extras the shop does not have (Telegram) are left out of the editor
        $layout = array_values(array_filter($layout, fn ($row) => Menu::featureOn($row['key'])));

        return array_map(fn ($row) => [
            'key' => $row['key'],
            'label' => __(Menu::ITEMS[$row['key']]['label']),
            'icon' => Menu::ITEMS[$row['key']]['icon'],
            'visible' => $row['visible'],
        ], $layout);
    }

    /**
     * @param  array<int, array{key: string, visible: bool}>  $rows  in the new order
     */
    public function save(array $rows): void
    {
        Permissions::authorize('settings.edit');

        Setting::firstOrCreate([])->update(['sidebar_menu' => Menu::normalize($rows)]);

        // Reload so the sidebar shows the new order straight away
        session()->flash('swal', ['icon' => 'success', 'title' => __('Sidebar menu saved.')]);
        $this->redirectRoute('menu.edit', navigate: false);
    }

    #[On('sidebarMenuReset')]
    public function resetToDefault(): void
    {
        Permissions::authorize('settings.edit');

        Setting::firstOrCreate([])->update(['sidebar_menu' => null]);

        session()->flash('swal', ['icon' => 'success', 'title' => __('Sidebar menu reset to default.')]);
        $this->redirectRoute('menu.edit', navigate: false);
    }

    public function render()
    {
        return view('livewire.sidebar-menu', [
            'rows' => $this->rows(Menu::layout(Setting::firstOrCreate([]))),
        ]);
    }
}
