<?php
/**
 * Import from Advanced Product Fields for WooCommerce (StudioWombat).
 *
 * @package Quilio\ProductOptions
 */

namespace Quilio\ProductOptions\Import;

defined( 'ABSPATH' ) || exit;

// "exclude" below is a key of the group rules (products not to show on), not a query argument.
// phpcs:disable WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude

/**
 * Field groups are posts of type "wapf_product" (the group serialized in post_content);
 * groups made on a single product are in its meta "_wapf_fieldgroup".
 */
class Apf extends Source {

	const TYPES = array(
		'text'         => 'text',
		'email'        => 'text',
		'url'          => 'text',
		'textarea'     => 'textarea',
		'number'       => 'number',
		'select'       => 'select',
		'radio'        => 'radio',
		'text-swatch'  => 'radio',
		'checkboxes'   => 'checkboxes',
		'true-false'   => 'toggle',
		'date'         => 'date',
		'section'      => 'heading',
		'content'      => 'paragraph',
		'p_content'    => 'paragraph',
		'color-swatch' => 'swatches',
		'image-swatch' => 'images',
		'file'         => 'file',
	);

	/**
	 * Name of the plugin.
	 */
	public function label(): string {
		return 'Advanced Product Fields (StudioWombat)';
	}

	/**
	 * Groups.
	 *
	 * @return array<int, array{source: string, title: string, fields: array<int, array<string, mixed>>, rules: array<string, mixed>}>
	 */
	public function groups(): array {
		global $wpdb;
		$this->notes = array();
		$groups      = array();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off read of another plugin's data.
		$posts = $wpdb->get_results( $wpdb->prepare( 'SELECT ID, post_title, post_content FROM %i WHERE post_type = %s AND post_status IN (%s, %s, %s) ORDER BY menu_order, ID', $wpdb->posts, 'wapf_product', 'publish', 'draft', 'private' ) );
		foreach ( (array) $posts as $post ) {
			$data = Importer::unserialize( $post->post_content );
			if ( is_array( $data ) && ! empty( $data['fields'] ) ) {
				$groups[] = array(
					'source' => 'post-' . $post->ID,
					'title'  => '' !== $post->post_title ? $post->post_title : __( 'Product options', 'quilio-product-options' ),
					'fields' => $this->fields( $data['fields'] ),
					'rules'  => $this->rules( (array) ( $data['rule_groups'] ?? array() ) ),
				);
			}
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off read of another plugin's data.
		$metas = $wpdb->get_results( $wpdb->prepare( 'SELECT post_id, meta_value FROM %i WHERE meta_key = %s', $wpdb->postmeta, '_wapf_fieldgroup' ) );
		foreach ( (array) $metas as $meta ) {
			$data = Importer::unserialize( $meta->meta_value );
			if ( is_array( $data ) && ! empty( $data['fields'] ) ) {
				$groups[] = array(
					'source' => 'product-' . $meta->post_id,
					/* translators: %s: product name. */
					'title'  => sprintf( __( 'Options of %s', 'quilio-product-options' ), get_the_title( (int) $meta->post_id ) ),
					'fields' => $this->fields( $data['fields'] ),
					'rules'  => array(
						'scope'    => 'products',
						'products' => array( (int) $meta->post_id ),
					),
				);
			}
		}
		return $groups;
	}

	/**
	 * Fields.
	 *
	 * @param array<int, mixed> $items Fields of APF.
	 * @return array<int, array<string, mixed>>
	 */
	private function fields( array $items ): array {
		$fields = array();
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$type = (string) ( $item['type'] ?? '' );
			if ( ! isset( self::TYPES[ $type ] ) ) {
				$this->skip_type( $type );
				continue;
			}
			$settings                  = is_array( $item['options'] ?? null ) ? $item['options'] : array();
			$pricing                   = is_array( $item['pricing'] ?? null ) ? $item['pricing'] : array();
			list( $price_type, $mode ) = $this->price_type( ! empty( $pricing['enabled'] ) ? (string) ( $pricing['type'] ?? 'none' ) : 'none' );

			$field = array(
				'id'          => (string) ( $item['id'] ?? '' ),
				'type'        => self::TYPES[ $type ],
				'label'       => (string) ( $item['label'] ?? '' ),
				'description' => (string) ( $item['description'] ?? '' ),
				'required'    => ! empty( $item['required'] ),
				'placeholder' => (string) ( $settings['placeholder'] ?? '' ),
				'default'     => is_scalar( $settings['default'] ?? null ) ? (string) $settings['default'] : '',
				'min'         => $settings['minimum'] ?? null,
				'max'         => $settings['maximum'] ?? null,
				'price'       => 'none' === $price_type ? 0 : (float) ( $pricing['amount'] ?? 0 ),
				'priceType'   => 'none' === $price_type ? 'flat' : $price_type,
				'priceMode'   => $mode,
				'options'     => array(),
			);
			if ( 'paragraph' === $field['type'] ) {
				$field['description'] = (string) ( $settings['p_content'] ?? $settings['content'] ?? $field['description'] );
			}
			$line = false;
			foreach ( (array) ( $settings['choices'] ?? array() ) as $choice ) {
				if ( ! is_array( $choice ) ) {
					continue;
				}
				list( $choice_type, $choice_mode ) = $this->price_type( (string) ( $choice['pricing_type'] ?? 'none' ) );
				$line                              = $line || 'line' === $choice_mode;
				$option                            = $this->option(
					(string) ( $choice['label'] ?? '' ),
					'none' === $choice_type ? 0.0 : (float) ( $choice['pricing_amount'] ?? 0 ),
					$choice_type,
					! empty( $choice['selected'] ),
					(string) ( $choice['slug'] ?? '' )
				);
				$option['color']                   = (string) ( $choice['color'] ?? '' );
				$option['image']                   = (int) ( $choice['attachment'] ?? 0 );
				$field['options'][]                = $option;
			}
			if ( $line ) {
				$field['priceMode'] = 'line';
			}
			$field['conditions'] = $this->conditions( (array) ( $item['conditionals'] ?? array() ) );
			$fields[]            = $field;
		}
		return $fields;
	}

