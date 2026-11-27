<?php

namespace App\Providers;

use App\Contracts\AttendanceVerification;
use App\Models\User;
use App\Services\UnavailableAttendanceVerification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AttendanceVerification::class, UnavailableAttendanceVerification::class);
    }

    public function boot(): void
    {
        Gate::define('access-office', function (User $user) {
            return in_array($user->role, ['owner', 'office'], true);
        });

        Gate::define('access-employee', function (User $user) {
            return $user->role === 'employee';
        });

        Gate::define('access-payroll', function (User $user) {
            return $user->role === 'office' && $user->can_access_payroll;
        });

        Gate::define('review-attendance', fn (User $user) => $user->role === 'owner');

        Gate::define('access-owner', function (User $user) {
            return $user->role === 'owner';
        });
    }
}
