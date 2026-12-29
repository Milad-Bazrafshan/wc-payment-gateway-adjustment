<?php

/**
 * Plugin Name: WooCommerce Gateway Adjustment
 * Description: Apply fixed or percentage discounts/surcharges based on the selected payment gateway.
 * Version: 1.0.3
 * Requires Plugins: woocommerce
 * Requires PHP: 7.4
 * Author: MiladBazrafshan
 * Text Domain: wc-gateway-adjustment
 */

if (! defined('ABSPATH')) {
    exit;
}

/**
 * HPOS compatibility
 */
add_action('before_woocommerce_init', function () {
    if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables',
            __FILE__,
            true
        );
    }
});

/**
 * Add settings page
 */
add_action('admin_menu', function () {
    add_submenu_page(
        'woocommerce',
        'تنظیمات تعدیل مبلغ درگاه',
        'تخفیف/افزایش درگاه',
        'manage_woocommerce',
        'wc-gateway-adjustment',
        'wcga_render_settings'
    );
});

/**
 * Get payment gateways
 */
function wcga_get_gateways()
{
    if (! function_exists('WC') || ! WC()->payment_gateways()) {
        return array();
    }

    return WC()->payment_gateways()->payment_gateways();
}

/**
 * Render settings page and save settings
 */
function wcga_render_settings()
{

    if (! current_user_can('manage_woocommerce')) {
        return;
    }

    if (isset($_POST['wcga_save'])) {

        check_admin_referer('wcga_save_settings');

        $posted = isset($_POST['wcga_rules']) && is_array($_POST['wcga_rules'])
            ? wp_unslash($_POST['wcga_rules'])
            : array();

        $clean = array();

        foreach (wcga_get_gateways() as $gateway_id => $gateway) {

            $key = sanitize_key($gateway_id);

            $row = isset($posted[$gateway_id]) && is_array($posted[$gateway_id])
                ? $posted[$gateway_id]
                : array();

            $action = isset($row['action']) &&
                in_array($row['action'], array('discount', 'surcharge'), true)
                ? $row['action']
                : 'discount';

            $type = isset($row['type']) &&
                in_array($row['type'], array('fixed', 'percent'), true)
                ? $row['type']
                : 'fixed';

            $amount = isset($row['amount'])
                ? wc_format_decimal($row['amount'])
                : 0;

            $amount = max(0, (float) $amount);

            if ('percent' === $type) {
                $amount = min(100, $amount);
            }

            // Custom title
            $label = isset($row['label'])
                ? sanitize_text_field($row['label'])
                : '';

            // Explanation / description
            $description = isset($row['description'])
                ? sanitize_textarea_field($row['description'])
                : '';

            $clean[$key] = array(
                'enabled'     => ! empty($row['enabled']),
                'action'      => $action,
                'type'        => $type,
                'amount'      => $amount,
                'label'       => $label,
                'description' => $description,
            );
        }

        update_option('wcga_rules', $clean);

        echo '<div class="notice notice-success is-dismissible"><p>تنظیمات با موفقیت ذخیره شد.</p></div>';
    }

    $rules = get_option('wcga_rules', array());

    if (! is_array($rules)) {
        $rules = array();
    }

    $gateways = wcga_get_gateways();

    echo '<div class="wrap">';
    echo '<h1>تخفیف یا افزایش مبلغ بر اساس درگاه پرداخت</h1>';
    echo '<p>برای هر درگاه می‌توانید مبلغ ثابت یا درصدی، عنوان اختصاصی و دلیل نمایش آن را مشخص کنید.</p>';

    if (empty($gateways)) {
        echo '<p>درگاهی یافت نشد. ابتدا درگاه‌ها را در ووکامرس فعال کنید.</p>';
        echo '</div>';
        return;
    }

    echo '<form method="post">';
    wp_nonce_field('wcga_save_settings');

    echo '<table class="widefat striped" style="max-width:1400px">';
    echo '<thead><tr>';
    echo '<th>درگاه پرداخت</th>';
    echo '<th>فعال</th>';
    echo '<th>عملیات</th>';
    echo '<th>نوع</th>';
    echo '<th>مقدار</th>';
    echo '<th>عنوان اختصاصی</th>';
    echo '<th>توضیحات دلیل</th>';
    echo '</tr></thead><tbody>';

    foreach ($gateways as $gateway_id => $gateway) {

        $key = sanitize_key($gateway_id);

        $r = isset($rules[$key]) && is_array($rules[$key])
            ? $rules[$key]
            : array();

        $enabled = ! empty($r['enabled']);
        $action  = isset($r['action']) ? $r['action'] : 'discount';
        $type    = isset($r['type']) ? $r['type'] : 'fixed';
        $amount  = isset($r['amount']) ? $r['amount'] : '';
        $label   = isset($r['label']) ? $r['label'] : '';
        $description = isset($r['description']) ? $r['description'] : '';

        echo '<tr>';

        echo '<td><strong>' . esc_html($gateway->get_title()) . '</strong><br>';
        echo '<code>' . esc_html($gateway_id) . '</code></td>';

        // Enabled
        echo '<td>';
        echo '<input type="hidden" name="wcga_rules[' . esc_attr($gateway_id) . '][enabled]" value="0">';
        echo '<label><input type="checkbox" name="wcga_rules[' . esc_attr($gateway_id) . '][enabled]" value="1" ' .
            checked($enabled, true, false) . '> فعال</label>';
        echo '</td>';

        // Action
        echo '<td>';
        echo '<select name="wcga_rules[' . esc_attr($gateway_id) . '][action]">';
        echo '<option value="discount" ' . selected($action, 'discount', false) . '>تخفیف</option>';
        echo '<option value="surcharge" ' . selected($action, 'surcharge', false) . '>افزایش قیمت</option>';
        echo '</select>';
        echo '</td>';

        // Type
        echo '<td>';
        echo '<select name="wcga_rules[' . esc_attr($gateway_id) . '][type]">';
        echo '<option value="fixed" ' . selected($type, 'fixed', false) . '>مبلغ ثابت</option>';
        echo '<option value="percent" ' . selected($type, 'percent', false) . '>درصدی</option>';
        echo '</select>';
        echo '</td>';

        // Amount
        echo '<td>';
        echo '<input type="number" min="0" step="0.01" style="width:110px" name="wcga_rules[' .
            esc_attr($gateway_id) . '][amount]" value="' . esc_attr($amount) . '">';
        echo '</td>';

        // Custom label
        echo '<td>';
        echo '<input type="text" style="width:180px" name="wcga_rules[' .
            esc_attr($gateway_id) . '][label]" value="' . esc_attr($label) .
            '" placeholder="مثلاً کارمزد پرداخت آنلاین">';
        echo '</td>';

        // Description
        echo '<td>';
        echo '<textarea rows="2" style="width:240px" name="wcga_rules[' .
            esc_attr($gateway_id) . '][description]" placeholder="دلیل اعمال این مبلغ را بنویسید">' .
            esc_textarea($description) . '</textarea>';
        echo '</td>';

        echo '</tr>';
    }

    echo '</tbody></table>';

    echo '<p><button class="button button-primary" type="submit" name="wcga_save" value="1">';
    echo 'ذخیره تنظیمات';
    echo '</button></p>';

    echo '</form>';
    echo '</div>';
}

