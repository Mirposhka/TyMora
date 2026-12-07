<?php

namespace App\Providers;

use App\Models\EmployeeRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register()
    {
        //
    }

    public function boot()
    {
        View::composer('layouts.sidebar', function ($view) {
            $pending = Schema::hasTable('employee_requests')
                ? EmployeeRequest::where('status', 'pending')->count()
                : 0;
            $view->with('pendingRequestsCount', $pending);
        });
    }
}
