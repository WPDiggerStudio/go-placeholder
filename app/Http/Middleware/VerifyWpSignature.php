<?php

namespace App\Http\Middleware;

use App\Models\OptimizationSite;
use Closure;
use Illuminate\Http\Request;

class VerifyWpSignature
{
    public function handle(Request $request, Closure $next)
    {
        $publicKey = $request->header('X-Public-Key');
        $timestamp = (int) $request->header('X-Timestamp');
        $signature = $request->header('X-Signature');

        if (!$publicKey || !$timestamp || !$signature) {
            return response()->json(['message' => 'Missing auth headers'], 401);
        }

        if (abs(time() - $timestamp) > 300) {
            return response()->json(['message' => 'Signature expired'], 401);
        }

        $site = OptimizationSite::where('public_key', $publicKey)->where('status', 'active')->first();
        if (!$site) {
            return response()->json(['message' => 'Invalid key'], 401);
        }

        $method = strtoupper($request->method());
        $path = ltrim($request->path(), '/');
        $payload = $timestamp . $method . $path;
        $expected = hash_hmac('sha256', $payload, $site->secret_hash);

        if (!hash_equals($expected, $signature)) {
            return response()->json(['message' => 'Invalid signature'], 401);
        }

        $request->attributes->set('site', $site);

        return $next($request);
    }
}
