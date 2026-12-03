<?php
/**
 * Option prices in the shopper's currency (currency switcher plugins).
 *
 * @package Quilio\ProductOptions
 */

namespace Quilio\ProductOptions;

defined( 'ABSPATH' ) || exit;

/**
 * Option prices are entered in the shop currency. Currency switchers convert product prices
 * when WooCommerce reads them, so the cart line (product + options, in the shop currency) is
 * converted by the switcher; amounts the plugin shows by itself are converted here.
 * Supported: FOX (WOOCS), CURCY, WPML WooCommerce Multilingual, Aelia; others through the
 * "quilio_po/convert_price" filter.
 */
class Currency {

	/**
	 * An amount in the shop currency, in the currency the shopper sees.
	 *
	 * @param float $amount Amount in the shop currency.
	 */
	public static function convert( float $amount ): float {
		if ( 0.0 === $amount ) {
			return 0.0;
		}
		$converted = $amount;
		if ( function_exists( 'wmc_get_price' ) ) {
			// CURCY.
			$converted = (float) wmc_get_price( $amount );
		} elseif ( has_filter( 'woocs_exchange_value' ) ) {
			// FOX (WOOCS).
			$converted = (float) apply_filters( 'woocs_exchange_value', $amount ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- FOX's own hook.
		} elseif ( has_filter( 'wcml_raw_price_amount' ) ) {
			// WPML WooCommerce Multilingual.
			$converted = (float) apply_filters( 'wcml_raw_price_amount', $amount ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WCML's own hook.
		} elseif ( has_filter( 'wc_aelia_cs_convert' ) ) {
			// Aelia Currency Switcher.
			$converted = (float) apply_filters( 'wc_aelia_cs_convert', $amount, get_option( 'woocommerce_currency' ), get_woocommerce_currency() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Aelia's own hook.
		}

		/**
		 * Filters an option price converted to the shopper's currency.
		 *
		 * @param float $converted Converted amount.
		 * @param float $amount    Amount in the shop currency.
		 */
		return (float) apply_filters( 'quilio_po/convert_price', $converted, $amount );
	}

	/**
	 * Exchange rate from the shop currency to the shopper's currency (1 when there is none).
	 */
	public static function rate(): float {
		// A large amount, so rounding to the currency's decimals doesn't distort the rate.
		$rate = self::convert( 10000.0 ) / 10000.0;
		return $rate > 0 ? $rate : 1.0;
	}
}
