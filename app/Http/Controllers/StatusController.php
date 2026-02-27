<?php

namespace App\Http\Controllers;

use App\Models\OptimizationSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StatusController extends Controller
{
    public function show(Request $request, $sessionId)
    {
        $session = OptimizationSession::with(['assets' => function ($query) {
            $query->orderBy('created_at', 'desc');
        }])->findOrFail($sessionId);

        if ($session->user_id && Auth::id() !== $session->user_id) {
            abort(403);
        }

        if (!$session->user_id) {
            $guestToken = $request->cookie('guest_token');
            if (!$session->guest_token || !$guestToken || !hash_equals($session->guest_token, $guestToken)) {
                abort(403);
            }
        }

        return response()->json([
            'assets' => $session->assets,
        ]);
    }
}
