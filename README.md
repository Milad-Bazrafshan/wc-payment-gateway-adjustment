# WooCommerce Gateway Adjustment

[![WordPress](https://img.shields.io/badge/WordPress-5.8%2B-blue)](https://wordpress.org/)
[![WooCommerce](https://img.shields.io/badge/WooCommerce-required-purple)](https://woocommerce.com/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-8892BF)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-GPLv2-green)](https://www.gnu.org/licenses/gpl-2.0.html)
[![Version](https://img.shields.io/badge/Version-1.0.3-orange)]()

Apply fixed or percentage discounts/surcharges based on the selected payment gateway in WooCommerce.

---

## 📋 Table of Contents

- [Description](#-description)
- [Features](#-features)
- [How It Works](#-how-it-works)
- [Use Cases](#-use-cases)
- [Installation](#-installation)
- [Configuration](#-configuration)
- [FAQ](#-faq)
- [Changelog](#-changelog)
- [Developer Notes](#-developer-notes)
- [File Structure](#-file-structure)
- [License](#-license)

---

## 📖 Description

**WooCommerce Gateway Adjustment** allows you to add a fixed or percentage-based discount or surcharge to the cart total depending on which payment gateway the customer selects at checkout.

This is useful when different payment methods have different processing fees, or when you want to incentivize customers to use a specific gateway by offering a discount.

---

## ✨ Features

- ✅ Apply a **fixed amount** or **percentage** discount/surcharge per payment gateway
- ✅ Choose between **discount** (negative fee) or **surcharge** (positive fee) for each gateway
- ✅ Define a **custom label** for the fee line displayed to the customer
- ✅ Add an optional **description/reason** appended to the fee label
- ✅ Enable or disable the rule per gateway independently
- ✅ Real-time recalculation when the customer switches payment gateway on the checkout page
- ✅ **HPOS** (High-Performance Order Storage) compatible
- ✅ Fully translatable (Persian UI included)
- ✅ Clean uninstall — no data left behind if you remove the plugin

---

## ⚙️ How It Works

1. The plugin reads the currently selected payment gateway from the WooCommerce session (synchronized via `woocommerce_checkout_update_order_review`).
2. On `woocommerce_cart_calculate_fees`, it looks up the saved rule for that gateway.
3. If the rule is enabled and has a positive amount, the fee is calculated (fixed or percentage of cart contents + tax + shipping) and added to the cart.
4. A small JavaScript snippet triggers `update_checkout` whenever the payment method radio button changes, so the fee updates instantly without a page reload.

---

## 🎯 Use Cases

- 💳 Charge a card processing fee when a customer pays by credit card
- 💵 Offer a cash-on-delivery discount
- 📆 Add a small surcharge for installment payments
- 🔄 Pass on gateway fees to customers transparently

---

## 🚀 Installation

1. Upload the plugin ZIP file via **Plugins → Add New → Upload Plugin** in your WordPress admin, or extract the folder into `wp-content/plugins/`.
2. Activate the plugin through the **Plugins** screen.
3. Go to **WooCommerce → تخفیف/افزایش درگاه** (Gateway Discount/Surcharge) to configure rules for each active payment gateway.

---

## 🔧 Configuration

For each active payment gateway, you can configure:

| Field | Description |
|-------|-------------|
| **Enabled** | Enable or disable the rule for this gateway |
| **Action** | `discount` (تخفیف) or `surcharge` (افزایش قیمت) |
| **Type** | `fixed` (مبلغ ثابت) or `percent` (درصدی) |
| **Amount** | The numeric value (0–100 for percent) |
| **Custom Label** | Optional custom title for the fee line |
| **Description** | Optional reason appended to the label |

---

## ❓ FAQ

### Does this plugin work with the new WooCommerce HPOS (High-Performance Order Storage)?

Yes. The plugin declares compatibility with `custom_order_tables` via `FeaturesUtil::declare_compatibility()`.

### Can I apply a different rule to each payment gateway?

Yes. Each gateway has its own row in the settings table with independent enable/disable, action, type, amount, label, and description fields.

### How is the percentage calculated?

The percentage is applied to the cart subtotal **plus** cart tax **plus** shipping total **plus** shipping tax. This gives a consistent base for the fee calculation.

### Is the discount capped?

Yes. A discount can never exceed the calculated base amount, so the cart total will never go below zero due to this plugin.

### Why isn't the fee updating when I switch payment methods?

The automatic refresh script is loaded only on the **classic checkout** page. If you use the **Checkout Block**, the fee will still be applied on the server side during order review, but the visual refresh on gateway change is handled by the block's own reactivity. Make sure the gateway is actually selected and the checkout has been updated.

### Does the fee appear in order emails and invoices?

Yes. Fees added via `WC_Cart::add_fee()` are stored as order fees and appear in order details, emails, and invoices generated by WooCommerce.

### Can I hide the fee label from customers?

No — the fee is a cart/order line item and must be visible. However, you can leave the custom label empty to use the default label (`تخفیف درگاه پرداخت` or `هزینه درگاه پرداخت`).

### Is the description shown separately or appended to the label?

The description is **appended** to the fee label with an em dash separator (e.g. `کارمزد پرداخت آنلاین — دلیل اعمال این مبلغ`). This ensures it is visible in all contexts where the fee name is rendered.

---

## 📝 Changelog

### 1.0.3

- Added custom label and description fields per gateway
- Added HPOS compatibility declaration
- Improved sanitization and validation of saved settings
- Fixed percentage calculation to include shipping tax in the base

### 1.0.2

- Added real-time checkout update when payment method changes
- Improved session synchronization for selected gateway

### 1.0.1

- Initial public release
- Fixed amount and percentage discount/surcharge per gateway
- Persian (fa_IR) admin UI

---

## 👨‍💻 Developer Notes

- **Option key:** `wcga_rules` (array keyed by sanitized gateway ID)
- **Main hook:** `woocommerce_cart_calculate_fees` (priority 20)
- **Gateway selection sync:** `woocommerce_checkout_update_order_review`
- **Checkout refresh script:** `wp_footer` on `is_checkout() && ! is_order_received_page()`
- **Security:** All admin output is escaped with `esc_html`, `esc_attr`, `esc_textarea`, and `esc_url` as appropriate
- **Nonce verification:** `check_admin_referer('wcga_save_settings')` on save
- **Capability check:** `manage_woocommerce` required to view or save settings

### Hooks Reference

| Hook | Type | Purpose |
|------|------|---------|
| `before_woocommerce_init` | Action | Declare HPOS compatibility |
| `admin_menu` | Action | Add settings submenu page |
| `woocommerce_checkout_update_order_review` | Action | Sync selected gateway with session |
| `woocommerce_cart_calculate_fees` | Action | Apply discount/surcharge fee |
| `wp_footer` | Action | Output checkout refresh script |

---

## 📁 File Structure
wc-gateway-adjustment/
├── wc-gateway-adjustment.php # Main plugin file
├── readme.txt # WordPress.org readme
└── README.md # This file

---

## 👤 Author

**MiladBazrafshan**
