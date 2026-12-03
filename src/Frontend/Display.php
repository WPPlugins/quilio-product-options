<?php
/**
 * Fields on the product page.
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
 * Prints the fields inside the add-to-cart form and loads a small script (no jQuery dependency,
 * no framework) that shows fields by their conditions and keeps the total up to date.
 * Nothing is loaded on pages without option groups.
 */
class Display {

	const HANDLE = 'quilio-product-options';

	/**
	 * Registers hooks.
	 */
	public static function register(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'woocommerce_before_add_to_cart_button', array( self::class, 'render' ), 5 );
	}

	/**
	 * Product of the current product page with option groups, null elsewhere.
	 */
	private static function current_product(): ?\WC_Product {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return null;
		}
		$product = wc_get_product( get_queried_object_id() );
		return $product && Groups::for_product( $product ) ? $product : null;
	}

	/**
	 * Loads the script and styles on product pages that show options.
	 */
	public static function enqueue(): void {
		if ( ! self::current_product() ) {
			return;
		}
		self::enqueue_assets();
	}

	/**
	 * Registers and enqueues the front-end files (also used when a theme shows the form elsewhere).
	 */
	public static function enqueue_assets(): void {
		$asset_file = QUILIO_PO_DIR . 'build/frontend.asset.php';
		if ( ! file_exists( $asset_file ) ) {
			return;
		}
		$asset = require $asset_file;
		wp_enqueue_script( self::HANDLE, QUILIO_PO_URL . 'build/frontend.js', $asset['dependencies'], $asset['version'], array( 'strategy' => 'defer' ) );
		if ( file_exists( QUILIO_PO_DIR . 'build/frontend.css' ) ) {
			wp_enqueue_style( self::HANDLE, QUILIO_PO_URL . 'build/frontend.css', array(), $asset['version'] );
			wp_style_add_data( self::HANDLE, 'rtl', 'replace' );
		}

		/**
		 * Fires after the product page files are enqueued (Pro adds its own).
		 */
		do_action( 'quilio_po/frontend_enqueue' );
	}

	/**
	 * Prints the fields of the product in the add-to-cart form.
	 */
	public static function render(): void {
		global $product;
		if ( ! $product instanceof \WC_Product ) {
			return;
		}
		$groups = Groups::for_product( $product );
		if ( ! $groups ) {
			return;
		}
		if ( ! wp_script_is( self::HANDLE, 'enqueued' ) ) {
			self::enqueue_assets();
		}

		// After a failed add to cart, the shopper's answers come back.
		$request   = Cart::posted();
		$posted    = Cart::read( $product, $request );
		$submitted = array() !== $request;
		$available = array_flip( Schema::available_types() );

		echo '<div class="qpo-options" data-quilio-po="' . esc_attr( (string) wp_json_encode( self::config( $product, $groups ) ) ) . '">';
		foreach ( $groups as $group ) {
			$values = $submitted ? ( $posted[ $group['id'] ] ?? array() ) : self::defaults( $group['fields'] );
			$shown  = Calculator::visible( $group['fields'], $values );
			echo '<div class="qpo-group" data-group="' . esc_attr( (string) $group['id'] ) . '">';
			foreach ( $group['fields'] as $field ) {
				if ( isset( $available[ $field['type'] ] ) ) {
					self::field( $product, (int) $group['id'], $field, $values[ $field['id'] ] ?? '', isset( $shown[ $field['id'] ] ) );
				}
			}
			echo '</div>';
		}
		if ( Settings::get( 'show_totals' ) ) {
			printf(
				'<div class="qpo-totals" aria-live="polite" hidden><div class="qpo-totals__row"><span>%1$s</span><span class="qpo-totals__options"></span></div><div class="qpo-totals__row qpo-totals__row--total"><span>%2$s</span><span class="qpo-totals__total"></span></div></div>',
				esc_html__( 'Options', 'quilio-product-options' ),
				esc_html__( 'Total', 'quilio-product-options' )
			);
		}
		echo '</div>';
	}

	/**
	 * Default answers of fields (preselected options, default texts).
	 *
	 * @param array<int, array<string, mixed>> $fields Fields.
	 * @return array<string, mixed>
	 */
	private static function defaults( array $fields ): array {
		$values = array();
		$types  = Schema::types();
		foreach ( $fields as $field ) {
			if ( ! empty( $types[ $field['type'] ]['options'] ) ) {
				$chosen = array();
				foreach ( $field['options'] as $option ) {
					if ( $option['default'] ) {
						$chosen[] = $option['id'];
					}
				}
				$values[ $field['id'] ] = Schema::multiple( $field['type'] ) ? $chosen : (string) ( $chosen[0] ?? '' );
			} else {
				$values[ $field['id'] ] = 'toggle' === $field['type'] ? ( '' !== $field['default'] ? '1' : '' ) : $field['default'];
			}
		}
		return $values;
	}

	/**
	 * Prints one field.
	 *
	 * @param \WC_Product          $product Product.
	 * @param int                  $group   Group id.
	 * @param array<string, mixed> $field   Field.
	 * @param mixed                $value   Current answer.
	 * @param bool                 $shown   Whether conditions show it now.
	 */
	private static function field( \WC_Product $product, int $group, array $field, $value, bool $shown ): void {
		$id      = 'qpo-' . $group . '-' . $field['id'];
		$name    = Cart::KEY . '[' . $group . '][' . $field['id'] . ']';
		$classes = array( 'qpo-field', 'qpo-field--' . $field['type'] );
		if ( '' !== $field['className'] ) {
			$classes[] = $field['className'];
		}
		if ( $field['required'] ) {
			$classes[] = 'is-required';
		}

		printf(
			'<div class="%1$s" data-field="%2$s"%3$s>',
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( $field['id'] ),
			$shown ? '' : ' hidden'
		);

		if ( 'heading' === $field['type'] ) {
			echo '<h3 class="qpo-heading">' . esc_html( $field['label'] ) . '</h3>';
			self::description( $field );
			echo '</div>';
			return;
		}
		if ( 'paragraph' === $field['type'] ) {
			echo '<div class="qpo-paragraph">' . wp_kses_post( wpautop( '' !== $field['description'] ? $field['description'] : $field['label'] ) ) . '</div></div>';
			return;
		}

		$types       = Schema::types();
		$has_options = ! empty( $types[ $field['type'] ]['options'] );
		$group_tag   = $has_options && 'select' !== $field['type'];

		$required = $field['required'] ? ' required aria-required="true"' : '';
		$describe = '' !== $field['description'] ? ' aria-describedby="' . esc_attr( $id . '-desc' ) . '"' : '';
		$text     = is_array( $value ) ? '' : (string) $value;

		if ( 'toggle' === $field['type'] ) {
			// The checkbox carries its own visible label below.
			self::toggle( $product, $field, $id, $name, $text, $required, $describe );
			self::description( $field, $id . '-desc' );
			echo '</div>';
			return;
		}
		if ( $group_tag ) {
			echo '<fieldset class="qpo-fieldset"><legend class="qpo-label' . ( $field['hideLabel'] ? ' screen-reader-text' : '' ) . '">';
		} else {
			echo '<label class="qpo-label' . ( $field['hideLabel'] ? ' screen-reader-text' : '' ) . '" for="' . esc_attr( $id ) . '">';
		}
		echo esc_html( $field['label'] );
		if ( $field['required'] ) {
			echo ' <span class="qpo-required" aria-hidden="true">*</span>';
		}
		if ( ! $has_options ) {
			echo wp_kses( self::price_hint( $product, $field['price'], $field['priceType'], $field['priceMode'] ), self::form_tags() );
		}
		echo $group_tag ? '</legend>' : '</label>';

		switch ( $field['type'] ) {
			case 'text':
			case 'number':
			case 'date':
				$attrs = '';
				if ( 'number' === $field['type'] ) {
					$attrs .= ' min="' . esc_attr( null !== $field['min'] ? (string) $field['min'] : '0' ) . '"';
					$attrs .= null !== $field['max'] ? ' max="' . esc_attr( (string) $field['max'] ) . '"' : '';
					$attrs .= ' step="' . esc_attr( null !== $field['step'] ? (string) $field['step'] : 'any' ) . '" inputmode="decimal"';
				} elseif ( 'text' === $field['type'] && null !== $field['max'] ) {
					$attrs .= ' maxlength="' . esc_attr( (string) (int) $field['max'] ) . '"';
				}
				echo wp_kses(
					sprintf(
						'<input type="%1$s" class="qpo-input input-text" id="%2$s" name="%3$s" value="%4$s" placeholder="%5$s"%6$s%7$s%8$s>',
						esc_attr( $field['type'] ),
						esc_attr( $id ),
						esc_attr( $name ),
						esc_attr( $text ),
						esc_attr( $field['placeholder'] ),
						$attrs,
						$required,
						$describe
					),
					self::form_tags()
				);
				break;

			case 'textarea':
				echo wp_kses(
					sprintf(
						'<textarea class="qpo-input input-text" id="%1$s" name="%2$s" rows="3" placeholder="%3$s"%4$s%5$s%6$s>%7$s</textarea>',
						esc_attr( $id ),
						esc_attr( $name ),
						esc_attr( $field['placeholder'] ),
						null !== $field['max'] ? ' maxlength="' . esc_attr( (string) (int) $field['max'] ) . '"' : '',
						$required,
						$describe,
						esc_textarea( $text )
					),
					self::form_tags()
				);
				break;

			case 'select':
				echo wp_kses( sprintf( '<select class="qpo-input" id="%1$s" name="%2$s"%3$s%4$s>', esc_attr( $id ), esc_attr( $name ), $required, $describe ), self::form_tags() );
				echo '<option value="">' . esc_html( '' !== $field['placeholder'] ? $field['placeholder'] : __( 'Choose an option', 'quilio-product-options' ) ) . '</option>';
				foreach ( $field['options'] as $option ) {
					printf(
						'<option value="%1$s"%2$s>%3$s %4$s</option>',
						esc_attr( $option['id'] ),
						selected( $text, $option['id'], false ),
						esc_html( $option['label'] ),
						esc_html( wp_strip_all_tags( self::price_hint( $product, $option['price'], $option['priceType'], $field['priceMode'] ) ) )
					);
				}
				echo '</select>';
				break;

			case 'radio':
			case 'checkboxes':
			default:
				$chosen = is_array( $value ) ? $value : ( '' === $text ? array() : array( $text ) );
				$input  = Schema::multiple( $field['type'] ) ? 'checkbox' : 'radio';
				$suffix = Schema::multiple( $field['type'] ) ? '[]' : '';

				/**
				 * Filters the markup of the choices of an option field (Pro: swatches and images).
				 *
				 * @param string $html  Markup, '' to use the default list.
				 * @param array  $field Field.
				 * @param array  $args  Name, id, chosen values and product.
				 */
				$custom = (string) apply_filters(
					'quilio_po/render_choices',
					'',
					$field,
					array(
						'name'    => $name,
						'id'      => $id,
						'chosen'  => $chosen,
						'product' => $product,
					)
				);
				if ( '' !== $custom ) {
					echo wp_kses( $custom, self::choice_tags() );
					break;
				}

				echo '<div class="qpo-choices">';
				foreach ( $field['options'] as $i => $option ) {
					echo wp_kses(
						sprintf(
							'<label class="qpo-check"><input type="%1$s" name="%2$s" value="%3$s"%4$s%5$s> <span>%6$s</span>%7$s</label>',
							esc_attr( $input ),
							esc_attr( $name . $suffix ),
							esc_attr( $option['id'] ),
							checked( in_array( $option['id'], $chosen, true ), true, false ),
							'radio' === $input && 0 === $i ? $required : '',
							esc_html( $option['label'] ),
							self::price_hint( $product, $option['price'], $option['priceType'], $field['priceMode'] )
						),
						self::form_tags()
					);
				}
				echo '</div>';
				break;
		}

		if ( $group_tag ) {
			echo '</fieldset>';
		}
		self::description( $field, $id . '-desc' );
		echo '</div>';
	}

	/**
	 * Prints the description of a field.
	 *
	 * @param array<string, mixed> $field Field.
	 * @param string               $id    Element id.
	 */
	private static function description( array $field, string $id = '' ): void {
		if ( '' !== $field['description'] ) {
			echo '<p class="qpo-description"' . ( '' !== $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '>' . wp_kses_post( $field['description'] ) . '</p>';
		}
	}

	/**
	 * A single checkbox with its label, price and required mark.
	 *
	 * @param \WC_Product          $product  Product.
	 * @param array<string, mixed> $field    Field.
	 * @param string               $id       Input id.
	 * @param string               $name     Input name.
	 * @param string               $text     Current value.
	 * @param string               $required Required attributes.
	 * @param string               $describe Description attribute.
	 */
	private static function toggle( \WC_Product $product, array $field, string $id, string $name, string $text, string $required, string $describe ): void {
		echo wp_kses(
			sprintf(
				'<label class="qpo-check"><input type="checkbox" id="%1$s" name="%2$s" value="1"%3$s%4$s%5$s> <span>%6$s%7$s</span>%8$s</label>',
				esc_attr( $id ),
				esc_attr( $name ),
				checked( '' !== $text, true, false ),
				$required,
				$describe,
				esc_html( $field['label'] ),
				$field['required'] ? ' <span class="qpo-required" aria-hidden="true">*</span>' : '',
				self::price_hint( $product, $field['price'], $field['priceType'], $field['priceMode'] )
			),
			self::form_tags()
		);
	}

	/**
	 * Tags and attributes allowed in the markup of custom choice fields (filter quilio_po/render_choices).
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function choice_tags(): array {
		$common = array(
			'class' => true,
			'id'    => true,
			'title' => true,
		);
		$tags   = array(
			'div'    => $common,
			'span'   => $common + array( 'style' => true ),
			'label'  => $common + array( 'for' => true ),
			'output' => $common + array( 'for' => true ),
			'em'     => $common,
			'strong' => $common,
			'bdi'    => $common,
			'input'  => $common + array(
				'type'             => true,
				'name'             => true,
				'value'            => true,
				'checked'          => true,
				'disabled'         => true,
				'required'         => true,
				'accept'           => true,
				'aria-describedby' => true,
				'aria-label'       => true,
			),
			'img'    => $common + array(
				'src'      => true,
				'srcset'   => true,
				'sizes'    => true,
				'alt'      => true,
				'width'    => true,
				'height'   => true,
				'loading'  => true,
				'decoding' => true,
			),
		);

		/**
		 * Filters the tags allowed in custom choice markup.
		 *
		 * @param array $tags Tags and their attributes, as for wp_kses().
		 */
		return (array) apply_filters( 'quilio_po/choice_tags', $tags );
	}

	/**
	 * Tags and attributes allowed in the markup of option fields on the product page.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function form_tags(): array {
		$tags             = self::choice_tags();
		$field            = array(
			'class'            => true,
			'id'               => true,
			'name'             => true,
			'value'            => true,
			'placeholder'      => true,
			'required'         => true,
			'disabled'         => true,
			'aria-required'    => true,
			'aria-describedby' => true,
			'aria-hidden'      => true,
		);
		$tags['input']    = array_merge(
			$tags['input'],
			$field,
			array(
				'min'       => true,
				'max'       => true,
				'step'      => true,
				'maxlength' => true,
				'inputmode' => true,
			)
		);
		$tags['textarea'] = $field + array(
			'rows'      => true,
			'maxlength' => true,
		);
		$tags['select']   = $field;
		$tags['option']   = array(
			'value'    => true,
			'selected' => true,
		);
		$tags['span']     = array_merge( $tags['span'], array( 'aria-hidden' => true ) );
		return $tags;
	}

	/**
	 * " (+$5.00)", " (+10%)", " (+$0.50 per character)" next to a choice, '' when free.
	 *
	 * @param \WC_Product $product Product.
	 * @param float       $price   Price.
	 * @param string      $type    Price type.
	 * @param string      $mode    item or line.
	 */
	public static function price_hint( \WC_Product $product, float $price, string $type, string $mode ): string {
		if ( ! Settings::get( 'show_option_prices' ) || 0.0 === $price || 'formula' === $type ) {
			return '';
		}
		$sign = $price > 0 ? '+' : '−';
		if ( 'percent' === $type ) {
			$amount = wc_format_localized_decimal( (string) abs( $price ) ) . '%';
		} else {
			$amount = wp_strip_all_tags( wc_price( wc_get_price_to_display( $product, array( 'price' => Currency::convert( abs( $price ) ) ) ) ) );
		}
		$texts = array(
			'per_char' => __( 'per character', 'quilio-product-options' ),
			'per_unit' => __( 'per unit', 'quilio-product-options' ),
		);
		$extra = $texts[ $type ] ?? ( 'line' === $mode ? __( 'once', 'quilio-product-options' ) : '' );
		return ' <span class="qpo-price">(' . esc_html( $sign . $amount . ( '' !== $extra ? ' ' . $extra : '' ) ) . ')</span>';
	}

	/**
	 * Data for the product page script.
	 *
	 * @param \WC_Product                      $product Product.
	 * @param array<int, array<string, mixed>> $groups  Groups.
	 * @return array<string, mixed>
	 */
	private static function config( \WC_Product $product, array $groups ): array {
		// Shop currency → shown price: taxes as the shop shows them, then the shopper's currency.
		$ratio  = wc_get_price_to_display( $product, array( 'price' => 1000 ) ) / 1000 * Currency::rate();
		$client = array();
		foreach ( $groups as $group ) {
			$fields = array();
			foreach ( $group['fields'] as $field ) {
				$fields[] = array(
					'id'         => $field['id'],
					'type'       => $field['type'],
					'price'      => $field['price'],
					'priceType'  => $field['priceType'],
					'priceMode'  => $field['priceMode'],
					'formula'    => $field['formula'],
					'conditions' => $field['conditions'],
					'options'    => array_map(
						static function ( $option ) {
							return array(
								'id'        => $option['id'],
								'price'     => $option['price'],
								'priceType' => $option['priceType'],
							);
						},
						$field['options']
					),
				);
				/**
				 * Filters a field as the product page script sees it (Pro: prices of add-on products).
				 *
				 * @param array       $client  Field for the script.
				 * @param array       $field   Field.
				 * @param \WC_Product $product Product.
				 * @param float       $ratio   Shop price → shown price.
				 */
				$fields[ count( $fields ) - 1 ] = (array) apply_filters( 'quilio_po/client_field', end( $fields ), $field, $product, $ratio );
			}
			$client[] = array(
				'id'     => $group['id'],
				'fields' => $fields,
			);
		}

		return array(
			'groups'   => $client,
			'base'     => $product->is_type( 'variable' ) ? null : (float) wc_get_price_to_display( $product ),
			'ratio'    => $ratio,
			'currency' => array(
				'symbol'   => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
				'format'   => html_entity_decode( get_woocommerce_price_format(), ENT_QUOTES, 'UTF-8' ),
				'decimals' => wc_get_price_decimals(),
				'decimal'  => wc_get_price_decimal_separator(),
				'thousand' => wc_get_price_thousand_separator(),
			),
		);
	}
}
