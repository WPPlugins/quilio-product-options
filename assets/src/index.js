import { createElement, createRoot, render } from '@wordpress/element';
import domReady from '@wordpress/dom-ready';

import App from './components/App';
import './style.scss';

domReady( () => {
	const root = document.getElementById( 'quilio-product-options-root' );
	if ( ! root ) {
		return;
	}
	// createRoot exists since WordPress 6.2; keep render() as a fallback.
	if ( createRoot ) {
		createRoot( root ).render( <App /> );
	} else {
		render( <App />, root );
	}
} );
