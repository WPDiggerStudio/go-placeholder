<?php

namespace App\Jobs;

use App\Models\OptimizationSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class CleanupTempFilesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $expiredSessions = OptimizationSession::where('updated_at', '<', now()->subDays(2))->get();

        foreach ($expiredSessions as $session) {
            // Delete physical files
            Storage::disk('local')->deleteDirectory("sessions/{$session->id}");

            // Delete assets attached to this session (if they are not also site assets)
            foreach ($session->assets as $asset) {
                if (!$asset->site_id) {
                     $asset->delete();
                }
            }

            $session->delete();
        }
    }
}
