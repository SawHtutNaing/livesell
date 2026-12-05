<?php

namespace App\Livewire\Users;

use App\Models\Role;
use App\Models\User;
use App\Support\Tenancy;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Authorize;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

#[Authorize('manage-users')]
#[Layout('layouts.app')]
class UserEdit extends Component
{
    public User $user;

    public string $name = '';
    public string $username = '';
    public string $pin = '';
    public string $pin_confirmation = '';
    public int $role_id;

    public function mount(User $user)
    {
        abort_unless(Tenancy::owns($user), 404);

        $this->user = $user;
        $this->name = $user->name;
        $this->username = $user->username;
        $this->role_id = $user->role_id;
    }

    public function render()
    {
        $roles = Role::all();
        return view('livewire.users.user-edit', [
            'roles' => $roles
        ]);
    }

    public function rules()
    {
        return [
            'name' => 'required|string|max:255',
            'username' => \App\Support\LoginIdentity::usernameRules($this->user->id),
            'pin' => [...\App\Support\LoginIdentity::pinRules(false), 'confirmed'],
            'role_id' => 'required|exists:roles,id',
        ];
    }

    public function save()
    {
        \Illuminate\Support\Facades\Gate::authorize('manage-users');
        abort_unless(Tenancy::owns($this->user), 404);
        $this->username = strtolower(trim($this->username));
        $this->validate();

        $data = [
            'name' => $this->name,
            'username' => $this->username,
            'role_id' => $this->role_id,
        ];

        if (!empty($this->pin)) {
            $data['password'] = Hash::make($this->pin);
            $data['pin_set_at'] = now();
            $data['remember_token'] = \Illuminate\Support\Str::random(60);
        }

        $this->user->forceFill($data)->save();

        session()->flash('swal', [
            'icon' => 'success',
            'title' => __('User updated successfully!'),
        ]);

        return $this->redirect('/users', navigate: true);
    }
}
