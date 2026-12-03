<?php
/**
 * Cart, checkout and orders.
 *
 * @package Quilio\ProductOptions
 */

namespace Quilio\ProductOptions\Frontend;

use Quilio\ProductOptions\Currency;
use Quilio\ProductOptions\Fields\Calculator;
use Quilio\ProductOptions\Fields\Schema;
use Quilio\ProductOptions\Groups;
use Quilio\ProductOptions\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the answers from the add-to-cart request, checks them on the server, keeps them in the
 * cart item, prices them on every total and writes them into the order. Works with the classic
 * cart and with the Cart and Checkout blocks (they read the same item data).
 */
class Cart {

	const KEY = 'quilio_po';

	/**
	 * Order item meta with the raw answers (hidden: starts with an underscore).
	 */
	const ORDER_META = '_quilio_po_answers';

	/**
	 * Price before options of each cart product object seen in this request.
	 *
	 * @var array<int, array{0: float, 1: float}> Base price and the price set with options.
	 */
	private static $priced = array();

	/**
	 * Registers hooks.
	 */
	public static function register(): void {
		add_filter( 'woocommerce_add_to_cart_validation', array( self::class, 'validate' ), 10, 6 );
		add_filter( 'woocommerce_add_cart_item_data', array( self::class, 'add_item_data' ), 10, 3 );
		add_filter( 'woocommerce_get_item_data', array( self::class, 'item_data' ), 10, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( self::class, 'reprice' ), 20 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( self::class, 'order_item' ), 10, 3 );
		add_filter( 'woocommerce_order_again_cart_item_data', array( self::class, 'order_again' ), 10, 2 );

		// Products that need a choice open their page instead of adding to the cart from lists and blocks.
		add_filter( 'woocommerce_product_add_to_cart_url', array( self::class, 'loop_url' ), 20, 2 );
		add_filter( 'woocommerce_product_add_to_cart_text', array( self::class, 'loop_text' ), 20, 2 );
		add_filter( 'woocommerce_product_supports', array( self::class, 'supports' ), 20, 3 );
		add_filter( 'woocommerce_product_has_options', array( self::class, 'has_options' ), 20, 2 );
	}

	/**
	 * Our part of the posted form (unslashed; read() sanitizes every value).
	 *
	 * @return array<mixed>
	 */
	public static function posted(): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checks the add-to-cart request.
		if ( ! isset( $_POST[ self::KEY ] ) || ! is_array( $_POST[ self::KEY ] ) ) {
			return array();
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized field by field in read().
		return (array) wp_unslash( $_POST[ self::KEY ] );
	}

	/**
	 * Answers posted for a product, by group: sanitized, choices limited to the field's own options.
	 * Required fields, limits and numbers are checked later by errors().
	 *
	 * @param \WC_Product  $product Product.
	 * @param array<mixed> $posted  Our part of the form: answers by group id, then field id.
	 * @return array<int, array<string, mixed>> Answers by group id, then field id.
	 */
	public static function read( \WC_Product $product, array $posted ): array {
		$types   = Schema::types();
		$answers = array();
		foreach ( Groups::for_product( $product ) as $group ) {
			$values = array();
			$input  = isset( $posted[ $group['id'] ] ) && is_array( $posted[ $group['id'] ] ) ? $posted[ $group['id'] ] : array();
			foreach ( $group['fields'] as $field ) {
				$raw = $input[ $field['id'] ] ?? '';
				if ( ! empty( $types[ $field['type'] ]['options'] ) ) {
					// Choices: only ids of this field's own options are kept.
					$allowed                = array_map( 'strval', wp_list_pluck( $field['options'], 'id' ) );
					$chosen                 = array_map( 'sanitize_key', array_map( 'strval', array_filter( (array) $raw, 'is_scalar' ) ) );
					$chosen                 = array_values( array_intersect( $chosen, $allowed ) );
					$values[ $field['id'] ] = Schema::multiple( $field['type'] ) ? $chosen : (string) ( $chosen[0] ?? '' );
				} elseif ( is_array( $raw ) ) {
					$values[ $field['id'] ] = '';
				} elseif ( 'textarea' === $field['type'] ) {
					$values[ $field['id'] ] = sanitize_textarea_field( (string) $raw );
				} else {
					$values[ $field['id'] ] = sanitize_text_field( (string) $raw );
				}
			}
			$answers[ $group['id'] ] = $values;
		}
		return $answers;
	}

