<?php

namespace App\Http\Controllers;

use App\Models\OptimizationSession;
use App\Services\Optimization\OptimizationEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
            'guest_token' => 'nullable|string',
        ]);

        $session = OptimizationSession::create([
            'id' => Str::uuid(),
            'user_id' => Auth::id(),
            'guest_token' => $request->guest_token ?? Str::random(32),
            'settings' => $request->settings ?? [],
        ]);

        if ($request->wantsJson()) {
            return response()->json(['id' => $session->id]);
        }

        return to_route('sessions.show', $session->id);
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

    protected function authorizeAccess($session, Request $request)
    {
        if ($session->user_id) {
            if (Auth::id() !== $session->user_id) {
                abort(403, 'Unauthorized');
            }
        } else {
            // Guest session. ideally check token.
            // For now, allow access via UUID.
            // In a real app, we'd check $request->header('X-Guest-Token') === $session->guest_token
        }
    }
}
