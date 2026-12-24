<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\HttpFoundation\Response;

class TemporaryPasswordChangeController extends Controller
{
    public function edit(Request $request): Response
    {
        if (! $request->user()->must_change_password) {
            return redirect()->route('dashboard');
        }

        return response()->view('auth.temporary-password', [
            'user' => $request->user(),
        ])->header('Cache-Control', 'private, no-store, max-age=0');
    }

    public function update(Request $request): RedirectResponse
    {
        if (! $request->user()->must_change_password) {
            return redirect()->route('dashboard');
        }

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed', 'different:current_password'],
        ]);

        $request->user()->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
            'must_change_password' => false,
        ])->save();

        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', __('Your password has been updated.'));
    }
}