	/**
	 * Error messages for answers (empty when everything is fine).
	 *
	 * @param \WC_Product                      $product Product.
	 * @param array<int, array<string, mixed>> $answers Answers by group.
	 * @return string[]
	 */
	public static function errors( \WC_Product $product, array $answers ): array {
		$errors = array();
		$types  = Schema::types();
		foreach ( Groups::for_product( $product ) as $group ) {
			$values  = $answers[ $group['id'] ] ?? array();
			$visible = Calculator::visible( $group['fields'], $values );
			foreach ( $group['fields'] as $field ) {
				if ( ! isset( $visible[ $field['id'] ] ) || empty( $types[ $field['type'] ]['input'] ) ) {
					continue;
				}
				$error = self::field_error( $field, $values[ $field['id'] ] ?? '' );
				if ( '' !== $error ) {
					$errors[] = $error;
				}
			}
		}
		return $errors;
	}

	/**
	 * Error message for one answer, '' when valid.
	 *
	 * @param array<string, mixed> $field Field.
	 * @param mixed                $value Answer.
	 */
	private static function field_error( array $field, $value ): string {
		$label = '' !== $field['label'] ? $field['label'] : __( 'This option', 'quilio-product-options' );
		$empty = is_array( $value ) ? ! $value : '' === (string) $value;
		$types = Schema::types();

		if ( $empty ) {
			/* translators: %s: field label. */
			return $field['required'] ? sprintf( __( '%s is a required field.', 'quilio-product-options' ), $label ) : '';
		}

		if ( $types[ $field['type'] ]['options'] ) {
			$ids    = wp_list_pluck( $field['options'], 'id' );
			$chosen = is_array( $value ) ? $value : array( (string) $value );
			if ( array_diff( $chosen, $ids ) || ( ! Schema::multiple( $field['type'] ) && count( $chosen ) > 1 ) ) {
				/* translators: %s: field label. */
				return sprintf( __( 'Please choose a valid option for %s.', 'quilio-product-options' ), $label );
			}
			if ( Schema::multiple( $field['type'] ) ) {
				if ( null !== $field['min'] && count( $chosen ) < $field['min'] ) {
					/* translators: 1: field label, 2: number. */
					return sprintf( __( 'Please choose at least %2$d options for %1$s.', 'quilio-product-options' ), $label, (int) $field['min'] );
				}
				if ( null !== $field['max'] && count( $chosen ) > $field['max'] ) {
					/* translators: 1: field label, 2: number. */
					return sprintf( __( 'Please choose at most %2$d options for %1$s.', 'quilio-product-options' ), $label, (int) $field['max'] );
				}
			}
			return '';
		}

		$text = is_array( $value ) ? '' : (string) $value;
		switch ( $field['type'] ) {
			case 'number':
				if ( ! is_numeric( $text ) ) {
					/* translators: %s: field label. */
					return sprintf( __( '%s must be a number.', 'quilio-product-options' ), $label );
				}
				// Without limits set, numbers are 0 or more and not absurdly large (they can drive prices).
				$min = null !== $field['min'] ? (float) $field['min'] : 0.0;
				$max = null !== $field['max'] ? (float) $field['max'] : 1e9;
				if ( ! is_finite( (float) $text ) || (float) $text < $min || (float) $text > $max ) {
					/* translators: 1: field label, 2: minimum, 3: maximum. */
					return sprintf( __( '%1$s must be between %2$s and %3$s.', 'quilio-product-options' ), $label, wc_format_localized_decimal( (string) $min ), wc_format_localized_decimal( (string) $max ) );
				}
				return '';
			case 'text':
			case 'textarea':
				$length = mb_strlen( Calculator::plain( $text ), 'UTF-8' );
				if ( null !== $field['max'] && $length > $field['max'] ) {
					/* translators: 1: field label, 2: number of characters. */
					return sprintf( __( '%1$s can have at most %2$d characters.', 'quilio-product-options' ), $label, (int) $field['max'] );
				}
				if ( null !== $field['min'] && $length < $field['min'] ) {
					/* translators: 1: field label, 2: number of characters. */
					return sprintf( __( '%1$s needs at least %2$d characters.', 'quilio-product-options' ), $label, (int) $field['min'] );
				}
				return '';
			case 'date':
				$date = \DateTime::createFromFormat( '!Y-m-d', $text );
				if ( ! $date || $date->format( 'Y-m-d' ) !== $text ) {
					/* translators: %s: field label. */
					return sprintf( __( '%s must be a valid date.', 'quilio-product-options' ), $label );
				}
				return '';
		}

		/**
		 * Filters the error of a field type added by Pro or another plugin ('' when valid).
		 *
		 * @param string $error Error.
		 * @param array  $field Field.
		 * @param mixed  $value Answer.
		 */
		return (string) apply_filters( 'quilio_po/field_error', '', $field, $value );
	}

