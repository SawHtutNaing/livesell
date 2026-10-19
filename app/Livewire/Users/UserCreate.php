<?php

namespace App\Livewire\Users;

use App\Models\Role;
use App\Models\User;
use App\Support\Tenancy;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Authorize;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Validate;

#[Authorize('manage-users')]
#[Layout('layouts.app')]
class UserCreate extends Component
{
    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|string|email|max:255|unique:users,email')]
    public string $email = '';

    #[Validate('required|string|min:8')]
    public string $password = '';

    #[Validate('required|exists:roles,id')]
    public int $role_id;

    public function render()
    {
        $roles = Role::all();
        return view('livewire.users.user-create', [
            'roles' => $roles
        ]);
    }

    public function save()
    {
        $this->validate();

        User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => Hash::make($this->password),
            'role_id' => $this->role_id,
            'tenant_id' => Tenancy::id(),
        ]);

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => 'User created successfully!',
        ]);

        return $this->redirect('/users', navigate: true);
    }
}