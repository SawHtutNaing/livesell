<?php

namespace App\Livewire\Users;

use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Authorize;

#[Authorize('manage-users')]
#[Layout('layouts.app')]
class UserList extends Component
{
    use WithPagination;

    public string $search = '';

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
        $user->delete();
        session()->flash('success', 'User deleted successfully.');
    }
}