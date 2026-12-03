<?php
/**
 * Plugin Name:          Quilio Product Options – Product Add-Ons & Price Calculator for WooCommerce
 * Plugin URI:           https://wordpress.org/plugins/quilio-product-options/
 * Description:          Add extra fields to WooCommerce products with a visual builder: options with prices, conditional logic and a live total.
 * Version:              0.1.0
 * Requires at least:    6.5
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * WC requires at least: 8.5
 * WC tested up to:      10.3
 * Author:               Quilio
 * Author URI:           https://profiles.wordpress.org/fixora/
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          quilio-product-options
 *
 * @package Quilio\ProductOptions
 */

defined( 'ABSPATH' ) || exit;

// Free and Pro are both installed and the other copy is already loaded: one copy runs.
if ( function_exists( 'quilio_po_fs' ) ) {
	// Freemius deactivates the free version when Pro is activated.
	quilio_po_fs()->set_basename( file_exists( __DIR__ . '/pro__premium_only.php' ), __FILE__ );
	return;
}
if ( defined( 'QUILIO_PO_VERSION' ) ) {
	return;
}

define( 'QUILIO_PO_VERSION', '0.1.0' );
define( 'QUILIO_PO_FILE', __FILE__ );
define( 'QUILIO_PO_DIR', plugin_dir_path( __FILE__ ) );
define( 'QUILIO_PO_URL', plugin_dir_url( __FILE__ ) );

if ( ! file_exists( QUILIO_PO_DIR . 'vendor/autoload.php' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>';
			echo esc_html__( 'Quilio Product Options is missing its dependencies. Please reinstall the plugin from a release package.', 'quilio-product-options' );
			echo '</p></div>';
		}
	);
	return;
}

require_once QUILIO_PO_DIR . 'vendor/autoload.php';

// Licensing of Quilio Product Options Pro (inactive until the Freemius public key is set).
require_once QUILIO_PO_DIR . 'freemius.php';

// High-performance order storage and the Cart and Checkout blocks are supported.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

register_activation_hook( __FILE__, array( \Quilio\ProductOptions\Plugin::class, 'activate' ) );

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( \Quilio\ProductOptions\Plugin::class, 'missing_woocommerce_notice' ) );
			return;
		}
		\Quilio\ProductOptions\Plugin::instance();

		// Pro features. This file is not part of the free version on wordpress.org.
		if ( file_exists( QUILIO_PO_DIR . 'pro__premium_only.php' ) ) {
			require_once QUILIO_PO_DIR . 'pro__premium_only.php';
		}
	}
);
