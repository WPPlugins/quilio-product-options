<?php
/**
 * "Product options" tab in the product editor.
 *
 * @package Quilio\ProductOptions
 */

namespace Quilio\ProductOptions\Admin;

use Quilio\ProductOptions\Access;
use Quilio\ProductOptions\Groups;

defined( 'ABSPATH' ) || exit;

/**
 * Shows which option groups apply to the product, lets the shop add groups to this product only
 * or turn off the groups for all products and categories here.
 */
class ProductTab {

	const NONCE = 'quilio_po_product_tab';

	/**
	 * Registers hooks.
	 */
	public static function register(): void {
		add_filter( 'woocommerce_product_data_tabs', array( self::class, 'tab' ) );
		add_action( 'woocommerce_product_data_panels', array( self::class, 'panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( self::class, 'save' ) );
	}

	/**
	 * Adds the tab.
	 *
	 * @param array<string, array<string, mixed>> $tabs Tabs.
	 * @return array<string, array<string, mixed>>
	 */
	public static function tab( $tabs ): array {
		$tabs['quilio_po'] = array(
			'label'    => __( 'Product options', 'quilio-product-options' ),
			'target'   => 'quilio_po_data',
			'class'    => array( 'hide_if_grouped', 'hide_if_external' ),
			'priority' => 65,
		);
		return (array) $tabs;
	}

	/**
	 * Prints the panel.
	 */
	public static function panel(): void {
		global $post;
		$product_id = $post instanceof \WP_Post ? (int) $post->ID : 0;
		$own        = array_map( 'intval', (array) get_post_meta( $product_id, Groups::PRODUCT_GROUPS, true ) );
		$no_global  = 'yes' === get_post_meta( $product_id, Groups::PRODUCT_EXCLUDE_GLOBAL, true );
		$product    = wc_get_product( $product_id );
		$applied    = $product ? wp_list_pluck( Groups::for_product( $product ), 'id' ) : array();

		echo '<div id="quilio_po_data" class="panel woocommerce_options_panel hidden"><div class="options_group">';
		wp_nonce_field( self::NONCE, self::NONCE );

		$groups = Groups::all();
		if ( ! $groups ) {
			printf(
				'<p>%1$s <a href="%2$s">%3$s</a></p>',
				esc_html__( 'No option groups yet.', 'quilio-product-options' ),
				esc_url( AdminPage::url( array( 'new' => 1 ) ) ),
				esc_html__( 'Create one', 'quilio-product-options' )
			);
		} else {
			echo '<p class="form-field"><strong>' . esc_html__( 'Option groups on this product', 'quilio-product-options' ) . '</strong></p>';
			foreach ( $groups as $id => $group ) {
				$global = ! in_array( $id, $own, true ) && in_array( $id, $applied, true );
				printf(
					'<p class="form-field"><label><input type="checkbox" name="quilio_po_groups[]" value="%1$d"%2$s> %3$s</label> %4$s <a href="%5$s">%6$s</a></p>',
					(int) $id,
					checked( in_array( $id, $own, true ), true, false ),
					esc_html( $group['title'] ),
					esc_html( $group['active'] ? ( $global ? __( '— applies by its rules', 'quilio-product-options' ) : '' ) : __( '— inactive', 'quilio-product-options' ) ),
					esc_url( AdminPage::url( array( 'group' => (int) $id ) ) ),
					esc_html__( 'Edit', 'quilio-product-options' )
				);
			}
			woocommerce_wp_checkbox(
				array(
					'id'          => 'quilio_po_exclude_global',
					'label'       => __( 'Only the groups ticked above', 'quilio-product-options' ),
					'description' => __( 'Groups set to all products, categories or tags do not apply to this product.', 'quilio-product-options' ),
					'value'       => $no_global ? 'yes' : 'no',
				)
			);
		}
		echo '</div></div>';
	}

	/**
	 * Saves the panel.
	 *
	 * @param \WC_Product $product Product.
	 */
	public static function save( $product ): void {
		if ( ! $product instanceof \WC_Product || ! Access::can_use() || ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE ] ) ), self::NONCE ) ) {
			return;
		}
		$ids = isset( $_POST['quilio_po_groups'] ) ? array_values( array_unique( array_filter( array_map( 'absint', (array) wp_unslash( $_POST['quilio_po_groups'] ) ) ) ) ) : array();
		$ids = array_values(
			array_filter(
				$ids,
				static function ( $id ) {
					return null !== Groups::get( (int) $id );
				}
			)
		);
		$product->update_meta_data( Groups::PRODUCT_GROUPS, $ids );
		$product->update_meta_data( Groups::PRODUCT_EXCLUDE_GLOBAL, isset( $_POST['quilio_po_exclude_global'] ) ? 'yes' : 'no' );
	}
}
