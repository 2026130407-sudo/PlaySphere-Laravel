<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\ArticlePdfController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PasswordController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\SubmissionController;
use Illuminate\Support\Facades\Route;

/** The admin side. Every address starts with /admin and every route name with admin. */
Route::prefix('admin')->name('admin.')->middleware('private')->group(function () {
    Route::get('/', fn () => to_route('admin.dashboard'))->name('home');

    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [LoginController::class, 'create'])->name('login');
        Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    });

    // everything below needs a logged-in administrator who is not blocked
    Route::middleware(['auth:admin', 'auth.session', 'active'])->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        // who may do what with an article is checked by ArticlePolicy
        Route::get('/articles/bin', [ArticleController::class, 'bin'])->name('articles.bin');
        Route::get('/articles/pdf', [ArticlePdfController::class, 'index'])->name('articles.pdf');
        Route::get('/articles/{article}/pdf', [ArticlePdfController::class, 'show'])->whereNumber('article')->name('articles.show.pdf');
        Route::get('/articles/{article}/image', [ArticleController::class, 'image'])->whereNumber('article')->name('articles.image');
        Route::patch('/articles/{article}/restore', [ArticleController::class, 'restore'])->withTrashed()->whereNumber('article')->name('articles.restore');
        // the submission and approval process; the status is changed only by App\Services\ArticleWorkflow
        Route::match(['post', 'put'], '/articles/preview', [ArticleController::class, 'preview'])->name('articles.preview');
        Route::post('/articles/{article}/submit', [ArticleController::class, 'submit'])->whereNumber('article')->name('articles.submit');
        Route::patch('/articles/{article}/unpublish', [ArticleController::class, 'unpublish'])->whereNumber('article')->name('articles.unpublish');
        Route::get('/submissions', SubmissionController::class)->middleware('can:write-articles')->name('submissions.index');
        Route::middleware('can:review-articles')->controller(ReviewController::class)->group(function () {
            Route::get('/reviews', 'index')->name('reviews.index');
            Route::get('/reviews/{article}', 'show')->whereNumber('article')->name('reviews.show');
            Route::post('/reviews/{article}/approve', 'approve')->whereNumber('article')->name('reviews.approve');
            Route::post('/reviews/{article}/return', 'sendBack')->whereNumber('article')->name('reviews.return');
        });

        Route::resource('articles', ArticleController::class)->whereNumber('article');

        Route::resource('categories', CategoryController::class)->whereNumber('category')->middleware('can:manage-categories');

        // accounts: only for Super Admins; which account may be changed is checked by AdminPolicy
        Route::middleware('can:manage-admins')->group(function () {
            Route::resource('admins', AdminController::class)->except('destroy')->whereNumber('admin');
            Route::patch('/admins/{admin}/block', [AdminController::class, 'block'])->whereNumber('admin')->name('admins.block');
            Route::patch('/admins/{admin}/unblock', [AdminController::class, 'unblock'])->whereNumber('admin')->name('admins.unblock');
            Route::get('/admins/{admin}/password', [PasswordController::class, 'editFor'])->whereNumber('admin')->name('admins.password.edit');
            Route::put('/admins/{admin}/password', [PasswordController::class, 'updateFor'])->whereNumber('admin')->middleware('throttle:10,1')->name('admins.password.update');
        });

        // every administrator has only their own notifications
        Route::controller(NotificationController::class)->group(function () {
            Route::get('/notifications', 'index')->name('notifications.index');
            Route::patch('/notifications/read', 'readAll')->name('notifications.read-all');
            Route::patch('/notifications/{notification}/read', 'read')->whereNumber('notification')->name('notifications.read');
            Route::patch('/notifications/{notification}/open', 'open')->whereNumber('notification')->name('notifications.open');
        });

        // each role gets reports about the articles it is responsible for, see Article::countedFor
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');

        // read-only: there is no address that changes or deletes an entry
        Route::get('/activity-log', ActivityLogController::class)->name('logs.index');

        Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
        Route::put('/password', [PasswordController::class, 'update'])->middleware('throttle:10,1')->name('password.update');

        Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    });
});
