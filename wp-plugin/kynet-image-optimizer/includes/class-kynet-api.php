<?php

class KyNet_API {
    private $public_key;
    private $secret;

    public function __construct() {
        $options = get_option('kynet_options');
        $this->public_key = $options['public_key'] ?? '';
        $this->secret = $options['secret'] ?? '';
    }

    public function register($email, $url) {
        $response = wp_remote_post(KYNET_API_URL . '/sites/register', [
            'body' => [
                'email' => $email,
                'url' => $url,
            ],
            'headers' => [
                'Accept' => 'application/json'
            ]
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        $body = wp_remote_retrieve_body($response);
        return json_decode($body, true);
    }

    public function request($method, $endpoint, $args = []) {
        $timestamp = time();
        $path = 'api' . $endpoint;

        $payload = $timestamp . $method . $path;
        $signature = hash_hmac('sha256', $payload, $this->secret);

        $args['headers'] = array_merge($args['headers'] ?? [], [
            'X-Public-Key' => $this->public_key,
            'X-Timestamp' => $timestamp,
            'X-Signature' => $signature,
            'Accept' => 'application/json',
        ]);

        $url = KYNET_API_URL . $endpoint;

        if ($method === 'POST') {
             $response = wp_remote_post($url, $args);
        } else {
             $response = wp_remote_get($url, $args);
        }

        if (is_wp_error($response)) return $response;

        return json_decode(wp_remote_retrieve_body($response), true);
    }

    public function optimize($file_path, $settings = []) {
        if (!file_exists($file_path)) return new WP_Error('file_missing', 'File not found');

        $file_contents = file_get_contents($file_path);
        $filename = basename($file_path);
        $boundary = wp_generate_password(24);

        $headers = [
            'content-type' => 'multipart/form-data; boundary=' . $boundary,
        ];

        $payload = '';
        // File
        $payload .= "--" . $boundary . "\r\n";
        $payload .= "Content-Disposition: form-data; name=\"file\"; filename=\"" . $filename . "\"\r\n";
        $payload .= "Content-Type: " . mime_content_type($file_path) . "\r\n\r\n";
        $payload .= $file_contents . "\r\n";

        // Settings
        $payload .= "--" . $boundary . "\r\n";
        $payload .= "Content-Disposition: form-data; name=\"settings\"\r\n\r\n";
        $payload .= json_encode($settings) . "\r\n";

        $payload .= "--" . $boundary . "--\r\n";

        return $this->request('POST', '/sites/optimize', [
            'headers' => $headers,
            'body' => $payload,
            'timeout' => 30,
        ]);
    }
}
