<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Display the user's language, password, notification, and account settings.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('settings.edit', [
            'user' => $user,
            'locale' => app()->getLocale(),
            'notificationPreferences' => $user->notificationPreferences(),
            'pushSubscriptions' => $user->pushSubscriptions()->orderBy('id')->get(),
        ]);
    }

    /** Save the selected language for the current browser. */
    public function updateLanguage(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', Rule::in(['en', 'id'])],
        ]);

        $locale = $validated['locale'];
        $request->session()->put('locale', $locale);
        app()->setLocale($locale);

        return redirect()
            ->route('settings.edit')
            ->with('status', __('Language preference updated.'))
            ->withCookie(cookie('dayflow_locale', $locale, 60 * 24 * 365));
    }
}
