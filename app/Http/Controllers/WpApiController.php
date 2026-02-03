<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessAssetJob;
use App\Models\OptimizationAccount;
use App\Models\OptimizationAsset;
use App\Models\OptimizationSite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WpApiController extends Controller
{
    public function register(Request $request)
    {
        $request->validate([
            'url' => 'required|url',
            'email' => 'required|email',
        ]);

        $account = OptimizationAccount::create([
            'name' => $request->url,
            'plan' => 'free',
            'limits' => ['monthly' => 500],
        ]);

        $secret = Str::random(64);
        $publicKey = Str::random(32);

        $site = $account->sites()->create([
            'url' => $request->url,
            'public_key' => $publicKey,
            'secret_hash' => $secret,
            'status' => 'active',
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
            'file' => 'required|file',
            'settings' => 'nullable|json',
        ]);

        $file = $request->file('file');
        $path = $file->store("sites/{$site->id}/originals", 'local');

        $settings = $request->settings ? json_decode($request->settings, true) : [];

        // Create Session to hold settings
        $session = $site->account->sessions()->create([
             'settings' => $settings,
        ]);

        $asset = $site->assets()->create([
             'original_name' => $file->getClientOriginalName(),
             'original_mime' => $file->getMimeType(),
             'original_size' => $file->getSize(),
             'original_ext' => $file->getClientOriginalExtension(),
             'original_path' => $path,
             'status' => 'queued',
             'session_id' => $session->id,
        ]);

        ProcessAssetJob::dispatch($asset->id);

        return response()->json([
            'id' => $asset->id,
            'status' => 'queued',
        ]);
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

        if (!$site) abort(404);

        $hash = $request->query('hash');
        if ($hash !== md5($asset->id . $site->secret_hash)) {
            abort(403);
        }

        return Storage::disk('local')->download($asset->output_path);
    }

    public function heartbeat()
    {
        return response()->json(['status' => 'ok']);
    }
}
