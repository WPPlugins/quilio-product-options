<?php
/**
 * Option groups.
 *
 * @package Quilio\ProductOptions
 */

namespace Quilio\ProductOptions;

use Quilio\ProductOptions\Fields\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * A group is a set of fields shown on the products its rules match. Stored as a private post type
 * (title, status, order) with the fields and rules in post meta, so exports and caches just work.
 */
class Groups {

	const POST_TYPE = 'quilio_po_group';

	const META_FIELDS = '_quilio_po_fields';
	const META_RULES  = '_quilio_po_rules';

	/**
	 * Product meta: ids of groups added to this product only.
	 */
	const PRODUCT_GROUPS = '_quilio_po_groups';

	/**
	 * Product meta: "yes" when groups for all products / categories do not apply here.
	 */
	const PRODUCT_EXCLUDE_GLOBAL = '_quilio_po_exclude_global';

	/**
	 * Per-request cache of groups by id.
	 *
	 * @var array<int, array<string, mixed>>|null
	 */
	private static $cache = null;

	/**
	 * Registers the post type (not public: edited only through the plugin screen).
	 */
	public static function register(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'label'           => __( 'Product option groups', 'quilio-product-options' ),
				'public'          => false,
				'show_ui'         => false,
				'show_in_rest'    => false,
				'rewrite'         => false,
				'query_var'       => false,
				'supports'        => array( 'title' ),
				'capability_type' => 'product',
				'map_meta_cap'    => true,
			)
		);
	}

	/**
	 * Every group, ordered as in the list.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function all(): array {
		if ( null === self::$cache ) {
			self::$cache = array();
			$posts       = get_posts(
				array(
					'post_type'      => self::POST_TYPE,
					'post_status'    => array( 'publish', 'draft' ),
					'posts_per_page' => 500, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- option groups, a handful per store.
					'orderby'        => array(
						'menu_order' => 'ASC',
						'ID'         => 'ASC',
					),
					'no_found_rows'  => true,
				)
			);
			foreach ( $posts as $post ) {
				self::$cache[ $post->ID ] = self::from_post( $post );
			}
		}
		return self::$cache;
	}

	/**
	 * One group, null when it does not exist.
	 *
	 * @param int $id Group id.
	 * @return array<string, mixed>|null
	 */
	public static function get( int $id ): ?array {
		$all = self::all();
		return $all[ $id ] ?? null;
	}

	/**
	 * Forgets cached groups (after a change).
	 */
	public static function flush(): void {
		self::$cache = null;
	}

	/**
	 * Group from its post.
	 *
	 * @param \WP_Post $post Post.
	 * @return array<string, mixed>
	 */
	private static function from_post( \WP_Post $post ): array {
		$fields = json_decode( (string) get_post_meta( $post->ID, self::META_FIELDS, true ), true );
		$rules  = json_decode( (string) get_post_meta( $post->ID, self::META_RULES, true ), true );
		return array(
			'id'       => (int) $post->ID,
			'title'    => $post->post_title,
			'active'   => 'publish' === $post->post_status,
			'order'    => (int) $post->menu_order,
			'fields'   => Schema::fields( is_array( $fields ) ? $fields : array() ),
			'rules'    => self::rules( is_array( $rules ) ? $rules : array() ),
			'modified' => mysql_to_rfc3339( $post->post_modified_gmt ),
		);
	}

	/**
	 * Clean rules: where the group applies.
	 *
	 * @param mixed $input Input.
	 * @return array{scope: string, products: int[], categories: int[], tags: int[], exclude: int[]}
	 */
	public static function rules( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$scope = (string) ( $input['scope'] ?? 'none' );
		$ids   = static function ( $value ): array {
			return array_slice( array_values( array_unique( array_filter( array_map( 'absint', is_array( $value ) ? $value : array() ) ) ) ), 0, 500 );
		};
		return array(
			'scope'      => in_array( $scope, array( 'all', 'products', 'categories', 'tags', 'none' ), true ) ? $scope : 'none',
			'products'   => $ids( $input['products'] ?? array() ),
			'categories' => $ids( $input['categories'] ?? array() ),
			'tags'       => $ids( $input['tags'] ?? array() ),
			'exclude'    => $ids( $input['exclude'] ?? array() ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- product ids of a rule, not a query.
		);
	}

	/**
	 * Creates or updates a group.
	 *
	 * @param array<string, mixed> $input Group data.
	 * @return array<string, mixed>|\WP_Error Saved group.
	 */
	public static function save( array $input ) {
		$id   = absint( $input['id'] ?? 0 );
		$post = array(
			'post_type'   => self::POST_TYPE,
			'post_title'  => sanitize_text_field( (string) ( $input['title'] ?? '' ) ),
			'post_status' => empty( $input['active'] ) ? 'draft' : 'publish',
		);
		if ( '' === $post['post_title'] ) {
			$post['post_title'] = __( 'Product options', 'quilio-product-options' );
		}
		if ( isset( $input['order'] ) ) {
			$post['menu_order'] = (int) $input['order'];
		}

		if ( $id ) {
			if ( ! self::get( $id ) ) {
				return new \WP_Error( 'quilio_po_not_found', __( 'The option group no longer exists.', 'quilio-product-options' ), array( 'status' => 404 ) );
			}
			$post['ID'] = $id;
			$result     = wp_update_post( wp_slash( $post ), true );
		} else {
			$result = wp_insert_post( wp_slash( $post ), true );
		}
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$id = (int) $result;

		if ( array_key_exists( 'fields', $input ) ) {
			update_post_meta( $id, self::META_FIELDS, wp_slash( (string) wp_json_encode( Schema::fields( $input['fields'] ) ) ) );
		}
		if ( array_key_exists( 'rules', $input ) ) {
			update_post_meta( $id, self::META_RULES, wp_slash( (string) wp_json_encode( self::rules( $input['rules'] ) ) ) );
		}
		self::flush();
		self::touch_products();

		$group = self::get( $id );
		return $group ? $group : new \WP_Error( 'quilio_po_not_saved', __( 'The option group could not be saved.', 'quilio-product-options' ) );
	}

	/**
	 * Deletes a group.
	 *
	 * @param int $id Group id.
	 */
	public static function delete( int $id ): bool {
		if ( ! self::get( $id ) ) {
			return false;
		}
		wp_delete_post( $id, true );
		self::flush();
		self::touch_products();
		return true;
	}

	/**
	 * Copies a group (inactive, with new field ids kept stable inside the copy).
	 *
	 * @param int $id Group id.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function duplicate( int $id ) {
		$group = self::get( $id );
		if ( ! $group ) {
			return new \WP_Error( 'quilio_po_not_found', __( 'The option group no longer exists.', 'quilio-product-options' ), array( 'status' => 404 ) );
		}
		$group['id'] = 0;
		/* translators: %s: name of the copied group. */
		$group['title']  = sprintf( __( '%s (copy)', 'quilio-product-options' ), $group['title'] );
		$group['active'] = false;
		return self::save( $group );
	}

	/**
	 * Active groups that apply to a product, with their fields.
	 *
	 * @param \WC_Product $product Product (a variation is matched through its parent).
	 * @return array<int, array<string, mixed>>
	 */
	public static function for_product( \WC_Product $product ): array {
		$product_id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
		$own        = array_map( 'intval', (array) get_post_meta( $product_id, self::PRODUCT_GROUPS, true ) );
		$no_global  = 'yes' === get_post_meta( $product_id, self::PRODUCT_EXCLUDE_GLOBAL, true );

		$categories = null;
		$tags       = null;
		$out        = array();
		$available  = array_flip( Schema::available_types() );
		foreach ( self::all() as $id => $group ) {
			if ( ! $group['active'] || ! $group['fields'] ) {
				continue;
			}
			$rules = $group['rules'];
			if ( in_array( $product_id, $rules['exclude'], true ) ) {
				continue;
			}
			$match = in_array( $id, $own, true );
			if ( ! $match && ! $no_global ) {
				switch ( $rules['scope'] ) {
					case 'all':
						$match = true;
						break;
					case 'products':
						$match = in_array( $product_id, $rules['products'], true );
						break;
					case 'categories':
						$categories = $categories ?? self::categories_with_parents( $product_id );
						$match      = (bool) array_intersect( $rules['categories'], $categories );
						break;
					case 'tags':
						$tags  = $tags ?? array_map( 'intval', wc_get_product_term_ids( $product_id, 'product_tag' ) );
						$match = (bool) array_intersect( $rules['tags'], $tags );
						break;
				}
			}
			if ( $match ) {
				// Pro field types drop out when the license ends, so they can't block add to cart.
				$group['fields'] = array_values(
					array_filter(
						$group['fields'],
						static function ( $field ) use ( $available ) {
							return isset( $available[ $field['type'] ] );
						}
					)
				);
				if ( $group['fields'] ) {
					$out[] = $group;
				}
			}
		}

		/**
		 * Filters the option groups shown for a product.
		 *
		 * @param array       $groups  Groups.
		 * @param \WC_Product $product Product.
		 */
		return (array) apply_filters( 'quilio_po/groups_for_product', $out, $product );
	}

	/**
	 * Category ids of a product with their parents (a rule on "Gifts" covers "Gifts › Mugs").
	 *
	 * @param int $product_id Product id.
	 * @return int[]
	 */
	private static function categories_with_parents( int $product_id ): array {
		$ids = array_map( 'intval', wc_get_product_term_ids( $product_id, 'product_cat' ) );
		foreach ( $ids as $id ) {
			$ids = array_merge( $ids, array_map( 'intval', get_ancestors( $id, 'product_cat', 'taxonomy' ) ) );
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * All fields that apply to a product, in display order.
	 *
	 * @param \WC_Product $product Product.
	 * @return array<int, array<string, mixed>>
	 */
	public static function fields_for_product( \WC_Product $product ): array {
		$fields = array();
		foreach ( self::for_product( $product ) as $group ) {
			foreach ( $group['fields'] as $field ) {
				$field['group'] = $group['id'];
				$fields[]       = $field;
			}
		}
		return $fields;
	}

	/**
	 * Bumps the product cache version, so cached product pages and "has options" answers are fresh.
	 */
	private static function touch_products(): void {
		if ( class_exists( 'WC_Cache_Helper' ) ) {
			\WC_Cache_Helper::get_transient_version( 'product', true );
		}
	}
}
