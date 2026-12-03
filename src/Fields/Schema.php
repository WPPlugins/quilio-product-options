<?php
/**
 * Field types and the clean form of a group.
 *
 * @package Quilio\ProductOptions
 */

namespace Quilio\ProductOptions\Fields;

defined( 'ABSPATH' ) || exit;

/**
 * Knows every field type and turns any input into a valid group: unknown keys are dropped,
 * values are typed and limited. Everything stored and everything rendered went through here.
 */
class Schema {

	const MAX_FIELDS     = 100;
	const MAX_OPTIONS    = 100;
	const MAX_CONDITIONS = 10;

	/**
	 * Price types: a fixed amount, a percent of the product price, an amount per character
	 * (text), an amount per unit (number), or a formula (Pro).
	 */
	const PRICE_TYPES = array( 'flat', 'percent', 'per_char', 'per_unit', 'formula' );

	/**
	 * Operators of conditional logic.
	 */
	const OPERATORS = array( 'is', 'is_not', 'empty', 'not_empty', 'contains', 'gt', 'lt' );

	/**
	 * Field types by key: label, whether it has a list of options, which price types fit, Pro only.
	 *
	 * @return array<string, array{label: string, options: bool, prices: string[], input: bool, pro: bool}>
	 */
	public static function types(): array {
		$types = array(
			'text'       => array(
				'label'   => __( 'Text', 'quilio-product-options' ),
				'options' => false,
				'prices'  => array( 'flat', 'percent', 'per_char' ),
				'input'   => true,
				'pro'     => false,
			),
			'textarea'   => array(
				'label'   => __( 'Text area', 'quilio-product-options' ),
				'options' => false,
				'prices'  => array( 'flat', 'percent', 'per_char' ),
				'input'   => true,
				'pro'     => false,
			),
			'number'     => array(
				'label'   => __( 'Number', 'quilio-product-options' ),
				'options' => false,
				'prices'  => array( 'flat', 'percent', 'per_unit' ),
				'input'   => true,
				'pro'     => false,
			),
			'select'     => array(
				'label'   => __( 'Dropdown', 'quilio-product-options' ),
				'options' => true,
				'prices'  => array( 'flat', 'percent' ),
				'input'   => true,
				'pro'     => false,
			),
			'radio'      => array(
				'label'   => __( 'Radio buttons', 'quilio-product-options' ),
				'options' => true,
				'prices'  => array( 'flat', 'percent' ),
				'input'   => true,
				'pro'     => false,
			),
			'checkboxes' => array(
				'label'   => __( 'Checkboxes', 'quilio-product-options' ),
				'options' => true,
				'prices'  => array( 'flat', 'percent' ),
				'input'   => true,
				'pro'     => false,
			),
			'toggle'     => array(
				'label'   => __( 'Single checkbox', 'quilio-product-options' ),
				'options' => false,
				'prices'  => array( 'flat', 'percent' ),
				'input'   => true,
				'pro'     => false,
			),
			'date'       => array(
				'label'   => __( 'Date', 'quilio-product-options' ),
				'options' => false,
				'prices'  => array( 'flat', 'percent' ),
				'input'   => true,
				'pro'     => false,
			),
			'heading'    => array(
				'label'   => __( 'Heading', 'quilio-product-options' ),
				'options' => false,
				'prices'  => array(),
				'input'   => false,
				'pro'     => false,
			),
			'paragraph'  => array(
				'label'   => __( 'Paragraph', 'quilio-product-options' ),
				'options' => false,
				'prices'  => array(),
				'input'   => false,
				'pro'     => false,
			),
			'swatches'   => array(
				'label'   => __( 'Color swatches', 'quilio-product-options' ),
				'options' => true,
				'prices'  => array( 'flat', 'percent' ),
				'input'   => true,
				'pro'     => true,
			),
			'images'     => array(
				'label'   => __( 'Image choices', 'quilio-product-options' ),
				'options' => true,
				'prices'  => array( 'flat', 'percent' ),
				'input'   => true,
				'pro'     => true,
			),
			'file'       => array(
				'label'   => __( 'File upload', 'quilio-product-options' ),
				'options' => false,
				'prices'  => array( 'flat', 'percent' ),
				'input'   => true,
				'pro'     => true,
			),
			'products'   => array(
				'label'   => __( 'Add-on products', 'quilio-product-options' ),
				'options' => true,
				'prices'  => array(),
				'input'   => true,
				'pro'     => true,
			),
			'formula'    => array(
				'label'   => __( 'Price calculation', 'quilio-product-options' ),
				'options' => false,
				'prices'  => array( 'formula' ),
				'input'   => false,
				'pro'     => true,
			),
		);

		/**
		 * Filters the field types.
		 *
		 * @param array $types Field types.
		 */
		return (array) apply_filters( 'quilio_po/field_types', $types );
	}

