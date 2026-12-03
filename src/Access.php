<?php
/**
 * Who may edit product options.
 *
 * @package Quilio\ProductOptions
 */

namespace Quilio\ProductOptions;

defined( 'ABSPATH' ) || exit;

/**
 * Shop managers and administrators edit option groups (the capability of WooCommerce settings).
 */
class Access {

	/**
	 * Capability needed to edit option groups and settings.
	 */
	public static function capability(): string {
		return 'manage_woocommerce';
	}

	/**
	 * Whether the current user may edit option groups.
	 */
	public static function can_use(): bool {
		return current_user_can( self::capability() );
	}

	/**
	 * Whether the current user may change the settings.
	 */
	public static function can_manage(): bool {
		return current_user_can( self::capability() );
	}
}
