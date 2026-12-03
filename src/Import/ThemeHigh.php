<?php
/**
 * Import from Extra Product Options for WooCommerce (ThemeHigh).
 *
 * @package Quilio\ProductOptions
 */

namespace Quilio\ProductOptions\Import;

defined( 'ABSPATH' ) || exit;

// "exclude" below is a key of the group rules (products not to show on), not a query argument.
// phpcs:disable WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude

/**
 * Sections with their fields are objects in the option "thwepof_custom_sections". The free
 * version has no prices; its rules show a section on products, categories or tags.
 */
class ThemeHigh extends Source {

	const OPTION = 'thwepof_custom_sections';

	const TYPES = array(
		'inputtext'     => 'text',
		'email'         => 'text',
		'url'           => 'text',
		'tel'           => 'text',
		'colorpicker'   => 'text',
		'timepicker'    => 'text',
		'textarea'      => 'textarea',
		'number'        => 'number',
		'range'         => 'number',
		'select'        => 'select',
		'radio'         => 'radio',
		'checkboxgroup' => 'checkboxes',
		'checkbox'      => 'toggle',
		'switch'        => 'toggle',
		'datepicker'    => 'date',
		'heading'       => 'heading',
		'paragraph'     => 'paragraph',
	);

	/**
	 * Name of the plugin.
	 */
	public function label(): string {
		return 'Extra Product Options (ThemeHigh)';
	}

	/**
	 * Groups.
	 *
	 * @return array<int, array{source: string, title: string, fields: array<int, array<string, mixed>>, rules: array<string, mixed>}>
	 */
	public function groups(): array {
		global $wpdb;
		$this->notes = array();
		// Read raw: the stored sections are objects of ThemeHigh's classes.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off read of another plugin's data.
		$raw      = $wpdb->get_var( $wpdb->prepare( 'SELECT option_value FROM %i WHERE option_name = %s', $wpdb->options, self::OPTION ) );
		$sections = Importer::unserialize( $raw );
		if ( ! is_array( $sections ) ) {
			return array();
		}
		$groups = array();
		foreach ( $sections as $key => $section ) {
			if ( ! is_array( $section ) || empty( $section['fields'] ) || ! is_array( $section['fields'] ) ) {
				continue;
			}
			$fields = $this->fields( $section['fields'] );
			if ( ! $fields ) {
				continue;
			}
			$title    = (string) ( $section['title'] ?? '' );
			$groups[] = array(
				'source' => (string) ( $section['name'] ?? $key ),
				'title'  => '' !== $title ? $title : __( 'Product options', 'quilio-product-options' ),
				'fields' => $fields,
				'rules'  => $this->rules( $section['conditional_rules'] ?? array() ),
			);
		}
		return $groups;
	}

	/**
	 * Fields.
	 *
	 * @param array<int|string, mixed> $items Fields.
	 * @return array<int, array<string, mixed>>
	 */
	private function fields( array $items ): array {
		$fields = array();
		uasort(
			$items,
			static function ( $a, $b ) {
				return (int) ( $a['order'] ?? 0 ) <=> (int) ( $b['order'] ?? 0 );
			}
		);
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) || ( isset( $item['enabled'] ) && ! $item['enabled'] ) ) {
				continue;
			}
			$type = (string) ( $item['type'] ?? '' );
			if ( ! isset( self::TYPES[ $type ] ) ) {
				if ( ! in_array( $type, array( 'hidden', 'separator' ), true ) ) {
					$this->skip_type( $type );
				}
				continue;
			}
			if ( ! empty( $item['conditional_rules'] ) ) {
				$this->note( 'field-rules', __( 'Product rules set on single fields were not imported; the fields show wherever their group shows.', 'quilio-product-options' ) );
			}
			$type  = self::TYPES[ $type ];
			$value = (string) ( $item['value'] ?? '' );
			$field = array(
				'id'          => (string) ( $item['name'] ?? '' ),
				'type'        => $type,
				'label'       => (string) ( $item['title'] ?? '' ),
				'required'    => ! empty( $item['required'] ),
				'placeholder' => (string) ( $item['placeholder'] ?? '' ),
				'max'         => '' !== (string) ( $item['maxlength'] ?? '' ) ? (int) $item['maxlength'] : null,
				'min'         => '' !== (string) ( $item['minlength'] ?? '' ) ? (int) $item['minlength'] : null,
				'options'     => array(),
			);
			if ( 'paragraph' === $type ) {
				$field['description'] = $value;
			}
			$choices = is_array( $item['options'] ?? null ) ? $item['options'] : explode( '|', (string) ( $item['options'] ?? '' ) );
			$chosen  = array_map( 'trim', explode( ',', $value ) );
			foreach ( $choices as $choice ) {
				$label = is_array( $choice ) ? (string) ( $choice['text'] ?? $choice['key'] ?? '' ) : trim( (string) $choice );
				if ( '' === $label ) {
					continue;
				}
				$field['options'][] = $this->option( $label, 0.0, 'flat', in_array( $label, $chosen, true ) );
			}
			if ( ! $field['options'] && ! in_array( $type, array( 'paragraph', 'toggle' ), true ) ) {
				$field['default'] = $value;
			}
			$fields[] = $field;
		}
		return $fields;
	}

	/**
	 * Where a section shows: conditions on products, categories and tags anywhere in its rules.
	 *
	 * @param mixed $rules Rules.
	 * @return array<string, mixed>
	 */
	private function rules( $rules ): array {
		$found = array(
			'product'  => array(),
			'category' => array(),
			'tag'      => array(),
			'exclude'  => array(),
		);
		$this->walk( $rules, $found );
		$result = array(
			'scope'   => 'all',
			'exclude' => array_map( 'absint', $found['exclude'] ),
		);
		if ( $found['product'] ) {
			$result['scope']    = 'products';
			$result['products'] = array_map( 'absint', $found['product'] );
		} elseif ( $found['category'] ) {
			$result['scope']      = 'categories';
			$result['categories'] = Importer::term_ids( $found['category'], 'product_cat' );
		} elseif ( $found['tag'] ) {
			$result['scope'] = 'tags';
			$result['tags']  = Importer::term_ids( $found['tag'], 'product_tag' );
		}
		return $result;
	}

	/**
	 * Collects conditions from nested rule sets.
	 *
	 * @param mixed                            $node  Rules.
	 * @param array<string, array<int, mixed>> $found Values by subject.
	 */
	private function walk( $node, array &$found ): void {
		if ( ! is_array( $node ) ) {
			return;
		}
		if ( isset( $node['subject'], $node['comparison'] ) ) {
			$subject = (string) $node['subject'];
			$values  = array_filter(
				(array) ( $node['value'] ?? array() ),
				static function ( $value ) {
					return '-1' !== (string) $value && '' !== (string) $value;
				}
			);
			if ( ! isset( $found[ $subject ] ) || ! $values ) {
				return;
			}
			if ( 'not_equals' === $node['comparison'] ) {
				if ( 'product' === $subject ) {
					$found['exclude'] = array_merge( $found['exclude'], $values );
				}
				return;
			}
			$found[ $subject ] = array_merge( $found[ $subject ], $values );
			return;
		}
		foreach ( $node as $child ) {
			$this->walk( $child, $found );
		}
	}
}
