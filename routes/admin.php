<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\SecurityController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CodeSnippetController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DestinationController;
use App\Http\Controllers\Admin\EnquiryController;
use App\Http\Controllers\Admin\ExperienceController;
use App\Http\Controllers\Admin\TravelStyleController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\GhlController;
use App\Http\Controllers\Admin\HistoryController;
use App\Http\Controllers\Admin\TrashController;
use App\Http\Controllers\Admin\SheetController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\RecaptchaController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\QuizController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TeamMemberController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\TourTypeController;
use Illuminate\Support\Facades\Route;

// The sign-in screens. $base is "login" (inside /admin) or "{door}", the custom login URL from Admin > Security.
$signIn = function (string $base, string $name) {
    Route::get($base, [AuthController::class, 'showLogin'])->name($name);
    Route::post($base, [AuthController::class, 'login'])->middleware('throttle:admin-login')->name($name.'.attempt');
    Route::post($base.'/passkey/options', [AuthController::class, 'passkeyOptions'])->middleware('throttle:admin-passkey')->name($name.'.passkey.options');
    Route::post($base.'/passkey', [AuthController::class, 'passkeyLogin'])->middleware('throttle:admin-passkey')->name($name.'.passkey');
};

Route::prefix('admin')->name('admin.')->group(function () use ($signIn) {
    Route::middleware(['login.door', 'login.guard', 'guest'])->group(fn () => $signIn('login', 'login'));

    Route::middleware(['login.guard', 'guest'])->group(function () {
        Route::get('two-factor', [AuthController::class, 'showTwoFactor'])->name('two-factor');
        Route::post('two-factor', [AuthController::class, 'twoFactor'])->middleware('throttle:admin-passkey')->name('two-factor.attempt');
    });

    Route::middleware(['auth', 'admin.2fa'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('account', [AccountController::class, 'show'])->name('account.show');
        Route::post('account/two-factor', [AccountController::class, 'startTwoFactor'])->name('account.two-factor.start');
        Route::put('account/two-factor', [AccountController::class, 'confirmTwoFactor'])->name('account.two-factor.confirm');
        Route::delete('account/two-factor', [AccountController::class, 'disableTwoFactor'])->name('account.two-factor.disable');
        Route::post('account/recovery-codes', [AccountController::class, 'recoveryCodes'])->name('account.recovery-codes');
        Route::post('account/passkeys/options', [AccountController::class, 'passkeyOptions'])->name('account.passkeys.options');
        Route::post('account/passkeys', [AccountController::class, 'storePasskey'])->name('account.passkeys.store');
        Route::delete('account/passkeys/{passkey}', [AccountController::class, 'destroyPasskey'])->whereNumber('passkey')->name('account.passkeys.destroy');


        Route::get('enquiries/export', [EnquiryController::class, 'export'])->name('enquiries.export');
        Route::post('enquiries/{enquiry}/ghl-retry', [EnquiryController::class, 'retryGhl'])->name('enquiries.ghl-retry');
        Route::post('enquiries/{enquiry}/sheet-retry', [EnquiryController::class, 'retrySheet'])->name('enquiries.sheet-retry');
        Route::resource('enquiries', EnquiryController::class)->only(['index', 'show', 'update', 'destroy']);

        Route::post('packages/{package}/duplicate', [PackageController::class, 'duplicate'])->name('packages.duplicate');
        Route::post('packages/{package}/toggle/{field}', [PackageController::class, 'toggle'])->name('packages.toggle');
        Route::post('packages/reorder', [PackageController::class, 'reorder'])->name('packages.reorder');
        Route::delete('packages/{package}/images/{image}', [PackageController::class, 'destroyImage'])->name('packages.images.destroy');
        Route::resource('packages', PackageController::class)->except('show');

        Route::resource('tour-types', TourTypeController::class)->except('show')->parameters(['tour-types' => 'tourType']);
        Route::resource('destinations', DestinationController::class)->except('show');
        Route::resource('experiences', ExperienceController::class)->except('show');
        Route::resource('travel-styles', TravelStyleController::class)->except('show')->parameters(['travel-styles' => 'travelStyle']);

        Route::get('quiz', [QuizController::class, 'index'])->name('quiz.index');
        Route::post('quiz/steps', [QuizController::class, 'storeStep'])->name('quiz.steps.store');
        Route::put('quiz/steps/{step}', [QuizController::class, 'updateStep'])->name('quiz.steps.update');
        Route::delete('quiz/steps/{step}', [QuizController::class, 'destroyStep'])->name('quiz.steps.destroy');
        Route::post('quiz/steps/{step}/options', [QuizController::class, 'storeOption'])->name('quiz.options.store');
        Route::put('quiz/options/{option}', [QuizController::class, 'updateOption'])->name('quiz.options.update');
        Route::delete('quiz/options/{option}', [QuizController::class, 'destroyOption'])->name('quiz.options.destroy');

        Route::get('pages', [PageController::class, 'index'])->name('pages.index');
        Route::get('pages/{page}/edit', [PageController::class, 'edit'])->name('pages.edit');
        Route::put('pages/{page}', [PageController::class, 'update'])->name('pages.update');

        Route::resource('testimonials', TestimonialController::class)->except('show');
        Route::resource('faqs', FaqController::class)->except('show');
        Route::resource('posts', PostController::class)->except('show');
        Route::resource('team', TeamMemberController::class)->except('show')->parameters(['team' => 'team']);

        Route::get('media', [MediaController::class, 'index'])->name('media.index');
        Route::post('media', [MediaController::class, 'store'])->name('media.store');
        Route::delete('media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');


        Route::get('history', [HistoryController::class, 'index'])->name('history.index');
        Route::get('trash', [TrashController::class, 'index'])->name('trash.index');

        // Admins only. Editors get 403 here.
        Route::middleware('admin.role')->group(function () {
            Route::get('history/{entry}', [HistoryController::class, 'show'])->name('history.show');
            Route::post('history/{entry}/restore', [HistoryController::class, 'restore'])->name('history.restore');
            Route::post('trash/passkey-options', [TrashController::class, 'passkeyOptions'])->middleware('throttle:admin-passkey')->name('trash.passkey-options');
            Route::post('trash/{type}/{id}/restore', [TrashController::class, 'restore'])->whereNumber('id')->name('trash.restore');
            Route::delete('trash/{type}/{id}', [TrashController::class, 'destroy'])->whereNumber('id')->middleware('throttle:admin-passkey')->name('trash.destroy');

            Route::get('security', [SecurityController::class, 'edit'])->name('security.edit');
            Route::put('security', [SecurityController::class, 'update'])->name('security.update');
            Route::post('security/test-alert', [SecurityController::class, 'testAlert'])->name('security.test-alert');
            Route::post('security/test-network', [SecurityController::class, 'testNetwork'])->name('security.test-network');
            Route::delete('security/blocks/{block}', [SecurityController::class, 'unblock'])->name('security.unblock');
            Route::post('users/{user}/reset-two-factor', [AdminUserController::class, 'resetTwoFactor'])->name('users.reset-two-factor');
            Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
            Route::get('ghl', [GhlController::class, 'edit'])->name('ghl.edit');
            Route::put('ghl', [GhlController::class, 'update'])->name('ghl.update');
            Route::post('ghl/test', [GhlController::class, 'test'])->name('ghl.test');
            Route::post('ghl/setup', [GhlController::class, 'setup'])->name('ghl.setup');
            Route::post('snippets/{snippet}/toggle', [CodeSnippetController::class, 'toggle'])->name('snippets.toggle');
            Route::resource('snippets', CodeSnippetController::class)->except('show');
            Route::get('sheets', [SheetController::class, 'edit'])->name('sheets.edit');
            Route::put('sheets', [SheetController::class, 'update'])->name('sheets.update');
            Route::post('sheets/test', [SheetController::class, 'test'])->name('sheets.test');
            Route::post('sheets/backfill', [SheetController::class, 'backfill'])->name('sheets.backfill');
            Route::get('recaptcha', [RecaptchaController::class, 'edit'])->name('recaptcha.edit');
            Route::put('recaptcha', [RecaptchaController::class, 'update'])->name('recaptcha.update');
            Route::post('recaptcha/test', [RecaptchaController::class, 'test'])->name('recaptcha.test');
            Route::resource('users', AdminUserController::class)->except('show')->parameters(['users' => 'user']);
        });
    });
});

// Custom login URL. LAST on purpose: it matches any other single-word address and answers 404 unless it is the saved one.
Route::name('admin.')->middleware(['login.door', 'login.guard', 'guest'])->group(function () use ($signIn) {
    Route::pattern('door', '[a-z0-9][a-z0-9-]{3,39}');
    $signIn('{door}', 'door');
});
