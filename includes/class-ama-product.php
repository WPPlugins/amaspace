<?php
if (! defined('ABSPATH')) exit;
/**
 * AmaspaceProduct Class
 * 
 * Handles WooCommerce product creation and updates for the AMA Customizer plugin
 */
class AmaspaceProduct
{
    private $ama_api;

    public function __construct()
    {
        require_once 'class-ama-api.php';
        $this->ama_api = new AmaspaceApi();

        $this->init_hooks();
    }

    /**
     * Initialize AmaspaceProduct hooks
     */
    private function init_hooks()
    {
        // After WooCommerce defines $wpdb->wc_category_lookup on init (priority 10).
        add_action('init', array($this, 'amaspace_create_category'), 20);
        add_action('pre_get_posts', array($this, 'amaspace_exclude_hidden_category_products_from_query'));
        add_action('woocommerce_new_order', array($this, 'handle_new_order'), 10, 1);
    }

    /**
     * Creates Amaspace product category if it doesn't exist
     */
    public function amaspace_create_category()
    {
        $category_name = 'Amaspace product category';
        $category_slug = 'amaspace_product_category';

        if (!term_exists($category_slug, 'product_cat')) {
            wp_insert_term(
                $category_name,
                'product_cat',
                array(
                    'slug' => $category_slug,
                )
            );
        }
    }

