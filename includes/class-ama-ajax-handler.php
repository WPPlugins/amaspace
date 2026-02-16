<?php

/**
 * AMA Ajax Handler Class
 * 
 * Handles AJAX requests and WooCommerce hooks for the AMA Customizer plugin
 */
class Amaspace_Ajax_Handler
{
    private $product_handler;

    public function __construct()
    {
        require_once 'class-ama-product.php';
        $this->product_handler = new AmaspaceProduct();

        // Initialize WooCommerce order hook
        add_action('woocommerce_new_order', array($this, 'handle_new_order'), 10, 1);

        // Register REST API endpoints
        add_action('rest_api_init', array($this, 'register_rest_routes'));
    }

    /**
     * Register REST API routes
     */
    public function register_rest_routes()
    {
        register_rest_route('ama/v1', '/create_product', array(
            'methods' => 'POST',
            'callback' => array($this, 'rest_create_product'),
            'permission_callback' => false,
        ));
        register_rest_route('ama/v1', '/update_product', array(
            'methods' => 'POST',
            'callback' => array($this, 'rest_update_product'),
            'permission_callback' => false,
        ));
        register_rest_route('ama/v1', '/get_product', array(
            'methods' => 'POST',
            'callback' => array($this, 'rest_get_product'),
            'permission_callback' => false,
        ));
    }

    /**
     * Handle new WooCommerce order
     * 
     * @param int $order_id The order ID
     */
    public function handle_new_order($order_id)
    {
        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }

        $products_with_precompose = array();

        // Loop through order items
        foreach ($order->get_items() as $item) {
            $product_id = $item->get_product_id();

            // Check if product has precompose config
            $precompose_config = get_post_meta($product_id, '_ama_precompose_config', true);

            if (!empty($precompose_config)) {
                $products_with_precompose[] = $product_id;
            }
        }

        // If we found products with precompose config, save them to order meta
        if (!empty($products_with_precompose)) {
            update_post_meta($order_id, '_ama_products_with_precompose', $products_with_precompose);
        }
    }

    /**
     * REST API: Create product
     */
    public function rest_create_product($request)
    {
        $data = $this->sanitize_product_data($request->get_params());
        $product_id = $this->product_handler->amaspace_create_product($data);
        if ($product_id) {
            return new WP_REST_Response([
                'success' => true,
                'product_id' => $product_id,
                'message' => 'Product created successfully'
            ], 200);
        } else {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Failed to create product'
            ], 400);
        }
    }

    public function rest_get_product($request)
    {
        $slug = isset($request['slug']) ? sanitize_text_field($request['slug']) : '';
        if (empty($slug)) {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Slug is required'
            ], 400);
        }
        $product_data = $this->product_handler->amaspace_get_product_by_slug($slug);
        if ($product_data) {
            return new WP_REST_Response([
                'success' => true,
                'product' => $product_data,
            ], 200);
        } else {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Product not found'
            ], 404);
        }
    }

    /**
     * REST API: Update product
     */
    public function rest_update_product($request)
    {
        $data = $this->sanitize_product_data($request->get_params());
        if (empty($data['product_id'])) {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Product ID is required'
            ], 400);
        }
        $product_id = $this->product_handler->amaspace_update_product($data);
        if ($product_id) {
            return new WP_REST_Response([
                'success' => true,
                'product_id' => $product_id,
                'message' => 'Product updated successfully'
            ], 200);
        } else {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Failed to update product'
            ], 400);
        }
    }

    /**
     * Sanitize product data from POST request
     * 
     * @param array $post_data Raw POST data
     * @return array Sanitized data
     */
    private function sanitize_product_data($post_data)
    {
        return array(
            'product_id' => isset($post_data['product_id']) ? $post_data['product_id'] : null,
            'name' => isset($post_data['name']) ? sanitize_text_field($post_data['name']) : '',
            'description' => isset($post_data['description']) ? wp_kses_post($post_data['description']) : '',
            'price' => isset($post_data['price']) ? floatval($post_data['price']) : 0,
            'image' => isset($post_data['image']) ? sanitize_text_field($post_data['image']) : '',
            'wp_product_parrent_id' => isset($post_data['wp_product_parrent_id']) ? intval($post_data['wp_product_parrent_id']) : null,
            'wp_config' => isset($post_data['wp_config']) ? wp_kses_post($post_data['wp_config']) : '',
            'wp_config_description' => isset($post_data['wp_config_description']) ? wp_kses_post($post_data['wp_config_description']) : '',
            'ama_product_id' => isset($post_data['ama_product_id']) ? intval($post_data['ama_product_id']) : null,
        );
    }
}