	/**
	 * Add-to-cart validation (classic form, AJAX and the Store API).
	 *
	 * @param bool  $passed     Whether earlier checks passed.
	 * @param int   $product_id Product id.
	 * @param int   $quantity   Quantity.
	 * @param int   $variation  Variation id.
	 * @param mixed $variations Variation attributes.
	 * @param mixed $item_data  Cart item data ("order again" passes the stored answers here).
	 * @return bool
	 */
	public static function validate( $passed, $product_id, $quantity = 1, $variation = 0, $variations = array(), $item_data = array() ) {
		$product = wc_get_product( $variation ? $variation : $product_id );
		if ( ! $passed || ! $product || ! Groups::for_product( $product ) ) {
			return $passed;
		}
		$errors = self::errors( $product, self::answers( $product, $item_data ) );
		foreach ( $errors as $error ) {
			wc_add_notice( esc_html( $error ), 'error' );
		}
		return $errors ? false : $passed;
	}

	/**
	 * Answers of an add to cart: stored ones ("order again") or the posted form.
	 *
	 * @param \WC_Product $product   Product.
	 * @param mixed       $item_data Cart item data.
	 * @return array<int, array<string, mixed>>
	 */
	public static function answers( \WC_Product $product, $item_data = array() ): array {
		if ( is_array( $item_data ) && isset( $item_data[ self::KEY ]['answers'] ) && is_array( $item_data[ self::KEY ]['answers'] ) ) {
			return $item_data[ self::KEY ]['answers'];
		}
		return self::read( $product, self::posted() );
	}

	/**
	 * Keeps the answers in the cart item.
	 *
	 * @param array<string, mixed> $data       Cart item data.
	 * @param int                  $product_id Product id.
	 * @param int                  $variation  Variation id.
	 * @return array<string, mixed>
	 */
	public static function add_item_data( $data, $product_id, $variation = 0 ) {
		$product = wc_get_product( $variation ? $variation : $product_id );
		// Add-on products (Pro) come with their parent's answers in the request: they have none.
		if ( ! $product || isset( $data['quilio_po_parent'] ) || ! Groups::for_product( $product ) ) {
			return $data;
		}
		$answers = self::read( $product, self::posted() );

		/**
		 * Filters the answers before they go to the cart (Pro stores uploaded files here).
		 *
		 * @param array       $answers Answers by group.
		 * @param \WC_Product $product Product.
		 */
		$answers = (array) apply_filters( 'quilio_po/cart_answers', $answers, $product );
		$rows    = self::rows( $product, $answers, (float) $product->get_price( 'edit' ) );
		if ( $rows ) {
			$data[ self::KEY ] = array(
				'answers' => $answers,
				'rows'    => $rows,
			);
		}
		return $data;
	}

