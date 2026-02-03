<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CompressorForgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_session()
    {
        $response = $this->post(route('sessions.store'), [
            'settings' => ['quality' => 80],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseCount('optimization_sessions', 1);
    }

    public function test_can_upload_file()
    {
        Storage::fake('local');

        $session = \App\Models\OptimizationSession::create([
            'id' => Str::uuid(),
            'settings' => ['quality' => 80],
        ]);

        $file = UploadedFile::fake()->image('test.jpg', 100, 100);

        $response = $this->post(route('files.store', $session->id), [
            'files' => [$file],
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('optimization_assets', [
            'session_id' => $session->id,
            'original_name' => 'test.jpg',
            'status' => 'queued',
        ]);
    }

    public function test_wp_api_registration_and_optimization()
    {
        $response = $this->post('/api/sites/register', [
            'url' => 'https://wordpress.test',
            'email' => 'admin@wordpress.test'
        ]);

        $response->assertOk();
        $data = $response->json();

        $publicKey = $data['public_key'];
        $secret = $data['secret'];

        $timestamp = time();
        $path = 'api/sites/optimize';
        $payload = $timestamp . 'POST' . $path;
        $signature = hash_hmac('sha256', $payload, $secret);

        Storage::fake('local');
        $file = UploadedFile::fake()->image('wp-test.jpg');

        $response = $this->post('/api/sites/optimize',
            [
                'file' => $file,
                'settings' => json_encode(['quality' => 70]),
            ],
            [
                'X-Public-Key' => $publicKey,
                'X-Timestamp' => $timestamp,
                'X-Signature' => $signature,
                'Accept' => 'application/json'
            ]
        );

        $response->assertOk();
        $response->assertJsonStructure(['id', 'status']);
    }
}
