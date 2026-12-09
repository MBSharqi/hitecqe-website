<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin {--replace-existing : Promote or reset the specified existing account}';

    protected $description = 'Provision an administrator using a password entered at a hidden prompt';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run this command interactively from a terminal.');

            return self::FAILURE;
        }

        $identity = Validator::make([
            'email' => strtolower(trim((string) $this->ask('Email address'))),
            'name' => trim((string) $this->ask('Name')),
        ], [
            'email' => ['required', 'email', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        if ($identity->fails()) {
            $this->error($identity->errors()->first());

            return self::FAILURE;
        }

        $user = User::query()->firstOrNew(['email' => $identity->validated()['email']]);

        if ($user->exists && ! $this->option('replace-existing')) {
            $this->error('That account already exists. Use --replace-existing to explicitly provision it.');

            return self::FAILURE;
        }

        $password = Validator::make([
            'password' => $this->secret('Password', false),
            'password_confirmation' => $this->secret('Confirm password', false),
        ], [
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($password->fails()) {
            $this->error($password->errors()->first());

            return self::FAILURE;
        }

        $user->forceFill([
            'name' => $identity->validated()['name'],
            'password' => $password->validated()['password'],
            'is_admin' => true,
            'remember_token' => null,
        ])->save();
        $user->revokeDatabaseSessions();

        $this->info('Administrator provisioned.');

        return self::SUCCESS;
    }
}
