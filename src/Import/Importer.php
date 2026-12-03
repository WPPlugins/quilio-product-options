<?php
/**
 * Import of option groups from other product add-on plugins.
 *
 * @package Quilio\ProductOptions
 */

namespace Quilio\ProductOptions\Import;

use Quilio\ProductOptions\Fields\Schema;
use Quilio\ProductOptions\Groups;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the field groups another plugin left in the database (it does not need to be active)
 * and adds them as new, inactive groups, so the store can check them before switching.
 * Each source group is imported once.
 */
class Importer {

	const SOURCE_META = '_quilio_po_source';

	/**
	 * Known sources.
	 *
	 * @return array<string, Source>
	 */
	public static function sources(): array {
		return array(
			'apf'       => new Apf(),
			'themehigh' => new ThemeHigh(),
			'ppom'      => new Ppom(),
		);
	}

	/**
	 * Sources that have groups to import.
	 *
	 * @return array<int, array{key: string, label: string, groups: int, imported: int}>
	 */
	public static function available(): array {
		$list = array();
		foreach ( self::sources() as $key => $source ) {
			$groups = $source->groups();
			if ( ! $groups ) {
				continue;
			}
			$imported = 0;
			foreach ( $groups as $group ) {
				$imported += self::find( $key . ':' . $group['source'] ) ? 1 : 0;
			}
			$list[] = array(
				'key'      => $key,
				'label'    => $source->label(),
				'groups'   => count( $groups ),
				'imported' => $imported,
			);
		}
		return $list;
	}

	/**
	 * Imports the groups of a source.
	 *
	 * @param string $key Source key.
	 * @return array{added: int, skipped: int, notes: string[]}|\WP_Error
	 */
	public static function run( string $key ) {
		$sources = self::sources();
		if ( ! isset( $sources[ $key ] ) ) {
			return new \WP_Error( 'quilio_po_unknown_source', __( 'Unknown plugin to import from.', 'quilio-product-options' ), array( 'status' => 400 ) );
		}
		$source = $sources[ $key ];
		$added  = 0;
		$known  = 0;
		foreach ( $source->groups() as $group ) {
			$tag = $key . ':' . $group['source'];
			if ( self::find( $tag ) ) {
				++$known;
				continue;
			}
			$saved = Groups::save(
				array(
					'title'  => $group['title'],
					'active' => false,
					'fields' => $group['fields'],
					'rules'  => $group['rules'],
				)
			);
			if ( is_wp_error( $saved ) ) {
				continue;
			}
			update_post_meta( (int) $saved['id'], self::SOURCE_META, $tag );
			++$added;
		}
		return array(
			'added'   => $added,
			'skipped' => $known,
			'notes'   => $source->notes(),
		);
	}

	/**
	 * Group already imported from a source group.
	 *
	 * @param string $tag Source key and id.
	 */
	private static function find( string $tag ): int {
		$ids = get_posts(
			array(
				'post_type'   => Groups::POST_TYPE,
				'post_status' => array( 'publish', 'draft' ),
				'numberposts' => 1,
				'fields'      => 'ids',
				'meta_key'    => self::SOURCE_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- runs only when importing.
				'meta_value'  => $tag, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- runs only when importing.
			)
		);
		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * Option id from a label or value of another plugin (stable, so conditions can point to it).
	 *
	 * @param string $value Label or value.
	 */
	public static function option_id( string $value ): string {
		// Latin labels give readable ids; others (Cyrillic, long) a hash, so they can't collide.
		$id = Schema::id( sanitize_title( $value ), false );
		if ( '' === $id || false !== strpos( sanitize_title( $value ), '%' ) || strlen( sanitize_title( $value ) ) > 40 ) {
			return 'o' . substr( md5( $value ), 0, 12 );
		}
		return $id;
	}

	/**
	 * Term ids from ids or slugs.
	 *
	 * @param array<int, mixed> $values   Ids or slugs.
	 * @param string            $taxonomy Taxonomy.
	 * @return int[]
	 */
	public static function term_ids( array $values, string $taxonomy ): array {
		$ids = array();
		foreach ( $values as $value ) {
			if ( is_numeric( $value ) ) {
				$ids[] = (int) $value;
				continue;
			}
			$term = get_term_by( 'slug', sanitize_title( (string) $value ), $taxonomy );
			if ( $term instanceof \WP_Term ) {
				$ids[] = (int) $term->term_id;
			}
		}
		return array_values( array_unique( array_filter( $ids ) ) );
	}

	/**
	 * Turns stored objects of another plugin (read without its classes) into arrays.
	 *
	 * @param mixed $value Value.
	 * @return mixed
	 */
	public static function plain( $value ) {
		if ( is_object( $value ) ) {
			$array = array();
			foreach ( (array) $value as $key => $item ) {
				// Protected and private properties come with "\0*\0" or "\0Class\0" in front.
				$name = (string) $key;
				$cut  = strrpos( $name, "\0" );
				$array[ false === $cut ? $name : substr( $name, $cut + 1 ) ] = self::plain( $item );
			}
			return $array;
		}
		if ( is_array( $value ) ) {
			return array_map( array( self::class, 'plain' ), $value );
		}
		return $value;
	}

	/**
	 * Reads a serialized value without creating objects of other plugins.
	 *
	 * @param mixed $value Stored value.
	 * @return mixed
	 */
	public static function unserialize( $value ) {
		if ( is_string( $value ) && is_serialized( $value ) ) {
			$value = @unserialize( trim( $value ), array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize, WordPress.PHP.NoSilencedErrors.Discouraged -- no objects are created; broken data is skipped.
		}
		return self::plain( $value );
	}
}
