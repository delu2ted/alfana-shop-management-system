<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdmin extends Command
{
    protected $signature = 'alfana:create-admin';

    protected $description = 'Create an Alfana administrator account';

    public function handle(): int
    {
        if (User::count() >= 2) {
            $this->error('Maximum of two administrator accounts reached.');

            return self::FAILURE;
        }

        $name = trim($this->ask('Administrator name'));
        $email = strtolower(trim($this->ask('Email address')));

        if (empty($name) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Please enter a valid name and email address.');

            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error('This email address is already registered.');

            return self::FAILURE;
        }

        $password = $this->secret('Enter password (minimum 8 characters)');
        
        if (strlen($password) < 8) {
            $this->error('Password must contain at least 8 characters.');

            return self::FAILURE;
        }

        $confirmation = $this->secret('Confirm password');

        if ($password !== $confirmation) {
            $this->error('Passwords do not match.');

            return self::FAILURE;
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        $this->info('Administrator account created successfully!');
        $this->info('Registered email: ' . $email);
        $this->info('Total administrators: ' . User::count());

        return self::SUCCESS;
    }
}