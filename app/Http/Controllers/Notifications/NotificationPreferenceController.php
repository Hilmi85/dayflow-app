<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationPreferenceController extends Controller
{
    /**
     * Save reminder category toggles from the settings form.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'enabled' => ['sometimes', 'boolean'],
            'tasks' => ['sometimes', 'boolean'],
            'subscriptions' => ['sometimes', 'boolean'],
            'projects' => ['sometimes', 'boolean'],
            'budgets' => ['sometimes', 'boolean'],
        ]);

        $request->user()->updateNotificationPreferences($validated);

        return redirect()
            ->route('settings.edit')
            ->withFragment('notifications')
            ->with('status', __('Notification preferences saved.'));
    }
}