	/**
	 * Whether a field type takes several choices.
	 *
	 * @param string $type Field type.
	 */
	public static function multiple( string $type ): bool {
		return in_array( $type, array( 'checkboxes', 'products' ), true );
	}

	/**
	 * Field types that work on this site (Pro types only with an active license).
	 *
	 * @return string[]
	 */
	public static function available_types(): array {
		$pro = \Quilio\ProductOptions\Licensing::is_pro();
		$out = array();
		foreach ( self::types() as $key => $type ) {
			if ( ! $type['pro'] || $pro ) {
				$out[] = $key;
			}
		}
		return $out;
	}

	/**
	 * Clean list of fields.
	 *
	 * @param mixed $fields Input.
	 * @return array<int, array<string, mixed>>
	 */
	public static function fields( $fields ): array {
		if ( ! is_array( $fields ) ) {
			return array();
		}
		$types = self::types();
		$clean = array();
		$ids   = array();
		foreach ( array_slice( array_values( $fields ), 0, self::MAX_FIELDS ) as $field ) {
			if ( ! is_array( $field ) || ! isset( $types[ $field['type'] ?? '' ] ) ) {
				continue;
			}
			$field = self::field( $field, $types[ $field['type'] ] );
			// Ids must be unique inside a group: they are the names of the inputs.
			while ( isset( $ids[ $field['id'] ] ) ) {
				$field['id'] = self::new_id();
			}
			$ids[ $field['id'] ] = true;
			$clean[]             = $field;
		}

		// Conditions may only point at fields of the same group.
		foreach ( $clean as $i => $field ) {
			$clean[ $i ]['conditions']['rules'] = array_values(
				array_filter(
					$field['conditions']['rules'],
					static function ( $rule ) use ( $ids, $field ) {
						return isset( $ids[ $rule['field'] ] ) && $rule['field'] !== $field['id'];
					}
				)
			);
		}
		return $clean;
	}

	/**
	 * One clean field.
	 *
	 * @param array<string, mixed>                                                          $field Input.
	 * @param array{label: string, options: bool, prices: string[], input: bool, pro: bool} $type  Type.
	 * @return array<string, mixed>
	 */
	private static function field( array $field, array $type ): array {
		$price_type = (string) ( $field['priceType'] ?? 'flat' );
		$clean      = array(
			'id'          => self::id( $field['id'] ?? '' ),
			'type'        => (string) $field['type'],
			'label'       => self::text( $field['label'] ?? '', 200 ),
			'description' => self::html( $field['description'] ?? '' ),
			'required'    => ! empty( $field['required'] ) && $type['input'],
			'placeholder' => self::text( $field['placeholder'] ?? '', 200 ),
			'default'     => self::text( $field['default'] ?? '', 500 ),
			'min'         => self::number_or_null( $field['min'] ?? null ),
			'max'         => self::number_or_null( $field['max'] ?? null ),
			'step'        => self::number_or_null( $field['step'] ?? null ),
			'className'   => sanitize_html_class( (string) ( $field['className'] ?? '' ) ),
			'price'       => self::amount( $field['price'] ?? 0 ),
			'priceType'   => in_array( $price_type, $type['prices'], true ) ? $price_type : ( $type['prices'][0] ?? 'flat' ),
			'priceMode'   => 'line' === ( $field['priceMode'] ?? '' ) ? 'line' : 'item',
			'formula'     => self::formula( $field['formula'] ?? '' ),
			'options'     => array(),
			'conditions'  => self::conditions( $field['conditions'] ?? array() ),
			'hideLabel'   => ! empty( $field['hideLabel'] ),
		);

		if ( $type['options'] ) {
			$options = is_array( $field['options'] ?? null ) ? $field['options'] : array();
			$seen    = array();
			foreach ( array_slice( array_values( $options ), 0, self::MAX_OPTIONS ) as $option ) {
				if ( ! is_array( $option ) ) {
					continue;
				}
				$label = self::text( $option['label'] ?? '', 200 );
				if ( '' === $label ) {
					continue;
				}
				$option_price_type = (string) ( $option['priceType'] ?? 'flat' );
				// Two choices with one id would both be charged when one is chosen.
				$option_id = self::id( $option['id'] ?? '' );
				while ( isset( $seen[ $option_id ] ) ) {
					$option_id = self::new_id();
				}
				$seen[ $option_id ] = true;
				$clean['options'][] = array(
					'id'        => $option_id,
					'label'     => $label,
					'price'     => self::amount( $option['price'] ?? 0 ),
					'priceType' => in_array( $option_price_type, array( 'flat', 'percent' ), true ) ? $option_price_type : 'flat',
					'default'   => ! empty( $option['default'] ),
					'color'     => (string) ( sanitize_hex_color( (string) ( $option['color'] ?? '' ) ) ?? '' ),
					'product'   => absint( $option['product'] ?? 0 ),
					'image'     => absint( $option['image'] ?? 0 ),
				);
			}
		}
		return $clean;
	}

