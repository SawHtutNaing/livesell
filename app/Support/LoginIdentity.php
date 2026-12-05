<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LoginIdentity
{
    public static function usernameRules(?int $ignore = null): array
    {
        return ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9][a-z0-9._-]{2,49}$/D', Rule::unique('users', 'username')->ignore($ignore)];
    }

    public static function pinRules(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'string', 'regex:/^[0-9]{6,12}$/D'];
    }

    public static function suggestUsername(string $name): string
    {
        $base = substr(Str::slug($name) ?: 'user', 0, 30);
        if (strlen($base) < 3) { $base = 'user-'.$base; }
        $candidate = $base;
        while (User::where('username', $candidate)->exists()) { $candidate = $base.'-'.Str::lower(Str::random(6)); }
        return $candidate;
    }
}
