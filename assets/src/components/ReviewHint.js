import { createElement, useState } from '@wordpress/element';
import { Button } from '@wordpress/components';
import { __, _n, sprintf } from '@wordpress/i18n';

import { dismissReview } from '../api';

/**
 * Asks for a review once, after products sold with options. Closing it hides it for good.
 *
 * @param {Object} props       Props.
 * @param {number} props.count Products sold with options.
 */
export default function ReviewHint( { count } ) {
	const [ hidden, setHidden ] = useState( false );
	if ( hidden ) {
		return null;
	}
	const close = () => {
		setHidden( true );
		dismissReview().catch( () => {} );
	};
	return (
		<section className="qpo-card qpo-review">
			<p>
				{ sprintf(
					/* translators: %s: number of products. */
					_n(
						'Your shop has sold %s product with options.',
						'Your shop has sold %s products with options.',
						count,
						'quilio-product-options'
					),
					count
				) }{ ' ' }
				{ __(
					'If the plugin helps, a short review on wordpress.org helps other shops find it.',
					'quilio-product-options'
				) }
			</p>
			<div className="qpo-review__actions">
				<Button
					variant="primary"
					href={ ( window.quilioProductOptions || {} ).reviewUrl }
					target="_blank"
					rel="noopener noreferrer"
					onClick={ close }
				>
					{ __( 'Write a review', 'quilio-product-options' ) }
				</Button>
				<Button variant="tertiary" onClick={ close }>
					{ __( 'No, thanks', 'quilio-product-options' ) }
				</Button>
			</div>
		</section>
	);
}
