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
    public string $email = '';
    public string $password = '';
    public int $role_id;

    public function mount(User $user)
    {
        abort_unless(Tenancy::owns($user), 404);

        $this->user = $user;
        $this->name = $user->name;
        $this->email = $user->email;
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
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users')->ignore($this->user->id),
            ],
            'password' => 'nullable|string|min:8',
            'role_id' => 'required|exists:roles,id',
        ];
    }

    public function save()
    {
        $this->validate();

        $data = [
            'name' => $this->name,
            'email' => $this->email,
            'role_id' => $this->role_id,
        ];

        if (!empty($this->password)) {
            $data['password'] = Hash::make($this->password);
        }

        $this->user->update($data);

        $this->dispatch('swal:message', [
            'icon' => 'success',
            'title' => 'User updated successfully!',
        ]);

        return $this->redirect('/users', navigate: true);
    }
}