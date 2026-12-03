<?php
/**
 * Import from PPOM for WooCommerce (Themeisle).
 *
 * @package Quilio\ProductOptions
 */

namespace Quilio\ProductOptions\Import;

use Quilio\ProductOptions\Fields\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Field groups are rows of the table "{prefix}nm_personalized" (fields as JSON in "the_meta",
 * categories by slug, one per line, or "All"); products point to a group with the meta
 * "_product_meta_id".
 */
class Ppom extends Source {

	const TYPES = array(
		'text'     => 'text',
		'email'    => 'text',
		'color'    => 'text',
		'textarea' => 'textarea',
		'number'   => 'number',
		'select'   => 'select',
		'radio'    => 'radio',
		'checkbox' => 'checkboxes',
		'switcher' => 'radio',
		'date'     => 'date',
		'section'  => 'heading',
		'palettes' => 'swatches',
		'image'    => 'images',
		'file'     => 'file',
	);

	/**
	 * Name of the plugin.
	 */
	public function label(): string {
		return 'PPOM for WooCommerce';
	}

	/**
	 * Groups.
	 *
	 * @return array<int, array{source: string, title: string, fields: array<int, array<string, mixed>>, rules: array<string, mixed>}>
	 */
	public function groups(): array {
		global $wpdb;
		$this->notes = array();
		$table       = $wpdb->prefix . 'nm_personalized';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off read of another plugin's data.
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
			return array();
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off read of another plugin's data.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY productmeta_id', $table ), ARRAY_A );

		// Products linked to each group.
		$linked = array();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off read of another plugin's data.
		$metas = $wpdb->get_results( $wpdb->prepare( 'SELECT post_id, meta_value FROM %i WHERE meta_key = %s', $wpdb->postmeta, '_product_meta_id' ) );
		foreach ( (array) $metas as $meta ) {
			foreach ( (array) Importer::unserialize( $meta->meta_value ) as $id ) {
				$linked[ (int) $id ][] = (int) $meta->post_id;
			}
		}

		$groups = array();
		foreach ( (array) $rows as $row ) {
			$meta = json_decode( (string) ( $row['the_meta'] ?? '' ), true );
			if ( ! is_array( $meta ) ) {
				continue;
			}
			$fields = $this->fields( $meta );
			if ( ! $fields ) {
				continue;
			}
			$id       = (int) $row['productmeta_id'];
			$groups[] = array(
				'source' => (string) $id,
				'title'  => '' !== (string) $row['productmeta_name'] ? (string) $row['productmeta_name'] : __( 'Product options', 'quilio-product-options' ),
				'fields' => $fields,
				'rules'  => $this->rules( (string) ( $row['productmeta_categories'] ?? '' ), (string) ( $row['productmeta_tags'] ?? '' ), $linked[ $id ] ?? array() ),
			);
		}
		return $groups;
	}

	/**
	 * Fields.
	 *
	 * @param array<int|string, mixed> $items Fields of PPOM.
	 * @return array<int, array<string, mixed>>
	 */
	private function fields( array $items ): array {
		$fields = array();
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) || ( isset( $item['status'] ) && 'off' === $item['status'] ) ) {
				continue;
			}
			$type = (string) ( $item['type'] ?? '' );
			if ( ! isset( self::TYPES[ $type ] ) ) {
				if ( 'hidden' !== $type ) {
					$this->skip_type( $type );
				}
				continue;
			}
			list( $price, $price_type ) = $this->price( $item['price'] ?? '' );
			$field                      = array(
				'id'          => (string) ( $item['data_name'] ?? '' ),
				'type'        => self::TYPES[ $type ],
				'label'       => (string) ( $item['title'] ?? '' ),
				'description' => (string) ( $item['description'] ?? '' ),
				'required'    => 'on' === ( $item['required'] ?? '' ),
				'placeholder' => (string) ( $item['placeholder'] ?? '' ),
				'default'     => is_scalar( $item['default_value'] ?? null ) ? (string) $item['default_value'] : '',
				'min'         => $item['min'] ?? null,
				'max'         => $item['max'] ?? ( $item['maxlength'] ?? null ),
				'price'       => $price,
				'priceType'   => $price_type,
				'priceMode'   => 'on' === ( $item['onetime'] ?? '' ) ? 'line' : 'item',
				'options'     => array(),
			);
			$choices                    = (array) ( $item['options'] ?? $item['images'] ?? array() );
			foreach ( $choices as $choice ) {
				if ( ! is_array( $choice ) ) {
					continue;
				}
				$label = (string) ( $choice['option'] ?? $choice['title'] ?? '' );
				if ( '' === $label ) {
					continue;
				}
				list( $amount, $kind ) = $this->price( $choice['price'] ?? '' );
				$option                = $this->option( $label, $amount, $kind, $label === $field['default'], $label );
				$option['color']       = (string) ( $choice['color'] ?? '' );
				$option['image']       = isset( $choice['id'] ) ? (int) $choice['id'] : attachment_url_to_postid( (string) ( $choice['link'] ?? '' ) );
				$field['options'][]    = $option;
			}
			$field['conditions'] = $this->conditions( $item );
			$fields[]            = $field;
		}
		return $fields;
	}

	/**
	 * Conditions of a field ("logic" on, "conditions" with visibility, bound and rules).
	 *
	 * @param array<string, mixed> $item Field.
	 * @return array<string, mixed>
	 */
	private function conditions( array $item ): array {
		$set = is_array( $item['conditions'] ?? null ) ? $item['conditions'] : array();
		if ( 'on' !== ( $item['logic'] ?? '' ) || empty( $set['rules'] ) ) {
			return array( 'enabled' => false );
		}
		$map   = array(
			'is'           => 'is',
			'not'          => 'is_not',
			'greater than' => 'gt',
			'less than'    => 'lt',
		);
		$rules = array();
		foreach ( (array) $set['rules'] as $rule ) {
			$operator = $map[ strtolower( (string) ( $rule['operators'] ?? 'is' ) ) ] ?? '';
			if ( '' === $operator ) {
				$this->note( 'operator', __( 'Some PPOM conditions use operators that have no match and were left out.', 'quilio-product-options' ) );
				continue;
			}
			$value   = (string) ( $rule['element_values'] ?? '' );
			$rules[] = array(
				'field'    => Schema::id( (string) ( $rule['elements'] ?? '' ), false ),
				'operator' => $operator,
				// Choices are matched by their label in PPOM; ours by the id made from it.
				'value'    => in_array( $operator, array( 'is', 'is_not' ), true ) ? Importer::option_id( $value ) : $value,
			);
		}
		return array(
			'enabled' => (bool) $rules,
			'action'  => 'Hide' === ( $set['visibility'] ?? 'Show' ) ? 'hide' : 'show',
			'match'   => 'Any' === ( $set['bound'] ?? 'All' ) ? 'any' : 'all',
			'rules'   => $rules,
		);
	}

	/**
	 * Where a group shows.
	 *
	 * @param string $categories Category slugs, one per line, or "All".
	 * @param string $tags       Tag slugs.
	 * @param int[]  $products   Linked products.
	 * @return array<string, mixed>
	 */
	private function rules( string $categories, string $tags, array $products ): array {
		if ( 'All' === trim( $categories ) ) {
			return array( 'scope' => 'all' );
		}
		$split = static function ( string $value ): array {
			$parsed = Importer::unserialize( $value );
			return is_array( $parsed ) ? $parsed : array_filter( array_map( 'trim', (array) preg_split( '/[\r\n,]+/', $value ) ) );
		};
		if ( $products ) {
			if ( '' !== trim( $categories ) ) {
				$this->note( 'mixed', __( 'Groups linked to products and to categories were imported for the products only.', 'quilio-product-options' ) );
			}
			return array(
				'scope'    => 'products',
				'products' => $products,
			);
		}
		$ids = Importer::term_ids( $split( $categories ), 'product_cat' );
		if ( $ids ) {
			return array(
				'scope'      => 'categories',
				'categories' => $ids,
			);
		}
		$ids = Importer::term_ids( $split( $tags ), 'product_tag' );
		return $ids ? array(
			'scope' => 'tags',
			'tags'  => $ids,
		) : array( 'scope' => 'none' );
	}
}
