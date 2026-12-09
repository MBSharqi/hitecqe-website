<?php

namespace App\Console\Commands;

use App\Models\User;
use Dotenv\Dotenv;
use Dotenv\Exception\InvalidFileException;
use Illuminate\Console\Command;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdminCommand extends Command
{
    protected $signature = 'app:create-admin
        {--email=hitecqesolutions@gmail.com : Administrator email address}
        {--name=Hitecqe Admin : Administrator display name}';

    protected $description = 'Create or update an administrator using a hidden prompt or ADMIN_INITIAL_PASSWORD';

    public function handle(): int
    {
        $identity = Validator::make([
            'email' => strtolower(trim((string) $this->option('email'))),
            'name' => trim((string) $this->option('name')),
        ], [
            'email' => ['required', 'email', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        if ($identity->fails()) {
            $this->error($identity->errors()->first());

            return self::FAILURE;
        }

        if ($this->input->isInteractive()) {
            $password = Validator::make([
                'password' => $this->secret('Password', false),
                'password_confirmation' => $this->secret('Confirm password', false),
            ], [
                'password' => ['required', 'confirmed', Password::defaults()],
            ]);
        } else {
            try {
                $initialPassword = $this->initialPassword();
            } catch (InvalidFileException) {
                $this->error('Unable to read ADMIN_INITIAL_PASSWORD. Check the environment file syntax.');

                return self::FAILURE;
            }

            $password = Validator::make(['password' => $initialPassword], [
                'password' => ['required', Password::defaults()],
            ], [
                'password.required' => 'Set ADMIN_INITIAL_PASSWORD when running with --no-interaction.',
            ]);
        }

        if ($password->fails()) {
            $this->error($password->errors()->first());

            return self::FAILURE;
        }

        $admin = $identity->validated();
        User::query()->upsert([$admin + [
            'password' => Hash::make($password->validated()['password']),
            'is_admin' => true,
            'remember_token' => null,
        ]], ['email'], ['name', 'password', 'is_admin', 'remember_token']);
        User::query()->where('email', $admin['email'])->firstOrFail()->revokeDatabaseSessions();

        $this->info('Administrator provisioned.');

        return self::SUCCESS;
    }

    private function initialPassword(): ?string
    {
        $password = Env::get('ADMIN_INITIAL_PASSWORD');

        if (is_string($password) && $password !== '') {
            return $password;
        }

        // Load the secret into memory only, including when Laravel skips .env for cached config.
        return Dotenv::createArrayBacked(
            $this->laravel->environmentPath(),
            $this->laravel->environmentFile()
        )->safeLoad()['ADMIN_INITIAL_PASSWORD'] ?? null;
    }
}
