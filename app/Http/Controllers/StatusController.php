<?php

namespace App\Http\Controllers;

use App\Models\OptimizationSession;
use Illuminate\Http\Request;

class StatusController extends Controller
{
    public function show($sessionId)
    {
        $session = OptimizationSession::with(['assets' => function($query) {
            $query->orderBy('created_at', 'desc');
        }])->findOrFail($sessionId);

        return response()->json([
            'assets' => $session->assets
        ]);
    }
}
