<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

class CreateSuperAdmin extends Command
{
    protected $signature = 'filetool:create-super-admin';

    protected $aliases = ['filekaro:create-super-admin'];

    protected $description = 'Create or promote a fileTool Super Admin';

    public function handle(): int
    {
        $name = $this->ask('Enter admin name');
        $email = $this->ask('Enter admin email');
        $password = $this->secret('Enter admin password');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $user = User::firstOrNew([
            'email' => $email,
        ]);

        if (! $user->exists) {
            $user->name = $name;
            $user->password = $password;
            $user->save();
        }

        $role = Role::findByName('Super Admin', 'web');

        $user->syncRoles([$role]);

        $this->info('Super Admin account assigned successfully!');
        $this->line('Name: '.$user->name);
        $this->line('Email: '.$user->email);

        return self::SUCCESS;
    }
}
