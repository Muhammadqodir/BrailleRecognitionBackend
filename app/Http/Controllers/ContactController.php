<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Support\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The website's contact page. Messages are saved for the dashboard's Messages
 * page (the server sends no mail).
 */
class ContactController extends Controller
{
    public function show(): View
    {
        return view('contact', ['topics' => ContactMessage::TOPICS]);
    }

    public function send(Request $request): RedirectResponse
    {
        // The form says which language it was shown in, so errors and the thank-you come back in it.
        $locale = array_key_exists((string) $request->input('locale'), Site::locales()) ? (string) $request->input('locale') : 'en';
        app()->setLocale($locale);
        $back = redirect()->to(Site::path('contact', $locale).'#form');

        // A hidden field people never see: bots that fill every input get a quiet "thank you".
        if (filled($request->input('website'))) {
            return $back->with('sent', true);
        }

        // Five messages per ten minutes from one address is plenty for a person and slows a bot.
        $key = 'contact:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return $back->withInput()->with('error', __('contact.err_too_many'));
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'topic' => ['required', Rule::in(ContactMessage::TOPICS)],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ], [
            'name.*' => __('contact.err_name'),
            'email.*' => __('contact.err_email'),
            'topic.*' => __('contact.err_topic'),
            'message.*' => __('contact.err_message'),
        ]);

        RateLimiter::hit($key, 600);
        ContactMessage::create([
            ...$data,
            'locale' => $locale,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
        ]);

        return $back->with('sent', true);
    }
}
