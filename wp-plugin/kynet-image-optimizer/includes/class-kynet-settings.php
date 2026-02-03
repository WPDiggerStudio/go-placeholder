<?php

class KyNet_Settings {
    public function __construct() {
        add_action('admin_menu', [$this, 'add_menu']);
        add_action('admin_init', [$this, 'register_settings']);
    }

    public function add_menu() {
        add_options_page('KyNet Optimizer', 'KyNet Optimizer', 'manage_options', 'kynet-optimizer', [$this, 'render_page']);
    }

    public function register_settings() {
        register_setting('kynet_options', 'kynet_options');
    }

    public function render_page() {
        $options = get_option('kynet_options');
        ?>
        <div class="wrap">
            <h1>KyNet Image Optimizer</h1>
            <form method="post" action="options.php">
                <?php settings_fields('kynet_options'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row">API Public Key</th>
                        <td><input type="text" name="kynet_options[public_key]" value="<?php echo esc_attr($options['public_key'] ?? ''); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th scope="row">API Secret</th>
                        <td><input type="password" name="kynet_options[secret]" value="<?php echo esc_attr($options['secret'] ?? ''); ?>" class="regular-text"></td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
            <p>Enter your credentials above. To get credentials, visit <a href="<?php echo KYNET_API_URL; ?>/.." target="_blank">CompressorForge</a>.</p>
        </div>
        <?php
    }
}