	/**
	 * Clean conditional logic.
	 *
	 * @param mixed $input Input.
	 * @return array{enabled: bool, action: string, match: string, rules: array<int, array{field: string, operator: string, value: string}>}
	 */
	private static function conditions( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$rules = array();
		foreach ( array_slice( (array) ( $input['rules'] ?? array() ), 0, self::MAX_CONDITIONS ) as $rule ) {
			if ( ! is_array( $rule ) ) {
				continue;
			}
			$operator = (string) ( $rule['operator'] ?? 'is' );
			$rules[]  = array(
				'field'    => self::id( $rule['field'] ?? '', false ),
				'operator' => in_array( $operator, self::OPERATORS, true ) ? $operator : 'is',
				'value'    => self::text( $rule['value'] ?? '', 200 ),
			);
		}
		return array(
			'enabled' => ! empty( $input['enabled'] ) && $rules,
			'action'  => 'hide' === ( $input['action'] ?? '' ) ? 'hide' : 'show',
			'match'   => 'any' === ( $input['match'] ?? '' ) ? 'any' : 'all',
			'rules'   => $rules,
		);
	}

	/**
	 * A stable id: letters, digits, dashes, underscores.
	 *
	 * @param mixed $value  Input.
	 * @param bool  $create Create a new id when the input is empty.
	 */
	public static function id( $value, bool $create = true ): string {
		$id = substr( (string) preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $value ) ), 0, 40 );
		return '' === $id && $create ? self::new_id() : $id;
	}

	/**
	 * A new random id.
	 */
	public static function new_id(): string {
		return 'f' . strtolower( wp_generate_password( 8, false ) );
	}

	/**
	 * Plain text.
	 *
	 * @param mixed $value Input.
	 * @param int   $max   Characters at most.
	 */
	private static function text( $value, int $max ): string {
		return mb_substr( sanitize_text_field( is_scalar( $value ) ? (string) $value : '' ), 0, $max, 'UTF-8' );
	}

	/**
	 * Short HTML (links, emphasis) for descriptions.
	 *
	 * @param mixed $value Input.
	 */
	private static function html( $value ): string {
		$html = wp_kses(
			is_scalar( $value ) ? (string) $value : '',
			array(
				'a'      => array(
					'href'   => true,
					'target' => true,
					'rel'    => true,
				),
				'strong' => array(),
				'em'     => array(),
				'br'     => array(),
			)
		);
		return mb_substr( $html, 0, 1000, 'UTF-8' );
	}

	/**
	 * A price amount (may be negative: discounts).
	 *
	 * @param mixed $value Input.
	 */
	private static function amount( $value ): float {
		$value = is_string( $value ) ? str_replace( ',', '.', $value ) : $value;
		return is_numeric( $value ) ? round( max( -1000000, min( 1000000, (float) $value ) ), 4 ) : 0.0;
	}

	/**
	 * A number or null when empty.
	 *
	 * @param mixed $value Input.
	 */
	private static function number_or_null( $value ): ?float {
		if ( null === $value || '' === $value ) {
			return null;
		}
		$value = is_string( $value ) ? str_replace( ',', '.', $value ) : $value;
		return is_numeric( $value ) ? (float) $value : null;
	}

	/**
	 * A formula: only characters the calculator understands.
	 *
	 * @param mixed $value Input.
	 */
	private static function formula( $value ): string {
		$value = is_scalar( $value ) ? (string) $value : '';
		return substr( (string) preg_replace( '/[^a-z0-9_{}().,+\-*\/^\s]/i', '', $value ), 0, 500 );
	}
}
