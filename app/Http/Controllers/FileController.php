<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessAssetJob;
use App\Models\OptimizationAsset;
use App\Models\OptimizationSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class FileController extends Controller
{
    public function store(Request $request, $sessionId)
    {
        $session = OptimizationSession::findOrFail($sessionId);
        $this->authorizeSessionAccess($session, $request);

        $request->validate([
            'files' => 'required|array|max:50',
            'files.*' => 'file|mimes:jpg,jpeg,png,webp,gif,avif|max:51200',
        ]);

        foreach ($request->file('files') as $file) {
            $path = $file->store("sessions/{$session->id}/originals", 'local');

            $asset = $session->assets()->create([
                'original_name' => basename($file->getClientOriginalName()),
                'original_mime' => $file->getMimeType(),
                'original_size' => $file->getSize(),
                'original_ext' => strtolower($file->getClientOriginalExtension()),
                'original_path' => $path,
                'status' => 'queued',
            ]);

            ProcessAssetJob::dispatch($asset->id);
        }

        return back();
    }

    public function download(Request $request, $id)
    {
        $asset = OptimizationAsset::with('session')->findOrFail($id);
        $this->authorizeAssetAccess($asset, $request);

        if (!$asset->output_path || !Storage::disk('local')->exists($asset->output_path)) {
            abort(404);
        }

        return Storage::disk('local')->download(
            $asset->output_path,
            pathinfo($asset->original_name, PATHINFO_FILENAME) . '.' . $asset->output_format
        );
    }

    public function original(Request $request, $id)
    {
        $asset = OptimizationAsset::with('session')->findOrFail($id);
        $this->authorizeAssetAccess($asset, $request);

        if (!$asset->original_path || !Storage::disk('local')->exists($asset->original_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($asset->original_path);
    }

    public function destroy(Request $request, $id)
    {
        $asset = OptimizationAsset::with('session')->findOrFail($id);
        $this->authorizeAssetAccess($asset, $request);

        $asset->delete();

        if ($asset->original_path) {
            Storage::disk('local')->delete($asset->original_path);
        }

        if ($asset->output_path) {
            Storage::disk('local')->delete($asset->output_path);
        }

        return back();
    }

    public function retry(Request $request, $id)
    {
        $asset = OptimizationAsset::with('session')->findOrFail($id);
        $this->authorizeAssetAccess($asset, $request);

        if ($asset->status === 'failed' || $asset->status === 'done') {
            $asset->update(['status' => 'queued', 'error_message' => null, 'error_code' => null]);
            ProcessAssetJob::dispatch($asset->id);
        }

        return back();
    }

    protected function authorizeAssetAccess(OptimizationAsset $asset, Request $request): void
    {
        if ($asset->site_id) {
            abort(403);
        }

        if (!$asset->session) {
            abort(403);
        }

        $this->authorizeSessionAccess($asset->session, $request);
    }

    protected function authorizeSessionAccess(OptimizationSession $session, Request $request): void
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
