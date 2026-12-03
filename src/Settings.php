<?php
/**
 * Plugin settings.
 *
 * @package Quilio\ProductOptions
 */

namespace Quilio\ProductOptions;

defined( 'ABSPATH' ) || exit;

/**
 * Reads and writes the single settings option.
 */
class Settings {

	const OPTION = 'quilio_po_settings';

	/**
	 * Per-request cache.
	 *
	 * @var array<string, mixed>|null
	 */
	private static $cache = null;

	/**
	 * Default values.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			// Price next to each option ("Gift wrap (+$5)").
			'show_option_prices'  => true,
			// "Options total" and "Total" under the fields, updated as the shopper chooses.
			'show_totals'         => true,
			// Price of each answer in the cart and checkout.
			'show_prices_in_cart' => true,
			'keep_data'           => false,
		);
	}

	/**
	 * All settings merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function all(): array {
		if ( null === self::$cache ) {
			$stored      = get_option( self::OPTION, array() );
			self::$cache = array_merge( self::defaults(), is_array( $stored ) ? $stored : array() );
		}
		return self::$cache;
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting name.
	 * @return mixed
	 */
	public static function get( string $key ) {
		$all = self::all();
		return $all[ $key ] ?? null;
	}

	/**
	 * Sanitizes and saves settings. Unknown keys are dropped.
	 *
	 * @param array<string, mixed> $input Raw input.
	 * @return array<string, mixed> Saved settings.
	 */
	public static function update( array $input ): array {
		$settings = self::all();
		foreach ( array_keys( self::defaults() ) as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$settings[ $key ] = (bool) rest_sanitize_boolean( (string) $input[ $key ] );
			}
		}
		update_option( self::OPTION, $settings, true );
		self::$cache = null;
		return self::all();
	}

	/**
	 * Clears the per-request cache.
	 */
	public static function flush(): void {
		self::$cache = null;
	}
}
