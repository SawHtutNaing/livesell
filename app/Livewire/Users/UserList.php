<?php

namespace App\Livewire\Users;

use App\Models\User;
use App\Support\Tenancy;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Authorize;
use Livewire\Attributes\On; // Added this line

#[Authorize('manage-users')]
#[Layout('layouts.app')]
class UserList extends Component
{
    use WithPagination;

    public string $search = '';
    public $userIdToDelete; // Added public property for deletion

    public function render()
    {
        $users = User::with('role')
            ->where('tenant_id', Tenancy::id())
            ->where(function ($query) {
                $query->where('name', 'like', "%{$this->search}%")
                    ->orWhere('email', 'like', "%{$this->search}%");
            })
            ->latest()
            ->paginate(10);

        return view('livewire.users.user-list', [
            'users' => $users,
        ]);
    }

    public function delete(User $user): void
    {
        abort_unless(Tenancy::owns($user), 404);

        $this->dispatch('swal:confirm', [
            'title' => __('Are you sure?'),
            'text' => __('You will not be able to recover this user!'),
            'icon' => 'warning',
            'confirmButtonText' => __('Yes, delete it!'),
            'onConfirm' => 'deleteConfirmed', // This event will be dispatched if confirmed
        ]);
        $this->userIdToDelete = $user->id;
    }

    #[On('deleteConfirmed')]
    public function deleteConfirmed(): void
    {
        abort_unless(\Illuminate\Support\Facades\Gate::allows('manage-users'), 403);
        $user = User::where('tenant_id', Tenancy::id())->findOrFail($this->userIdToDelete);
        if ($user->id === auth()->id()) {
            $this->dispatch('swal:message', ['icon' => 'error', 'title' => __('Cannot delete'), 'text' => __('You cannot delete your own account.')]);
            return;
        }
        if (\App\Models\Invoice::where('seller_id', $user->id)->orWhere('receiver_id', $user->id)->exists()) {
            $this->dispatch('swal:message', ['icon' => 'error', 'title' => __('Cannot delete'), 'text' => __('This user has made invoices, so they cannot be deleted. Change their password instead.')]);
            return;
        }
        $user->delete();
        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => __('User deleted successfully!'),
        ]);
    }
}