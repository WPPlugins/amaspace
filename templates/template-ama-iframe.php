<?php if (! defined('ABSPATH')) exit; ?>

<?php
wp_register_script(
    'template-ama-iframe',
    plugins_url('../assets/js/template_script.js', __FILE__), // путь от текущего файла к assets
    array(),
    '1.0.4',
    true
);

wp_localize_script('template-ama-iframe', 'AMA_CUSTOMIZER', array(
    'productId' => isset($product_id) ? $product_id : null,
    'currency'  => get_woocommerce_currency(),
    'siteUrl'   => get_site_url(),
    'ajaxUrl'   => admin_url('admin-ajax.php'),
));

wp_enqueue_script('template-ama-iframe');
?>
<div id="ama_customizer">
    <iframe id="customizer_iframe" src="<?php echo esc_url($iframe_url) ?>"
        style="width: 100%; height: 100%;" allow="autoplay; camera; encrypted-media; fullscreen; geolocation; microphone; midi; picture-in-picture; payment; clipboard-write; accelerometer; ambient-light-sensor; gyroscope; magnetometer; sync-xhr; usb; xr-spatial-tracking">
    </iframe>
</div>
<script>

</script>