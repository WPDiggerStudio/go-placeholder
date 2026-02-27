<?php

class KyNet_Bulk
{
    public function __construct()
    {
        add_action('admin_menu', [$this, 'add_menu']);
        add_action('wp_ajax_kynet_get_unoptimized', [$this, 'ajax_get_unoptimized']);
        add_action('wp_ajax_kynet_optimize_single', [$this, 'ajax_optimize_single']);
    }

    public function add_menu()
    {
        add_media_page('Bulk Optimization', 'KyNet Bulk', 'upload_files', 'kynet-bulk', [$this, 'render_page']);
    }

    public function render_page()
    {
        if (!current_user_can('upload_files')) {
            return;
        }
        $nonce = wp_create_nonce(KYNET_NONCE_ACTION);
        ?>
        <div class="wrap">
            <h1>KyNet Bulk Optimization</h1>
            <div id="kynet-bulk-app" data-nonce="<?php echo esc_attr($nonce); ?>">
                <p>Scan your library for unoptimized images.</p>
                <button id="kynet-scan-btn" class="button button-primary">Scan Library</button>
                <div id="kynet-progress" style="margin-top:20px;display:none;">
                    <div class="progress-bar" style="background:#ddd;height:20px;width:100%;border-radius:3px;overflow:hidden;">
                        <div id="kynet-bar-inner" style="background:#2271b1;height:100%;width:0%;transition:width 0.3s;"></div>
                    </div>
                    <p id="kynet-status-text" style="margin-top:5px;">Processing...</p>
                </div>
                <ul id="kynet-log" style="margin-top:20px;max-height:300px;overflow:auto;background:#fff;padding:10px;border:1px solid #ccc;"></ul>
            </div>
        </div>
        <script>
        (function() {
            const root = document.getElementById('kynet-bulk-app');
            const nonce = root.dataset.nonce;
            document.getElementById('kynet-scan-btn').addEventListener('click', function() {
                jQuery.post(ajaxurl, { action: 'kynet_get_unoptimized', nonce }, function(response) {
                    if (!response.success) { alert('Error scanning'); return; }
                    const ids = response.data;
                    if (ids.length === 0) { alert('No images found.'); return; }
                    if (confirm('Found ' + ids.length + ' images. Start optimization?')) processBatch(ids);
                });
            });

            function processBatch(ids) {
                let current = 0;
                const total = ids.length;
                document.getElementById('kynet-progress').style.display = 'block';

                function next() {
                    if (current >= total) {
                        document.getElementById('kynet-status-text').innerText = 'Done!';
                        return;
                    }

                    const id = ids[current];
                    document.getElementById('kynet-status-text').innerText = 'Processing ' + (current + 1) + '/' + total;
                    document.getElementById('kynet-bar-inner').style.width = (((current + 1) / total) * 100) + '%';

                    jQuery.post(ajaxurl, { action: 'kynet_optimize_single', id, nonce }, function(res) {
                        const li = document.createElement('li');
                        li.innerText = 'ID ' + id + ': ' + (res.success ? 'Queued' : 'Failed');
                        document.getElementById('kynet-log').prepend(li);
                        current++;
                        next();
                    });
                }

                next();
            }
        })();
        </script>
        <?php
    }

    public function ajax_get_unoptimized()
    {
        if (!current_user_can('upload_files')) {
            wp_send_json_error('Unauthorized', 403);
        }
        check_ajax_referer(KYNET_NONCE_ACTION, 'nonce');

        $query = new WP_Query([
            'post_type' => 'attachment',
            'post_status' => 'inherit',
            'post_mime_type' => 'image',
            'posts_per_page' => -1,
            'meta_query' => [[
                'key' => '_kynet_status',
                'compare' => 'NOT EXISTS',
            ]],
            'fields' => 'ids',
        ]);

        wp_send_json_success($query->posts);
    }

    public function ajax_optimize_single()
    {
        if (!current_user_can('upload_files')) {
            wp_send_json_error('Unauthorized', 403);
        }
        check_ajax_referer(KYNET_NONCE_ACTION, 'nonce');

        $id = isset($_POST['id']) ? absint($_POST['id']) : 0;
        $media = new KyNet_Media();
        $media->optimize_attachment(wp_get_attachment_metadata($id), $id);

        wp_send_json_success();
    }
}
