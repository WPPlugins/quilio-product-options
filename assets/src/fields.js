/**
 * New fields and ready-made groups, so a shop starts from an example instead of a blank page.
 */
import { __ } from '@wordpress/i18n';

let counter = 0;

/**
 * A new unique id (the server keeps ids stable once saved).
 *
 * @param {string} prefix Prefix.
 * @return {string} Id.
 */
export function newId( prefix = 'f' ) {
	counter++;
	return (
		prefix +
		Date.now().toString( 36 ).slice( -5 ) +
		counter.toString( 36 ) +
		Math.random().toString( 36 ).slice( 2, 5 )
	);
}

export function newOption( label = '', price = 0 ) {
	return {
		id: newId( 'o' ),
		label,
		price,
		priceType: 'flat',
		default: false,
		color: '',
		image: 0,
		product: 0,
	};
}

const LABELS = {
	text: __( 'Your text', 'quilio-product-options' ),
	textarea: __( 'Message', 'quilio-product-options' ),
	number: __( 'Amount', 'quilio-product-options' ),
	select: __( 'Choose one', 'quilio-product-options' ),
	radio: __( 'Choose one', 'quilio-product-options' ),
	checkboxes: __( 'Extras', 'quilio-product-options' ),
	toggle: __( 'Add this', 'quilio-product-options' ),
	date: __( 'Date', 'quilio-product-options' ),
	heading: __( 'Personalize it', 'quilio-product-options' ),
	paragraph: __( 'Some text for your customers.', 'quilio-product-options' ),
	swatches: __( 'Color', 'quilio-product-options' ),
	images: __( 'Style', 'quilio-product-options' ),
	file: __( 'Upload your file', 'quilio-product-options' ),
	formula: __( 'Calculated price', 'quilio-product-options' ),
	products: __( 'Add to your order', 'quilio-product-options' ),
};

/**
 * A new field of a type with sensible defaults.
 *
 * @param {Object} type Field type from the server ({ key, options, prices }).
 * @return {Object} Field.
 */
export function newField( type ) {
	const field = {
		id: newId(),
		type: type.key,
		label: LABELS[ type.key ] || type.label,
		description: '',
		required: false,
		placeholder: '',
		default: '',
		min: null,
		max: null,
		step: null,
		className: '',
		price: 0,
		priceType: type.prices[ 0 ] || 'flat',
		priceMode: 'item',
		formula: '',
		options: [],
		conditions: { enabled: false, action: 'show', match: 'all', rules: [] },
		hideLabel: false,
	};
	if ( type.options ) {
		field.options = [
			newOption( __( 'Option 1', 'quilio-product-options' ) ),
			newOption( __( 'Option 2', 'quilio-product-options' ) ),
		];
		if ( type.key === 'swatches' ) {
			field.options[ 0 ].color = '#1e1e1e';
			field.options[ 1 ].color = '#d63638';
		}
	}
	if ( type.key === 'formula' ) {
		field.formula = '{product_price} * 0';
	}
	return field;
}

/**
 * Ready-made groups for the empty state.
 *
 * @return {Array} Templates: { key, title, description, pro, fields }.
 */
export function templates() {
	const gift = newOption( __( 'Gift wrap', 'quilio-product-options' ), 5 );
	const engraving = {
		...newField( { key: 'toggle', prices: [ 'flat' ] } ),
		label: __( 'Add engraving', 'quilio-product-options' ),
		price: 10,
	};
	const engravingText = {
		...newField( { key: 'text', prices: [ 'flat' ] } ),
		label: __( 'Engraving text', 'quilio-product-options' ),
		max: 30,
		required: true,
		placeholder: __( 'Up to 30 characters', 'quilio-product-options' ),
		conditions: {
			enabled: true,
			action: 'show',
			match: 'all',
			rules: [
				{ field: engraving.id, operator: 'not_empty', value: '' },
			],
		},
	};
	return [
		{
			key: 'gift',
			title: __( 'Gift options', 'quilio-product-options' ),
			description: __(
				'Gift wrap and a card with a personal message.',
				'quilio-product-options'
			),
			fields: [
				{
					...newField( {
						key: 'checkboxes',
						options: true,
						prices: [ 'flat' ],
					} ),
					label: __( 'Make it a gift', 'quilio-product-options' ),
					options: [
						gift,
						newOption(
							__( 'Greeting card', 'quilio-product-options' ),
							3
						),
					],
				},
				{
					...newField( { key: 'textarea', prices: [ 'flat' ] } ),
					label: __( 'Card message', 'quilio-product-options' ),
					max: 200,
					conditions: {
						enabled: true,
						action: 'show',
						match: 'all',
						rules: [],
					},
				},
			],
		},
		{
			key: 'engraving',
			title: __( 'Engraving', 'quilio-product-options' ),
			description: __(
				'A paid engraving with a text field that appears when it is chosen.',
				'quilio-product-options'
			),
			fields: [ engraving, engravingText ],
		},
		{
			key: 'size',
			title: __( 'Size with prices', 'quilio-product-options' ),
			description: __(
				'A choice of sizes, each with its own price.',
				'quilio-product-options'
			),
			fields: [
				{
					...newField( {
						key: 'radio',
						options: true,
						prices: [ 'flat' ],
					} ),
					label: __( 'Size', 'quilio-product-options' ),
					required: true,
					options: [
						{ ...newOption( 'S', 0 ), default: true },
						newOption( 'M', 4 ),
						newOption( 'L', 8 ),
					],
				},
			],
		},
		{
			key: 'dimensions',
			title: __( 'Custom dimensions', 'quilio-product-options' ),
			description: __(
				'Width × height with a price per square meter.',
				'quilio-product-options'
			),
			pro: true,
			fields: [],
		},
	];
}

/**
 * Links the card message of the gift template to the gift checkbox (ids are only known here).
 *
 * @param {Array} fields Fields of a template.
 * @return {Array} Fields.
 */
export function linkTemplate( fields ) {
	if (
		fields.length === 2 &&
		fields[ 1 ].conditions.enabled &&
		! fields[ 1 ].conditions.rules.length
	) {
		fields[ 1 ] = {
			...fields[ 1 ],
			conditions: {
				...fields[ 1 ].conditions,
				rules: [
					{
						field: fields[ 0 ].id,
						operator: 'is',
						value: fields[ 0 ].options[ 1 ].id,
					},
				],
			},
		};
	}
	return fields;
}
