<?php
// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

    <div class="amaspace-customizer-admin-container">
        <div class="amaspace-customizer-admin-main">
            <div class="amaspace-customizer-admin-card">
                <h2><?php echo 'Settings'; ?></h2>
                <p><?php echo 'Configure AMA Customizer settings below.'; ?></p>

                <form method="post" action="options.php">
                    <?php
                    // Output security fields
                    settings_fields('amaspace_customizer_settings');

                    // Output setting sections
                    do_settings_sections('amaspace_customizer_settings');

                    // Submit button
                    submit_button();
                    ?>
                </form>
            </div>
        </div>

        <div class="amaspace-customizer-admin-sidebar">
            <div class="amaspace-customizer-admin-card">
                <h3><?php echo 'About AMA Customizer'; ?></h3>
                <p><?php echo 'This plugin allows you to customize various aspects of your WooCommerce store.'; ?></p>
            </div>

            <div class="amaspace-customizer-admin-card">
                <h3><?php echo 'Need Help?'; ?></h3>
                <p><?php echo 'For support and questions, please contact the AMA team.'; ?></p>
            </div>
        </div>
    </div>
</div>