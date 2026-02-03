<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessAssetJob;
use App\Models\OptimizationAsset;
use App\Models\OptimizationSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FileController extends Controller
{
    public function store(Request $request, $sessionId)
    {
        $session = OptimizationSession::findOrFail($sessionId);

        $request->validate([
            'files' => 'required|array',
            'files.*' => 'file|mimes:jpg,jpeg,png,webp,gif|max:51200', // 50MB
        ]);

        foreach ($request->file('files') as $file) {
            $path = $file->store("sessions/{$session->id}/originals", 'local');

            // Calculate checksum now or let job do it?
            // Job does it.

            $asset = $session->assets()->create([
                'original_name' => $file->getClientOriginalName(),
                'original_mime' => $file->getMimeType(),
                'original_size' => $file->getSize(),
                'original_ext' => $file->getClientOriginalExtension(),
                'original_path' => $path,
                'status' => 'queued',
            ]);

            ProcessAssetJob::dispatch($asset->id);
        }

        return back();
    }

    public function download($id)
    {
        $asset = OptimizationAsset::findOrFail($id);

        if (!$asset->output_path || !Storage::disk('local')->exists($asset->output_path)) {
            abort(404);
        }

        return Storage::disk('local')->download(
            $asset->output_path,
            pathinfo($asset->original_name, PATHINFO_FILENAME) . '.' . $asset->output_format
        );
    }

    public function original($id)
    {
        $asset = OptimizationAsset::findOrFail($id);
        if (!$asset->original_path || !Storage::disk('local')->exists($asset->original_path)) {
            abort(404);
        }
        return Storage::disk('local')->response($asset->original_path);
    }

    public function destroy($id)
    {
        $asset = OptimizationAsset::findOrFail($id);
        $asset->delete();
        if ($asset->original_path) Storage::disk('local')->delete($asset->original_path);
        if ($asset->output_path) Storage::disk('local')->delete($asset->output_path);

        return back();
    }

    public function retry($id)
    {
        $asset = OptimizationAsset::findOrFail($id);
        if ($asset->status === 'failed' || $asset->status === 'done') {
            $asset->update(['status' => 'queued', 'error_message' => null, 'error_code' => null]);
            ProcessAssetJob::dispatch($asset->id);
        }
        return back();
    }
}