	/**
	 * Our price type and mode for an APF pricing type.
	 *
	 * @param string $type APF type.
	 * @return array{0: string, 1: string}
	 */
	private function price_type( string $type ): array {
		switch ( $type ) {
			case 'fixed':
				// "Flat fee (not quantity-based)": once per cart line.
				return array( 'flat', 'line' );
			case 'qt':
				return array( 'flat', 'item' );
			case 'percent':
				return array( 'percent', 'item' );
			case 'nr':
				return array( 'per_unit', 'item' );
			case 'char':
				return array( 'per_char', 'item' );
			case 'fx':
				$this->note( 'fx', __( 'Price formulas of Advanced Product Fields were not converted: set these prices again.', 'quilio-product-options' ) );
				return array( 'none', 'item' );
		}
		return array( 'none', 'item' );
	}

	/**
	 * Conditions: APF has "or" groups of "and" rules; one group or groups of one rule convert.
	 *
	 * @param array<int, mixed> $groups Conditional groups.
	 * @return array<string, mixed>
	 */
	private function conditions( array $groups ): array {
		$sets = array();
		foreach ( $groups as $group ) {
			$rules = array();
			foreach ( (array) ( $group['rules'] ?? array() ) as $rule ) {
				$operator = $this->operator( (string) ( $rule['condition'] ?? '' ) );
				if ( '' === $operator ) {
					continue;
				}
				$value   = $rule['value'] ?? '';
				$rules[] = array(
					'field'    => (string) ( $rule['field'] ?? '' ),
					'operator' => $operator,
					'value'    => in_array( $operator, array( 'is', 'is_not' ), true ) ? Importer::option_id( (string) $value ) : (string) $value,
				);
			}
			if ( $rules ) {
				$sets[] = $rules;
			}
		}
		if ( ! $sets ) {
			return array( 'enabled' => false );
		}
		$match = 'all';
		$rules = $sets[0];
		if ( count( $sets ) > 1 ) {
			if ( max( array_map( 'count', $sets ) ) === 1 ) {
				$match = 'any';
				$rules = array_merge( ...$sets );
			} else {
				$this->note( 'or', __( 'Some conditions had several "or" groups; only the first group was kept.', 'quilio-product-options' ) );
			}
		}
		return array(
			'enabled' => true,
			'action'  => 'show',
			'match'   => $match,
			'rules'   => $rules,
		);
	}

	/**
	 * Our operator for an APF condition, '' when there is none.
	 *
	 * @param string $condition APF condition.
	 */
	private function operator( string $condition ): string {
		$map = array(
			'empty'      => 'empty',
			'!empty'     => 'not_empty',
			'=='         => 'is',
			'!='         => 'is_not',
			'==contains' => 'contains',
			'gt'         => 'gt',
			'lt'         => 'lt',
			'check'      => 'not_empty',
			'!check'     => 'empty',
		);
		return $map[ $condition ] ?? '';
	}

	/**
	 * Where a group shows: "or" groups of rules on products, categories and tags.
	 *
	 * @param array<int, mixed> $groups Rule groups.
	 * @return array<string, mixed>
	 */
	private function rules( array $groups ): array {
		$found      = array(
			'products'   => array(),
			'categories' => array(),
			'tags'       => array(),
			'exclude'    => array(),
		);
		$everywhere = ! $groups;
		foreach ( $groups as $group ) {
			$positive = false;
			foreach ( (array) ( $group['rules'] ?? array() ) as $rule ) {
				$condition = (string) ( $rule['condition'] ?? '' );
				$ids       = array();
				foreach ( (array) ( $rule['value'] ?? array() ) as $value ) {
					$ids[] = is_array( $value ) ? ( $value['id'] ?? '' ) : $value;
				}
				$negative = '!' === substr( $condition, 0, 1 );
				if ( false !== strpos( $condition, 'cat' ) ) {
					$key = 'categories';
					$ids = Importer::term_ids( $ids, 'product_cat' );
				} elseif ( false !== strpos( $condition, 'tag' ) ) {
					$key = 'tags';
					$ids = Importer::term_ids( $ids, 'product_tag' );
				} elseif ( false !== strpos( $condition, 'product' ) ) {
					$key = 'products';
					$ids = array_map( 'absint', $ids );
				} else {
					continue;
				}
				if ( $negative ) {
					if ( 'products' === $key ) {
						$found['exclude'] = array_merge( $found['exclude'], $ids );
					}
					continue;
				}
				$positive      = true;
				$found[ $key ] = array_merge( $found[ $key ], $ids );
			}
			$everywhere = $everywhere || ! $positive;
		}
		$rules = array( 'exclude' => array_values( array_unique( $found['exclude'] ) ) );
		if ( $everywhere ) {
			$rules['scope'] = 'all';
			return $rules;
		}
		foreach ( array( 'products', 'categories', 'tags' ) as $key ) {
			if ( $found[ $key ] ) {
				$rules['scope'] = $key;
				$rules[ $key ]  = array_values( array_unique( $found[ $key ] ) );
				return $rules;
			}
		}
		$rules['scope'] = 'none';
		return $rules;
	}
}
