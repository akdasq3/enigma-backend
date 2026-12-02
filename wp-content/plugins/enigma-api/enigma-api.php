<?php
/*
Plugin Name: Enigma REST API
Description: Custom REST APIs for Enigma Website
Version: 1.0.0
Author: Q3 Tech
*/

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Plugin Constants
 */
define('ENIGMA_API_VERSION', '1.0.0');
define('ENIGMA_API_PATH', plugin_dir_path(__FILE__));
define('ENIGMA_API_URL', plugin_dir_url(__FILE__));

/**
 * Include Classes
 */
require_once ENIGMA_API_PATH . 'includes/class-api-security.php';
require_once ENIGMA_API_PATH . 'includes/class-menu-controller.php';
require_once ENIGMA_API_PATH . 'includes/class-page-controller.php';
require_once ENIGMA_API_PATH . 'includes/class-work-controller.php';
require_once ENIGMA_API_PATH . 'includes/class-jobs-controller.php';
require_once ENIGMA_API_PATH . 'includes/class-api-routes.php';
require_once ENIGMA_API_PATH . 'includes/helpers/class-helpers.php';

/**
 * Plugin Activation
 */
register_activation_hook(__FILE__, 'enigma_api_activate');

function enigma_api_activate()
{
    if (!get_option('enigma_api_key')) {

        update_option(
            'enigma_api_key',
            bin2hex(random_bytes(32))
        );
    }
}

/**
 * Initialize Plugin
 */
new Enigma_API_Routes();