import { createElement } from '@wordpress/element';
import { Button } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { PRO } from '../pro';

const FEATURES = [
	__(
		'Price calculator: formulas like width × height × price per m²',
		'quilio-product-options'
	),
	__( 'Color swatches and image choices', 'quilio-product-options' ),
	__( 'File upload: logos, photos, print files', 'quilio-product-options' ),
	__(
		'Import and export of groups between stores',
		'quilio-product-options'
	),
	__(
		'Report: which options sell and how much they earn',
		'quilio-product-options'
	),
];

/**
 * What Pro adds. Shown on the plugin's own page only, never elsewhere in the admin.
 */
export default function ProTeaser() {
	if ( PRO.active ) {
		return null;
	}
	if ( PRO.installed ) {
		return (
			<section className="qpo-card qpo-pro">
				<div>
					<h3>
						{ __(
							'Activate Quilio Product Options Pro',
							'quilio-product-options'
						) }
					</h3>
					<p className="qpo-muted">
						{ __(
							'Enter your license key to turn on the Pro features.',
							'quilio-product-options'
						) }
					</p>
				</div>
				{ PRO.activate ? (
					<Button
						variant="primary"
						className={ PRO.activate }
						href="#"
					>
						{ __( 'Activate license', 'quilio-product-options' ) }
					</Button>
				) : (
					PRO.accountUrl && (
						<Button variant="primary" href={ PRO.accountUrl }>
							{ __( 'Manage license', 'quilio-product-options' ) }
						</Button>
					)
				) }
			</section>
		);
	}
	return (
		<section className="qpo-card qpo-pro">
			<div>
				<h3>
					{ __(
						'Sell more with Quilio Product Options Pro',
						'quilio-product-options'
					) }
				</h3>
				<ul className="qpo-pro__list">
					{ FEATURES.map( ( feature ) => (
						<li key={ feature }>{ feature }</li>
					) ) }
				</ul>
				<p className="qpo-muted">
					{ __(
						'Everything on this page stays free. 7-day money-back guarantee.',
						'quilio-product-options'
					) }
				</p>
			</div>
			<Button
				variant="secondary"
				href={ PRO.upgradeUrl }
				target="_blank"
				rel="noopener noreferrer"
			>
				{ __( 'See plans', 'quilio-product-options' ) }
			</Button>
		</section>
	);
}
