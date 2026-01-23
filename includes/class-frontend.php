<?php

/**
 * Frontend functionality
 */
class Amaspace_Customizer_Frontend
{
    /**
     * The constructor
     */
    public function __construct()
    {
        $this->init_hooks();
        add_shortcode('amaspace_customizer_iframe', array($this, 'amaspace_customizer_iframe_shortcode'));
    }

    /**
     * Initialize hooks
     */
    private function init_hooks()
    {
        // Add WooCommerce specific hooks
        add_filter('woocommerce_product_get_price', array($this, 'custom_price_display'), 10, 2);
        add_action('woocommerce_before_single_product', array($this, 'custom_product_modifications'));
        add_action('woocommerce_after_single_product_summary', array($this, 'show_amaspace_iframe_block'), 20);

        // Add assets
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
    }

    /**
     * Enqueue frontend scripts and styles
     */
    public function enqueue_scripts()
    {
        if (!$this->should_load_template_assets()) {
            return;
        }

        // CSS
        wp_enqueue_style(
            'amaspace-customizer',
            AMASPACE_CUSTOMIZER_URL . 'assets/css/frontend.css',
            array(),
            $this->get_version()
        );

        // JavaScript
        wp_enqueue_script(
            'amaspace-customizer',
            AMASPACE_CUSTOMIZER_URL . 'assets/js/frontend.js',
            array('jquery'),
            $this->get_version(),
            true
        );

        // Localize script
        wp_localize_script(
            'amaspace-customizer',
            'amaspaceCustomizer',
            array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('ama-customizer-nonce')
            )
        );
    }

    /**
     * Custom price display modification for WooCommerce products
     *
     * @param string $price
     * @param object $product
     * @return string
     */
    public function custom_price_display($price, $product)
    {
        // Example of price modification
        // return $price;
        return $price;
    }

    /**
     * Custom product modifications
     */
    public function custom_product_modifications()
    {
        // Add custom product modifications here
    }

    /**
     * Show AMA iframe block on product page
     */
    public function show_amaspace_iframe_block()
    {
        global $post;
        if (!$post || $post->post_type !== 'product') return;
        $ama_key = get_option('amaspace_key_customizer', null);
        if (!$ama_key) {
            return;
        }
        $show = get_post_meta($post->ID, '_amaspace_customizer_show_iframe', true);
        if ($show === '1') {
            $template = AMASPACE_CUSTOMIZER_PATH . 'templates/template-ama-iframe.php';
            if (file_exists($template)) {
                $iframe_url  = "https://app.amaspace.co/iframe/" . $ama_key . "?productID=default&selectedProductID=default";
                include $template;
            }
        }
    }

    /**
     * Shortcode to display AMA iframe by product ID
     * Usage: [amaspace_customizer_iframe product_id="123"]
     */
    public function amaspace_customizer_iframe_shortcode($atts)
    {
        $atts = shortcode_atts([
            'product_id' => get_the_ID(),
        ], $atts, 'amaspace_customizer_iframe');

        $product_id = intval($atts['product_id']);

        if (!$product_id && $_GET['product_id']) {
            $product_id = intval($_GET['product_id']);
        }
        if (!$product_id) return '';

        $ama_key = get_option('amaspace_key_customizer', null);

        if (!$ama_key) {
            return;
        }

        ob_start();
        $iframe_url  = "https://app.amaspace.co/iframe/" . $ama_key . "?productID=" . $product_id . "&selectedProductID=" . $product_id;
        $js_file = plugins_url('../assets/js/template_script.js', __FILE__);
        $params_ama = [
            'productId' => $product_id,
            'currency'  => get_woocommerce_currency(),
            'siteUrl'   => get_site_url(),
            'ajaxUrl'   => admin_url('admin-ajax.php'),
        ];
        include AMASPACE_CUSTOMIZER_PATH . 'templates/template-ama-iframe.php';
        return ob_get_clean();
    }

    /**
     * Check if template assets should be loaded on current page
     *
     * @return bool
     */
    private function should_load_template_assets()
    {
        global $post;

        $ama_key = get_option('amaspace_key_customizer', null);
        if (!$ama_key) {
            return false;
        }

        if ($post && $post->post_type === 'product') {
            $show = get_post_meta($post->ID, '_amaspace_customizer_show_iframe', true);
            if ($show === '1') {
                return true;
            }
        }

        if ($post && has_shortcode($post->post_content, 'amaspace_customizer_iframe')) {
            return true;
        }

        return false;
    }

    /**
     * Get plugin version
     *
     * @return string
     */
    private function get_version()
    {
        return AMASPACE_CUSTOMIZER_VERSION;
    }
}