	/**
	 * Visible answers with labels and prices, in display order.
	 *
	 * @param \WC_Product                      $product Product.
	 * @param array<int, array<string, mixed>> $answers Answers by group.
	 * @param float                            $base    Product price.
	 * @param int                              $qty     Quantity.
	 * @return array<int, array{group: int, field: string, label: string, value: string, item: float, line: float}>
	 */
	public static function rows( \WC_Product $product, array $answers, float $base, int $qty = 1 ): array {
		$rows  = array();
		$types = Schema::types();
		foreach ( Groups::for_product( $product ) as $group ) {
			$values  = $answers[ $group['id'] ] ?? array();
			$visible = Calculator::visible( $group['fields'], $values );
			// Hidden fields count as empty, for formulas too (they are not posted by the page).
			$values = array_intersect_key( $values, $visible );
			foreach ( $group['fields'] as $field ) {
				$value      = $values[ $field['id'] ] ?? '';
				$is_formula = 'formula' === $field['priceType'];
				if ( ! isset( $visible[ $field['id'] ] ) || ( empty( $types[ $field['type'] ]['input'] ) && ! $is_formula ) ) {
					continue;
				}
				$empty = is_array( $value ) ? ! $value : '' === (string) $value;
				if ( $empty && ! $is_formula ) {
					continue;
				}
				$price  = Calculator::price( $field, $value, $base, $values, $qty );
				$rows[] = array(
					'group' => (int) $group['id'],
					'field' => (string) $field['id'],
					'label' => '' !== $field['label'] ? $field['label'] : __( 'Option', 'quilio-product-options' ),
					'value' => $is_formula ? '' : Calculator::display( $field, $value ),
					'item'  => $price['item'],
					'line'  => $price['line'],
				);
			}
		}
		return $rows;
	}

	/**
	 * Shows the answers under the product in the cart, checkout and mini cart.
	 *
	 * @param array<int, array<string, mixed>> $item_data Item data.
	 * @param array<string, mixed>             $cart_item Cart item.
	 * @return array<int, array<string, mixed>>
	 */
	public static function item_data( $item_data, $cart_item ) {
		if ( empty( $cart_item[ self::KEY ]['rows'] ) ) {
			return $item_data;
		}
		$product = $cart_item['data'] ?? null;
		foreach ( $cart_item[ self::KEY ]['rows'] as $row ) {
			$value = $row['value'];
			$cost  = (float) $row['item'] + (float) $row['line'];
			if ( '' === $value && ( 0.0 === $cost || ! $product instanceof \WC_Product ) ) {
				continue;
			}
			if ( '' === $value ) {
				// A calculated price: the amount is the answer.
				$value = wp_strip_all_tags(
					wc_price(
						wc_get_price_to_display(
							$product,
							array(
								'price'           => Currency::convert( $cost ),
								'display_context' => 'cart',
							)
						)
					)
				);
			} elseif ( Settings::get( 'show_prices_in_cart' ) && 0.0 !== $cost && $product instanceof \WC_Product ) {
				$once   = 0.0 === (float) $row['item'] ? ' ' . __( 'once', 'quilio-product-options' ) : '';
				$value .= ' (' . ( $cost > 0 ? '+' : '−' ) . wp_strip_all_tags(
					wc_price(
						abs(
							wc_get_price_to_display(
								$product,
								array(
									'price'           => Currency::convert( abs( $cost ) ),
									'display_context' => 'cart',
								)
							)
						)
					)
				) . $once . ')';
			}
			$item_data[] = array(
				'key'     => $row['label'],
				'value'   => $value,
				'display' => esc_html( $value ),
				'raw_key' => 'quilio_po_' . $row['field'],
			);
		}
		return $item_data;
	}

	/**
	 * Adds the price of the options to every cart line, from the stored answers and the current
	 * field settings (prices are never taken from the browser).
	 *
	 * @param \WC_Cart $cart Cart.
	 */
	public static function reprice( $cart ): void {
		if ( ! $cart instanceof \WC_Cart ) {
			return;
		}
		foreach ( $cart->get_cart() as $key => $cart_item ) {
			if ( empty( $cart_item[ self::KEY ]['answers'] ) || ! ( $cart_item['data'] ?? null ) instanceof \WC_Product ) {
				continue;
			}
			$product = $cart_item['data'];
			$object  = spl_object_id( $product );
			// Totals run several times per request: always start from the price before options.
			// Keep the price before options; a price set by someone else since then is the new base.
			$current = (float) $product->get_price( 'edit' );
			if ( ! isset( self::$priced[ $object ] ) || abs( $current - self::$priced[ $object ][1] ) > 0.000001 ) {
				self::$priced[ $object ] = array( $current, $current );
			}

			$qty  = max( 1, (int) $cart_item['quantity'] );
			$base = self::$priced[ $object ][0];
			$rows = self::rows( $product, $cart_item[ self::KEY ]['answers'], $base, $qty );
			$add  = 0.0;
			foreach ( $rows as $row ) {
				// A once-per-line fee is spread over the quantity of the line.
				$add += $row['item'] + $row['line'] / $qty;
			}
			$price = max( 0, $base + $add );
			$product->set_price( (string) $price );
			self::$priced[ $object ][1]                       = $price;
			$cart->cart_contents[ $key ][ self::KEY ]['rows'] = $rows;
		}
	}

