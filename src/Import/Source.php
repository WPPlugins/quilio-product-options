<?php
/**
 * A plugin to import option groups from.
 *
 * @package Quilio\ProductOptions
 */

namespace Quilio\ProductOptions\Import;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the groups of one plugin and converts them to Product Options groups.
 */
abstract class Source {

	/**
	 * What could not be converted, for the message after import.
	 *
	 * @var array<string, string>
	 */
	protected $notes = array();

	/**
	 * Name of the plugin.
	 */
	abstract public function label(): string;

	/**
	 * Groups as input for Groups::save(), with "source" (id in the other plugin).
	 *
	 * @return array<int, array{source: string, title: string, fields: array<int, array<string, mixed>>, rules: array<string, mixed>}>
	 */
	abstract public function groups(): array;

	/**
	 * Notes about the last read.
	 *
	 * @return string[]
	 */
	public function notes(): array {
		return array_values( $this->notes );
	}

	/**
	 * Adds a note once.
	 *
	 * @param string $key  Key.
	 * @param string $text Text.
	 */
	protected function note( string $key, string $text ): void {
		$this->notes[ $key ] = $text;
	}

	/**
	 * Note about a field type that has no match.
	 *
	 * @param string $type Type in the other plugin.
	 */
	protected function skip_type( string $type ): void {
		$this->note(
			'type-' . $type,
			sprintf(
				/* translators: %s: field type of another plugin. */
				__( 'Fields of type "%s" were not imported.', 'quilio-product-options' ),
				$type
			)
		);
	}

	/**
	 * A choice.
	 *
	 * @param string $label   Label.
	 * @param float  $price   Price.
	 * @param string $type    flat or percent.
	 * @param bool   $chosen  Chosen by default.
	 * @param string $id      Id ('' to make one from the label).
	 * @return array<string, mixed>
	 */
	protected function option( string $label, float $price = 0.0, string $type = 'flat', bool $chosen = false, string $id = '' ): array {
		return array(
			'id'        => '' !== $id ? Importer::option_id( $id ) : Importer::option_id( $label ),
			'label'     => $label,
			'price'     => $price,
			'priceType' => 'percent' === $type ? 'percent' : 'flat',
			'default'   => $chosen,
		);
	}

	/**
	 * Price and type of a price written like "5" or "10%".
	 *
	 * @param mixed $value Value.
	 * @return array{0: float, 1: string}
	 */
	protected function price( $value ): array {
		$text = trim( (string) $value );
		if ( '' !== $text && '%' === substr( $text, -1 ) ) {
			return array( (float) str_replace( ',', '.', substr( $text, 0, -1 ) ), 'percent' );
		}
		return array( (float) str_replace( ',', '.', $text ), 'flat' );
	}
}
