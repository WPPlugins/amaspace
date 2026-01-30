<?php

/**
 * AmaspaceApi Class
 * 
 * Handles all API interactions for the AMA Customizer plugin
 */
class AmaspaceApi
{
    /**
     * Sends connection request to external API
     *
     * @param string $url The URL to connect to
     * @return array JSON decoded response
     */
    public function amaspace_connect($url)
    {
        $response = wp_remote_post($url, array(
            'body' => array(
                'url' => get_site_url()
            ),
            'headers' => array(
                'Content-Type' => 'application/json'
            )
        ));

        if (is_wp_error($response)) {
            return false;
        }

        return json_decode(wp_remote_retrieve_body($response), true);
    }

    /**
     * Checks if the connection key exists and is not empty
     *
     * @return boolean
     */
    public function amaspace_check_key()
    {
        $key = get_option('amaspace_key_customizer');
        return !empty($key);
    }

    /**
     * Creates a precompose request
     *
     * @param array $data Data to send to the API
     * @return int Response number
     */
    public function amaspace_create_precompose($data)
    {
        // URL will be set later
        $url = 'https://integration.amaspace.co/precompose/create-precompose';

        $response = wp_remote_post($url, array(
            'body' => json_encode($data),
            'headers' => array(
                'Content-Type' => 'application/json'
            )
        ));

        if (is_wp_error($response)) {
            return false;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        return $data;
    }

    /**
     * Checks precompose status
     *
     * @param array $data Data to send to the API
     * @return int Response number
     */
    public function amaspace_check_precompose($data)
    {
        // URL will be set later
        $url = 'https://integration.amaspace.co/precompose/create-precompose';

        $response = wp_remote_post($url, array(
            'body' => $data,
            'headers' => array(
                'Content-Type' => 'application/json'
            )
        ));

        if (is_wp_error($response)) {
            return false;
        }

        return intval(wp_remote_retrieve_body($response));
    }

    public function amaspace_create_integration_product($product_id, $precompose_id, $token)
    {
        // URL will be set later
        $url = 'https://integration.amaspace.co/precompose/create-integration';
        $data = array(
            'product_id' => $product_id,
            'precompose_id' => $precompose_id,
            'token' => $token
        );

        $response = wp_remote_post($url, array(
            'body' => json_encode($data),
            'headers' => array(
                'Content-Type' => 'application/json'
            )
        ));
    }

    public function amaspace_add_order($data)
    {
        $url = 'https://integration.amaspace.co/precompose/create-order';

        $response = wp_remote_post($url, array(
            'body' => json_encode($data),
            'headers' => array(
                'Content-Type' => 'application/json'
            )
        ));
    }

    public function amaspace_get_wp_product_id($product_id, $token)
    {
        $url = 'https://integration.amaspace.co/main-api/integration-product';
        $data = array(
            'product_id' => $product_id,
            'token' => $token
        );
        $response = wp_remote_post($url, array(
            'body' => json_encode($data),
            'headers' => array(
                'Content-Type' => 'application/json'
            )
        ));

        if (is_wp_error($response)) {
            return false;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (empty($data['integration_product_id'])) {
            return false;
        }

        return $data['integration_product_id'];
    }

    public function amaspace_get_ama_product_id($product_id, $token)
    {
        $url = 'https://integration.amaspace.co/main-api/product/' . $product_id;
        $response = wp_remote_get($url);

        if (is_wp_error($response)) {
            return false;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (empty($data['product_id'])) {
            return false;
        }

        return $data['product_id'];
    }
}
