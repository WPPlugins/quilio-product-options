import {
	createElement,
	Fragment,
	useEffect,
	useState,
} from '@wordpress/element';
import { Button, FormToggle, Notice, Spinner } from '@wordpress/components';
import { __, _n, sprintf } from '@wordpress/i18n';

import {
	deleteGroup,
	duplicateGroup,
	getGroups,
	orderGroups,
	saveGroup,
	errorMessage,
} from '../api';
import { templates } from '../fields';
import Icon from '../icons';
import { PRO } from '../pro';
import Confirm from './Confirm';
import ImportCard from './ImportCard';
import ProTeaser from './ProTeaser';
import ReviewHint from './ReviewHint';

function Templates( { go } ) {
	return (
		<div className="qpo-templates">
			{ templates().map( ( t ) => (
				<button
					key={ t.key }
					type="button"
					className="qpo-template"
					onClick={ () =>
						t.pro && ! PRO.active
							? window.open(
									PRO.upgradeUrl,
									'_blank',
									'noopener'
								)
							: go( { view: 'edit', id: 0, template: t.key } )
					}
				>
					<strong>
						{ t.title }
						{ t.pro && (
							<span className="qpo-badge qpo-badge--small">
								Pro
							</span>
						) }
					</strong>
					<span>{ t.description }</span>
				</button>
			) ) }
		</div>
	);
}

