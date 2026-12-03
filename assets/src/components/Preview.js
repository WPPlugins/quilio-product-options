/* eslint-disable jsx-a11y/label-has-associated-control -- every label wraps its control. */
import { createElement, useMemo, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import {
	fieldPrice,
	formatPrice,
	onlyVisible,
	OPTION_TYPES,
	priceHint,
	visibleFields,
	MULTI_TYPES,
} from '../logic';

const SAMPLE_PRICE = 100;

function nextValue( multi, checked, value, id ) {
	if ( ! multi ) {
		return id;
	}
	return checked
		? value.filter( ( x ) => x !== id )
		: [ ...( value || [] ), id ];
}

/**
 * Live preview of the fields as shoppers see them, with conditions and the total.
 *
 * @param {Object} props        Props.
 * @param {Array}  props.fields Fields.
 */
export default function Preview( { fields } ) {
	const [ values, setValues ] = useState( {} );
	const currency = ( window.quilioProductOptions || {} ).currency;
	const set = ( id, value ) =>
		setValues( ( v ) => ( { ...v, [ id ]: value } ) );

	const current = useMemo( () => {
		const out = {};
		fields.forEach( ( f ) => {
			if ( values[ f.id ] !== undefined ) {
				out[ f.id ] = values[ f.id ];
			} else if ( OPTION_TYPES.includes( f.type ) ) {
				const defaults = f.options
					.filter( ( o ) => o.default )
					.map( ( o ) => o.id );
				out[ f.id ] = MULTI_TYPES.includes( f.type )
					? defaults
					: defaults[ 0 ] || '';
			} else {
				out[ f.id ] = f.default || '';
				if ( f.type === 'toggle' ) {
					out[ f.id ] = f.default ? '1' : '';
				}
			}
		} );
		return out;
	}, [ fields, values ] );

	const visible = visibleFields( { fields }, current );
	const shown = onlyVisible( current, visible );
	let total = 0;
	fields.forEach( ( f ) => {
		if ( visible.has( f.id ) ) {
			const p = fieldPrice(
				f,
				current[ f.id ] ?? '',
				SAMPLE_PRICE,
				shown,
				1
			);
			total += p.item + p.line;
		}
	} );

	const hint = ( price, type, mode ) => {
		const text = priceHint( price, type, mode, currency );
		return text ? ` (${ text })` : '';
	};

	return (
		<section className="qpo-card qpo-preview">
			<h3>{ __( 'Preview', 'quilio-product-options' ) }</h3>
			<p className="qpo-muted">
				{ __(
					'Try it: conditions and prices work here like on the product page.',
					'quilio-product-options'
				) }
			</p>
			<div className="qpo-preview__body">
				{ ! fields.length && <p className="qpo-muted">—</p> }
				{ fields.map( ( f ) => {
					if ( ! visible.has( f.id ) ) {
						return null;
					}
					const value = current[ f.id ];
					const label = (
						<span className="qpo-preview__label">
							{ f.label }
							{ f.required && <span className="qpo-req">*</span> }
							{ ! OPTION_TYPES.includes( f.type ) &&
								f.priceType !== 'formula' && (
									<span className="qpo-muted">
										{ hint(
											f.price,
											f.priceType,
											f.priceMode
										) }
									</span>
								) }
						</span>
					);
					switch ( f.type ) {
						case 'heading':
							return <h4 key={ f.id }>{ f.label }</h4>;
						case 'paragraph':
							return (
								<p key={ f.id }>{ f.description || f.label }</p>
							);
						case 'select':
							return (
								<label
									key={ f.id }
									className="qpo-preview__field"
								>
									{ label }
									<select
										value={ value }
										onChange={ ( e ) =>
											set( f.id, e.target.value )
										}
									>
										<option value="">
											{ f.placeholder ||
												__(
													'Choose an option',
													'quilio-product-options'
												) }
										</option>
										{ f.options.map( ( o ) => (
											<option key={ o.id } value={ o.id }>
												{ o.label +
													hint(
														o.price,
														o.priceType,
														f.priceMode
													) }
											</option>
										) ) }
									</select>
								</label>
							);
						case 'radio':
						case 'checkboxes':
						case 'products':
						case 'swatches':
						case 'images':
							return (
								<fieldset
									key={ f.id }
									className="qpo-preview__field"
								>
									<legend>{ label }</legend>
									{ f.options.map( ( o ) => {
										const multi = MULTI_TYPES.includes(
											f.type
										);
										const checked = multi
											? ( value || [] ).includes( o.id )
											: value === o.id;
										return (
											<label
												key={ o.id }
												className="qpo-preview__choice"
											>
												<input
													type={
														multi
															? 'checkbox'
															: 'radio'
													}
													checked={ checked }
													onChange={ () =>
														set(
															f.id,
															nextValue(
																multi,
																checked,
																value,
																o.id
															)
														)
													}
												/>
												{ o.color && (
													<span
														className="qpo-dot"
														style={ {
															background: o.color,
														} }
													/>
												) }
												{ o.label }
												<span className="qpo-muted">
													{ hint(
														o.price,
														o.priceType,
														f.priceMode
													) }
												</span>
											</label>
										);
									} ) }
								</fieldset>
							);
						case 'toggle':
							return (
								<label
									key={ f.id }
									className="qpo-preview__choice"
								>
									<input
										type="checkbox"
										checked={ !! value }
										onChange={ ( e ) =>
											set(
												f.id,
												e.target.checked ? '1' : ''
											)
										}
									/>
									{ f.label }
									<span className="qpo-muted">
										{ hint(
											f.price,
											f.priceType,
											f.priceMode
										) }
									</span>
								</label>
							);
						case 'formula':
							return (
								<div
									key={ f.id }
									className="qpo-preview__field"
								>
									{ label }
									<strong>
										{ formatPrice(
											fieldPrice(
												f,
												'',
												SAMPLE_PRICE,
												shown,
												1
											).item,
											currency
										) }
									</strong>
								</div>
							);
						case 'textarea':
							return (
								<label
									key={ f.id }
									className="qpo-preview__field"
								>
									{ label }
									<textarea
										rows={ 2 }
										value={ value }
										placeholder={ f.placeholder }
										onChange={ ( e ) =>
											set( f.id, e.target.value )
										}
									/>
								</label>
							);
						default:
							return (
								<label
									key={ f.id }
									className="qpo-preview__field"
								>
									{ label }
									<input
										type={
											[ 'number', 'date' ].includes(
												f.type
											)
												? f.type
												: 'text'
										}
										value={
											f.type === 'file'
												? undefined
												: value
										}
										placeholder={ f.placeholder }
										disabled={ f.type === 'file' }
										onChange={ ( e ) =>
											set( f.id, e.target.value )
										}
									/>
								</label>
							);
					}
				} ) }
			</div>
			<div className="qpo-preview__total">
				<span>
					{ __( 'Options for a', 'quilio-product-options' ) }{ ' ' }
					{ formatPrice( SAMPLE_PRICE, currency ) }{ ' ' }
					{ __( 'product', 'quilio-product-options' ) }
				</span>
				<strong>
					{ ( total >= 0 ? '+' : '' ) +
						formatPrice( total, currency ) }
				</strong>
			</div>
		</section>
	);
}
