/**
 * Import of option groups from other add-on plugins (shown only when their data is found).
 */
import { createElement, useEffect, useState } from '@wordpress/element';
import { Button } from '@wordpress/components';
import { __, _n, sprintf } from '@wordpress/i18n';

import { getImports, runImport, errorMessage } from '../api';

export default function ImportCard( { notify, onDone } ) {
	const [ sources, setSources ] = useState( [] );
	const [ busy, setBusy ] = useState( '' );
	const [ notes, setNotes ] = useState( [] );

	const load = () =>
		getImports()
			.then( setSources )
			.catch( () => setSources( [] ) );

	useEffect( () => {
		load();
	}, [] );

	// Nothing found, or everything imported already (and no notes to show).
	if (
		! notes.length &&
		sources.every( ( source ) => source.imported >= source.groups )
	) {
		return null;
	}

	const start = ( source ) => {
		setBusy( source.key );
		runImport( source.key )
			.then( ( result ) => {
				setNotes( result.notes || [] );
				notify( {
					text: result.added
						? sprintf(
								/* translators: %d: number of groups. */
								_n(
									'%d group imported. Check it and turn it on.',
									'%d groups imported. Check them and turn them on.',
									result.added,
									'quilio-product-options'
								),
								result.added
							)
						: __(
								'These groups were already imported.',
								'quilio-product-options'
							),
				} );
				load();
				if ( onDone ) {
					onDone();
				}
			} )
			.catch( ( e ) =>
				notify( { text: errorMessage( e ), status: 'error' } )
			)
			.finally( () => setBusy( '' ) );
	};

	return (
		<section className="qpo-card qpo-import">
			<h3>
				{ __(
					'Moving from another plugin?',
					'quilio-product-options'
				) }
			</h3>
			<p className="qpo-muted">
				{ __(
					'We found option groups of another plugin. Import them in one click: they are added turned off, so you can check them, then turn them on and deactivate the old plugin. Nothing in the old plugin changes.',
					'quilio-product-options'
				) }
			</p>
			<ul className="qpo-import__list">
				{ sources.map( ( source ) => (
					<li key={ source.key }>
						<span>
							<strong>{ source.label }</strong>
							<span className="qpo-muted">
								{ ' ' }
								{ sprintf(
									/* translators: 1: number of groups, 2: number already imported. */
									_n(
										'%1$d group, %2$d imported',
										'%1$d groups, %2$d imported',
										source.groups,
										'quilio-product-options'
									),
									source.groups,
									source.imported
								) }
							</span>
						</span>
						<Button
							variant="secondary"
							isBusy={ busy === source.key }
							disabled={
								!! busy || source.imported >= source.groups
							}
							onClick={ () => start( source ) }
						>
							{ source.imported >= source.groups
								? __( 'Imported', 'quilio-product-options' )
								: __( 'Import', 'quilio-product-options' ) }
						</Button>
					</li>
				) ) }
			</ul>
			{ notes.length > 0 && (
				<ul className="qpo-import__notes">
					{ notes.map( ( note ) => (
						<li key={ note }>{ note }</li>
					) ) }
				</ul>
			) }
		</section>
	);
}
