<?php
/**
 * Pro license state.
 *
 * @package Quilio\ProductOptions
 */

namespace Quilio\ProductOptions;

defined( 'ABSPATH' ) || exit;

/**
 * Answers "is Pro active?" and builds the links to buy and manage Pro.
 */
class Licensing {

	/**
	 * Freemius checkout of Pro. The pricing page of the SDK is not used: it exists only while Freemius is not in
	 * activation mode and only for administrators, so the link could lead to "page not found"; it also loads
	 * third-party scripts into wp-admin.
	 */
	const CHECKOUT_URL = 'https://checkout.freemius.com/plugin/45462/plan/80060/';

	/**
	 * Whether the Pro features may run: the Pro build is installed and the license is active.
	 */
	public static function is_pro(): bool {
		$active = self::has_pro_code() && function_exists( 'quilio_po_fs' ) && quilio_po_fs()->can_use_premium_code();

		/**
		 * Filters whether Quilio Product Options Pro is active.
		 *
		 * @param bool $active Whether Pro is active.
		 */
		return (bool) apply_filters( 'quilio_po/is_pro', $active );
	}

	/**
	 * Whether the Pro code is part of this installation (absent from the free version on wordpress.org).
	 */
	public static function has_pro_code(): bool {
		return file_exists( QUILIO_PO_DIR . 'pro__premium_only.php' );
	}

	/**
	 * Where to buy Pro.
	 */
	public static function upgrade_url(): string {
		return self::CHECKOUT_URL;
	}

	/**
	 * Where to manage the license (empty when licensing is not set up).
	 */
	public static function account_url(): string {
		return function_exists( 'quilio_po_fs' ) ? (string) quilio_po_fs()->get_account_url() : '';
	}

	/**
	 * Whether the Pro build still needs a license key (Freemius has no account for this site yet).
	 */
	public static function needs_activation(): bool {
		return self::has_pro_code() && function_exists( 'quilio_po_fs' ) && ! quilio_po_fs()->is_registered();
	}

	/**
	 * CSS classes that make a link open the license activation dialog of Freemius.
	 */
	public static function activation_class(): string {
		return self::needs_activation() && function_exists( 'quilio_po_fs' ) ? 'activate-license-trigger ' . quilio_po_fs()->get_unique_affix() : '';
	}

	/**
	 * Prints the license activation dialog of Freemius (on our admin page; Freemius adds it to Plugins itself).
	 */
	public static function print_activation_dialog(): void {
		if ( self::needs_activation() && function_exists( 'quilio_po_fs' ) ) {
			quilio_po_fs()->_add_license_activation_dialog_box();
		}
	}

	/**
	 * Data for the admin script.
	 *
	 * @return array<string, mixed>
	 */
	public static function script_data(): array {
		return array(
			'active'     => self::is_pro(),
			'installed'  => self::has_pro_code(),
			'upgradeUrl' => self::upgrade_url(),
			'accountUrl' => self::needs_activation() ? '' : self::account_url(),
			// Opens the license dialog instead of a page: the account page exists only after activation.
			'activate'   => self::activation_class(),
		);
	}
}
