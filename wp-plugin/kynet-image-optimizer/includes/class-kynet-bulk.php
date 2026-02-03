<?php

class KyNet_Bulk {
    public function __construct() {
        add_action('admin_menu', [$this, 'add_menu']);
        add_action('wp_ajax_kynet_get_unoptimized', [$this, 'ajax_get_unoptimized']);
        add_action('wp_ajax_kynet_optimize_single', [$this, 'ajax_optimize_single']);
    }

    public function add_menu() {
        add_media_page('Bulk Optimization', 'KyNet Bulk', 'manage_options', 'kynet-bulk', [$this, 'render_page']);
    }

    public function render_page() {
        ?>
        <div class="wrap">
            <h1>KyNet Bulk Optimization</h1>
            <div id="kynet-bulk-app">
                <p>Scan your library for unoptimized images.</p>
                <button id="kynet-scan-btn" class="button button-primary">Scan Library</button>
                <div id="kynet-progress" style="margin-top: 20px; display:none;">
                    <div class="progress-bar" style="background:#ddd; height:20px; width:100%; border-radius:3px; overflow:hidden;">
                        <div id="kynet-bar-inner" style="background:#2271b1; height:100%; width:0%; transition: width 0.3s;"></div>
                    </div>
                    <p id="kynet-status-text" style="margin-top:5px;">Processing...</p>
                </div>
                <ul id="kynet-log" style="margin-top:20px; max-height:300px; overflow:auto; background:#fff; padding:10px; border:1px solid #ccc;"></ul>
            </div>
        </div>
        <script>
            document.getElementById('kynet-scan-btn').addEventListener('click', function() {
                jQuery.post(ajaxurl, { action: 'kynet_get_unoptimized' }, function(response) {
                    if (!response.success) { alert('Error scanning'); return; }
                    var ids = response.data;
                    if(ids.length === 0) { alert('No images found.'); return; }
                    if(confirm('Found ' + ids.length + ' images. Start optimization?')) {
                        processBatch(ids);
                    }
                });
            });

            function processBatch(ids) {
                var total = ids.length;
                var current = 0;
                document.getElementById('kynet-progress').style.display = 'block';

                function next() {
                    if (current >= total) {
                        document.getElementById('kynet-status-text').innerText = 'Done!';
                        return;
                    }
                    var id = ids[current];
                    document.getElementById('kynet-status-text').innerText = 'Processing ' + (current + 1) + '/' + total;
                    var pct = ((current + 1) / total) * 100;
                    document.getElementById('kynet-bar-inner').style.width = pct + '%';

                    jQuery.post(ajaxurl, { action: 'kynet_optimize_single', id: id }, function(res) {
                        var li = document.createElement('li');
                        li.innerText = 'ID ' + id + ': ' + (res.success ? 'Queued' : 'Failed');
                        document.getElementById('kynet-log').prepend(li);
                        current++;
                        next();
                    });
                }
                next();
            }
        </script>
        <?php
    }

    public function ajax_get_unoptimized() {
        $args = [
            'post_type' => 'attachment',
            'post_status' => 'inherit',
            'post_mime_type' => 'image',
            'posts_per_page' => -1,
            'meta_query' => [
                [
                    'key' => '_kynet_status',
                    'compare' => 'NOT EXISTS'
                ]
            ],
            'fields' => 'ids'
        ];
        $query = new WP_Query($args);
        wp_send_json_success($query->posts);
    }

    public function ajax_optimize_single() {
        $id = intval($_POST['id']);
        $media = new KyNet_Media();
        $metadata = wp_get_attachment_metadata($id);

        // Manual optimization trigger
        // optimize_attachment returns metadata, usually handles logic inside
        $media->optimize_attachment($metadata, $id);

        wp_send_json_success();
    }
}
