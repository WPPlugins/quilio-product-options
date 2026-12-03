/**
 * Conditions and prices of fields, shared by the product page and the builder preview.
 * Mirrors src/Fields/Calculator.php.
 */
import { __ } from '@wordpress/i18n';
// Fields where several choices can be ticked.
export const MULTI_TYPES = [ 'checkboxes', 'products' ];

export const OPTION_TYPES = [
	'select',
	'radio',
	'checkboxes',
	'swatches',
	'images',
	'products',
];

export function formatPrice( amount, currency ) {
	const fixed = Math.abs( amount ).toFixed( currency.decimals );
	const [ whole, frac ] = fixed.split( '.' );
	const grouped = whole.replace( /\B(?=(\d{3})+(?!\d))/g, currency.thousand );
	const number = frac ? grouped + currency.decimal + frac : grouped;
	const text = currency.format
		.replace( '%1$s', currency.symbol )
		.replace( '%2$s', number )
		.replace( /&nbsp;/g, ' ' );
	return ( amount < 0 ? '−' : '' ) + text;
}

// Decimal numbers only, like PHP is_numeric (no hex, no empty text).
const isNumberText = ( t ) =>
	/^\s*[-+]?(\d+\.?\d*|\.\d+)(e[-+]?\d+)?\s*$/i.test( String( t ) );

const lower = ( s ) => String( s ).trim().toLowerCase();

export function test( value, operator, expected ) {
	let list = [];
	if ( Array.isArray( value ) ) {
		list = value.map( String );
	} else if ( value !== '' ) {
		list = [ String( value ) ];
	}
	switch ( operator ) {
		case 'empty':
			return list.length === 0;
		case 'not_empty':
			return list.length > 0;
		case 'is':
			return list.map( lower ).includes( lower( expected ) );
		case 'is_not':
			return ! list.map( lower ).includes( lower( expected ) );
		case 'contains':
			return (
				expected !== '' &&
				lower( list.join( ', ' ) ).includes( lower( expected ) )
			);
		case 'gt':
			return (
				isNumberText( list.join( ', ' ) ) &&
				isNumberText( expected ) &&
				Number( list.join( ', ' ) ) > Number( expected )
			);
		case 'lt':
			return (
				isNumberText( list.join( ', ' ) ) &&
				isNumberText( expected ) &&
				Number( list.join( ', ' ) ) < Number( expected )
			);
	}
	return false;
}

/**
 * Price next to a field or choice, like on the product page: "+$5.00", "+10%",
 * "+$0.50 per character", "+$6.00 once"; '' when free.
 *
 * @param {number} price    Amount.
 * @param {string} type     Price type.
 * @param {string} mode     item or line.
 * @param {Object} currency Currency format.
 * @return {string} Hint.
 */
export function priceHint( price, type, mode, currency ) {
	if ( ! price || type === 'formula' ) {
		return '';
	}
	const sign = price > 0 ? '+' : '−';
	const amount =
		type === 'percent'
			? `${ Math.abs( price ) }%`
			: formatPrice( Math.abs( price ), currency );
	const extra = {
		per_char: __( 'per character', 'quilio-product-options' ),
		per_unit: __( 'per unit', 'quilio-product-options' ),
	};
	let suffix = extra[ type ] || '';
	if ( ! suffix && mode === 'line' ) {
		suffix = __( 'once', 'quilio-product-options' );
	}
	return sign + amount + ( suffix ? ` ${ suffix }` : '' );
}

/**
 * Answers of visible fields only: hidden fields count as empty, for formulas too.
 *
 * @param {Object} values  Answers by field id.
 * @param {Set}    visible Visible field ids.
 * @return {Object} Answers.
 */
export function onlyVisible( values, visible ) {
	const out = {};
	Object.keys( values ).forEach( ( id ) => {
		if ( visible.has( id ) ) {
			out[ id ] = values[ id ];
		}
	} );
	return out;
}

export function visibleFields( group, values ) {
	const visible = new Set( group.fields.map( ( f ) => f.id ) );
	for ( let pass = 0; pass < 10; pass++ ) {
		let changed = false;
		group.fields.forEach( ( field ) => {
			const c = field.conditions;
			let shown = true;
			if ( c && c.enabled && c.rules.length ) {
				const results = c.rules.map( ( rule ) =>
					test(
						visible.has( rule.field )
							? ( values[ rule.field ] ?? '' )
							: '',
						rule.operator,
						rule.value
					)
				);
				const met =
					c.match === 'any'
						? results.includes( true )
						: ! results.includes( false );
				shown = c.action === 'hide' ? ! met : met;
			}
			if ( shown !== visible.has( field.id ) ) {
				changed = true;
				if ( shown ) {
					visible.add( field.id );
				} else {
					visible.delete( field.id );
				}
			}
		} );
		if ( ! changed ) {
			break;
		}
	}
	return visible;
}

export function fieldPrice( field, value, base, values, qty ) {
	let amount = 0;
	if ( OPTION_TYPES.includes( field.type ) ) {
		let chosen = [];
		if ( Array.isArray( value ) ) {
			chosen = value;
		} else if ( value !== '' ) {
			chosen = [ value ];
		}
		field.options.forEach( ( option ) => {
			if ( chosen.includes( option.id ) ) {
				amount +=
					option.priceType === 'percent'
						? ( base * option.price ) / 100
						: option.price;
			}
		} );
	} else if ( field.priceType === 'formula' ) {
		amount =
			typeof window.quilioProductOptionsFormula === 'function'
				? window.quilioProductOptionsFormula( field, values, base, qty )
				: 0;
	} else {
		const text = Array.isArray( value ) ? value.join( ', ' ) : value;
		if ( String( text ).trim() !== '' ) {
			switch ( field.priceType ) {
				case 'percent':
					amount = ( base * field.price ) / 100;
					break;
				case 'per_char':
					amount =
						// Characters, not UTF-16 units (an emoji is one), like mb_strlen.
						Array.from( String( text ).replace( /\s+/g, '' ) )
							.length * field.price;
					break;
				case 'per_unit':
					amount = isNaN( text ) ? 0 : Number( text ) * field.price;
					break;
				default:
					amount = field.price;
			}
		}
	}
	return field.priceMode === 'line'
		? { item: 0, line: amount }
		: { item: amount, line: 0 };
}