/**
 * Get selected payment gateway
 */
function wcga_get_selected_gateway()
{

    $gateway_id = '';

    if (isset($_POST['payment_method'])) {
        $gateway_id = sanitize_text_field(
            wp_unslash($_POST['payment_method'])
        );
    }

    if (! $gateway_id && function_exists('WC') && WC()->session) {
        $gateway_id = WC()->session->get('chosen_payment_method');
    }

    return $gateway_id;
}

/**
 * Synchronize selected gateway with WooCommerce session
 */
add_action(
    'woocommerce_checkout_update_order_review',
    'wcga_update_selected_gateway',
    10,
    1
);

function wcga_update_selected_gateway($post_data)
{

    if (! function_exists('WC') || ! WC()->session) {
        return;
    }

    parse_str($post_data, $data);

    if (isset($data['payment_method'])) {
        WC()->session->set(
            'chosen_payment_method',
            sanitize_text_field($data['payment_method'])
        );
    }
}

/**
 * Apply discount or surcharge
 */
add_action(
    'woocommerce_cart_calculate_fees',
    'wcga_apply_gateway_adjustment',
    20,
    1
);

function wcga_apply_gateway_adjustment($cart)
{

    if (is_admin() && ! defined('DOING_AJAX')) {
        return;
    }

    if (
        ! $cart ||
        $cart->is_empty() ||
        ! function_exists('WC') ||
        ! WC()->session
    ) {
        return;
    }

    $gateway_id = wcga_get_selected_gateway();

    if (! $gateway_id) {
        return;
    }

    $rules = get_option('wcga_rules', array());

    if (! is_array($rules)) {
        return;
    }

    $key = sanitize_key($gateway_id);

    if (
        ! isset($rules[$key]) ||
        ! is_array($rules[$key]) ||
        empty($rules[$key]['enabled'])
    ) {
        return;
    }

    $rule = $rules[$key];

    $amount = isset($rule['amount'])
        ? max(0, (float) $rule['amount'])
        : 0;

    if ($amount <= 0) {
        return;
    }

    $type = isset($rule['type']) ? $rule['type'] : 'fixed';
    $action = isset($rule['action']) ? $rule['action'] : 'discount';

    // Calculate base amount
    $base = (float) $cart->get_cart_contents_total()
        + (float) $cart->get_cart_contents_tax()
        + (float) $cart->get_shipping_total()
        + (float) $cart->get_shipping_tax();

    // Percentage calculation
    if ('percent' === $type) {
        $amount = $base * min(100, $amount) / 100;
    }

    // Discount or surcharge
    if ('discount' === $action) {
        $amount = -min($base, $amount);
        $default_label = 'تخفیف درگاه پرداخت';
    } else {
        $amount = abs($amount);
        $default_label = 'هزینه درگاه پرداخت';
    }

    // Custom title
    $custom_label = isset($rule['label'])
        ? trim($rule['label'])
        : '';

    $label = $custom_label !== ''
        ? $custom_label
        : $default_label;

    // Custom explanation
    $description = isset($rule['description'])
        ? trim($rule['description'])
        : '';

    // Append explanation to displayed fee name
    if ($description !== '') {
        $label .= ' — ' . $description;
    }

    // Add fee
    if (abs($amount) > 0) {
        $cart->add_fee(
            $label,
            wc_format_decimal($amount),
            false
        );
    }
}

/**
 * Trigger checkout update when payment gateway changes.
 * Classic WooCommerce checkout only.
 */
add_action('wp_footer', 'wcga_checkout_update_script', 99);

function wcga_checkout_update_script()
{

    if (! is_checkout() || is_order_received_page()) {
        return;
    }

?>
    <script type="text/javascript">
        jQuery(function($) {
            $('form.checkout').on(
                'change',
                'input[name="payment_method"]',
                function() {
                    $('body').trigger('update_checkout');
                }
            );
        });
    </script>
<?php
}
