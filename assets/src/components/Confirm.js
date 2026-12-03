import { createElement } from '@wordpress/element';
import { Button, Modal } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

/**
 * A question before an action.
 *
 * @param {Object}   props             Props.
 * @param {string}   props.title       Title.
 * @param {*}        props.children    Explanation.
 * @param {string}   props.confirm     Label of the confirm button.
 * @param {boolean}  props.destructive Whether the action cannot be undone.
 * @param {Function} props.onConfirm   Called on confirm.
 * @param {Function} props.onCancel    Called on cancel.
 */
export default function Confirm( {
	title,
	children,
	confirm,
	destructive,
	onConfirm,
	onCancel,
} ) {
	return (
		<Modal title={ title } onRequestClose={ onCancel } size="medium">
			<div className="qpo-confirm">{ children }</div>
			<div className="qpo-confirm__actions">
				<Button variant="tertiary" onClick={ onCancel }>
					{ __( 'Cancel', 'quilio-product-options' ) }
				</Button>
				<Button
					variant="primary"
					isDestructive={ destructive }
					onClick={ onConfirm }
				>
					{ confirm }
				</Button>
			</div>
		</Modal>
	);
}
