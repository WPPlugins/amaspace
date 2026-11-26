<?php

/**
 * Main plugin class
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

class Amaspace_Customizer
{
    /**
     * Plugin version
     *
     * @var string
     */
    public $version;

    /**
     * The constructor
     */
    public function __construct()
    {
        $this->version = AMASPACE_CUSTOMIZER_VERSION;
        $this->load_dependencies();
        $this->init_hooks();
    }

    /**
     * Load required dependencies
     */
    private function load_dependencies()
    {
        // Include admin class if in admin area
        if (is_admin()) {
            require_once AMASPACE_CUSTOMIZER_PATH . 'admin/class-admin.php';
        }

        // Include frontend class
        require_once AMASPACE_CUSTOMIZER_PATH . 'includes/class-frontend.php';

        // Include AJAX handler
        require_once AMASPACE_CUSTOMIZER_PATH . 'includes/class-ama-ajax-handler.php';

        // Include product and API classes
        require_once AMASPACE_CUSTOMIZER_PATH . 'includes/class-ama-product.php';
        require_once AMASPACE_CUSTOMIZER_PATH . 'includes/class-ama-api.php';
    }

    /**
     * Initialize hooks
     */
    private function init_hooks()
    {
        // Register activation and deactivation hooks
        register_activation_hook(AMASPACE_CUSTOMIZER_FILE, array($this, 'activate'));
        register_deactivation_hook(AMASPACE_CUSTOMIZER_FILE, array($this, 'deactivate'));

        // Add actions and filters
        add_action('init', array($this, 'init'));

        // Initialize admin if in admin area
        if (is_admin()) {
            $admin = new Amaspace_Customizer_Admin();
        }

        // Initialize frontend
        $frontend = new Amaspace_Customizer_Frontend();

        // Initialize AJAX handler
        $ajax_handler = new Amaspace_Ajax_Handler();
    }

    /**
     * Plugin initialization
     */
    public function init()
    {
        // Load text domain for translations
    }

    /**
     * Plugin activation
     */
    public function activate()
    {
        // Check if WooCommerce is active
        if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
            deactivate_plugins(plugin_basename(AMASPACE_CUSTOMIZER_FILE));
            wp_die('Amaspace 3D Product Configurator requires WooCommerce to be installed and activated.');
        }
    }

    /**
     * Plugin deactivation
     */
    public function deactivate()
    {
        // Add custom deactivation logic here
    }
}
