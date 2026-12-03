/**
 * Product page: shows fields by their conditions and keeps the total up to date.
 * Plain JavaScript, no dependencies. The server checks and prices everything again.
 */
import './frontend.scss';

import {
	formatPrice,
	visibleFields,
	fieldPrice,
	onlyVisible,
	MULTI_TYPES,
} from '../logic';

function valuesOf( groupEl, group ) {
	const values = {};
	group.fields.forEach( ( field ) => {
		const name = `quilio_po[${ group.id }][${ field.id }]`;
		const inputs = groupEl.querySelectorAll(
			`[name="${ name }"], [name="${ name }[]"]`
		);
		if ( MULTI_TYPES.includes( field.type ) ) {
			values[ field.id ] = Array.from( inputs )
				.filter( ( input ) => input.checked )
				.map( ( input ) => input.value );
			return;
		}
		let value = '';
		inputs.forEach( ( input ) => {
			if ( input.type === 'radio' || input.type === 'checkbox' ) {
				if ( input.checked ) {
					value = input.value;
				}
			} else if ( input.type === 'file' ) {
				value =
					input.files && input.files.length
						? input.files[ 0 ].name
						: '';
			} else {
				value = input.value.trim();
			}
		} );
		values[ field.id ] = value;
	} );
	return values;
}

function setup( root ) {
	let config;
	try {
		config = JSON.parse( root.dataset.quilioPo );
	} catch {
		return;
	}
	const form = root.closest( 'form' ) || document;
	const totals = root.querySelector( '.qpo-totals' );
	let base = config.base;

	// Prices are stored like product prices; the base is already a displayed price.
	const ratio = config.ratio || 1;

	const update = () => {
		const qtyInput = form.querySelector(
			'input.qty, input[name="quantity"]'
		);
		const qty = Math.max(
			1,
			parseInt( qtyInput ? qtyInput.value : '1', 10 ) || 1
		);
		const baseRaw = base === null ? 0 : base / ratio;
		let perItem = 0;
		let perLine = 0;

		config.groups.forEach( ( group ) => {
			const groupEl = root.querySelector(
				`[data-group="${ group.id }"]`
			);
			if ( ! groupEl ) {
				return;
			}
			const values = valuesOf( groupEl, group );
			const visible = visibleFields( group, values );
			const shown = onlyVisible( values, visible );
			group.fields.forEach( ( field ) => {
				const el = groupEl.querySelector(
					`[data-field="${ field.id }"]`
				);
				if ( ! el ) {
					return;
				}
				const show = visible.has( field.id );
				el.hidden = ! show;
				// Hidden fields are not sent and not required.
				el.querySelectorAll( 'input, select, textarea' ).forEach(
					( input ) => {
						input.disabled = ! show;
					}
				);
				if ( show ) {
					const price = fieldPrice(
						field,
						values[ field.id ] ?? '',
						baseRaw,
						shown,
						qty
					);
					perItem += price.item;
					perLine += price.line;
					const output = el.querySelector( '.qpo-formula-value' );
					if ( output ) {
						output.textContent =
							base === null
								? '—'
								: formatPrice(
										( price.item + price.line ) * ratio,
										config.currency
									);
					}
				}
			} );
		} );

		if ( ! totals ) {
			return;
		}
		const options = ( perItem * qty + perLine ) * ratio;
		if ( base === null || options === 0 ) {
			totals.hidden = true;
			return;
		}
		totals.hidden = false;
		totals.querySelector( '.qpo-totals__options' ).textContent =
			( options > 0 ? '+' : '' ) +
			formatPrice( options, config.currency );
		totals.querySelector( '.qpo-totals__total' ).textContent = formatPrice(
			base * qty + options,
			config.currency
		);
	};

	form.addEventListener( 'input', update );
	form.addEventListener( 'change', update );
	// Pro price formulas load after this script and ask for a new total.
	document.addEventListener( 'quilio-po:refresh', update );

	// File fields need a multipart form (WooCommerce product forms are not).
	if ( form !== document && root.querySelector( 'input[type="file"]' ) ) {
		form.setAttribute( 'enctype', 'multipart/form-data' );
	}

	// Variable products: the base price is the price of the chosen variation (WooCommerce events use jQuery).
	if ( window.jQuery && form !== document ) {
		window
			.jQuery( form )
			.on( 'found_variation', ( event, variation ) => {
				base = Number( variation.display_price );
				update();
			} )
			.on( 'reset_data hide_variation', () => {
				base = null;
				update();
			} );
	}
	update();
}

function init() {
	document.querySelectorAll( '.qpo-options' ).forEach( setup );
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', init );
} else {
	init();
}
