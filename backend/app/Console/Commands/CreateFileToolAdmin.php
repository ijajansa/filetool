<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CreateFileToolAdmin extends Command
{
    protected $signature = 'filetool:admin {email} {--name=Administrator}';

    protected $description = 'Create a Super Admin account using a hidden password prompt';

    public function handle(): int
    {
        $account = Validator::make([
            'email' => $this->argument('email'),
            'name' => $this->option('name'),
        ], [
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'name' => ['required', 'string', 'max:255'],
        ]);
        if ($account->fails()) {
            $this->error($account->errors()->first());

            return self::FAILURE;
        }
        if (! $this->input->isInteractive()) {
            $this->error('Run this command interactively to enter the password privately.');

            return self::FAILURE;
        }

        $password = $this->secret('Super Admin password (at least 12 characters)');
        $confirmation = $this->secret('Confirm password');
        if (! is_string($password) || mb_strlen($password) < 12 || strlen($password) > 72 || $password !== $confirmation) {
            $this->error('Use a matching password of at least 12 characters and no more than 72 bytes.');

            return self::FAILURE;
        }

        DB::transaction(
            fn () => User::create($account->validated() + ['password' => $password])->assignRole('Super Admin'),
        );

        $this->info('Super Admin account created.');

        return self::SUCCESS;
    }
}
