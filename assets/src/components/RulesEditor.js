import { createElement, useEffect, useRef, useState } from '@wordpress/element';
import { FormTokenField, RadioControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { lookup } from '../api';

/**
 * Picker of products, categories or tags (ids in, ids out).
 *
 * @param {Object}   props          Props.
 * @param {string}   props.kind     products, categories or tags.
 * @param {number[]} props.value    Chosen ids.
 * @param {string}   props.label    Label.
 * @param {Function} props.onChange Called with new ids.
 */
function Picker( { kind, value, label, onChange } ) {
	const [ known, setKnown ] = useState( {} );
	const [ suggestions, setSuggestions ] = useState( [] );
	const timer = useRef();

	const remember = ( items ) =>
		setKnown( ( current ) => {
			const next = { ...current };
			items.forEach( ( item ) => {
				next[ item.id ] = item.label;
			} );
			return next;
		} );

	useEffect( () => {
		const missing = value.filter( ( id ) => ! known[ id ] );
		if ( missing.length ) {
			lookup( kind, { include: missing } ).then( ( r ) =>
				remember( r.items )
			);
		}
	}, [ kind, value.join( ',' ) ] ); // eslint-disable-line react-hooks/exhaustive-deps

	const search = ( text ) => {
		clearTimeout( timer.current );
		timer.current = setTimeout( () => {
			lookup( kind, { search: text } ).then( ( r ) => {
				remember( r.items );
				setSuggestions(
					r.items.map( ( item ) => `${ item.label } #${ item.id }` )
				);
			} );
		}, 250 );
	};

	const tokens = value.map( ( id ) =>
		known[ id ] ? `${ known[ id ] } #${ id }` : `#${ id }`
	);

	return (
		<FormTokenField
			__nextHasNoMarginBottom
			__next40pxDefaultSize
			label={ label }
			value={ tokens }
			suggestions={ suggestions }
			onInputChange={ search }
			onFocus={ () => search( '' ) }
			displayTransform={ ( token ) =>
				String( token ).replace( / #\d+$/, '' )
			}
			onChange={ ( next ) =>
				onChange(
					next
						.map( ( token ) => {
							const match = /#(\d+)$/.exec(
								typeof token === 'string' ? token : token.value
							);
							return match ? Number( match[ 1 ] ) : 0;
						} )
						.filter( Boolean )
				)
			}
			__experimentalShowHowTo={ false }
			__experimentalExpandOnFocus
		/>
	);
}

export default function RulesEditor( { rules, onChange } ) {
	const set = ( patch ) => onChange( { ...rules, ...patch } );
	return (
		<section className="qpo-card qpo-rules">
			<h3>{ __( 'Show on', 'quilio-product-options' ) }</h3>
			<RadioControl
				selected={ rules.scope }
				options={ [
					{
						value: 'all',
						label: __( 'All products', 'quilio-product-options' ),
					},
					{
						value: 'categories',
						label: __(
							'Products in categories',
							'quilio-product-options'
						),
					},
					{
						value: 'tags',
						label: __(
							'Products with tags',
							'quilio-product-options'
						),
					},
					{
						value: 'products',
						label: __(
							'Chosen products',
							'quilio-product-options'
						),
					},
					{
						value: 'none',
						label: __(
							'Only where added in the product editor',
							'quilio-product-options'
						),
					},
				] }
				onChange={ ( scope ) => set( { scope } ) }
			/>
			{ rules.scope === 'categories' && (
				<Picker
					kind="categories"
					label={ __( 'Categories', 'quilio-product-options' ) }
					value={ rules.categories }
					onChange={ ( categories ) => set( { categories } ) }
				/>
			) }
			{ rules.scope === 'tags' && (
				<Picker
					kind="tags"
					label={ __( 'Tags', 'quilio-product-options' ) }
					value={ rules.tags }
					onChange={ ( tags ) => set( { tags } ) }
				/>
			) }
			{ rules.scope === 'products' && (
				<Picker
					kind="products"
					label={ __( 'Products', 'quilio-product-options' ) }
					value={ rules.products }
					onChange={ ( products ) => set( { products } ) }
				/>
			) }
			{ [ 'all', 'categories', 'tags' ].includes( rules.scope ) && (
				<Picker
					kind="products"
					label={ __(
						'Except these products',
						'quilio-product-options'
					) }
					value={ rules.exclude }
					onChange={ ( exclude ) => set( { exclude } ) }
				/>
			) }
			{ rules.scope === 'none' && (
				<p className="qpo-muted">
					{ __(
						'Open a product and tick this group in its “Product options” tab.',
						'quilio-product-options'
					) }
				</p>
			) }
		</section>
	);
}
