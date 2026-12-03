import { createElement, useEffect } from '@wordpress/element';
import { Snackbar } from '@wordpress/components';

const TIMEOUT = 6000;

function Toast( { toast, onDismiss } ) {
	useEffect( () => {
		const timer = setTimeout( () => onDismiss( toast.id ), TIMEOUT );
		return () => clearTimeout( timer );
	}, [ toast.id, onDismiss ] );

	return (
		<Snackbar
			className={ `qpo-toast qpo-toast--${ toast.status || 'success' }` }
			onRemove={ () => onDismiss( toast.id ) }
			actions={ toast.actions || [] }
			explicitDismiss={ false }
		>
			{ toast.text }
		</Snackbar>
	);
}

export default function Toasts( { toasts, onDismiss } ) {
	return (
		<div className="qpo-toasts" aria-live="polite">
			{ toasts.map( ( toast ) => (
				<Toast
					key={ toast.id }
					toast={ toast }
					onDismiss={ onDismiss }
				/>
			) ) }
		</div>
	);
}
