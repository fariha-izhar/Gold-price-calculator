<?php
/**
 * Plugin Name: Gold Price Calculator for WooCommerce
 * Description: Allows admin to set gold price per gram for different purities and dynamically calculates jewelry item prices in WooCommerce.
 * Version: 1.2
 * Author: Fariha Izhar (Adalogi.com)
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

// ✅ Create a settings page in WP Admin with nonce protection
add_action('admin_menu', function() {
    add_menu_page('Gold Price Settings', 'Gold Price', 'manage_options', 'gold_price_settings', 'gpc_gold_price_settings_page');
});

function gpc_gold_price_settings_page() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['gold_price_nonce']) && wp_verify_nonce($_POST['gold_price_nonce'], 'gold_price_save_action')) {
        update_option('gold_price_24', floatval($_POST['gold_price_24']));
        update_option('gold_price_22', floatval($_POST['gold_price_22']));
        update_option('gold_price_18', floatval($_POST['gold_price_18']));
    }

    $gold_price_24 = get_option('gold_price_24', '0');
    $gold_price_22 = get_option('gold_price_22', '0');
    $gold_price_18 = get_option('gold_price_18', '0');

    ?>
    <div class="wrap">
        <h1>Gold Price Settings</h1>
        <form method="post" class="gpc-settings">
            <?php wp_nonce_field('gold_price_save_action', 'gold_price_nonce'); ?>
            <label for="gold_price_24">Gold Price per Gram (24K):</label>
            <input type="number" name="gold_price_24" value="<?php echo esc_attr($gold_price_24); ?>" step="0.01"><br>

            <label for="gold_price_22">Gold Price per Gram (22K):</label>
            <input type="number" name="gold_price_22" value="<?php echo esc_attr($gold_price_22); ?>" step="0.01"><br>

            <label for="gold_price_18">Gold Price per Gram (18K):</label>
            <input type="number" name="gold_price_18" value="<?php echo esc_attr($gold_price_18); ?>" step="0.01"><br>

            <input type="submit" value="Save" class="button button-primary">
        </form>
    </div>
    <?php
}

// ✅ Add custom fields to WooCommerce product page
add_action('woocommerce_product_options_general_product_data', function() {
    woocommerce_wp_text_input([
        'id' => '_gold_weight',
        'label' => 'Gold Weight (grams)',
        'type' => 'number',
        'custom_attributes' => ['step' => '0.01']
    ]);
    woocommerce_wp_text_input([
        'id' => '_making_charge',
        'label' => 'Making Charge',
        'type' => 'number',
        'custom_attributes' => ['step' => '0.01']
    ]);
    woocommerce_wp_select([
        'id' => '_gold_purity',
        'label' => 'Gold Purity',
        'options' => [
            '24' => '24K',
            '22' => '22K',
            '18' => '18K'
        ]
    ]);
});

// ✅ Save custom fields securely
add_action('woocommerce_process_product_meta', function($post_id) {
    if (isset($_POST['_gold_weight'])) {
        update_post_meta($post_id, '_gold_weight', floatval($_POST['_gold_weight']));
    }
    if (isset($_POST['_making_charge'])) {
        update_post_meta($post_id, '_making_charge', floatval($_POST['_making_charge']));
    }
    if (isset($_POST['_gold_purity'])) {
        update_post_meta($post_id, '_gold_purity', sanitize_text_field($_POST['_gold_purity']));
    }
});

// ✅ Override product price dynamically (Including Sale Price)
add_filter('woocommerce_product_get_price', 'gpc_gold_price_calculation', 10, 2);
add_filter('woocommerce_product_get_regular_price', 'gpc_gold_price_calculation', 10, 2);
add_filter('woocommerce_product_get_sale_price', 'gpc_gold_price_calculation', 10, 2);

function gpc_gold_price_calculation($price, $product) {
    $gold_purity = get_post_meta($product->get_id(), '_gold_purity', true);
    $gold_price_per_gram = get_option('gold_price_' . $gold_purity, 0);
    $gold_weight = get_post_meta($product->get_id(), '_gold_weight', true);
    $making_charge = get_post_meta($product->get_id(), '_making_charge', true);
    
    $making_charge = (!empty($making_charge)) ? floatval($making_charge) : 0;

    if ($gold_weight && $gold_price_per_gram) {
        $price = ($gold_price_per_gram * $gold_weight) + $making_charge;
    }

    return $price;
}

// ✅ Show Gold Weight and Purity on Product Page
add_action('woocommerce_single_product_summary', function() {
    global $product;
    $gold_weight = get_post_meta($product->get_id(), '_gold_weight', true);
    $gold_purity = get_post_meta($product->get_id(), '_gold_purity', true);

    if ($gold_weight) {
        echo '<p><strong>Gold Weight:</strong> ' . esc_html($gold_weight) . ' grams</p>';
    }
    if ($gold_purity) {
        echo '<p><strong>Gold Purity:</strong> ' . esc_html($gold_purity) . 'K</p>';
    }
}, 20);

// ✅ Hide "Add to Cart" if missing price, gold weight, or purity
add_filter('woocommerce_is_purchasable', 'gpc_hide_add_to_cart_if_missing', 10, 2);
add_action('woocommerce_single_product_summary', 'gpc_replace_add_to_cart_button', 1);

function gpc_hide_add_to_cart_if_missing($purchasable, $product) {
//    $gold_weight = get_post_meta($product->get_id(), '_gold_weight', true);
//    $gold_purity = get_post_meta($product->get_id(), '_gold_purity', true);
    $price = $product->get_price();

//    if (empty($gold_weight) || empty($gold_purity) || empty($price)) {
    if (empty($price)) {
		return false; // Prevents "Add to Cart"
    }

    return $purchasable;
}

function gpc_replace_add_to_cart_button() {
    global $product;
    $gold_weight = get_post_meta($product->get_id(), '_gold_weight', true);
    $gold_purity = get_post_meta($product->get_id(), '_gold_purity', true);
    $price = $product->get_price();

    if (empty($gold_weight) || empty($gold_purity) || empty($price)) {
        echo '<p class="gpc-expert-message"><strong>Talk to an Expert:</strong> Call us at <a href="tel:+1234567890">+1 234 567 890</a></p>';
    }
}

// Hide price and replace with "Talk to an Expert" if details are missing
add_filter('woocommerce_get_price_html', 'gpc_modify_price_display', PHP_INT_MAX, 2);

function gpc_modify_price_display($price, $product) {
//    $gold_weight = get_post_meta($product->get_id(), '_gold_weight', true);
//    $gold_purity = get_post_meta($product->get_id(), '_gold_purity', true);
    $calculated_price = $product->get_price();

//    if (empty($gold_weight) || empty($gold_purity) || empty($calculated_price)) {
	if (empty($calculated_price)) {
        return '<p class="gpc-expert-message"><strong>Talk to an Expert:</strong> Call us at <a href="tel:+1234567890">+1 234 567 890</a></p>';
    }

    return $price; // Show normal price if all data is available
}
