import {
	createElement,
	Fragment,
	useEffect,
	useRef,
	useState,
} from '@wordpress/element';
import {
	Button,
	FormToggle,
	Notice,
	Popover,
	Spinner,
} from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';

import { getGroup, saveGroup, errorMessage } from '../api';
import { linkTemplate, newField, newId, templates } from '../fields';
import Icon from '../icons';
import { priceHint } from '../logic';
import { PRO, proTemplates } from '../pro';
import FieldSettings from './FieldSettings';
import Preview from './Preview';
import RulesEditor from './RulesEditor';

const EMPTY = {
	id: 0,
	title: '',
	active: true,
	fields: [],
	rules: {
		scope: 'all',
		products: [],
		categories: [],
		tags: [],
		exclude: [],
	},
};

function priceSummary( field, currency ) {
	if ( field.priceType === 'formula' ) {
		return __( 'calculated', 'quilio-product-options' );
	}
	if ( field.options && field.options.length ) {
		const priced = field.options.filter( ( o ) => o.price ).length;
		return priced
			? sprintf(
					/* translators: %d: number of options with a price. */
					__( '%d priced options', 'quilio-product-options' ),
					priced
				)
			: '';
	}
	if ( ! field.price ) {
		return '';
	}
	return priceHint( field.price, field.priceType, field.priceMode, currency );
}

function AddField( { types, onAdd } ) {
	const [ open, setOpen ] = useState( false );
	return (
		<div className="qpo-add">
			<Button
				variant="secondary"
				icon={ <Icon name="plus" /> }
				onClick={ () => setOpen( ! open ) }
				aria-expanded={ open }
			>
				{ __( 'Add field', 'quilio-product-options' ) }
			</Button>
			{ open && (
				<Popover
					placement="bottom-start"
					onClose={ () => setOpen( false ) }
					className="qpo-add__popover"
				>
					<div className="qpo-types">
						{ types.map( ( type ) => {
							const locked = type.pro && ! PRO.active;
							return (
								<button
									key={ type.key }
									type="button"
									className="qpo-type"
									onClick={ () => {
										if ( locked ) {
											window.open(
												PRO.upgradeUrl,
												'_blank',
												'noopener'
											);
											return;
										}
										onAdd( type );
										setOpen( false );
									} }
								>
									{ type.label }
									{ type.pro && (
										<span className="qpo-badge qpo-badge--small">
											Pro
										</span>
									) }
								</button>
							);
						} ) }
					</div>
				</Popover>
			) }
		</div>
	);
}

