<?php

class KyNet_Settings
{
    public function __construct()
    {
        add_action('admin_menu', [$this, 'add_menu']);
        add_action('admin_init', [$this, 'register_settings']);
    }

    public function add_menu()
    {
        add_options_page('KyNet Optimizer', 'KyNet Optimizer', 'manage_options', 'kynet-optimizer', [$this, 'render_page']);
    }

    public function register_settings()
    {
        register_setting('kynet_options', 'kynet_options', [
            'sanitize_callback' => [$this, 'sanitize_options'],
        ]);
    }

    public function sanitize_options($options)
    {
        return [
            'public_key' => sanitize_text_field($options['public_key'] ?? ''),
            'secret' => sanitize_text_field($options['secret'] ?? ''),
        ];
    }

    public function render_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $options = get_option('kynet_options');
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('KyNet Image Optimizer', 'kynet-image-optimizer'); ?></h1>
            <form method="post" action="options.php">
                <?php settings_fields('kynet_options'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php esc_html_e('API Public Key', 'kynet-image-optimizer'); ?></th>
                        <td><input type="text" name="kynet_options[public_key]" value="<?php echo esc_attr($options['public_key'] ?? ''); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('API Secret', 'kynet-image-optimizer'); ?></th>
                        <td><input type="password" name="kynet_options[secret]" value="<?php echo esc_attr($options['secret'] ?? ''); ?>" class="regular-text"></td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}
