<?php
use App\Http\Controllers\Api\SlideApiController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SlideController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\ForcePasswordChange;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

/* Batas permintaan API dibuat longgar karena banyak klien WiFi bisa tampak berasal dari satu IP (NAT). */
RateLimiter::for('slides-read', fn (Request $r) => Limit::perMinute(600)->by($r->ip()));
RateLimiter::for('slides-view', fn (Request $r) => Limit::perMinute(1200)->by($r->ip()));
RateLimiter::for('web-login', fn (Request $r) => Limit::perMinute(60)->by($r->ip()));

/* ---------- API publik (dipanggil dari halaman login Sophos) ---------- */
$skipCsrf = array_values(array_filter([
    \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
], 'class_exists'));

Route::withoutMiddleware($skipCsrf)->group(function () {
    foreach (['api/v1', 'api'] as $prefix) { // "api/" dipertahankan agar Custom HTML lama tetap jalan
        Route::prefix($prefix)->group(function () {
            Route::get('slides', [SlideApiController::class, 'index'])->middleware('throttle:slides-read');
            Route::post('slides/{slide}/view', [SlideApiController::class, 'view'])->middleware('throttle:slides-view');
        });
    }
});

/* ---------- Admin ---------- */
Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware(['guest', 'throttle:web-login'])->group(function () {
    Route::get('login', [AuthController::class, 'show'])->name('login');
    Route::post('login', [AuthController::class, 'login']);
    Route::get('two-factor', [TwoFactorController::class, 'challenge'])->name('2fa.challenge');
    Route::post('two-factor', [TwoFactorController::class, 'verify'])->name('2fa.verify');
});

Route::middleware(['auth', ForcePasswordChange::class])->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    // Semua peran
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('stats', [DashboardController::class, 'stats'])->name('stats');
    Route::get('stats/export', [DashboardController::class, 'export'])->name('stats.export');
    Route::get('slides', [SlideController::class, 'index'])->name('slides.index');

    Route::get('account', [ProfileController::class, 'edit'])->name('account.edit');
    Route::put('account', [ProfileController::class, 'update'])->name('account.update');
    Route::put('account/password', [ProfileController::class, 'password'])->name('account.password');
    Route::post('account/2fa', [TwoFactorController::class, 'start'])->name('account.2fa.start');
    Route::post('account/2fa/confirm', [TwoFactorController::class, 'confirm'])->name('account.2fa.confirm');
    Route::delete('account/2fa', [TwoFactorController::class, 'disable'])->name('account.2fa.disable');
    Route::post('account/2fa/cancel', [TwoFactorController::class, 'cancel'])->name('account.2fa.cancel');

    // Admin + Editor: kelola slide
    Route::middleware(RoleMiddleware::class . ':admin,editor')->group(function () {
        Route::get('slides/create', [SlideController::class, 'create'])->name('slides.create');
        Route::post('slides', [SlideController::class, 'store'])->name('slides.store');
        Route::post('slides/reorder', [SlideController::class, 'reorder'])->name('slides.reorder');
        Route::get('slides-archive', [SlideController::class, 'archive'])->name('slides.archive');
        Route::post('slides-archive/{id}/restore', [SlideController::class, 'restore'])->name('slides.restore');
        Route::delete('slides-archive/{id}', [SlideController::class, 'force'])->name('slides.force');
        Route::get('slides/{slide}/edit', [SlideController::class, 'edit'])->name('slides.edit');
        Route::put('slides/{slide}', [SlideController::class, 'update'])->name('slides.update');
        Route::patch('slides/{slide}/toggle', [SlideController::class, 'toggle'])->name('slides.toggle');
        Route::delete('slides/{slide}', [SlideController::class, 'destroy'])->name('slides.destroy');
    });

    // Admin saja
    Route::middleware(RoleMiddleware::class . ':admin')->group(function () {
        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        Route::resource('users', UserController::class)->except('show');
        Route::post('users/{user}/reset', [UserController::class, 'reset'])->name('users.reset');
        Route::get('audit', [AuditController::class, 'index'])->name('audit.index');
        Route::get('portal', [PortalController::class, 'show'])->name('portal.show');
        Route::get('portal/frame', [PortalController::class, 'frame'])->name('portal.frame');
        Route::get('portal/download', [PortalController::class, 'download'])->name('portal.download');
    });
});
