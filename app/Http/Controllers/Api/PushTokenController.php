<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PushToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushTokenController extends Controller
{
    /**
     * POST /api/push-token
     *
     * The app posts its FCM token at start-up, when Firebase rotates it and
     * after the notification permission question. The token moves to whoever
     * is signed in now, since an install has one token whatever the account.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:512'],
            'platform' => ['required', 'in:ios,android'],
            'allowed' => ['required', 'boolean'],
            'locale' => ['nullable', 'string', 'max:16'],
            'app_version' => ['nullable', 'string', 'max:32'],
        ]);

        $row = PushToken::updateOrCreate(
            ['token' => $validated['token']],
            [
                'user_id' => $request->user()->id,
                'platform' => $validated['platform'],
                'allowed' => (bool) $validated['allowed'],
                'locale' => $validated['locale'] ?? null,
                'app_version' => $validated['app_version'] ?? null,
            ],
        );

        return response()->json(['message' => 'Saved.', 'data' => ['id' => $row->id]]);
    }
}