    /**
     * Exclude Amaspace category products from main shop queries
     */
    public function amaspace_exclude_hidden_category_products_from_query($query)
    {
        if (is_admin() || !$query->is_main_query()) {
            return;
        }

        if (is_shop() || is_product_category() || is_product_tag() || is_product_taxonomy()) {
            $tax_query = (array) $query->get('tax_query');

            $tax_query[] = array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => array('amaspace_product_category'),
                'operator' => 'NOT IN',
            );

            $query->set('tax_query', $tax_query);
        }
    }

    /**
     * Get Amaspace category ID
     */
    private function amaspace_get_category_id()
    {
        $category = get_term_by('slug', 'amaspace_product_category', 'product_cat');
        return $category ? $category->term_id : 0;
    }

    public function amaspace_get_product_by_slug($slug)
    {
        $args = array(
            'name'        => $slug,
            'post_type'   => 'product',
            'post_status' => 'publish',
            'numberposts' => 1
        );

        $products = get_posts($args);

        if (!empty($products)) {
            return [
                'product_id' => $products[0]->ID,
                'wp_config'   => get_post_meta($products[0]->ID, '_ama_precompose_config', true),
            ];
        }

        return null;
    }

    /**
     * Creates a new WooCommerce product
     *
     * @param array $data Product data
     * @return int Product ID
     */
    public function amaspace_create_product($data)
    {
        $token = get_option('amaspace_key_customizer');
        $current_time = date('Y-m-d H:i:s');
        $precompose_data = [
            'title' => $data['name'],
            'description' => $data['description'],
            'price' => $data['price'],
            'image_base64' => !empty($data['image']) ? $data['image'] : null,
            'product_id' => "" . $data['ama_product_id'],
            'token' => $token,
            'configurator_data' => !empty($data['wp_config']) ? $data['wp_config'] : "",
            'configurator_description' => !empty($data['wp_config_description']) ? $data['wp_config_description'] : "",
        ];
        $precompose = $this->ama_api->amaspace_create_precompose($precompose_data);
        $precompose_id = null;
        $image_url = null;
        $configurator_parent_product_id = null;
        $md5 = md5($data['name'] . $data['ama_product_id'] . $current_time);

        if (!$precompose) {
            return false;
        }
        if (!empty($precompose['product_id'])) {
            return $precompose['product_id'];
        } elseif (!empty($precompose['precompose_product_id'])) {
            $precompose_id = $precompose['precompose_product_id'];
            $configurator_parent_product_id = $precompose['configurator_parent_product_id'] ?? null;
        } else {
            return false;
        }

        if (!empty($configurator_parent_product_id)) {
            $variation_data = array(
                'attributes' => $data['attributes'] ?? [],
                'regular_price' => $data['price'],
            );
            $product_id = $this->amaspace_create_product_variation($configurator_parent_product_id, $variation_data);
            $this->ama_api->amaspace_create_integration_product($product_id, $precompose_id, $token);

            return $product_id;
        }
        // Create the product
        $product = new WC_Product_Simple();

        // Set basic product data
        $product->set_name($data['name']);
        $product->set_slug($md5);
        $product->set_description($data['description']);
        $product->set_regular_price($data['price']);

        $product->set_category_ids(array($this->amaspace_get_category_id()));

        // Save the product to get an ID
        $product_id = $product->save();

        // Handle image if provided
        if (!empty($data['image'])) {
            $image_data = $data['image'];
            if (strpos($image_data, 'data:image') !== false) {
                $image_data = explode(',', $image_data)[1];
            }

            $decoded_image = base64_decode($image_data);

            if ($decoded_image !== false) {
                $upload = wp_upload_bits('product-' . $product_id . '.jpg', null, $decoded_image);

                if (!$upload['error']) {
                    $attachment_id = wp_insert_attachment(
                        array(
                            'post_title' => sanitize_text_field($data['name']),
                            'post_content' => '',
                            'post_excerpt' => '',
                            'post_mime_type' => 'image/jpeg',
                            'post_status' => 'inherit'
                        ),
                        $upload['file'],
                        $product_id
                    );

                    if ($attachment_id && !is_wp_error($attachment_id)) {
                        require_once(ABSPATH . 'wp-admin/includes/image.php');
                        $attach_data = wp_generate_attachment_metadata($attachment_id, $upload['file']);
                        wp_update_attachment_metadata($attachment_id, $attach_data);

                        $product->set_image_id($attachment_id);
                        $product->save();

                        update_post_meta($product_id, '_thumbnail_id', $attachment_id);
                    } else {
                        error_log('Failed to create attachment for product ' . $product_id);
                    }
                } else {
                    error_log('wp_upload_bits error: ' . $upload['error']);
                }
            } else {
                error_log('Failed to decode base64 image for product ' . $product_id);
            }
        }

        // Add parent product ID if provided
        if (!empty($data['wp_product_parrent_id'])) {
            update_post_meta($product_id, '_ama_wp_product_parrent_id', $data['wp_product_parrent_id']);
        }

        // Save wp_config
        if (!empty($data['wp_config'])) {
            update_post_meta($product_id, '_ama_precompose_config', $data['wp_config']);
        }

        // Create precompose and save its ID

        if ($precompose_id) {
            update_post_meta($product_id, '_ama_precompose_id', $precompose_id);
        }

        $this->ama_api->amaspace_create_integration_product($product_id, $precompose_id, $token);

        do_action('amaspace_product_created', $product_id);

        return $product_id;
    }

    /**
     * Updates an existing WooCommerce product
     *
     * @param array $data Product data
     * @return int Product ID
     */
    public function amaspace_update_product($data)
    {
        if (empty($data['product_id'])) {
            return false;
        }

        $product = wc_get_product($data['product_id']);
        if (!$product) {
            return false;
        }

        // Update basic product data
        if (!empty($data['name'])) {
            $product->set_name($data['name']);
        }
        if (!empty($data['description'])) {
            $product->set_description($data['description']);
        }
        if (!empty($data['price'])) {
            $product->set_regular_price($data['price']);
        }

        // Handle new image if provided
        if (!empty($data['image'])) {
            $image_data = $data['image'];
            if (strpos($image_data, 'data:image') !== false) {
                $image_data = explode(',', $image_data)[1];
            }

            $decoded_image = base64_decode($image_data);

            if ($decoded_image !== false) {
                $upload = wp_upload_bits('product-' . $data['product_id'] . '.jpg', null, $decoded_image);

                if (!$upload['error']) {
                    $attachment_id = wp_insert_attachment(
                        array(
                            'post_title' => $data['name'],
                            'post_mime_type' => 'image/jpeg',
                            'post_status' => 'inherit'
                        ),
                        $upload['file'],
                        $data['product_id']
                    );

                    if ($attachment_id && !is_wp_error($attachment_id)) {
                        require_once(ABSPATH . 'wp-admin/includes/image.php');
                        wp_update_attachment_metadata(
                            $attachment_id,
                            wp_generate_attachment_metadata($attachment_id, $upload['file'])
                        );
                        $product->set_image_id($attachment_id);
                    }
                }
            }
        }

        // Update parent product ID if provided
        if (!empty($data['wp_product_parrent_id'])) {
            update_post_meta($data['product_id'], '_ama_wp_product_parrent_id', $data['wp_product_parrent_id']);
        }

        // Update wp_config
        if (!empty($data['wp_config'])) {
            update_post_meta($data['product_id'], '_ama_precompose_config', $data['wp_config']);
        }

        // Save all changes
        $product->save();

        // Create new precompose and save its ID
        $token = get_option('amaspace_key_customizer');
        $precompose_data = [
            'title' => $data['name'],
            'description' => $data['description'],
            'price' => $data['price'],
            'image_base64' => !empty($data['image']) ? $data['image'] : null,
            'product_id' => "" . $data['ama_product_id'],
            'token' => $token,
            'configurator_data' => !empty($data['wp_config']) ? $data['wp_config'] : "",
            'configurator_description' => !empty($data['wp_config_description']) ? $data['wp_config_description'] : "",
        ];
        $precompose_id = $this->ama_api->amaspace_create_precompose($precompose_data);
        if ($precompose_id) {
            update_post_meta($data['product_id'], '_ama_precompose_id', $precompose_id);
        }

        return $data['product_id'];
    }

    public function amaspace_create_product_variation($product_id, $variation_data)
    {
        // Get the Variable product object (parent)
        $product = wc_get_product($product_id);

        $variation_post = array(
            'post_title'  => $product->get_name(),
            'post_name'   => 'product-' . $product_id . '-variation',
            'post_status' => 'publish',
            'post_parent' => $product_id,
            'post_type'   => 'product_variation',
            'guid'        => $product->get_permalink()
        );

        // Creating the product variation
        $variation_id = wp_insert_post($variation_post);

        // Get an instance of the WC_Product_Variation object
        $variation = new WC_Product_Variation($variation_id);

        // Iterating through the variations attributes
        foreach ($variation_data['attributes'] as $attribute => $term_name) {
            $taxonomy = 'amaspace_attr_' . $attribute; // The attribute taxonomy

            // If taxonomy doesn't exists we create it (Thanks to Carl F. Corneil)
            if (! taxonomy_exists($taxonomy)) {
                register_taxonomy(
                    $taxonomy,
                    'product_variation',
                    array(
                        'hierarchical' => false,
                        'label' => ucfirst($attribute),
                        'query_var' => true,
                        'rewrite' => array('slug' => sanitize_title($attribute)), // The base slug
                    ),
                );
            }

            // Check if the Term name exist and if not we create it.
            if (! term_exists($term_name, $taxonomy))
                wp_insert_term($term_name, $taxonomy); // Create the term

            $term_slug = get_term_by('name', $term_name, $taxonomy)->slug; // Get the term slug

            // Get the post Terms names from the parent variable product.
            $post_term_names =  wp_get_post_terms($product_id, $taxonomy, array('fields' => 'names'));

            // Check if the post term exist and if not we set it in the parent variable product.
            if (! in_array($term_name, $post_term_names))
                wp_set_post_terms($product_id, $term_name, $taxonomy, true);

            // Set/save the attribute data in the product variation
            update_post_meta($variation_id, 'attribute_' . $taxonomy, $term_slug);
        }

        $variation->set_price($variation_data['regular_price']);
        $variation->set_regular_price($variation_data['regular_price']);

        $variation->set_manage_stock(false);

        $variation->save();

        return $variation_id;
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
        $order_item = array();

        // Loop through order items
        foreach ($order->get_items() as $item) {
            $product_id = $item->get_product_id();

            // Check if product has precompose config
            $precompose_config = get_post_meta($product_id, '_ama_precompose_config', true);
            $precompose_id = get_post_meta($product_id, '_ama_precompose_id', true);

            if (!empty($precompose_config) && !empty($precompose_id)) {
                $products_with_precompose[] = $product_id;

                $order_item = array(
                    'precompose_id' => $precompose_id,
                    'quantity' => $item->get_quantity(),
                    'price' => $item->get_total()
                );
            }
        }

        if (!empty($order_item)) {

            // Prepare order data for API
            $order_data = array(
                'order_id' => $order_id,
                'token' => get_option('amaspace_key_customizer'),
                'email' => $order->get_billing_email(),
                'first_name' => $order->get_billing_first_name(),
                'last_name' => $order->get_billing_last_name(),
                'total_amount' => $order->get_total(),
                'precompose_id' => $order_item['precompose_id'],
                'quantity' => $order_item['quantity'],
                'price' => $order_item['price']
            );

            $this->ama_api->amaspace_add_order($order_data);
        }
    }
}

// === Чекбокс в Advanced WooCommerce ===
add_action('woocommerce_product_options_advanced', function () {
    global $post;
    $value = get_post_meta($post->ID, '_amaspace_customizer_show_iframe', true);
    echo '<p class="form-field amaspace_customizer_show_iframe_field">';
    woocommerce_wp_checkbox([
        'id' => 'amaspace_customizer_show_iframe',
        'label' => 'Show customizer',
        'value' => $value,
    ]);
    echo '</p>';
});

add_action('woocommerce_process_product_meta', function ($post_id) {
    $checkbox = isset($_POST['amaspace_customizer_show_iframe']) ? '1' : '0';
    update_post_meta($post_id, '_amaspace_customizer_show_iframe', $checkbox);
});
