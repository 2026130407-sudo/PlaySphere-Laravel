<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\ArticlePdfController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GameCategoryController;
use App\Http\Controllers\Admin\GameController;
use App\Http\Controllers\Admin\GameProviderController;
use App\Http\Controllers\Admin\GameStepController;
use App\Http\Controllers\Admin\GameVersionController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PasswordController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\SubmissionController;
use App\Http\Controllers\Admin\UserController;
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

        // Game Management; who may do what with a game is checked by GamePolicy, the status by App\Services\Games\GameManager
        Route::prefix('games')->name('games.')->middleware('can:view-games')->group(function () {
            Route::controller(GameController::class)->group(function () {
                Route::get('/', 'overview')->name('index');
                Route::get('/all', 'index')->name('all');
                Route::get('/activity', 'activity')->name('activity');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->middleware('can:manage-games')->name('store');
            });
            Route::get('/uploads', [GameVersionController::class, 'index'])->name('uploads');
            Route::get('/categories', [GameCategoryController::class, 'index'])->name('categories.index');
            Route::resource('categories', GameCategoryController::class)->except(['index', 'show'])->whereNumber('category')->middleware('can:manage-categories');
            Route::resource('websites', GameProviderController::class)->except('show')->whereNumber('website')->middleware('can:manage-game-providers');

            // a deleted game can still be looked at and restored
            Route::prefix('{game}')->where(['game' => '[a-z0-9-]{1,40}', 'version' => '[0-9]{1,18}'])->group(function () {
                Route::controller(GameController::class)->group(function () {
                    Route::get('/', 'show')->withTrashed()->name('show');
                    Route::get('/edit', 'edit')->name('edit');
                    Route::put('/', 'update')->name('update');
                    Route::delete('/', 'destroy')->name('destroy');
                    Route::get('/image/{kind}', 'image')->withTrashed()->whereIn('kind', ['cover', 'picture'])->name('image');
                });
                Route::controller(GameStepController::class)->group(function () {
                    Route::get('/preview', 'preview')->name('preview');
                    Route::patch('/publish', 'publish')->name('publish');
                    Route::patch('/unpublish', 'unpublish')->name('unpublish');
                    Route::patch('/draft', 'draft')->name('draft');
                    Route::patch('/archive', 'archive')->name('archive');
                    Route::patch('/restore', 'restore')->withTrashed()->name('restore');
                    Route::patch('/rewards', 'rewards')->name('rewards');
                });
                Route::controller(GameVersionController::class)->prefix('versions')->name('versions.')->scopeBindings()->group(function () {
                    Route::post('/', 'store')->name('store');
                    Route::patch('/{version}/activate', 'activate')->name('activate');
                    Route::delete('/{version}', 'destroy')->name('destroy');
                });
            });
        });

        // registered players, read-only: there is no address that changes a player, their XP or their points
        Route::middleware('can:view-players')->controller(UserController::class)->group(function () {
            Route::get('/users', 'index')->name('users.index');
            Route::get('/users/{player}', 'show')->whereNumber('player')->name('users.show');
        });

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
