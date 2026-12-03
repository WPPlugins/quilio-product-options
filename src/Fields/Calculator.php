<?php
/**
 * Visibility and prices of fields.
 *
 * @package Quilio\ProductOptions
 */

namespace Quilio\ProductOptions\Fields;

defined( 'ABSPATH' ) || exit;

/**
 * The server side twin of the product page script: which fields are visible for the given
 * answers, and what the chosen options cost. The cart trusts only this, never the browser.
 */
class Calculator {

	/**
	 * Ids of fields that are visible for the given values (conditions applied, in chains too).
	 *
	 * @param array<int, array<string, mixed>> $fields Fields of one group.
	 * @param array<string, mixed>             $values Values by field id.
	 * @return array<string, true>
	 */
	public static function visible( array $fields, array $values ): array {
		$visible = array();
		foreach ( $fields as $field ) {
			$visible[ $field['id'] ] = true;
		}
		// A field hidden by a condition hides the fields that depend on it: repeat until stable.
		for ( $pass = 0; $pass < 10; $pass++ ) {
			$changed = false;
			foreach ( $fields as $field ) {
				$shown = self::shown( $field, $values, $visible );
				if ( isset( $visible[ $field['id'] ] ) !== $shown ) {
					$changed = true;
					if ( $shown ) {
						$visible[ $field['id'] ] = true;
					} else {
						unset( $visible[ $field['id'] ] );
					}
				}
			}
			if ( ! $changed ) {
				break;
			}
		}
		return $visible;
	}

	/**
	 * Whether the conditions of a field let it show.
	 *
	 * @param array<string, mixed> $field   Field.
	 * @param array<string, mixed> $values  Values by field id.
	 * @param array<string, true>  $visible Fields visible so far.
	 */
	private static function shown( array $field, array $values, array $visible ): bool {
		$conditions = $field['conditions'];
		if ( empty( $conditions['enabled'] ) || empty( $conditions['rules'] ) ) {
			return true;
		}
		$results = array();
		foreach ( $conditions['rules'] as $rule ) {
			// A hidden field counts as empty.
			$value     = isset( $visible[ $rule['field'] ] ) ? ( $values[ $rule['field'] ] ?? '' ) : '';
			$results[] = self::test( $value, $rule['operator'], $rule['value'] );
		}
		$met = 'any' === $conditions['match'] ? in_array( true, $results, true ) : ! in_array( false, $results, true );
		return 'hide' === $conditions['action'] ? ! $met : $met;
	}

	/**
	 * One condition.
	 *
	 * @param mixed  $value    Answer (string or list for checkboxes).
	 * @param string $operator Operator.
	 * @param string $expected Value from the condition.
	 */
	public static function test( $value, string $operator, string $expected ): bool {
		$list  = is_array( $value ) ? array_map( 'strval', $value ) : ( '' === (string) $value ? array() : array( (string) $value ) );
		$text  = implode( ', ', $list );
		$lower = static function ( string $s ): string {
			return mb_strtolower( trim( $s ), 'UTF-8' );
		};
		switch ( $operator ) {
			case 'empty':
				return ! $list;
			case 'not_empty':
				return (bool) $list;
			case 'is':
				return in_array( $lower( $expected ), array_map( $lower, $list ), true );
			case 'is_not':
				return ! in_array( $lower( $expected ), array_map( $lower, $list ), true );
			case 'contains':
				return '' !== $expected && false !== mb_strpos( $lower( $text ), $lower( $expected ), 0, 'UTF-8' );
			case 'gt':
				return is_numeric( $text ) && is_numeric( $expected ) && (float) $text > (float) $expected;
			case 'lt':
				return is_numeric( $text ) && is_numeric( $expected ) && (float) $text < (float) $expected;
		}
		return false;
	}

