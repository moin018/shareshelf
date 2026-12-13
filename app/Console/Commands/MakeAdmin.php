<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'shareshelf:make-admin {email : Email of an existing user}';

    protected $description = 'Promote an existing user to administrator';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No user found with that email address.');

            return self::FAILURE;
        }

        $user->role = User::ROLE_ADMIN;
        $user->save();

        $this->info("{$user->name} is now an administrator.");

        return self::SUCCESS;
    }
}
