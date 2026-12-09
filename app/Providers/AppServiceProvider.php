<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Gate::define('access-admin', fn (User $user): bool => $user->is_admin === true);
        Password::defaults(fn () => Password::min(12)->mixedCase()->numbers()->symbols()
            ->rules(['regex:/\A.{1,72}\z/s']));
    }
}
