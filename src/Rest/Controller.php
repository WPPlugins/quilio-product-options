<?php
/**
 * REST API of the builder.
 *
 * @package Quilio\ProductOptions
 */

namespace Quilio\ProductOptions\Rest;

use Quilio\ProductOptions\Access;
use Quilio\ProductOptions\Fields\Schema;
use Quilio\ProductOptions\Groups;
use Quilio\ProductOptions\Import\Importer;
use Quilio\ProductOptions\Licensing;
use Quilio\ProductOptions\Review;
use Quilio\ProductOptions\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Routes under quilio-po/v1. Every route needs the manage_woocommerce capability.
 */
class Controller {

	const REST_NAMESPACE = 'quilio-po/v1';

	/**
	 * Registers routes.
	 */
	public function register_routes(): void {
		$can = array( Access::class, 'can_use' );
		$id  = array(
			'id' => array(
				'type'     => 'integer',
				'minimum'  => 1,
				'required' => true,
			),
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/groups',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_groups' ),
					'permission_callback' => $can,
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'save_group' ),
					'permission_callback' => $can,
				),
			)
		);
		register_rest_route(
			self::REST_NAMESPACE,
			'/groups/(?P<id>\d+)',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_group' ),
					'permission_callback' => $can,
					'args'                => $id,
				),
				array(
					'methods'             => \WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_group' ),
					'permission_callback' => $can,
					'args'                => $id,
				),
			)
		);
		register_rest_route(
			self::REST_NAMESPACE,
			'/groups/(?P<id>\d+)/duplicate',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'duplicate_group' ),
				'permission_callback' => $can,
				'args'                => $id,
			)
		);
		register_rest_route(
			self::REST_NAMESPACE,
			'/groups/order',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'order_groups' ),
				'permission_callback' => $can,
				'args'                => array(
					'ids' => array(
						'type'     => 'array',
						'items'    => array( 'type' => 'integer' ),
						'maxItems' => 500,
						'required' => true,
					),
				),
			)
		);
		register_rest_route(
			self::REST_NAMESPACE,
			'/lookup',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'lookup' ),
				'permission_callback' => $can,
				'args'                => array(
					'kind'    => array(
						'type'     => 'string',
						'enum'     => array( 'products', 'categories', 'tags' ),
						'required' => true,
					),
					'search'  => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'include' => array(
						'type'    => 'array',
						'items'   => array( 'type' => 'integer' ),
						'default' => array(),
					),
				),
			)
		);
		register_rest_route(
			self::REST_NAMESPACE,
			'/settings',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => $can,
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'save_settings' ),
					'permission_callback' => $can,
				),
			)
		);
		register_rest_route(
			self::REST_NAMESPACE,
			'/import',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'import_sources' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			self::REST_NAMESPACE,
			'/import/(?P<source>[a-z]+)',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'import' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			self::REST_NAMESPACE,
			'/review/dismiss',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'dismiss_review' ),
				'permission_callback' => $can,
			)
		);
	}

	/**
	 * GET /groups: all groups with a short summary.
	 */
	public function list_groups(): \WP_REST_Response {
		$items = array();
		foreach ( Groups::all() as $group ) {
			$items[] = array_merge( $group, array( 'where' => $this->where( $group['rules'] ) ) );
		}
		return rest_ensure_response(
			array(
				'items'  => $items,
				'review' => Review::should_ask(),
				'sold'   => Review::cleaned(),
			)
		);
	}

	/**
	 * Readable "where it applies" of rules.
	 *
	 * @param array<string, mixed> $rules Rules.
	 */
	private function where( array $rules ): string {
		switch ( $rules['scope'] ) {
			case 'all':
				return __( 'All products', 'quilio-product-options' );
			case 'products':
				/* translators: %d: number of products. */
				return sprintf( _n( '%d product', '%d products', count( $rules['products'] ), 'quilio-product-options' ), count( $rules['products'] ) );
			case 'categories':
				return implode( ', ', $this->term_names( $rules['categories'], 'product_cat' ) );
			case 'tags':
				return implode( ', ', $this->term_names( $rules['tags'], 'product_tag' ) );
		}
		return __( 'Only products where it is added', 'quilio-product-options' );
	}

	/**
	 * Names of terms.
	 *
	 * @param int[]  $ids      Term ids.
	 * @param string $taxonomy Taxonomy.
	 * @return string[]
	 */
	private function term_names( array $ids, string $taxonomy ): array {
		if ( ! $ids ) {
			return array();
		}
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'include'    => $ids,
				'hide_empty' => false,
				'fields'     => 'names',
			)
		);
		return is_array( $terms ) ? array_map( 'strval', $terms ) : array();
	}

	/**
	 * GET /groups/{id}.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_group( \WP_REST_Request $request ) {
		$group = Groups::get( (int) $request['id'] );
		if ( ! $group ) {
			return new \WP_Error( 'quilio_po_not_found', __( 'The option group no longer exists.', 'quilio-product-options' ), array( 'status' => 404 ) );
		}
		return rest_ensure_response( self::with_images( $group ) );
	}

	/**
	 * Adds the thumbnail URL of image choices (the group stores attachment ids).
	 *
	 * @param array<string, mixed> $group Group.
	 * @return array<string, mixed>
	 */
	private static function with_images( array $group ): array {
		foreach ( $group['fields'] as $f => $field ) {
			foreach ( $field['options'] as $o => $option ) {
				if ( ! empty( $option['image'] ) ) {
					$group['fields'][ $f ]['options'][ $o ]['imageUrl'] = (string) wp_get_attachment_image_url( (int) $option['image'], 'thumbnail' );
				}
			}
		}
		return $group;
	}

	/**
	 * POST /groups: creates (no id) or updates a group.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function save_group( \WP_REST_Request $request ) {
		$result = Groups::save( (array) $request->get_json_params() );
		return is_wp_error( $result ) ? $result : rest_ensure_response( self::with_images( $result ) );
	}

	/**
	 * DELETE /groups/{id}.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete_group( \WP_REST_Request $request ) {
		if ( ! Groups::delete( (int) $request['id'] ) ) {
			return new \WP_Error( 'quilio_po_not_found', __( 'The option group no longer exists.', 'quilio-product-options' ), array( 'status' => 404 ) );
		}
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	/**
	 * POST /groups/{id}/duplicate.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function duplicate_group( \WP_REST_Request $request ) {
		$result = Groups::duplicate( (int) $request['id'] );
		return is_wp_error( $result ) ? $result : rest_ensure_response( $result );
	}

	/**
	 * POST /groups/order: new order of the groups (their fields show in this order).
	 *
	 * @param \WP_REST_Request $request Request.
	 */
	public function order_groups( \WP_REST_Request $request ): \WP_REST_Response {
		foreach ( array_values( (array) $request['ids'] ) as $position => $id ) {
			if ( Groups::get( (int) $id ) ) {
				wp_update_post(
					array(
						'ID'         => (int) $id,
						'menu_order' => $position,
					)
				);
			}
		}
		Groups::flush();
		return rest_ensure_response( array( 'ok' => true ) );
	}

	/**
	 * GET /lookup: products, categories or tags for the rule pickers.
	 *
	 * @param \WP_REST_Request $request Request.
	 */
	public function lookup( \WP_REST_Request $request ): \WP_REST_Response {
		$search  = (string) $request['search'];
		$include = array_filter( array_map( 'absint', (array) $request['include'] ) );
		$items   = array();

		if ( 'products' === $request['kind'] ) {
			$args = array(
				'limit'   => 20,
				'status'  => array( 'publish', 'private', 'draft', 'future' ),
				'orderby' => 'title',
				'order'   => 'ASC',
				'type'    => array_keys( wc_get_product_types() ),
			);
			if ( $include ) {
				$args['include'] = $include;
				$args['limit']   = count( $include );
			} elseif ( '' !== $search ) {
				$args['s'] = $search;
			}
			foreach ( wc_get_products( $args ) as $product ) {
				if ( $product instanceof \WC_Product ) {
					$items[] = array(
						'id'    => $product->get_id(),
						'label' => html_entity_decode( $product->get_name(), ENT_QUOTES, 'UTF-8' ) . ( $product->get_sku() ? ' (' . $product->get_sku() . ')' : '' ),
					);
				}
			}
		} else {
			$terms = get_terms(
				array(
					'taxonomy'   => 'categories' === $request['kind'] ? 'product_cat' : 'product_tag',
					'hide_empty' => false,
					'number'     => $include ? 0 : 50,
					'include'    => $include,
					'search'     => $include ? '' : $search,
				)
			);
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				if ( $term instanceof \WP_Term ) {
					$items[] = array(
						'id'    => (int) $term->term_id,
						'label' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
					);
				}
			}
		}
		return rest_ensure_response( array( 'items' => $items ) );
	}

	/**
	 * GET /settings: settings and what the builder needs to know.
	 */
	public function get_settings(): \WP_REST_Response {
		return rest_ensure_response( $this->settings_data() );
	}

	/**
	 * POST /settings.
	 *
	 * @param \WP_REST_Request $request Request.
	 */
	public function save_settings( \WP_REST_Request $request ): \WP_REST_Response {
		Settings::update( (array) $request->get_json_params() );
		return rest_ensure_response( $this->settings_data() );
	}

	/**
	 * Settings with field types and currency.
	 *
	 * @return array<string, mixed>
	 */
	private function settings_data(): array {
		$types = array();
		foreach ( Schema::types() as $key => $type ) {
			$types[] = array_merge( array( 'key' => $key ), $type );
		}
		return array(
			'settings' => Settings::all(),
			'types'    => $types,
			'pro'      => Licensing::is_pro(),
		);
	}

	/**
	 * GET /import: other plugins with groups to import.
	 */
	public function import_sources(): \WP_REST_Response {
		return rest_ensure_response( Importer::available() );
	}

	/**
	 * POST /import/{source}: adds the groups of another plugin as inactive groups.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function import( \WP_REST_Request $request ) {
		$result = Importer::run( (string) $request['source'] );
		return is_wp_error( $result ) ? $result : rest_ensure_response( $result );
	}

	/**
	 * POST /review/dismiss.
	 */
	public function dismiss_review(): \WP_REST_Response {
		Review::dismiss();
		return rest_ensure_response( array( 'ok' => true ) );
	}
}
