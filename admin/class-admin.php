<?php

/**
 * Admin functionality
 */
class Amaspace_Customizer_Admin
{
    /**
     * The constructor
     */
    public function __construct()
    {
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks()
    {
        // Admin assets
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
        // Add admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));
    }

    /**
     * Add admin menu page for Ama Secret Key
     */
    public function add_admin_menu()
    {
        add_menu_page(
            'AMA Customizer',
            'AMA Customizer',
            'manage_options',
            'amaspace-customizer-settings',
            array($this, 'render_settings_page'),
            'dashicons-admin-generic',
            56
        );
    }

    /**
     * Render settings page
     */
    public function render_settings_page()
    {
        if (isset($_POST['amaspace_key_customizer'])) {
            check_admin_referer('amaspace_customizer_save_key');
            $key = sanitize_text_field($_POST['amaspace_key_customizer']);
            update_option('amaspace_key_customizer', $key);
            echo '<div class="updated"><p>Key saved!</p></div>';
        }
        $value = esc_attr(get_option('amaspace_key_customizer', ''));
?>
        <div class="wrap">
            <h1>AMA Customizer Settings</h1>
            <form method="post">
                <?php wp_nonce_field('amaspace_customizer_save_key'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="amaspace_key_customizer">Ama Secret Key</label></th>
                        <td><input name="amaspace_key_customizer" id="amaspace_key_customizer" type="text" value="<?php echo esc_html($value); ?>" class="regular-text" /></td>
                    </tr>
                </table>
                <?php submit_button('Save Key'); ?>
            </form>
        </div>
<?php
    }

    /**
     * Enqueue admin scripts and styles
     * 
     * @param string $hook Current admin page
     */
    public function enqueue_scripts($hook)
    {
        // Only load on plugin pages
        if (strpos($hook, 'ama-customizer') === false) {
            return;
        }

        // CSS
        wp_enqueue_style(
            'amaspace-customizer-admin',
            AMASPACE_CUSTOMIZER_URL . 'admin/assets/css/admin.css',
            array(),
            AMASPACE_CUSTOMIZER_VERSION
        );

        // JavaScript
        wp_enqueue_script(
            'amaspace-customizer-admin',
            AMASPACE_CUSTOMIZER_URL . 'admin/assets/js/admin.js',
            array('jquery'),
            AMASPACE_CUSTOMIZER_VERSION,
            true
        );

        // Localize script
        wp_localize_script(
            'amaspace-customizer-admin',
            'amaCustomizerAdmin',
            array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('amaspace-customizer-admin-nonce')
            )
        );
    }
}
