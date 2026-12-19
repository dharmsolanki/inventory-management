<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'app:make-admin {email : Jis user ko admin banana hai uski email}';

    protected $description = 'Kisi maujooda user ko superadmin banata hai';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('Is email ka koi user nahi mila. Pehle register karo.');
            return self::FAILURE;
        }

        $user->is_admin   = true;
        $user->is_active  = true;
        $user->valid_till = null;
        $user->save();

        $this->info($user->email . ' ab superadmin hai.');

        return self::SUCCESS;
    }
}