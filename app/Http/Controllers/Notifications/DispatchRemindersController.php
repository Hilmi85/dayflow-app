<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * Scheduled reminder dispatch endpoint called by Vercel Schedules every 15 minutes.
 */
class DispatchRemindersController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = (string) config('reminders.cron_secret');
        $provided = (string) $request->header('Authorization', '');

        if ($secret === '' || ! hash_equals('Bearer '.$secret, $provided)) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $exitCode = Artisan::call('reminders:dispatch');
        $output = trim(Artisan::output());

        if ($exitCode !== 0) {
            return response()->json([
                'ok' => false,
                'message' => $output !== '' ? $output : 'Reminder dispatch failed.',
            ], 500);
        }

        return response()->json([
            'ok' => true,
            'message' => $output,
        ]);
    }
}
