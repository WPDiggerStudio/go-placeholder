<?php

class KyNet_Media {
    public function __construct() {
        add_filter('wp_generate_attachment_metadata', [$this, 'optimize_attachment'], 10, 2);
    }

    public function optimize_attachment($metadata, $attachment_id) {
        $options = get_option('kynet_options');
        if (empty($options['public_key'])) return $metadata;

        $file = get_attached_file($attachment_id);
        if (!$file) return $metadata;

        $api = new KyNet_API();
        $result = $api->optimize($file, ['quality' => 80]);

        if (is_wp_error($result)) {
            update_post_meta($attachment_id, '_kynet_error', $result->get_error_message());
            return $metadata;
        }

        if (isset($result['id'])) {
            update_post_meta($attachment_id, '_kynet_status', 'queued');
            update_post_meta($attachment_id, '_kynet_asset_id', $result['id']);

            if (!wp_next_scheduled('kynet_check_status', [$attachment_id])) {
                wp_schedule_single_event(time() + 5, 'kynet_check_status', [$attachment_id]);
            }
        }

        return $metadata;
    }
}

add_action('kynet_check_status', 'kynet_check_status_handler');

function kynet_check_status_handler($attachment_id) {
    $asset_id = get_post_meta($attachment_id, '_kynet_asset_id', true);
    if (!$asset_id) return;

    $api = new KyNet_API();
    $result = $api->request('GET', '/sites/assets/' . $asset_id);

    if (isset($result['status']) && $result['status'] === 'done') {
        $url = $result['url'];
        // Need to load WP includes for download_url if not available in cron context?
        // Cron context usually has it.
        if ( ! function_exists( 'download_url' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }

        $temp_file = download_url($url);

        if (!is_wp_error($temp_file)) {
             $file = get_attached_file($attachment_id);
             $backup = $file . '.original';
             if (!file_exists($backup)) copy($file, $backup);

             copy($temp_file, $file);
             unlink($temp_file);

             update_post_meta($attachment_id, '_kynet_status', 'done');
             update_post_meta($attachment_id, '_kynet_savings', $result['savings_percent']);
        }
    } elseif (isset($result['status']) && ($result['status'] === 'queued' || $result['status'] === 'processing')) {
        // Retry check later
        wp_schedule_single_event(time() + 10, 'kynet_check_status', [$attachment_id]);
    } else {
        update_post_meta($attachment_id, '_kynet_status', 'failed');
    }
}
