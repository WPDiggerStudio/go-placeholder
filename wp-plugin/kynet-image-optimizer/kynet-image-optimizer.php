<?php
/**
 * Plugin Name: KyNet Image Optimizer
 * Description: Connects to CompressorForge Pro to optimize images.
 * Version: 1.0.0
 * Author: CompressorForge
 */

if (!defined('ABSPATH')) exit;

define('KYNET_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('KYNET_PLUGIN_URL', plugin_dir_url(__FILE__));
// Change this to actual URL in production or allow filter
define('KYNET_API_URL', 'http://localhost:8000/api');

require_once KYNET_PLUGIN_DIR . 'includes/class-kynet-api.php';
require_once KYNET_PLUGIN_DIR . 'includes/class-kynet-settings.php';
require_once KYNET_PLUGIN_DIR . 'includes/class-kynet-media.php';

// Init
add_action('plugins_loaded', function() {
    new KyNet_Settings();
    new KyNet_Media();
});
