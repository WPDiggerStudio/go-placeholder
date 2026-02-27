<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessAssetJob;
use App\Models\OptimizationAccount;
use App\Models\OptimizationAsset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WpApiController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'url' => 'required|url|max:255',
            'email' => 'required|email|max:255',
        ]);

        $account = OptimizationAccount::create([
            'name' => $validated['url'],
            'plan' => 'free',
            'limits' => ['monthly' => 500],
        ]);

        $secret = Str::random(64);
        $publicKey = Str::random(32);

        $site = $account->sites()->create([
            'url' => $validated['url'],
            'public_key' => $publicKey,
            'secret_hash' => $secret,
            'status' => 'active',
            'last_seen_at' => now(),
        ]);

        return response()->json([
            'site_id' => $site->id,
            'public_key' => $publicKey,
            'secret' => $secret,
        ]);
    }

    public function optimize(Request $request)
    {
        $site = $request->attributes->get('site');

        $request->validate([
            'file' => 'required|file|mimes:jpg,jpeg,png,webp,gif,avif|max:51200',
            'settings' => 'nullable|json',
        ]);

        $file = $request->file('file');
        $path = $file->store("sites/{$site->id}/originals", 'local');
        $settings = $request->settings ? json_decode($request->settings, true) : [];

        $session = $site->account->sessions()->create(['settings' => $settings]);

        $asset = $site->assets()->create([
            'original_name' => basename($file->getClientOriginalName()),
            'original_mime' => $file->getMimeType(),
            'original_size' => $file->getSize(),
            'original_ext' => strtolower($file->getClientOriginalExtension()),
            'original_path' => $path,
            'status' => 'queued',
            'session_id' => $session->id,
        ]);

        ProcessAssetJob::dispatch($asset->id);

        return response()->json(['id' => $asset->id, 'status' => 'queued']);
    }

    public function show($id, Request $request)
    {
        $site = $request->attributes->get('site');
        $asset = OptimizationAsset::where('site_id', $site->id)->findOrFail($id);

        if ($asset->status === 'done') {
            return response()->json([
                'id' => $asset->id,
                'status' => $asset->status,
                'url' => route('api.assets.download', ['id' => $asset->id, 'hash' => md5($asset->id . $site->secret_hash)]),
                'optimized_size' => $asset->output_size,
                'savings_percent' => $asset->savings_percent,
            ]);
        }

        return response()->json([
            'id' => $asset->id,
            'status' => $asset->status,
            'error' => $asset->error_message,
        ]);
    }

    public function download($id, Request $request)
    {
        $asset = OptimizationAsset::findOrFail($id);
        $site = $asset->site;

        if (!$site || !$asset->output_path || !Storage::disk('local')->exists($asset->output_path)) {
            abort(404);
        }

        if ($request->query('hash') !== md5($asset->id . $site->secret_hash)) {
            abort(403);
        }

        return Storage::disk('local')->download($asset->output_path);
    }

    public function heartbeat(Request $request)
    {
        return response()->json(['status' => 'ok', 'ts' => now()->toIso8601String()]);
    }
}