	/**
	 * Writes the answers into the order line (shown in the order, e-mails and invoices).
	 *
	 * @param \WC_Order_Item_Product $item      Order item.
	 * @param string                 $cart_key  Cart item key.
	 * @param array<string, mixed>   $cart_item Cart item.
	 */
	public static function order_item( $item, $cart_key, $cart_item ): void {
		if ( empty( $cart_item[ self::KEY ]['rows'] ) ) {
			return;
		}
		foreach ( $cart_item[ self::KEY ]['rows'] as $row ) {
			$value = $row['value'];
			if ( '' === $value && 0.0 !== (float) $row['item'] + (float) $row['line'] ) {
				// A calculated price: the amount is the answer.
				$value = wp_strip_all_tags( wc_price( Currency::convert( (float) $row['item'] + (float) $row['line'] ) ) );
			}
			if ( '' !== $value ) {
				$item->add_meta_data( $row['label'], $value );
			}
		}
		$item->add_meta_data( self::ORDER_META, $cart_item[ self::KEY ], true );
	}

	/**
	 * "Order again" brings the same answers back into the cart.
	 *
	 * @param array<string, mixed> $data Cart item data.
	 * @param \WC_Order_Item       $item Order item.
	 * @return array<string, mixed>
	 */
	public static function order_again( $data, $item ) {
		$saved = $item instanceof \WC_Order_Item_Product ? $item->get_meta( self::ORDER_META ) : null;
		if ( is_array( $saved ) && ! empty( $saved['answers'] ) ) {
			$data[ self::KEY ] = $saved;
		}
		return $data;
	}

	/**
	 * Whether shoppers must choose something before buying (a required field always shown).
	 *
	 * @param \WC_Product $product Product.
	 */
	public static function needs_choice( \WC_Product $product ): bool {
		if ( ! $product->is_type( 'simple' ) ) {
			return false;
		}
		foreach ( Groups::fields_for_product( $product ) as $field ) {
			if ( $field['required'] && empty( $field['conditions']['enabled'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * List button links to the product page.
	 *
	 * @param string      $url     URL.
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public static function loop_url( $url, $product ) {
		return $product instanceof \WC_Product && self::needs_choice( $product ) ? $product->get_permalink() : $url;
	}

	/**
	 * List button says "Select options".
	 *
	 * @param string      $text    Text.
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public static function loop_text( $text, $product ) {
		return $product instanceof \WC_Product && $product->is_in_stock() && self::needs_choice( $product ) ? __( 'Select options', 'quilio-product-options' ) : $text;
	}

	/**
	 * No AJAX add to cart from lists for products that need a choice.
	 *
	 * @param bool        $supports Whether the feature is supported.
	 * @param string      $feature  Feature.
	 * @param \WC_Product $product  Product.
	 * @return bool
	 */
	public static function supports( $supports, $feature, $product ) {
		return 'ajax_add_to_cart' === $feature && $product instanceof \WC_Product && self::needs_choice( $product ) ? false : $supports;
	}

	/**
	 * Product blocks show "Select options" for products that need a choice.
	 *
	 * @param bool        $has     Whether the product has options.
	 * @param \WC_Product $product Product.
	 * @return bool
	 */
	public static function has_options( $has, $product ) {
		return $has || ( $product instanceof \WC_Product && self::needs_choice( $product ) );
	}
}