export default function GroupEditor( { id, template, meta, notify, go } ) {
	const [ group, setGroup ] = useState( id ? null : EMPTY );
	const [ open, setOpen ] = useState( '' );
	const [ dirty, setDirty ] = useState( ! id );
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( '' );
	const [ dragging, setDragging ] = useState( null );
	const currency = ( window.quilioProductOptions || {} ).currency || {
		symbol: '$',
	};
	const titleRef = useRef();

	useEffect( () => {
		if ( id ) {
			getGroup( id )
				.then( setGroup )
				.catch( ( e ) => setError( errorMessage( e ) ) );
			return;
		}
		const all = [ ...templates(), ...proTemplates() ];
		const chosen = all.find(
			( t ) => t.key === template && t.fields.length
		);
		if ( chosen && chosen.fields.length ) {
			setGroup( {
				...EMPTY,
				title: chosen.title,
				fields: linkTemplate( chosen.fields ),
			} );
		}
		if ( titleRef.current ) {
			titleRef.current.focus();
		}
	}, [ id, template ] );

	useEffect( () => {
		const warn = ( event ) => {
			if ( dirty ) {
				event.preventDefault();
				event.returnValue = '';
			}
		};
		window.addEventListener( 'beforeunload', warn );
		return () => window.removeEventListener( 'beforeunload', warn );
	}, [ dirty ] );

	if ( error ) {
		return (
			<Notice status="error" isDismissible={ false }>
				{ error }
			</Notice>
		);
	}
	if ( ! group ) {
		return <Spinner />;
	}

	const types = meta.types;
	const typeOf = ( key ) =>
		types.find( ( t ) => t.key === key ) || { label: key };

	const change = ( patch ) => {
		setGroup( ( current ) => ( { ...current, ...patch } ) );
		setDirty( true );
	};
	const setFields = ( fields ) => change( { fields } );
	const updateField = ( fieldId, patch ) =>
		setFields(
			group.fields.map( ( f ) =>
				f.id === fieldId ? { ...f, ...patch } : f
			)
		);

	const addField = ( type ) => {
		const field = newField( type );
		setFields( [ ...group.fields, field ] );
		setOpen( field.id );
	};
	const removeField = ( fieldId ) =>
		setFields(
			group.fields
				.filter( ( f ) => f.id !== fieldId )
				.map( ( f ) => ( {
					...f,
					conditions: {
						...f.conditions,
						rules: f.conditions.rules.filter(
							( r ) => r.field !== fieldId
						),
					},
				} ) )
		);
	const duplicateField = ( field ) => {
		const copy = {
			...field,
			id: newId(),
			label: sprintf(
				/* translators: %s: field label. */
				__( '%s (copy)', 'quilio-product-options' ),
				field.label
			),
			options: field.options.map( ( o ) => ( {
				...o,
				id: newId( 'o' ),
			} ) ),
		};
		const fields = [ ...group.fields ];
		fields.splice( fields.indexOf( field ) + 1, 0, copy );
		setFields( fields );
		setOpen( copy.id );
	};
	const moveField = ( from, to ) => {
		if ( to < 0 || to >= group.fields.length || from === to ) {
			return;
		}
		const fields = [ ...group.fields ];
		const [ item ] = fields.splice( from, 1 );
		fields.splice( to, 0, item );
		setFields( fields );
	};

	const save = async () => {
		setBusy( true );
		try {
			const saved = await saveGroup( group );
			setGroup( saved );
			setDirty( false );
			notify( {
				text: __( 'Option group saved.', 'quilio-product-options' ),
			} );
			if ( ! id ) {
				go( { view: 'edit', id: saved.id } );
			}
		} catch ( e ) {
			notify( { text: errorMessage( e ), status: 'error' } );
		} finally {
			setBusy( false );
		}
	};

	return (
		<Fragment>
			<div className="qpo-editbar">
				<Button
					icon={ <Icon name="back" /> }
					label={ __(
						'All option groups',
						'quilio-product-options'
					) }
					onClick={ () => {
						if (
							! dirty ||
							// eslint-disable-next-line no-alert
							window.confirm(
								__(
									'Leave without saving your changes?',
									'quilio-product-options'
								)
							)
						) {
							go( { view: 'groups' } );
						}
					} }
				/>
				<input
					ref={ titleRef }
					className="qpo-editbar__title"
					value={ group.title }
					placeholder={ __(
						'Group name, e.g. “Gift options”',
						'quilio-product-options'
					) }
					aria-label={ __( 'Group name', 'quilio-product-options' ) }
					onChange={ ( e ) => change( { title: e.target.value } ) }
				/>
				<span className="qpo-editbar__toggle">
					<FormToggle
						checked={ group.active }
						aria-label={ __( 'Active', 'quilio-product-options' ) }
						onChange={ () => change( { active: ! group.active } ) }
					/>
					{ group.active
						? __( 'Active', 'quilio-product-options' )
						: __( 'Off', 'quilio-product-options' ) }
				</span>
				<Button
					variant="primary"
					onClick={ save }
					isBusy={ busy }
					disabled={ busy || ! dirty }
				>
					{ dirty
						? __( 'Save', 'quilio-product-options' )
						: __( 'Saved', 'quilio-product-options' ) }
				</Button>
			</div>

			<div className="qpo-editor">
				<section className="qpo-card qpo-fields">
					<h3>{ __( 'Fields', 'quilio-product-options' ) }</h3>
					{ ! group.fields.length && (
						<p className="qpo-muted">
							{ __(
								'Add the first field: a dropdown of sizes, a gift wrap checkbox, a text for engraving…',
								'quilio-product-options'
							) }
						</p>
					) }
					<ol className="qpo-fieldlist">
						{ group.fields.map( ( field, index ) => {
							const isOpen = open === field.id;
							return (
								<li
									key={ field.id }
									className={ `qpo-fielditem${ isOpen ? ' is-open' : '' }${ dragging === index ? ' is-dragging' : '' }` }
									onDragOver={ ( e ) => {
										if ( dragging !== null ) {
											e.preventDefault();
										}
									} }
									onDrop={ ( e ) => {
										e.preventDefault();
										moveField( dragging, index );
										setDragging( null );
									} }
								>
									<div className="qpo-fielditem__head">
										<span
											className="qpo-drag"
											draggable
											onDragStart={ () =>
												setDragging( index )
											}
											onDragEnd={ () =>
												setDragging( null )
											}
											title={ __(
												'Drag to reorder',
												'quilio-product-options'
											) }
										>
											<Icon name="drag" size={ 20 } />
										</span>
										<button
											type="button"
											className="qpo-fielditem__summary"
											aria-expanded={ isOpen }
											onClick={ () =>
												setOpen(
													isOpen ? '' : field.id
												)
											}
										>
											<span className="qpo-fielditem__label">
												{ field.label ||
													__(
														'(no label)',
														'quilio-product-options'
													) }
												{ field.required && (
													<span className="qpo-req">
														*
													</span>
												) }
											</span>
											<span className="qpo-tag">
												{ typeOf( field.type ).label }
											</span>
											{ field.conditions.enabled && (
												<span className="qpo-tag qpo-tag--logic">
													{ __(
														'conditional',
														'quilio-product-options'
													) }
												</span>
											) }
											<span className="qpo-fielditem__price">
												{ priceSummary(
													field,
													currency
												) }
											</span>
										</button>
										<Button
											size="small"
											icon={ <Icon name="up" /> }
											label={ __(
												'Move up',
												'quilio-product-options'
											) }
											disabled={ index === 0 }
											onClick={ () =>
												moveField( index, index - 1 )
											}
										/>
										<Button
											size="small"
											icon={ <Icon name="down" /> }
											label={ __(
												'Move down',
												'quilio-product-options'
											) }
											disabled={
												index ===
												group.fields.length - 1
											}
											onClick={ () =>
												moveField( index, index + 1 )
											}
										/>
										<Button
											size="small"
											icon={ <Icon name="copy" /> }
											label={ __(
												'Duplicate field',
												'quilio-product-options'
											) }
											onClick={ () =>
												duplicateField( field )
											}
										/>
										<Button
											size="small"
											isDestructive
											icon={ <Icon name="trash" /> }
											label={ __(
												'Delete field',
												'quilio-product-options'
											) }
											onClick={ () =>
												removeField( field.id )
											}
										/>
									</div>
									{ isOpen && (
										<FieldSettings
											field={ field }
											type={ typeOf( field.type ) }
											types={ types }
											fields={ group.fields }
											onChange={ ( patch ) =>
												updateField( field.id, patch )
											}
										/>
									) }
								</li>
							);
						} ) }
					</ol>
					<AddField types={ types } onAdd={ addField } />
				</section>

				<aside className="qpo-side">
					<RulesEditor
						rules={ group.rules }
						onChange={ ( rules ) => change( { rules } ) }
					/>
					<Preview fields={ group.fields } types={ types } />
				</aside>
			</div>
		</Fragment>
	);
}
