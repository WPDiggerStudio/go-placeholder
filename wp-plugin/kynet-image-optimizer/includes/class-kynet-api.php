<?php

class KyNet_API
{
    private $public_key;
    private $secret;

    public function __construct()
    {
        $options = get_option('kynet_options');
        $this->public_key = sanitize_text_field($options['public_key'] ?? '');
        $this->secret = sanitize_text_field($options['secret'] ?? '');
    }

    public function register($email, $url)
    {
        $response = wp_remote_post(KYNET_API_URL . '/sites/register', [
            'body' => [
                'email' => sanitize_email($email),
                'url' => esc_url_raw($url),
            ],
            'headers' => ['Accept' => 'application/json'],
            'timeout' => 20,
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        return json_decode(wp_remote_retrieve_body($response), true);
    }

    public function request($method, $endpoint, $args = [])
    {
        $timestamp = time();
        $path = 'api' . $endpoint;
        $payload = $timestamp . strtoupper($method) . $path;
        $signature = hash_hmac('sha256', $payload, $this->secret);

        $args['headers'] = array_merge($args['headers'] ?? [], [
            'X-Public-Key' => $this->public_key,
            'X-Timestamp' => $timestamp,
            'X-Signature' => $signature,
            'Accept' => 'application/json',
        ]);

        $args['method'] = strtoupper($method);
        $args['timeout'] = $args['timeout'] ?? 30;

        $response = wp_remote_request(KYNET_API_URL . $endpoint, $args);
        if (is_wp_error($response)) {
            return $response;
        }

        return json_decode(wp_remote_retrieve_body($response), true);
    }

    public function optimize($file_path, $settings = [])
    {
        if (!file_exists($file_path)) {
            return new WP_Error('file_missing', 'File not found');
        }

        $payload = [
            'file' => curl_file_create($file_path, mime_content_type($file_path), basename($file_path)),
            'settings' => wp_json_encode($settings),
        ];

        return $this->request('POST', '/sites/optimize', ['body' => $payload]);
    }
}
