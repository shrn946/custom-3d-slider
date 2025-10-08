<?php
/*
Plugin Name: Custom 3D Slider
Description: Adds a shortcode [custom_3d_slider] to display the 3D image slider. Admins can upload, reorder, delete images, and configure background & height.
Version: 1.3
Author: Wp Design Lab
*/

if (!defined('ABSPATH')) exit;

// === FRONTEND ASSETS ===
function custom_3d_slider_assets() {
    wp_enqueue_style('custom-3d-slider-style', plugin_dir_url(__FILE__) . 'style.css');
    wp_enqueue_script('custom-3d-slider-script', plugin_dir_url(__FILE__) . 'script.js', ['jquery'], false, true);
}
add_action('wp_enqueue_scripts', 'custom_3d_slider_assets');

// === ADMIN MENU ===
function custom_3d_slider_menu() {
    add_options_page(
        '3D Slider Settings',
        '3D Slider',
        'manage_options',
        'custom-3d-slider',
        'custom_3d_slider_settings_page'
    );
}
add_action('admin_menu', 'custom_3d_slider_menu');

// === ADMIN ASSETS ===
function custom_3d_slider_admin_assets($hook) {
    if ($hook !== 'settings_page_custom-3d-slider') return;
    wp_enqueue_media();
    wp_enqueue_script('jquery-ui-sortable');
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_script('custom-3d-slider-admin', plugin_dir_url(__FILE__) . 'admin.js', ['jquery', 'jquery-ui-sortable', 'wp-color-picker'], false, true);
    wp_enqueue_style('custom-3d-slider-admin-style', plugin_dir_url(__FILE__) . 'admin.css');
}
add_action('admin_enqueue_scripts', 'custom_3d_slider_admin_assets');

// === SETTINGS PAGE ===
function custom_3d_slider_settings_page() {
    $images = get_option('custom_3d_slider_images', []);
    $bg_color1 = get_option('custom_3d_slider_bg_color1', '#111');
    $bg_color2 = get_option('custom_3d_slider_bg_color2', '#111');
    $use_gradient = get_option('custom_3d_slider_use_gradient', 0);
    $slider_height = get_option('custom_3d_slider_height', '100vh');
    ?>
    <div class="wrap">
        <h1>3D Slider Settings</h1>

        <?php if (isset($_GET['saved']) && $_GET['saved'] === 'true') : ?>
            <div class="updated notice"><p><strong>Settings saved!</strong></p></div>
        <?php endif; ?>

        <form method="post" id="slider-save-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="custom_3d_slider_save">
            <?php wp_nonce_field('custom_3d_slider_save', 'custom_3d_slider_nonce'); ?>
            <input type="hidden" name="slider_images" id="slider_images_input" value="">

            <h2>Images</h2>
            <button id="add-slider-image" class="button button-primary" type="button">Add Images</button>

            <ul id="slider-image-list">
                <?php foreach ($images as $url): ?>
                    <li class="slider-image-item">
                        <img src="<?php echo esc_url($url); ?>" alt="">
                        <button class="remove-image button" type="button">×</button>
                    </li>
                <?php endforeach; ?>
            </ul>

            <hr>
            <h2>Appearance</h2>

            <table class="form-table">
                <tr>
                    <th><label for="slider_height">Slider Height</label></th>
                    <td><input type="text" id="slider_height" name="slider_height" value="<?php echo esc_attr($slider_height); ?>" placeholder="e.g., 100vh or 600px" class="regular-text"></td>
                </tr>

                <tr>
                    <th>Background Type</th>
                    <td>
                        <label><input type="checkbox" name="use_gradient" id="use_gradient" value="1" <?php checked($use_gradient, 1); ?>> Use Gradient Background</label>
                    </td>
                </tr>

                <tr>
                    <th><label for="bg_color1">Background Color 1</label></th>
                    <td><input type="text" id="bg_color1" name="bg_color1" value="<?php echo esc_attr($bg_color1); ?>" class="color-field"></td>
                </tr>

                <tr id="bg_color2_row" <?php if (!$use_gradient) echo 'style="display:none;"'; ?>>
                    <th><label for="bg_color2">Background Color 2</label></th>
                    <td><input type="text" id="bg_color2" name="bg_color2" value="<?php echo esc_attr($bg_color2); ?>" class="color-field"></td>
                </tr>
            </table>

            <p><button type="submit" class="button button-primary">Save Changes</button></p>
        </form>
    </div>
    <?php
}

// === SAVE HANDLER ===
function custom_3d_slider_save_settings() {
    if (!isset($_POST['custom_3d_slider_nonce']) || !wp_verify_nonce($_POST['custom_3d_slider_nonce'], 'custom_3d_slider_save')) {
        wp_die('Security check failed');
    }

    if (!current_user_can('manage_options')) wp_die('Unauthorized');

    // Images
    $raw = isset($_POST['slider_images']) ? sanitize_text_field(wp_unslash($_POST['slider_images'])) : '';
    $images = $raw ? array_filter(array_map('esc_url_raw', array_map('trim', explode(',', $raw)))) : [];
    update_option('custom_3d_slider_images', $images);

    // Background & Height
    update_option('custom_3d_slider_bg_color1', sanitize_hex_color($_POST['bg_color1']));
    update_option('custom_3d_slider_bg_color2', sanitize_hex_color($_POST['bg_color2']));
    update_option('custom_3d_slider_use_gradient', isset($_POST['use_gradient']) ? 1 : 0);
    update_option('custom_3d_slider_height', sanitize_text_field($_POST['slider_height']));

    wp_redirect(admin_url('options-general.php?page=custom-3d-slider&saved=true'));
    exit;
}
add_action('admin_post_custom_3d_slider_save', 'custom_3d_slider_save_settings');

// === SHORTCODE OUTPUT ===
function custom_3d_slider_shortcode() {
	  if (is_admin()) {
        return ''; // or return '<p>Preview disabled in admin.</p>';
    }

    $images = get_option('custom_3d_slider_images', []);
    if (empty($images)) return '<p>No images uploaded for slider yet.</p>';

    $color1 = get_option('custom_3d_slider_bg_color1', '#111');
    $color2 = get_option('custom_3d_slider_bg_color2', '#111');
    $use_gradient = get_option('custom_3d_slider_use_gradient', 0);
    $height = get_option('custom_3d_slider_height', '100vh');

    $background = $use_gradient
        ? "linear-gradient(135deg, {$color1}, {$color2})"
        : $color1;

    ob_start(); ?>
    <div class="outer-di" style="background: <?php echo esc_attr($background); ?>; height: <?php echo esc_attr($height); ?>;">
        <div id="drag-container">
            <div id="spin-container">
                <?php foreach ($images as $img): ?>
                    <img src="<?php echo esc_url($img); ?>" alt="">
                <?php endforeach; ?>
            </div>
            <div id="ground"></div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('custom_3d_slider', 'custom_3d_slider_shortcode');
