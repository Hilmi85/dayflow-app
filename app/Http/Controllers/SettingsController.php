<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Display the user's password, notification, and account settings.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('settings.edit', [
            'user' => $user,
            'notificationPreferences' => $user->notificationPreferences(),
            'pushSubscriptions' => $user->pushSubscriptions()->orderBy('id')->get(),
        ]);
    }
}
