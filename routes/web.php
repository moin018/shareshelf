<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\ManageCategoriesController;
use App\Http\Controllers\Admin\ManageItemsController;
use App\Http\Controllers\Admin\ManageReportsController;
use App\Http\Controllers\Admin\ManageUsersController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BorrowingRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public pages
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/items', [ItemController::class, 'index'])->name('items.index');

/*
|--------------------------------------------------------------------------
| Guests only
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Signed-in members
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', EnsureAccountIsActive::class])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Items (create / edit / delete); index and show are public.
    Route::get('/items/create', [ItemController::class, 'create'])->name('items.create');
    Route::post('/items', [ItemController::class, 'store'])->name('items.store');
    Route::get('/items/{item}/edit', [ItemController::class, 'edit'])->name('items.edit');
    Route::put('/items/{item}', [ItemController::class, 'update'])->name('items.update');
    Route::delete('/items/{item}', [ItemController::class, 'destroy'])->name('items.destroy');
    Route::patch('/items/{item}/availability', [ItemController::class, 'toggleAvailability'])->name('items.availability');
    Route::get('/my-items', [ItemController::class, 'mine'])->name('items.mine');

    // Borrowing workflow
    Route::get('/my-borrowings', [BorrowingRequestController::class, 'mine'])->name('borrowings.index');
    Route::get('/requests/received', [BorrowingRequestController::class, 'received'])->name('requests.received');
    Route::post('/items/{item}/requests', [BorrowingRequestController::class, 'store'])->name('requests.store');
    Route::patch('/requests/{borrowingRequest}/approve', [BorrowingRequestController::class, 'approve'])->name('requests.approve');
    Route::patch('/requests/{borrowingRequest}/reject', [BorrowingRequestController::class, 'reject'])->name('requests.reject');
    Route::patch('/requests/{borrowingRequest}/picked-up', [BorrowingRequestController::class, 'pickedUp'])->name('requests.picked-up');
    Route::patch('/requests/{borrowingRequest}/returned', [BorrowingRequestController::class, 'returned'])->name('requests.returned');
    Route::patch('/requests/{borrowingRequest}/cancel', [BorrowingRequestController::class, 'cancel'])->name('requests.cancel');

    // Reports
    Route::post('/items/{item}/report', [ReportController::class, 'store'])->name('items.report');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

// Public item page (registered after /items/create; {item} is numeric).
Route::get('/items/{item}', [ItemController::class, 'show'])->name('items.show');

/*
|--------------------------------------------------------------------------
| Administration
|--------------------------------------------------------------------------
*/
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', EnsureAccountIsActive::class, EnsureUserIsAdmin::class])
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/users', [ManageUsersController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}/suspend', [ManageUsersController::class, 'toggleSuspend'])->name('users.suspend');
        Route::patch('/users/{user}/role', [ManageUsersController::class, 'toggleRole'])->name('users.role');
        Route::delete('/users/{user}', [ManageUsersController::class, 'destroy'])->name('users.destroy');

        Route::get('/items', [ManageItemsController::class, 'index'])->name('items.index');
        Route::patch('/items/{item}/hide', [ManageItemsController::class, 'toggleHidden'])->name('items.hide');
        Route::delete('/items/{item}', [ManageItemsController::class, 'destroy'])->name('items.destroy');

        Route::get('/reports', [ManageReportsController::class, 'index'])->name('reports.index');
        Route::patch('/reports/{report}/resolve', [ManageReportsController::class, 'resolve'])->name('reports.resolve');
        Route::patch('/reports/{report}/dismiss', [ManageReportsController::class, 'dismiss'])->name('reports.dismiss');

        Route::get('/categories', [ManageCategoriesController::class, 'index'])->name('categories.index');
        Route::post('/categories', [ManageCategoriesController::class, 'store'])->name('categories.store');
        Route::get('/categories/{category}/edit', [ManageCategoriesController::class, 'edit'])->name('categories.edit');
        Route::put('/categories/{category}', [ManageCategoriesController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [ManageCategoriesController::class, 'destroy'])->name('categories.destroy');
    });
