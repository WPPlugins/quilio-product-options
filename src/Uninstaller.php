<?php
/**
 * Removes plugin data when the plugin is deleted (unless the user chose to keep it).
 *
 * @package Quilio\ProductOptions
 */

namespace Quilio\ProductOptions;

defined( 'ABSPATH' ) || exit;

/**
 * Deletes option groups, product settings and options. Answers already written into orders stay:
 * they are part of the store's order history.
 */
class Uninstaller {

	const OPTIONS = array( 'quilio_po_settings', 'quilio_po_review', 'quilio_po_pro' );

	/**
	 * Deletes the data of every site.
	 */
	public static function run(): void {
		if ( ! is_multisite() ) {
			self::uninstall_site();
			return;
		}
		foreach ( get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		) as $site_id ) {
			switch_to_blog( (int) $site_id );
			self::uninstall_site();
			restore_current_blog();
		}
	}

	/**
	 * Deletes the data of the current site.
	 */
	public static function uninstall_site(): void {
		global $wpdb;

		// Files of carts that never became orders (Pro uploads) are temporary: always removed.
		wp_clear_scheduled_hook( 'quilio_po/clean_uploads' );
		$uploads = wp_get_upload_dir();
		foreach ( (array) glob( untrailingslashit( (string) $uploads['basedir'] ) . '/quilio-product-options/cart/*' ) as $file ) {
			if ( is_string( $file ) && is_file( $file ) ) {
				wp_delete_file( $file );
			}
		}

		$settings = get_option( 'quilio_po_settings' );
		if ( is_array( $settings ) && ! empty( $settings['keep_data'] ) ) {
			return;
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_query_meta_key
		$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT ID FROM %i WHERE post_type = %s', $wpdb->posts, 'quilio_po_group' ) );
		foreach ( (array) $ids as $id ) {
			wp_delete_post( (int) $id, true );
		}
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE meta_key IN (%s, %s)', $wpdb->postmeta, '_quilio_po_groups', '_quilio_po_exclude_global' ) );
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE meta_key = %s', $wpdb->usermeta, 'quilio_po_dismissed_welcome' ) );
		// phpcs:enable

		foreach ( self::OPTIONS as $option ) {
			delete_option( $option );
		}
	}
}
