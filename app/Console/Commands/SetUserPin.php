<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\LoginIdentity;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{Hash, Validator};
use Illuminate\Support\Str;

class SetUserPin extends Command
{
    protected $signature = 'app:set-user-pin {user : Existing user ID}';
    protected $description = 'Set an existing account username and PIN using hidden prompts';

    public function handle(): int
    {
        $user = User::find($this->argument('user'));
        if (! $user) { $this->error('User not found.'); return self::FAILURE; }
        $username = strtolower(trim((string) $this->ask('Username', $user->username)));
        $pin = (string) $this->secret('PIN (6-12 digits)');
        $confirmation = (string) $this->secret('Confirm PIN');
        $validation = Validator::make(['username' => $username, 'pin' => $pin, 'pin_confirmation' => $confirmation], [
            'username' => LoginIdentity::usernameRules($user->id), 'pin' => [...LoginIdentity::pinRules(), 'confirmed'],
        ]);
        if ($validation->fails()) { $this->error('Username must be unique and valid; PINs must match and contain 6-12 digits.'); return self::FAILURE; }
        $user->forceFill(['username' => $username, 'password' => Hash::make($pin), 'pin_set_at' => now(), 'remember_token' => Str::random(60)])->save();
        $this->info('Username and PIN updated for user '.$user->id.'.');
        return self::SUCCESS;
    }
}
