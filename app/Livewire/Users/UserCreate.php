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

    public string $username = '';

    public string $pin = '';
    public string $pin_confirmation = '';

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
        \Illuminate\Support\Facades\Gate::authorize('manage-users');
        $this->username = strtolower(trim($this->username));
        $this->validate();
        $this->validate(['username' => \App\Support\LoginIdentity::usernameRules(), 'pin' => [...\App\Support\LoginIdentity::pinRules(), 'confirmed']]);

        User::create([
            'name' => $this->name,
            'username' => $this->username,
            'password' => Hash::make($this->pin),
            'pin_set_at' => now(),
            'role_id' => $this->role_id,
            'tenant_id' => Tenancy::id(),
        ]);

        session()->flash('swal', [
            'icon' => 'success',
            'title' => __('User created successfully!'),
        ]);

        return $this->redirect('/users', navigate: true);
    }
}