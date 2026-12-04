<?php
/**
 * Plugin Name:       Simple Shot
 * Plugin URI:        https://github.com/prybytkow/simpleshot-woocommerce
 * Description:       Accept product photos from the Simple Shot desktop app and attach them to WooCommerce products.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Aliaksei Prybytkou
 * Author URI:        https://prybytkow.ru/
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 * Text Domain:       simpleshot
 * Domain Path:       /languages
 * Requires Plugins:  woocommerce
 *
 * @author  Aliaksei Prybytkou <prybytkow@gmail.com>
 * @package Simpleshot
 */

if (!defined('ABSPATH')) {
	exit;
}

define('SIMPLESHOT_VERSION', '1.0.0');
define('SIMPLESHOT_FILE', __FILE__);
define('SIMPLESHOT_PATH', plugin_dir_path(__FILE__));
define('SIMPLESHOT_URL', plugin_dir_url(__FILE__));

require_once SIMPLESHOT_PATH . 'includes/class-simpleshot-plugin.php';
require_once SIMPLESHOT_PATH . 'includes/class-simpleshot-admin.php';
require_once SIMPLESHOT_PATH . 'includes/class-simpleshot-api.php';

/**
 * Bootstrap.
 *
 * @return Simpleshot_Plugin
 */
function simpleshot(): Simpleshot_Plugin {
	return Simpleshot_Plugin::instance();
}

simpleshot();

register_activation_hook(__FILE__, array('Simpleshot_Plugin', 'activate'));
register_deactivation_hook(__FILE__, array('Simpleshot_Plugin', 'deactivate'));
