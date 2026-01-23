<?php if (! defined('ABSPATH')) exit; ?>

<?php
wp_register_script(
    'template-ama-iframe',
    $js_file,
    array(),
    '1.0.4',
    true
);

wp_localize_script('template-ama-iframe', 'AMA_CUSTOMIZER', $params_ama);

wp_enqueue_script('template-ama-iframe');
?>
<div id="ama_customizer">
    <iframe id="customizer_iframe" src="<?php echo esc_url($iframe_url) ?>"
        style="width: 100%; height: 100%;" allow="autoplay; camera; encrypted-media; fullscreen; geolocation; microphone; midi; picture-in-picture; payment; clipboard-write; accelerometer; ambient-light-sensor; gyroscope; magnetometer; sync-xhr; usb; xr-spatial-tracking">
    </iframe>
</div>
<script>

</script>