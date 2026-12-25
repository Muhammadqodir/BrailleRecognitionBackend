<?php

namespace App\Http\Middleware;

use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /** @var string */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user('admin')?->only(['id', 'name', 'email']),
            ],
            // Unread contact messages, for the sidebar badge.
            'newMessages' => fn () => $request->user('admin') ? ContactMessage::whereNull('read_at')->count() : 0,
            /*
             * The dashboard's URLs live under config('braille.admin_path'), so the
             * frontend resolves them from here rather than hardcoding paths -- one
             * place to keep in sync with routes/web.php.
             */
            'routes' => [
                'login' => route('admin.login'),
                'logout' => route('admin.logout'),
                'dashboard' => route('admin.dashboard'),
                'storeRankKeywords' => route('admin.store-ranks.keywords'),
                'users' => route('admin.users'),
                'translations' => route('admin.translations'),
                'subscriptions' => route('admin.subscriptions'),
                'labeling' => route('admin.labeling'),
                'dataset' => route('admin.dataset'),
                'stories' => route('admin.stories'),
                'messages' => route('admin.messages'),
                'datasetTags' => route('admin.dataset.tags'),
                'settingsPassword' => route('admin.settings.password'),
                'settingsPasswordUpdate' => route('admin.settings.password.update'),
            ],
        ];
    }
}
