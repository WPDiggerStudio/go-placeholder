<?php
/**
 * Plugin Name: KyNet Image Optimizer
 * Description: Connects to CompressorForge Pro to optimize images.
 * Version: 1.1.0
 * Author: CompressorForge
 * Text Domain: kynet-image-optimizer
 */

if (!defined('ABSPATH')) {
    exit;
}

define('KYNET_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('KYNET_PLUGIN_URL', plugin_dir_url(__FILE__));
define('KYNET_API_URL', defined('KYNET_API_URL') ? KYNET_API_URL : (getenv('KYNET_API_URL') ?: 'http://localhost:8000/api'));

define('KYNET_NONCE_ACTION', 'kynet_media_action');

require_once KYNET_PLUGIN_DIR . 'includes/class-kynet-api.php';
require_once KYNET_PLUGIN_DIR . 'includes/class-kynet-settings.php';
require_once KYNET_PLUGIN_DIR . 'includes/class-kynet-media.php';
require_once KYNET_PLUGIN_DIR . 'includes/class-kynet-bulk.php';

add_action('plugins_loaded', function () {
    new KyNet_Settings();
    new KyNet_Media();
    new KyNet_Bulk();
});
