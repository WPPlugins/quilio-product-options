<?php
/**
 * Plugin bootstrap.
 *
 * @package Quilio\ProductOptions
 */

namespace Quilio\ProductOptions;

use Quilio\ProductOptions\Admin\AdminPage;
use Quilio\ProductOptions\Admin\ProductTab;
use Quilio\ProductOptions\Frontend\Cart;
use Quilio\ProductOptions\Frontend\Display;
use Quilio\ProductOptions\Rest\Controller;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin into WordPress and WooCommerce.
 */
class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Returns the instance, creating it on first call (on plugins_loaded).
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->init();
		}
		return self::$instance;
	}

	/**
	 * Registers hooks.
	 */
	private function init(): void {
		add_action( 'init', array( Groups::class, 'register' ) );
		Cart::register();
		Display::register();
		Review::register();

		add_action(
			'rest_api_init',
			static function () {
				( new Controller() )->register_routes();
			}
		);

		if ( is_admin() ) {
			( new AdminPage() )->register();
			ProductTab::register();
		}
	}

	/**
	 * Activation: without the Freemius SDK nothing else would clean up on uninstall.
	 */
	public static function activate(): void {
		if ( ! function_exists( 'quilio_po_fs' ) ) {
			register_uninstall_hook( QUILIO_PO_FILE, array( Uninstaller::class, 'run' ) );
		}
	}

	/**
	 * Notice when WooCommerce is not active.
	 */
	public static function missing_woocommerce_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>';
		echo esc_html__( 'Quilio Product Options needs WooCommerce. Please install and activate WooCommerce.', 'quilio-product-options' );
		echo '</p></div>';
	}
}
