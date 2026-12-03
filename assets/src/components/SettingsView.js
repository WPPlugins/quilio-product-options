import { createElement, useState } from '@wordpress/element';
import { Button, ToggleControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { saveSettings, errorMessage } from '../api';
import { proSlot } from '../pro';

export default function SettingsView( { meta, setMeta, notify } ) {
	const [ form, setForm ] = useState( meta.settings );
	const [ busy, setBusy ] = useState( false );
	const set = ( key ) => ( value ) =>
		setForm( ( f ) => ( { ...f, [ key ]: value } ) );

	const save = async () => {
		setBusy( true );
		try {
			const result = await saveSettings( form );
			setMeta( result );
			setForm( result.settings );
			notify( {
				text: __( 'Settings saved.', 'quilio-product-options' ),
			} );
		} catch ( e ) {
			notify( { text: errorMessage( e ), status: 'error' } );
		} finally {
			setBusy( false );
		}
	};

	return (
		<section className="qpo-card qpo-settings">
			<h3>{ __( 'Product page', 'quilio-product-options' ) }</h3>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __(
					'Show the price next to each choice',
					'quilio-product-options'
				) }
				help={ __(
					'For example “Gift wrap (+$5.00)”.',
					'quilio-product-options'
				) }
				checked={ !! form.show_option_prices }
				onChange={ set( 'show_option_prices' ) }
			/>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __(
					'Show the options total and the total price',
					'quilio-product-options'
				) }
				help={ __(
					'Updated as the customer chooses.',
					'quilio-product-options'
				) }
				checked={ !! form.show_totals }
				onChange={ set( 'show_totals' ) }
			/>
			<h3>{ __( 'Cart and orders', 'quilio-product-options' ) }</h3>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __(
					'Show the price of each choice in the cart and checkout',
					'quilio-product-options'
				) }
				checked={ !! form.show_prices_in_cart }
				onChange={ set( 'show_prices_in_cart' ) }
			/>
			<h3>{ __( 'Data', 'quilio-product-options' ) }</h3>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __(
					'Keep option groups when the plugin is deleted',
					'quilio-product-options'
				) }
				help={ __(
					'Choices saved in orders always stay.',
					'quilio-product-options'
				) }
				checked={ !! form.keep_data }
				onChange={ set( 'keep_data' ) }
			/>
			<div>
				<Button
					variant="primary"
					onClick={ save }
					isBusy={ busy }
					disabled={ busy }
				>
					{ __( 'Save settings', 'quilio-product-options' ) }
				</Button>
			</div>
			{ proSlot( 'settings', { notify } ) }
		</section>
	);
}
