import {
	createElement,
	Fragment,
	useCallback,
	useEffect,
	useState,
} from '@wordpress/element';
import { Notice, Spinner } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { getSettings, errorMessage } from '../api';
import { Logo } from '../icons';
import { PRO, proViews } from '../pro';
import GroupList from './GroupList';
import GroupEditor from './GroupEditor';
import SettingsView from './SettingsView';
import Toasts from './Toasts';

/**
 * Current screen from the address: ?group=ID, ?new=1 or ?view=settings.
 *
 * @return {Object} Route.
 */
function readRoute() {
	const params = new URLSearchParams( window.location.search );
	if ( params.get( 'group' ) ) {
		return { view: 'edit', id: Number( params.get( 'group' ) ) };
	}
	if ( params.get( 'new' ) ) {
		return {
			view: 'edit',
			id: 0,
			template: params.get( 'template' ) || '',
		};
	}
	return { view: params.get( 'view' ) || 'groups' };
}

function writeRoute( route ) {
	const url = new URL( window.location.href );
	[ 'group', 'new', 'view', 'template' ].forEach( ( key ) =>
		url.searchParams.delete( key )
	);
	if ( route.view === 'edit' ) {
		url.searchParams.set( route.id ? 'group' : 'new', route.id || 1 );
	} else if ( route.view !== 'groups' ) {
		url.searchParams.set( 'view', route.view );
	}
	window.history.pushState( {}, '', url );
}

export default function App() {
	const [ route, setRoute ] = useState( readRoute );
	const [ meta, setMeta ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ toasts, setToasts ] = useState( [] );

	useEffect( () => {
		getSettings()
			.then( setMeta )
			.catch( ( e ) => setError( errorMessage( e ) ) );
		const onPop = () => setRoute( readRoute() );
		window.addEventListener( 'popstate', onPop );
		return () => window.removeEventListener( 'popstate', onPop );
	}, [] );

	const go = useCallback( ( next ) => {
		writeRoute( next );
		setRoute( next );
		window.scrollTo( 0, 0 );
	}, [] );

	const notify = useCallback( ( toast ) => {
		const id = Date.now() + Math.random();
		setToasts( ( list ) => [ ...list.slice( -2 ), { ...toast, id } ] );
	}, [] );

	const dismiss = useCallback(
		( id ) => setToasts( ( list ) => list.filter( ( t ) => t.id !== id ) ),
		[]
	);

	const tabs = [
		{
			name: 'groups',
			label: __( 'Option groups', 'quilio-product-options' ),
		},
		...proViews(),
		{ name: 'settings', label: __( 'Settings', 'quilio-product-options' ) },
	];
	const active = route.view === 'edit' ? 'groups' : route.view;
	const shared = { meta, notify, go, setMeta };

	return (
		<div className="qpo-app">
			<header className="qpo-header">
				<div className="qpo-header__brand">
					<Logo size={ 40 } />
					<div>
						<h2 className="qpo-header__title">
							{ __(
								'Product Options',
								'quilio-product-options'
							) }
							{ PRO.active && (
								<span className="qpo-badge">Pro</span>
							) }
						</h2>
						<p className="qpo-header__subtitle">
							{ __(
								'Extra fields and prices for your products',
								'quilio-product-options'
							) }
						</p>
					</div>
				</div>
				<nav
					className="qpo-segmented"
					aria-label={ __( 'Sections', 'quilio-product-options' ) }
				>
					{ tabs.map( ( tab ) => (
						<button
							key={ tab.name }
							type="button"
							className={
								active === tab.name
									? 'qpo-segmented__item is-active'
									: 'qpo-segmented__item'
							}
							aria-current={
								active === tab.name ? 'page' : undefined
							}
							onClick={ () => go( { view: tab.name } ) }
						>
							{ tab.label }
						</button>
					) ) }
				</nav>
			</header>

			{ error && (
				<Notice status="error" isDismissible={ false }>
					{ error }
				</Notice>
			) }
			{ ! meta && ! error && <Spinner /> }

			{ meta &&
				route.view === 'groups' &&
				createElement( GroupList, shared ) }
			{ meta &&
				route.view === 'edit' &&
				createElement(
					GroupEditor,
					Object.assign( {}, shared, {
						key: route.id || 'new',
						id: route.id,
						template: route.template,
					} )
				) }
			{ meta &&
				route.view === 'settings' &&
				createElement( SettingsView, shared ) }
			{ meta &&
				proViews()
					.filter( ( extra ) => extra.name === route.view )
					.map( ( extra ) => (
						<Fragment key={ extra.name }>
							{ extra.render( shared ) }
						</Fragment>
					) ) }

			<p className="qpo-footer">
				Quilio Product Options{ ' ' }
				{ ( window.quilioProductOptions || {} ).version }
				{ ' · ' }
				<a
					href={ ( window.quilioProductOptions || {} ).supportUrl }
					target="_blank"
					rel="noopener noreferrer"
				>
					{ __( 'Support forum', 'quilio-product-options' ) }
				</a>
			</p>
			<Toasts toasts={ toasts } onDismiss={ dismiss } />
		</div>
	);
}
