<?php
/**
 * One-time review request after the plugin helped.
 *
 * @package Quilio\ProductOptions
 */

namespace Quilio\ProductOptions;

defined( 'ABSPATH' ) || exit;

/**
 * Counts products sold with options and asks for a review once, on the plugin page only.
 */
class Review {

	const OPTION = 'quilio_po_review';

	/**
	 * Products sold with options before the request is shown.
	 */
	const THRESHOLD = 10;

	/**
	 * Where reviews are written.
	 */
	const URL = 'https://wordpress.org/support/plugin/quilio-product-options/reviews/#new-post';

	/**
	 * Registers hooks.
	 */
	public static function register(): void {
		add_action(
			'woocommerce_checkout_create_order_line_item',
			static function ( $item, $key, $cart_item ) {
				if ( ! empty( $cart_item['quilio_po']['rows'] ) ) {
					self::record( 1 );
				}
			},
			20,
			3
		);
	}

	/**
	 * Stored state.
	 *
	 * @return array{sold: int, dismissed: bool}
	 */
	private static function state(): array {
		$state = get_option( self::OPTION, array() );
		$state = is_array( $state ) ? $state : array();
		return array(
			'sold'      => (int) ( $state['sold'] ?? 0 ),
			'dismissed' => ! empty( $state['dismissed'] ),
		);
	}

	/**
	 * Counts products sold with options.
	 *
	 * @param int $count Products.
	 */
	public static function record( int $count ): void {
		$state = self::state();
		if ( $state['dismissed'] || $count < 1 ) {
			return;
		}
		$state['sold'] += $count;
		update_option( self::OPTION, $state, false );
	}

	/**
	 * Whether to show the request.
	 */
	public static function should_ask(): bool {
		$state = self::state();

		/**
		 * Filters whether the plugin page asks for a review.
		 *
		 * @param bool $ask     Whether to ask.
		 * @param int  $cleaned Number of products sold with options.
		 */
		return (bool) apply_filters( 'quilio_po/ask_for_review', ! $state['dismissed'] && $state['sold'] >= self::THRESHOLD, $state['sold'] );
	}

	/**
	 * Number of products sold with options.
	 */
	public static function cleaned(): int {
		return self::state()['sold'];
	}

	/**
	 * Never asks again.
	 */
	public static function dismiss(): void {
		$state              = self::state();
		$state['dismissed'] = true;
		update_option( self::OPTION, $state, false );
	}
}
