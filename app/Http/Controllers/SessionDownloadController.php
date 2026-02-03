<?php

namespace App\Http\Controllers;

use App\Models\OptimizationSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class SessionDownloadController extends Controller
{
    public function __invoke($sessionId)
    {
        $session = OptimizationSession::with('assets')->findOrFail($sessionId);
        $zipName = "compressorforge-{$session->id}.zip";

        $zipFile = tempnam(sys_get_temp_dir(), 'zip');
        $zip = new ZipArchive();

        if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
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
