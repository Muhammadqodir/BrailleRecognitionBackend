<?php

use App\Http\Controllers\Admin\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DatasetController;
use App\Http\Controllers\Admin\LabelingController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\Settings\PasswordController;
use App\Http\Controllers\Admin\StoreRankKeywordController;
use App\Http\Controllers\Admin\StoryController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Admin\TranslationController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\PhotoTranslatorController;
use App\Http\Controllers\ProfileDeletionController;
use App\Http\Middleware\CanonicalSiteHost;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SiteLocale;
use App\Support\AppLink;
use App\Support\Site;
use App\Support\WebScans;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| The public site. Search engines rank it on config('site.host')
| (braillescanner.com); CanonicalSiteHost forwards its pages from the old
| address. The home page and the braille translator come in every language of
| config('site.locales'): English at the root, the rest under /es, /fr, ...
| The contact page too (/contact, /es/contact, ...).
*/
Route::middleware(CanonicalSiteHost::class)->group(function () {
    foreach (config('site.locales') as $locale => $cfg) {
        Route::prefix($locale === 'en' ? '' : $locale)
            ->middleware(SiteLocale::class.':'.$locale)
            ->group(function () use ($locale, $cfg) {
                Route::get('/', fn () => view('welcome'))->name('home.'.$locale);
                Route::get($cfg['translator'], fn () => view('translator'))->name('translator.'.$locale);
                Route::get($cfg['photo'], [PhotoTranslatorController::class, 'show'])->name('photo.'.$locale);
                // Once a page of its own, now part of the translator.
                Route::permanentRedirect($cfg['totext'], Site::path('translator', $locale));
                Route::get('contact', [ContactController::class, 'show'])->name('contact.'.$locale);
            });
    }

    Route::get('/privacy-policy', fn () => view('privacy'))->name('privacy.policy');
    Route::get('/terms-of-use', fn () => view('terms'))->name('terms.of.use');
    Route::get('/remove-profile', [ProfileDeletionController::class, 'showForm'])->name('profile.deletion.form');

    // Every page in every language, with each page's other languages beside it.
    Route::get('/sitemap.xml', function () {
        return response()->view('sitemap')->header('Content-Type', 'application/xml; charset=utf-8');
    })->name('sitemap');
});

/*
| braillescanner.com/app: the one link for videos, posts and QR codes. A phone
| goes straight to its store; anything else lands on the home page (which links
| both). 302 + no-store, since the answer depends on the device. The photo
| translator's buttons add ?from= (which prompt) and ?store= (App\Support\AppLink).
*/
Route::get('/app', function (Request $request) {
    $prompt = AppLink::prompt($request->query('from'));
    $store = AppLink::store($request->query('store'), (string) $request->userAgent());
    if ($prompt !== null && $store !== null && ! WebScans::isBot($request)) {
        WebScans::count('store', "{$prompt}:{$store}");
    }
    $to = AppLink::to($store, $prompt);

    return redirect()->away($to)->header('Cache-Control', 'no-store');
})->name('app.link');

Route::post('/remove-profile', [ProfileDeletionController::class, 'submitRequest'])->name('profile.deletion.submit');
Route::post('/contact', [ContactController::class, 'send'])->name('contact.send');

// The photo translator page's own calls (CSRF-protected like every form here).
Route::post('/photo-translator/token', [PhotoTranslatorController::class, 'token'])->middleware('throttle:photo-token')->name('photo.token');
Route::post('/photo-translator/read', [PhotoTranslatorController::class, 'read'])->name('photo.read');
Route::post('/photo-translator/again', [PhotoTranslatorController::class, 'again'])->middleware('throttle:photo-again')->name('photo.again');

/*
| The admin dashboard. Its path segment comes from config('braille.admin_path')
| (random in production .env); the admin guard and the login throttle in
| App\Http\Requests\Admin\LoginRequest are what actually protect it.
*/
Route::prefix(config('braille.admin_path'))
    ->name('admin.')
    ->middleware(HandleInertiaRequests::class)
    ->group(function () {
        Route::middleware('guest:admin')->group(function () {
            Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
            Route::post('login', [AuthenticatedSessionController::class, 'store']);
        });

        Route::middleware('auth:admin')->group(function () {
            // An absolute target: a relative 'dashboard' resolves against /admin and lands on /dashboard.
            Route::redirect('/', '/'.trim(config('braille.admin_path'), '/').'/dashboard');
            Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

            Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
            Route::post('store-ranks/keywords', [StoreRankKeywordController::class, 'store'])->name('store-ranks.keywords');
            Route::patch('store-ranks/keywords/{keyword}', [StoreRankKeywordController::class, 'update'])->name('store-ranks.keywords.update');
            Route::delete('store-ranks/keywords/{keyword}', [StoreRankKeywordController::class, 'destroy'])->name('store-ranks.keywords.destroy');
            Route::get('users', [UserController::class, 'index'])->name('users');
            Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
            Route::get('translations', [TranslationController::class, 'index'])->name('translations');
            Route::get('translations/{translation}', [TranslationController::class, 'show'])->name('translations.show');
            Route::get('translations/{translation}/thumb', [TranslationController::class, 'thumb'])->name('translations.thumb');
            Route::get('translations/{translation}/read', [TranslationController::class, 'read'])->name('translations.read');
            Route::get('translations/{translation}/tune', [TranslationController::class, 'tune'])->name('translations.tune');
            Route::get('subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions');

            Route::get('dataset', [DatasetController::class, 'index'])->name('dataset');
            Route::patch('dataset/tags', [DatasetController::class, 'tag'])->name('dataset.tags');

            Route::get('labeling', [LabelingController::class, 'index'])->name('labeling');
            Route::get('labeling/classifier.onnx', [LabelingController::class, 'classifier'])->name('labeling.classifier');
            Route::get('labeling/detector.onnx', [LabelingController::class, 'detector'])->name('labeling.detector');
            Route::get('labeling/{labelPage}', [LabelingController::class, 'show'])->name('labeling.show');
            Route::get('labeling/{labelPage}/photo', [LabelingController::class, 'photo'])->name('labeling.photo');
            Route::get('labeling/{labelPage}/thumb', [LabelingController::class, 'thumb'])->name('labeling.thumb');
            Route::put('labeling/{labelPage}', [LabelingController::class, 'save'])->name('labeling.save');
            Route::post('labeling/{labelPage}/skip', [LabelingController::class, 'skip'])->name('labeling.skip');
            Route::post('labeling/{labelPage}/unskip', [LabelingController::class, 'unskip'])->name('labeling.unskip');
            Route::post('labeling/{labelPage}/read', [LabelingController::class, 'read'])->name('labeling.read');

            // Website: home page stories and contact page messages.
            Route::get('stories', [StoryController::class, 'index'])->name('stories');
            Route::post('stories', [StoryController::class, 'store'])->name('stories.store');
            Route::put('stories/{story}', [StoryController::class, 'update'])->name('stories.update');
            Route::patch('stories/{story}/publish', [StoryController::class, 'publish'])->name('stories.publish');
            Route::delete('stories/{story}', [StoryController::class, 'destroy'])->name('stories.destroy');
            Route::get('messages', [MessageController::class, 'index'])->name('messages');
            Route::patch('messages/{message}', [MessageController::class, 'update'])->name('messages.update');
            Route::delete('messages/{message}', [MessageController::class, 'destroy'])->name('messages.destroy');

            Route::get('settings/password', [PasswordController::class, 'edit'])->name('settings.password');
            Route::put('settings/password', [PasswordController::class, 'update'])->name('settings.password.update');
        });
    });
