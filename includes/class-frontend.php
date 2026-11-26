<?php

/**
 * Frontend functionality
 */
class Amaspace_Customizer_Frontend
{

    private $ama_api;

    /**
     * Flag to track if shortcode is used on current page
     *
     * @var bool
     */
    private static $shortcode_used = false;

    /**
     * The constructor
     */
    public function __construct()
    {
        require_once 'class-ama-api.php';
        $this->ama_api = new AmaspaceApi();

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
        // Используем woocommerce_after_single_product - стандартный хук, который вызывается в любом шаблоне
        add_action('woocommerce_after_single_product', array($this, 'show_amaspace_iframe_block'), 20);

        // Add assets - проверяем контент и подключаем скрипты
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_filter('do_shortcode_tag', array($this, 'check_shortcode_in_content'), 10, 2);
    }

    /**
     * Enqueue frontend scripts and styles
     */
    public function enqueue_scripts()
    {
        if (!$this->should_load_template_assets() && !self::$shortcode_used) {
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
        if ($show !== '1') {
            return;
        }
        $ama_product_id = $this->ama_api->amaspace_get_ama_product_id($post->ID, $ama_key);
        if ($ama_product_id) {
            $template = AMASPACE_CUSTOMIZER_PATH . 'templates/template-ama-iframe.php';
            if (file_exists($template)) {
                $iframe_url  = "https://app.amaspace.co/iframe/" . $ama_key . "?productID=" . $ama_product_id . "&selectedProductID=" . $ama_product_id;
                // The script that tells the configurator where this store is and adds the build to the cart.
                $js_file = AMASPACE_CUSTOMIZER_URL . 'assets/js/template_script.js';
                $params_ama = [
                    'productId' => $post->ID,
                    'currency'  => get_woocommerce_currency(),
                    'siteUrl'   => get_site_url(),
                    'ajaxUrl'   => admin_url('admin-ajax.php'),
                ];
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
        self::$shortcode_used = true;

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

        if ($post && strpos($post->post_content, '[amaspace_customizer_iframe') !== false) {
            return true;
        }

        if ($post && isset($post->post_excerpt) && strpos($post->post_excerpt, '[amaspace_customizer_iframe') !== false) {
            return true;
        }

        $widget_text = get_option('widget_text');
        if (is_array($widget_text)) {
            foreach ($widget_text as $widget) {
                if (isset($widget['text'])) {
                    if (
                        has_shortcode($widget['text'], 'amaspace_customizer_iframe') ||
                        strpos($widget['text'], '[amaspace_customizer_iframe') !== false
                    ) {
                        return true;
                    }
                }
            }
        }

        if (is_home() || is_archive() || is_front_page()) {
            $posts = get_posts(array(
                'numberposts' => 10,
                'post_status' => 'publish'
            ));
            foreach ($posts as $p) {
                if (
                    has_shortcode($p->post_content, 'amaspace_customizer_iframe') ||
                    strpos($p->post_content, '[amaspace_customizer_iframe') !== false
                ) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Check if shortcode is being processed and set flag
     *
     * @param string $output Shortcode output
     * @param string $tag Shortcode tag
     * @return string
     */
    public function check_shortcode_in_content($output, $tag)
    {
        if ($tag === 'amaspace_customizer_iframe') {
            self::$shortcode_used = true;
            if (!wp_style_is('amaspace-customizer', 'enqueued')) {
                wp_enqueue_style(
                    'amaspace-customizer',
                    AMASPACE_CUSTOMIZER_URL . 'assets/css/frontend.css',
                    array(),
                    $this->get_version()
                );
                wp_enqueue_script(
                    'amaspace-customizer',
                    AMASPACE_CUSTOMIZER_URL . 'assets/js/frontend.js',
                    array('jquery'),
                    $this->get_version(),
                    true
                );
                wp_localize_script(
                    'amaspace-customizer',
                    'amaspaceCustomizer',
                    array(
                        'ajaxUrl' => admin_url('admin-ajax.php'),
                        'nonce' => wp_create_nonce('ama-customizer-nonce')
                    )
                );
            }
        }
        return $output;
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
