<?php

namespace App\Http\Middleware;

use App\Models\OptimizationSite;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyWpSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $publicKey = $request->header('X-Public-Key');
        $signature = $request->header('X-Signature');
        $timestamp = $request->header('X-Timestamp');

        if (!$publicKey || !$signature || !$timestamp) {
            return response()->json(['error' => 'Missing auth headers'], 401);
        }

        if (abs(time() - $timestamp) > 300) {
             return response()->json(['error' => 'Request expired'], 401);
        }

        $site = OptimizationSite::where('public_key', $publicKey)->first();
        if (!$site) {
             return response()->json(['error' => 'Invalid public key'], 401);
        }

        // $body = $request->getContent();
        // Skipping body in signature to avoid multipart boundary issues with WP client
        $path = $request->path();

        $payload = $timestamp . $request->method() . $path;

        $expected = hash_hmac('sha256', $payload, $site->secret_hash);

        if (!hash_equals($expected, $signature)) {
             return response()->json(['error' => 'Invalid signature'], 401);
        }

        $request->attributes->add(['site' => $site]);

        return $next($request);
    }
}
