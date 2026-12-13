<?php

namespace App\Providers;

use App\Models\BorrowingRequest;
use App\Models\Item;
use App\Policies\BorrowingRequestPolicy;
use App\Policies\ItemPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Behind an HTTPS proxy (Render, etc.) generate https:// links so CSS/JS are not blocked.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Gate::policy(Item::class, ItemPolicy::class);
        Gate::policy(BorrowingRequest::class, BorrowingRequestPolicy::class);

        // {item} is always numeric, so /items/create is never mistaken for an item id.
        Route::pattern('item', '[0-9]+');

        // Pending-request badge shown in the navigation bar.
        View::composer(['layouts.app', 'partials.account-nav'], function ($view) {
            $pending = 0;
            if (Auth::check()) {
                $pending = BorrowingRequest::forOwner(Auth::id())->where('status', 'pending')->count();
            }
            $view->with('navPending', $pending);
        });
    }
}