export default function GroupList( { go, notify } ) {
	const [ data, setData ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ confirm, setConfirm ] = useState( null );

	const load = () =>
		getGroups()
			.then( setData )
			.catch( ( e ) => setError( errorMessage( e ) ) );

	useEffect( () => {
		load();
	}, [] );

	const run = async ( promise, text ) => {
		try {
			await promise;
			if ( text ) {
				notify( { text } );
			}
			load();
		} catch ( e ) {
			notify( { text: errorMessage( e ), status: 'error' } );
		}
	};

	const move = ( index, delta ) => {
		const items = [ ...data.items ];
		const [ item ] = items.splice( index, 1 );
		items.splice( index + delta, 0, item );
		setData( { ...data, items } );
		run( orderGroups( items.map( ( g ) => g.id ) ) );
	};

	if ( error ) {
		return (
			<Notice status="error" isDismissible={ false }>
				{ error }
			</Notice>
		);
	}
	if ( ! data ) {
		return <Spinner />;
	}

	if ( ! data.items.length ) {
		return (
			<Fragment>
				<section className="qpo-card qpo-empty">
					<h3>
						{ __(
							'Add your first option group',
							'quilio-product-options'
						) }
					</h3>
					<p className="qpo-muted">
						{ __(
							'A group is a set of fields — gift wrap, engraving, sizes — shown on the products you choose. Start from an example or from scratch.',
							'quilio-product-options'
						) }
					</p>
					<Templates go={ go } />
					<Button
						variant="primary"
						onClick={ () => go( { view: 'edit', id: 0 } ) }
					>
						{ __( 'Start from scratch', 'quilio-product-options' ) }
					</Button>
				</section>
				<ImportCard notify={ notify } onDone={ load } />
				<ProTeaser />
			</Fragment>
		);
	}

	return (
		<Fragment>
			{ data.review && <ReviewHint count={ data.sold } /> }
			<section className="qpo-card">
				<div className="qpo-toolbar">
					<p className="qpo-muted">
						{ __(
							'Groups show on product pages in this order.',
							'quilio-product-options'
						) }
					</p>
					<Button
						variant="primary"
						icon={ <Icon name="plus" /> }
						onClick={ () => go( { view: 'edit', id: 0 } ) }
					>
						{ __( 'Add option group', 'quilio-product-options' ) }
					</Button>
				</div>
				<table className="qpo-table">
					<thead>
						<tr>
							<th scope="col">
								{ __( 'Group', 'quilio-product-options' ) }
							</th>
							<th scope="col">
								{ __( 'Shown on', 'quilio-product-options' ) }
							</th>
							<th scope="col" className="qpo-col-num">
								{ __( 'Fields', 'quilio-product-options' ) }
							</th>
							<th scope="col">
								{ __( 'Active', 'quilio-product-options' ) }
							</th>
							<th scope="col" className="qpo-col-actions">
								<span className="screen-reader-text">
									{ __(
										'Actions',
										'quilio-product-options'
									) }
								</span>
							</th>
						</tr>
					</thead>
					<tbody>
						{ data.items.map( ( group, index ) => (
							<tr key={ group.id }>
								<td>
									<Button
										variant="link"
										className="qpo-title"
										onClick={ () =>
											go( { view: 'edit', id: group.id } )
										}
									>
										{ group.title }
									</Button>
								</td>
								<td className="qpo-muted">{ group.where }</td>
								<td className="qpo-col-num">
									{ sprintf(
										/* translators: %d: number of fields. */
										_n(
											'%d field',
											'%d fields',
											group.fields.length,
											'quilio-product-options'
										),
										group.fields.length
									) }
								</td>
								<td>
									<FormToggle
										checked={ group.active }
										aria-label={ sprintf(
											/* translators: %s: group name. */
											__(
												'Active: %s',
												'quilio-product-options'
											),
											group.title
										) }
										onChange={ () =>
											run(
												saveGroup( {
													id: group.id,
													title: group.title,
													active: ! group.active,
												} ),
												group.active
													? __(
															'Group turned off.',
															'quilio-product-options'
														)
													: __(
															'Group turned on.',
															'quilio-product-options'
														)
											)
										}
									/>
								</td>
								<td className="qpo-col-actions">
									<Button
										size="small"
										icon={ <Icon name="up" /> }
										label={ __(
											'Move up',
											'quilio-product-options'
										) }
										disabled={ index === 0 }
										onClick={ () => move( index, -1 ) }
									/>
									<Button
										size="small"
										icon={ <Icon name="down" /> }
										label={ __(
											'Move down',
											'quilio-product-options'
										) }
										disabled={
											index === data.items.length - 1
										}
										onClick={ () => move( index, 1 ) }
									/>
									<Button
										size="small"
										icon={ <Icon name="copy" /> }
										label={ __(
											'Duplicate',
											'quilio-product-options'
										) }
										onClick={ () =>
											run(
												duplicateGroup( group.id ),
												__(
													'Group duplicated. The copy is turned off.',
													'quilio-product-options'
												)
											)
										}
									/>
									<Button
										size="small"
										isDestructive
										icon={ <Icon name="trash" /> }
										label={ __(
											'Delete',
											'quilio-product-options'
										) }
										onClick={ () => setConfirm( group ) }
									/>
								</td>
							</tr>
						) ) }
					</tbody>
				</table>
			</section>
			<ImportCard notify={ notify } onDone={ load } />
			<section className="qpo-card">
				<h3>
					{ __( 'Start from a template', 'quilio-product-options' ) }
				</h3>
				<Templates go={ go } />
			</section>
			<ProTeaser />
			{ confirm && (
				<Confirm
					title={ __(
						'Delete option group',
						'quilio-product-options'
					) }
					confirm={ __( 'Delete', 'quilio-product-options' ) }
					destructive
					onCancel={ () => setConfirm( null ) }
					onConfirm={ () => {
						const id = confirm.id;
						setConfirm( null );
						run(
							deleteGroup( id ),
							__( 'Group deleted.', 'quilio-product-options' )
						);
					} }
				>
					<p>
						{ sprintf(
							/* translators: %s: group name. */
							__(
								'Delete “%s”? Its fields disappear from your products. Orders already placed keep the chosen options.',
								'quilio-product-options'
							),
							confirm.title
						) }
					</p>
				</Confirm>
			) }
		</Fragment>
	);
}
