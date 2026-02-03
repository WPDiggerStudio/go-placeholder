<?php

namespace Tests\Feature;

use App\Jobs\ProcessAssetJob;
use App\Services\Optimization\OptimizationEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdvancedFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_deduplication()
    {
        Storage::fake('local');

        // 1. Setup Data
        $content = 'fake-image-content';
        Storage::disk('local')->put('sessions/1/originals/test1.jpg', $content);

        $session = \App\Models\OptimizationSession::create([
            'id' => '1',
            'settings' => ['quality' => 80],
        ]);

        $asset1 = $session->assets()->create([
            'original_path' => 'sessions/1/originals/test1.jpg',
            'original_name' => 'test1.jpg',
            'original_size' => strlen($content),
            'status' => 'queued',
        ]);

        // 2. Mock Engine for First Run
        $this->mock(OptimizationEngine::class, function ($mock) {
            $mock->shouldReceive('optimize')->once()->andReturn([
                'output_path' => 'sessions/1/outputs/1.jpg',
                'output_size' => 50,
                'width' => 100,
                'height' => 100,
                'mime' => 'image/jpeg'
            ]);
        });

        // Ensure "output" exists so it can be copied later
        Storage::disk('local')->put('sessions/1/outputs/1.jpg', 'optimized');

        // Run Job 1
        (new ProcessAssetJob($asset1->id))->handle(app(OptimizationEngine::class));

        $asset1->refresh();
        $this->assertEquals('done', $asset1->status);

        // 3. Second Asset (Same content)
        Storage::disk('local')->put('sessions/1/originals/test2.jpg', $content);

        $asset2 = $session->assets()->create([
            'original_path' => 'sessions/1/originals/test2.jpg', // Different original path
            'original_name' => 'test2.jpg',
            'original_size' => strlen($content),
            'status' => 'queued',
        ]);

        // 4. Run Job 2 - Expect Dedupe (No Optimize Call)
        // We use a fresh mock that expects ZERO calls
        $this->mock(OptimizationEngine::class, function ($mock) {
            $mock->shouldReceive('optimize')->never();
        });

        (new ProcessAssetJob($asset2->id))->handle(app(OptimizationEngine::class));

        $asset2->refresh();
        $this->assertEquals('done', $asset2->status);
        $this->assertEquals($asset1->original_checksum, $asset2->original_checksum);
        $this->assertNotEquals($asset1->output_path, $asset2->output_path);

        // Verify output file was copied
        $this->assertTrue(Storage::disk('local')->exists($asset2->output_path));
    }
}
