<?php

namespace App\Livewire\Users;

use App\Models\User;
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
        $users = User::with('role')->where('name', 'like', "%{$this->search}%")
            ->orWhere('email', 'like', "%{$this->search}%")
            ->latest()
            ->paginate(10);

        return view('livewire.users.user-list', [
            'users' => $users,
        ]);
    }

    public function delete(User $user): void
    {
        $this->dispatch('swal:confirm', [
            'title' => 'Are you sure?',
            'text' => 'You will not be able to recover this user!',
            'icon' => 'warning',
            'confirmButtonText' => 'Yes, delete it!',
            'onConfirm' => 'deleteConfirmed', // This event will be dispatched if confirmed
        ]);
        $this->userIdToDelete = $user->id;
    }

    #[On('deleteConfirmed')]
    public function deleteConfirmed(): void
    {
        $user = User::findOrFail($this->userIdToDelete);
        $user->delete();
        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => 'User deleted successfully!',
        ]);
    }
}