<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\SsoDarwinboxMiddleware;
use App\Http\Middleware\CheckEmployeesAccess;
use App\Http\Middleware\CheckSettingAccess;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Register middleware aliases
        $middleware->alias([
            'auth' => \App\Http\Middleware\Authenticate::class,
            'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
            'auth.session' => \Illuminate\Session\Middleware\AuthenticateSession::class,
            'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,
            'can' => \Illuminate\Auth\Middleware\Authorize::class,
            'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
            'password.confirm' => \Illuminate\Auth\Middleware\RequirePassword::class,
            'precognitive' => \Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests::class,
            'signed' => \App\Http\Middleware\ValidateSignature::class,
            'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
            'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
            'feedback.admin' => \App\Http\Middleware\FeedbackAdminMiddleware::class,

            // Middleware custom Anda
            // 'module.access' => \App\Http\Middleware\ModuleAccessMiddleware::class,

            // TAMBAHKAN INI:
            'check.idcard' => \App\Http\Middleware\CheckIDCardAccess::class,

            // messenger access
            'messenger.access' => \App\Http\Middleware\CheckMessengerAccess::class,

            // SSO Darwinbox
            'sso.darwinbox' => SsoDarwinboxMiddleware::class,

            // Akses employees
            'employees.access' => \App\Http\Middleware\CheckEmployeesAccess::class,

            'mailing.access' => \App\Http\Middleware\CheckMailingAccess::class,

            'apartemen.access' => \App\Http\Middleware\CheckApartemenAccess::class,

            'setting.access' => CheckSettingAccess::class,

            'ga.help.admin' => \App\Http\Middleware\CheckGAHelpAdmin::class,
            'founddesk.access' => \App\Http\Middleware\FounddeskAccess::class,
            'bukutamu.access' => \App\Http\Middleware\BukuTamuAccess::class,
            'public.access' => \App\Http\Middleware\CheckPublicAccess::class,
            'stock.ctl' => \App\Http\Middleware\StockCtlAccess::class,
            'is_driver' => \App\Http\Middleware\IsDriver::class,
            'supplies.access' => \App\Http\Middleware\CheckSuppliesAccess::class,
            'hsrm.access' => \App\Http\Middleware\HsrmAccessMiddleware::class,
            'check.idcard.access' => \App\Http\Middleware\CheckIDCardAccess::class,

            // e-Memo: kelola tim & setting nomor memo (khusus superadmin)
            'memo.superadmin' => \App\Http\Middleware\EnsureMemoSuperadmin::class,

            // Sanctum ability check — dipakai route API v1 (service-schedules, repairs)
            'abilities' => \Laravel\Sanctum\Http\Middleware\CheckAbilities::class,
            'ability' => \Laravel\Sanctum\Http\Middleware\CheckForAnyAbility::class,
            'kompres.access' => \App\Http\Middleware\EnsureKompresAccess::class,
            'mobile.only' => \App\Http\Middleware\MobileOnly::class,
            'ga.agent' => \App\Http\Middleware\GaAgentToken::class,
            'OB_access' => \App\Http\Middleware\OB_AccessMiddleware::class,
            'KN_access' => \App\Http\Middleware\KN_AccessMiddleware::class,
            'supplies_bu.access' => \App\Http\Middleware\SuppliesBuAccess::class,
        ]);

        // Middleware groups
        $middleware->group('web', [
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })
    ->withSchedule(function ($schedule) {
        // Jadwalkan perintah hapus draft expired setiap jam
        $schedule->command('memo:delete-expired-drafts')->hourly();

        // Email pengingat memo: sekali sehari selama rentang pengingatnya.
        $schedule->command('memo:send-reminders')->dailyAt('08:00')->withoutOverlapping();

        // DRMS: tutup trip driver yang lewat 10 hari tanpa diselesaikan (log kosong -> "tidak diisi")
        $schedule->command('drms:close-expired-trips')->dailyAt('01:00')->withoutOverlapping();
    })
    ->create();
