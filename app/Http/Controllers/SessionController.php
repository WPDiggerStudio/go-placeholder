<?php

namespace App\Http\Controllers;

use App\Models\OptimizationSession;
use App\Services\Optimization\OptimizationEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Inertia\Inertia;

class SessionController extends Controller
{
    public function index()
    {
        $sessions = [];
        if (Auth::check()) {
            $sessions = Auth::user()->sessions()
                ->withCount('assets')
                ->orderBy('created_at', 'desc')
                ->take(30)
                ->get();
        }
        return Inertia::render('History', ['sessions' => $sessions]);
    }

    public function create(OptimizationEngine $engine)
    {
        return Inertia::render('Landing', [
            'capabilities' => $engine->capabilities(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'settings' => 'nullable|array',
            'guest_token' => 'nullable|string|min:32|max:128',
        ]);

        $guestToken = $validated['guest_token'] ?? $request->cookie('guest_token') ?? Str::random(64);

        $session = OptimizationSession::create([
            'id' => Str::uuid(),
            'user_id' => Auth::id(),
            'guest_token' => $guestToken,
            'settings' => $validated['settings'] ?? [],
        ]);

        $cookie = Cookie::make('guest_token', $guestToken, 60 * 24 * 30, null, null, false, true, false, 'Lax');

        if ($request->wantsJson()) {
            return response()->json(['id' => $session->id])->withCookie($cookie);
        }

        return to_route('sessions.show', $session->id)->withCookie($cookie);
    }

    public function show($id, Request $request)
    {
        $session = OptimizationSession::with(['assets' => function ($query) {
            $query->orderBy('created_at', 'desc');
        }])->findOrFail($id);

        $this->authorizeAccess($session, $request);

        return Inertia::render('SessionShow', [
            'session' => $session,
        ]);
    }

    protected function authorizeAccess($session, Request $request): void
    {
        if ($session->user_id) {
            if (Auth::id() !== $session->user_id) {
                abort(403, 'Unauthorized');
            }

            return;
        }

        $guestToken = $request->cookie('guest_token');
        if (!$session->guest_token || !$guestToken || !hash_equals($session->guest_token, $guestToken)) {
            abort(403, 'Unauthorized');
        }
    }
}
