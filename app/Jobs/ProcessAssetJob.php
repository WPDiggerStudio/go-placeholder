<?php

namespace App\Jobs;

use App\Models\OptimizationAsset;
use App\Services\Optimization\OptimizationEngine;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProcessAssetJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = [10, 30, 60];

    protected $assetId;

    public function __construct($assetId)
    {
        $this->assetId = $assetId;
    }

    public function handle(OptimizationEngine $engine): void
    {
        $asset = OptimizationAsset::findOrFail($this->assetId);

        if ($asset->status === 'done') {
            return;
        }

        $asset->update(['status' => 'processing', 'processed_at' => now(), 'attempts' => $asset->attempts + 1]);

        try {
            if (!Storage::disk('local')->exists($asset->original_path)) {
                throw new \Exception("Original file not found: {$asset->original_path}");
            }

            $inputFullPath = Storage::disk('local')->path($asset->original_path);

            // Checksum
            $checksum = hash_file('sha256', $inputFullPath);
            $asset->update(['original_checksum' => $checksum]);

            // Settings
            $settings = [];
            if ($asset->session && isset($asset->session->settings)) {
                $settings = $asset->session->settings;
            }

            // Output Format
            $format = $settings['format'] ?? 'original';
             if ($format === 'original' || empty($format)) {
                 $format = $asset->original_ext;
            }
            if ($format === 'jpeg') $format = 'jpg';

            // Deduplication
            $candidates = OptimizationAsset::where('original_checksum', $checksum)
                ->where('status', 'done')
                ->where('id', '!=', $asset->id)
                ->where('output_format', $format)
                ->with('session')
                ->get();

            foreach ($candidates as $candidate) {
                $candidateSettings = $candidate->session ? $candidate->session->settings : [];
                if ($this->settingsMatch($settings, $candidateSettings)) {
                    $sourcePath = $candidate->output_path;
                    if (Storage::disk('local')->exists($sourcePath)) {
                        $outputPathRelative = ($asset->session_id ? "sessions/{$asset->session_id}" : "sites/{$asset->site_id}") . "/outputs/{$asset->id}.{$format}";

                        Storage::disk('local')->makeDirectory(dirname($outputPathRelative));
                        Storage::disk('local')->copy($sourcePath, $outputPathRelative);

                        $asset->update([
                            'status' => 'done',
                            'output_path' => $outputPathRelative,
                            'output_format' => $format,
                            'output_size' => $candidate->output_size,
                            'width' => $candidate->width,
                            'height' => $candidate->height,
                            'savings_percent' => $candidate->savings_percent,
                        ]);
                        return;
                    }
                }
            }

            // Determine Output Path
            $fileName = pathinfo($asset->original_path, PATHINFO_FILENAME);
            if ($asset->session_id) {
                $outputPathRelative = "sessions/{$asset->session_id}/outputs/{$asset->id}.{$format}";
            } else {
                 $outputPathRelative = "sites/{$asset->site_id}/outputs/{$asset->id}.{$format}";
            }

            Storage::disk('local')->makeDirectory(dirname($outputPathRelative));
            $outputFullPath = Storage::disk('local')->path($outputPathRelative);

            // Optimization
            $result = $engine->optimize($inputFullPath, $outputFullPath, $settings);

            $originalSize = $asset->original_size;
            $outputSize = $result['output_size'];
            $savings = $originalSize > 0 ? round((($originalSize - $outputSize) / $originalSize) * 100) : 0;

            $asset->update([
                'status' => 'done',
                'output_path' => $outputPathRelative,
                'output_format' => $format,
                'output_size' => $outputSize,
                'width' => $result['width'],
                'height' => $result['height'],
                'savings_percent' => $savings,
                'error_message' => null,
                'error_code' => null,
            ]);

        } catch (Throwable $e) {
            $asset->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'error_code' => 'PROCESSING_ERROR',
            ]);
            throw $e;
        }
    }

    protected function settingsMatch(array $a, array $b): bool
    {
        $keys = ['format', 'quality', 'width', 'height', 'resize_mode'];
        foreach ($keys as $key) {
            if (($a[$key] ?? null) != ($b[$key] ?? null)) {
                return false;
            }
        }
        return true;
    }
}
