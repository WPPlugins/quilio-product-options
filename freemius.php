<?php
/**
 * Freemius SDK bootstrap (licensing and checkout of Quilio Product Options Pro).
 *
 * Only the public key and ids belong here; the secret key never goes into the code.
 *
 * @package Quilio\ProductOptions
 */

defined( 'ABSPATH' ) || exit;

/**
 * Product id in the Freemius dashboard.
 */
const QUILIO_PO_FS_ID = '45462';

/**
 * Public key of the product in the Freemius dashboard (Settings → Keys). Empty: licensing is off.
 */
const QUILIO_PO_FS_PUBLIC_KEY = 'pk_2456c96229c6cde86deda1a87d758';

if ( '' !== QUILIO_PO_FS_PUBLIC_KEY && file_exists( __DIR__ . '/vendor/freemius/wordpress-sdk/start.php' ) ) {
	// Usually already loaded by the Composer autoloader (the SDK lists start.php in autoload.files).
	require_once __DIR__ . '/vendor/freemius/wordpress-sdk/start.php';
}

// Without the SDK (e.g. start.php ran before WordPress, as in unit tests) licensing stays off.
if ( '' !== QUILIO_PO_FS_PUBLIC_KEY && function_exists( 'fs_dynamic_init' ) && ! function_exists( 'quilio_po_fs' ) ) {

	/**
	 * Freemius instance of the plugin.
	 *
	 * @return Freemius
	 */
	function quilio_po_fs() {
		global $quilio_po_fs;

		if ( ! isset( $quilio_po_fs ) ) {
			$quilio_po_fs = fs_dynamic_init(
				array(
					'id'                  => QUILIO_PO_FS_ID,
					'slug'                => 'quilio-product-options',
					'premium_slug'        => 'quilio-product-options-pro',
					'type'                => 'plugin',
					'public_key'          => QUILIO_PO_FS_PUBLIC_KEY,
					'is_premium'          => false,
					'premium_suffix'      => 'Pro',
					'has_premium_version' => true,
					'has_addons'          => false,
					'has_paid_plans'      => true,
					'is_org_compliant'    => true,
					// No opt-in screen and no usage tracking for free users.
					'anonymous_mode'      => true,
					// Freemius pages are opened from the plugin screen, not added to the Products menu.
					'menu'                => array(
						'slug'        => 'quilio-product-options',
						'parent'      => array( 'slug' => 'edit.php?post_type=product' ),
						'account'     => false,
						'pricing'     => false,
						'contact'     => false,
						'support'     => false,
						'affiliation' => false,
						'addons'      => false,
					),
				)
			);
		}

		return $quilio_po_fs;
	}

	quilio_po_fs();
	// Freemius owns the uninstall hook of the plugin, so the cleanup runs after it.
	quilio_po_fs()->add_action( 'after_uninstall', array( \Quilio\ProductOptions\Uninstaller::class, 'run' ) );

	// anonymous_mode only hides the Freemius notices: until the connection is skipped, the SDK
	// still replaces the plugin page with its opt-in screen. The free version never asks, so the
	// connection is skipped right away. This is stored on the site only; nothing is sent.
	if ( is_admin() && ! quilio_po_fs()->is_premium() && ! quilio_po_fs()->is_registered() && ! quilio_po_fs()->is_anonymous() ) {
		quilio_po_fs()->skip_connection( fs_is_network_admin() );
	}

	do_action( 'quilio_po_fs_loaded' );

	/**
	 * Removes the "Opt In" link of Freemius from the Plugins screen: Quilio Product Options collects no usage data.
	 *
	 * @param array<string, string> $links Action links.
	 * @return array<string, string>
	 */
	function quilio_po_remove_opt_in_link( $links ) {
		unset( $links['opt-in-or-opt-out quilio-product-options'] );
		return $links;
	}
	add_filter( 'plugin_action_links_' . plugin_basename( QUILIO_PO_FILE ), 'quilio_po_remove_opt_in_link', PHP_INT_MAX );
	add_filter( 'network_admin_plugin_action_links_' . plugin_basename( QUILIO_PO_FILE ), 'quilio_po_remove_opt_in_link', PHP_INT_MAX );
}
