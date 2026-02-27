<?php

namespace App\Http\Controllers;

use App\Models\OptimizationSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class SessionDownloadController extends Controller
{
    public function __invoke(Request $request, $sessionId)
    {
        $session = OptimizationSession::with('assets')->findOrFail($sessionId);

        if ($session->user_id && Auth::id() !== $session->user_id) {
            abort(403);
        }

        if (!$session->user_id) {
            $guestToken = $request->cookie('guest_token');
            if (!$session->guest_token || !$guestToken || !hash_equals($session->guest_token, $guestToken)) {
                abort(403);
            }
        }

        $zipName = "compressorforge-{$session->id}.zip";
        $zipFile = tempnam(sys_get_temp_dir(), 'zip');
        $zip = new ZipArchive();

        if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            $count = 0;
            foreach ($session->assets as $asset) {
                if ($asset->status === 'done' && $asset->output_path && Storage::disk('local')->exists($asset->output_path)) {
                    $fullPath = Storage::disk('local')->path($asset->output_path);
                    $fileName = pathinfo($asset->original_name, PATHINFO_FILENAME) . '.' . $asset->output_format;
                    $zip->addFile($fullPath, $fileName);
                    $count++;
                }
            }
            $zip->close();

            if ($count === 0) {
                unlink($zipFile);
                return back()->with('error', 'No processed files to download.');
            }
        } else {
            return back()->with('error', 'Could not create zip.');
        }

        return response()->download($zipFile, $zipName)->deleteFileAfterSend(true);
    }
}