	/**
	 * Price of the answer to one field.
	 *
	 * @param array<string, mixed> $field  Field.
	 * @param mixed                $value  Answer: option ids for option fields, text otherwise.
	 * @param float                $base   Product price (one item, without options).
	 * @param array<string, mixed> $values All answers of the group (for formulas).
	 * @param int                  $qty    Quantity.
	 * @return array{item: float, line: float} Added to each item, and once to the cart line.
	 */
	public static function price( array $field, $value, float $base, array $values = array(), int $qty = 1 ): array {
		$amount = 0.0;
		$types  = Schema::types();
		$type   = $types[ $field['type'] ] ?? null;

		if ( $type && $type['options'] && ! $type['prices'] ) {
			// Choices without a price of their own (Pro: add-on products are cart lines of their own).
			$amount = 0.0;
		} elseif ( $type && $type['options'] ) {
			$chosen = is_array( $value ) ? $value : ( '' === (string) $value ? array() : array( (string) $value ) );
			foreach ( $field['options'] as $option ) {
				if ( in_array( $option['id'], $chosen, true ) ) {
					$amount += 'percent' === $option['priceType'] ? $base * $option['price'] / 100 : $option['price'];
				}
			}
		} elseif ( 'formula' === $field['priceType'] ) {
			/**
			 * Filters the price of a calculated field (Pro).
			 *
			 * @param float $amount Price.
			 * @param array $field  Field.
			 * @param array $values Answers of the group.
			 * @param float $base   Product price.
			 * @param int   $qty    Quantity.
			 */
			$amount = (float) apply_filters( 'quilio_po/formula_price', 0.0, $field, $values, $base, $qty );
		} else {
			$text = is_array( $value ) ? implode( ', ', $value ) : (string) $value;
			if ( '' !== trim( $text ) ) {
				switch ( $field['priceType'] ) {
					case 'percent':
						$amount = $base * $field['price'] / 100;
						break;
					case 'per_char':
						$amount = mb_strlen( (string) preg_replace( '/\s+/u', '', self::plain( $text ) ), 'UTF-8' ) * $field['price'];
						break;
					case 'per_unit':
						$amount = is_numeric( $text ) ? (float) $text * $field['price'] : 0.0;
						break;
					default:
						$amount = $field['price'];
				}
			}
		}

		$amount = round( $amount, wc_get_price_decimals() + 2 );
		return 'line' === $field['priceMode'] ? array(
			'item' => 0.0,
			'line' => $amount,
		) : array(
			'item' => $amount,
			'line' => 0.0,
		);
	}

	/**
	 * Text as the shopper sees it: sanitize_text_field() keeps a typed "<" as "&lt;", which counts as one character.
	 *
	 * @param string $text Sanitized text.
	 */
	public static function plain( string $text ): string {
		return wp_specialchars_decode( $text, ENT_QUOTES );
	}

	/**
	 * Readable answer: option labels for option fields, the text otherwise.
	 *
	 * @param array<string, mixed> $field Field.
	 * @param mixed                $value Answer.
	 */
	public static function display( array $field, $value ): string {
		$types = Schema::types();
		if ( ! empty( $types[ $field['type'] ]['options'] ) ) {
			$chosen = is_array( $value ) ? $value : array( (string) $value );
			$labels = array();
			foreach ( $field['options'] as $option ) {
				if ( in_array( $option['id'], $chosen, true ) ) {
					$labels[] = $option['label'];
				}
			}
			return implode( ', ', $labels );
		}
		if ( 'toggle' === $field['type'] ) {
			return '' !== (string) $value ? __( 'Yes', 'quilio-product-options' ) : '';
		}
		if ( 'file' === $field['type'] ) {
			// Stored as "name|private token": shoppers see the name only.
			return explode( '|', is_array( $value ) ? '' : (string) $value )[0];
		}
		if ( 'date' === $field['type'] && '' !== (string) $value ) {
			$time = strtotime( (string) $value );
			return $time ? date_i18n( (string) get_option( 'date_format' ), $time ) : (string) $value;
		}
		return is_array( $value ) ? implode( ', ', $value ) : (string) $value;
	}
}
