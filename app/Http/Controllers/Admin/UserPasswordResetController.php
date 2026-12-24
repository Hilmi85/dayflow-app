<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class UserPasswordResetController extends Controller
{
    public function create(Request $request): Response
    {
        if ($request->user()->must_change_password) {
            return redirect()->route('password.temporary.edit');
        }

        $temporaryPassword = $request->session()->pull('admin_temporary_password_once');

        return response()->view('admin.password-resets.create', [
            'temporaryPassword' => $temporaryPassword,
        ])->header('Cache-Control', 'private, no-store, max-age=0');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ]);

        $user = User::query()->where('email', strtolower(trim($validated['email'])))->firstOrFail();

        if ($user->is($request->user())) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('Use Settings to change your own password.')]);
        }

        $temporaryPassword = Str::random(32);

        DB::transaction(function () use ($user, $temporaryPassword): void {
            $user->forceFill([
                'password' => Hash::make($temporaryPassword),
                'remember_token' => Str::random(60),
                'must_change_password' => true,
            ])->save();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $user->getKey())
                    ->delete();
            }

            DB::table(config('auth.passwords.users.table', 'password_reset_tokens'))
                ->where('email', $user->email)
                ->delete();
        });

        Log::notice('Admin issued a temporary password for a user.', [
            'admin_user_id' => $request->user()->getKey(),
            'target_user_id' => $user->getKey(),
        ]);

        $request->session()->flash('admin_temporary_password_once', $temporaryPassword);

        return redirect()->route('admin.password-resets.create')
            ->with('status', __('Temporary password created. Share it privately and ask the user to change it immediately.'));
    }
}
