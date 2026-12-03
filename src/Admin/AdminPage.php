<?php
/**
 * Admin screen.
 *
 * @package Quilio\ProductOptions
 */

namespace Quilio\ProductOptions\Admin;

use Quilio\ProductOptions\Access;
use Quilio\ProductOptions\Groups;
use Quilio\ProductOptions\Licensing;
use Quilio\ProductOptions\Review;

defined( 'ABSPATH' ) || exit;

/**
 * Products → Product Options page (the builder), plugin row link and the one-time welcome notice.
 */
class AdminPage {

	const SLUG = 'quilio-product-options';

	const HANDLE = 'quilio-product-options-admin';

	const DISMISS_META = 'quilio_po_dismissed_welcome';

	/**
	 * Hook suffix of the page.
	 *
	 * @var string
	 */
	private $hook_suffix = '';

	/**
	 * Registers admin hooks.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_page' ), 60 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_notices', array( $this, 'welcome_notice' ) );
		add_action( 'admin_init', array( $this, 'maybe_dismiss_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( QUILIO_PO_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Adds the page under Products.
	 */
	public function add_page(): void {
		$this->hook_suffix = (string) add_submenu_page(
			'edit.php?post_type=product',
			__( 'Product Options', 'quilio-product-options' ),
			__( 'Product Options', 'quilio-product-options' ),
			Access::capability(),
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Page URL.
	 *
	 * @param array<string, string|int> $args Extra query arguments.
	 */
	public static function url( array $args = array() ): string {
		return add_query_arg( $args, admin_url( 'edit.php?post_type=product&page=' . self::SLUG ) );
	}

	/**
	 * Loads the app only on our page.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public function enqueue( $hook_suffix ): void {
		if ( '' === $this->hook_suffix || $hook_suffix !== $this->hook_suffix ) {
			return;
		}
		$asset_file = QUILIO_PO_DIR . 'build/index.asset.php';
		if ( ! file_exists( $asset_file ) ) {
			return;
		}
		$asset = require $asset_file;

		wp_enqueue_media();
		wp_enqueue_script( self::HANDLE, QUILIO_PO_URL . 'build/index.js', $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( self::HANDLE, 'quilio-product-options' );
		wp_add_inline_script(
			self::HANDLE,
			'window.quilioProductOptions = ' . wp_json_encode(
				array(
					'version'     => QUILIO_PO_VERSION,
					'locale'      => str_replace( '_', '-', get_user_locale() ),
					'supportUrl'  => 'https://wordpress.org/support/plugin/quilio-product-options/',
					'reviewUrl'   => Review::URL,
					'pro'         => Licensing::script_data(),
					'canManage'   => Access::can_manage(),
					'currency'    => array(
						'symbol'   => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
						'format'   => html_entity_decode( get_woocommerce_price_format(), ENT_QUOTES, 'UTF-8' ),
						'decimals' => wc_get_price_decimals(),
						'decimal'  => wc_get_price_decimal_separator(),
						'thousand' => wc_get_price_thousand_separator(),
					),
					'productsUrl' => admin_url( 'edit.php?post_type=product' ),
				)
			) . ';',
			'before'
		);

		if ( Licensing::needs_activation() ) {
			wp_enqueue_script( 'jquery' );
			add_action( 'admin_footer', array( Licensing::class, 'print_activation_dialog' ) );
		}

		wp_enqueue_style( 'wp-components' );
		if ( file_exists( QUILIO_PO_DIR . 'build/style-index.css' ) ) {
			wp_enqueue_style( self::HANDLE, QUILIO_PO_URL . 'build/style-index.css', array( 'wp-components' ), $asset['version'] );
			wp_style_add_data( self::HANDLE, 'rtl', 'replace' );
		}

		/**
		 * Fires after the admin app is enqueued (Pro adds its script here).
		 *
		 * @param array $asset Dependencies and version of the admin script.
		 */
		do_action( 'quilio_po/admin_enqueue', $asset );
	}

	/**
	 * Page markup: the React app mounts into the root element.
	 */
	public function render(): void {
		echo '<div class="wrap qpo-wrap">';
		echo '<h1 class="screen-reader-text">' . esc_html__( 'Product Options', 'quilio-product-options' ) . '</h1>';
		if ( ! file_exists( QUILIO_PO_DIR . 'build/index.js' ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'The admin interface is missing. Please reinstall the plugin from a release package.', 'quilio-product-options' ) . '</p></div>';
		} else {
			printf( '<div id="quilio-product-options-root" class="qpo-root"><p class="qpo-loading">%s</p></div>', esc_html__( 'Loading…', 'quilio-product-options' ) );
		}
		echo '</div>';
	}

	/**
	 * Adds "Option groups" next to Deactivate.
	 *
	 * @param string[] $links Action links.
	 * @return string[]
	 */
	public function action_links( $links ): array {
		array_unshift( $links, sprintf( '<a href="%s">%s</a>', esc_url( self::url() ), esc_html__( 'Option groups', 'quilio-product-options' ) ) );
		return $links;
	}

	/**
	 * One dismissible notice on the Plugins screen until the first group exists.
	 */
	public function welcome_notice(): void {
		$screen = get_current_screen();
		if ( ! $screen || 'plugins' !== $screen->id || ! Access::can_use() ) {
			return;
		}
		if ( get_user_meta( get_current_user_id(), self::DISMISS_META, true ) || Groups::all() ) {
			return;
		}
		$dismiss = wp_nonce_url( add_query_arg( 'quilio_po_dismiss', '1' ), 'quilio_po_dismiss' );
		printf(
			'<div class="notice notice-info"><p><strong>%1$s</strong> %2$s</p><p><a class="button button-primary" href="%3$s">%4$s</a> <a class="button-link" href="%5$s">%6$s</a></p></div>',
			esc_html__( 'Quilio Product Options is ready.', 'quilio-product-options' ),
			esc_html__( 'Create your first option group: gift wrap, engraving, sizes with prices — shown on the products you choose.', 'quilio-product-options' ),
			esc_url( self::url( array( 'new' => 1 ) ) ),
			esc_html__( 'Create option group', 'quilio-product-options' ),
			esc_url( $dismiss ),
			esc_html__( 'Dismiss', 'quilio-product-options' )
		);
	}

	/**
	 * Handles the Dismiss link of the welcome notice.
	 */
	public function maybe_dismiss_notice(): void {
		if ( ! isset( $_GET['quilio_po_dismiss'] ) ) {
			return;
		}
		check_admin_referer( 'quilio_po_dismiss' );
		update_user_meta( get_current_user_id(), self::DISMISS_META, 1 );
		wp_safe_redirect( remove_query_arg( array( 'quilio_po_dismiss', '_wpnonce' ) ) );
		exit;
	}
}
