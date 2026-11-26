<?php

/**
 * Plugin Name: Amaspace 3D Product Configurator
 * Description: 3D product configurator with AR for WooCommerce. Shoppers build the product in 3D, see the price and add it to the cart.
 * Version: 1.0.9
 * Author: Amaspace Team
 * Author URI: https://amaspace.co
 * Text Domain: amaspace
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.2
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('AMASPACE_CUSTOMIZER_VERSION', '1.0.9');
define('AMASPACE_CUSTOMIZER_FILE', __FILE__);
define('AMASPACE_CUSTOMIZER_PATH', plugin_dir_path(__FILE__));
define('AMASPACE_CUSTOMIZER_URL', plugin_dir_url(__FILE__));

// Check if WooCommerce is active
function amaspace_customizer_check_woocommerce()
{
    if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
        add_action('admin_notices', 'amaspace_customizer_woocommerce_notice');
        return false;
    }
    return true;
}

// Admin notice for WooCommerce requirement
function amaspace_customizer_woocommerce_notice()
{
?>
    <div class="error">
        <p><?php echo 'Amaspace 3D Product Configurator requires WooCommerce to be installed and activated.'; ?></p>
    </div>
<?php
}

// Plugin activation hook
register_activation_hook(__FILE__, 'amaspace_customizer_activate');
function amaspace_customizer_activate()
{
    if (!amaspace_customizer_check_woocommerce()) {
        deactivate_plugins(plugin_basename(__FILE__));
        wp_die('Amaspace 3D Product Configurator requires WooCommerce to be installed and activated.');
    }
}

// Plugin deactivation hook
register_deactivation_hook(__FILE__, 'amaspace_customizer_deactivate');
function amaspace_customizer_deactivate()
{
    // Cleanup tasks on deactivation
}

// Initialize plugin
if (amaspace_customizer_check_woocommerce()) {
    // Include files
    require_once AMASPACE_CUSTOMIZER_PATH . 'includes/class-ama-customizer.php';

    // Start the plugin
    function amaspace_customizer_init()
    {
        global $amaspace_customizer;
        $amaspace_customizer = new Amaspace_Customizer();
    }
    add_action('plugins_loaded', 'amaspace_customizer_init');
}
