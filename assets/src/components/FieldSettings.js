import { createElement, Fragment } from '@wordpress/element';
import { MULTI_TYPES } from '../logic';
import {
	Button,
	CheckboxControl,
	SelectControl,
	TextControl,
	TextareaControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { newOption } from '../fields';
import Icon from '../icons';
import { proSlot } from '../pro';

const PRICE_LABELS = {
	flat: __( 'Fixed amount', 'quilio-product-options' ),
	percent: __( 'Percent of the product price', 'quilio-product-options' ),
	per_char: __( 'Per character', 'quilio-product-options' ),
	per_unit: __( 'Per unit (× the number entered)', 'quilio-product-options' ),
	formula: __( 'Formula', 'quilio-product-options' ),
};

const OPERATORS = [
	{ value: 'is', label: __( 'is', 'quilio-product-options' ) },
	{ value: 'is_not', label: __( 'is not', 'quilio-product-options' ) },
	{
		value: 'not_empty',
		label: __( 'is filled in', 'quilio-product-options' ),
	},
	{ value: 'empty', label: __( 'is empty', 'quilio-product-options' ) },
	{ value: 'contains', label: __( 'contains', 'quilio-product-options' ) },
	{ value: 'gt', label: __( 'is greater than', 'quilio-product-options' ) },
	{ value: 'lt', label: __( 'is less than', 'quilio-product-options' ) },
];

function limitLabel( type, which ) {
	if ( type === 'number' ) {
		return which === 'min'
			? __( 'Minimum value', 'quilio-product-options' )
			: __( 'Maximum value', 'quilio-product-options' );
	}
	if ( MULTI_TYPES.includes( type ) ) {
		return which === 'min'
			? __( 'Choose at least', 'quilio-product-options' )
			: __( 'Choose at most', 'quilio-product-options' );
	}
	return which === 'min'
		? __( 'Minimum characters', 'quilio-product-options' )
		: __( 'Maximum characters', 'quilio-product-options' );
}

const num = ( value ) =>
	value === '' || value === null ? null : Number( value );

function OptionsEditor( { field, onChange, priced = true } ) {
	const setOption = ( index, patch ) =>
		onChange( {
			options: field.options.map( ( o, i ) => {
				if ( i === index ) {
					return { ...o, ...patch };
				}
				// One default for single choice fields.
				if ( patch.default && ! MULTI_TYPES.includes( field.type ) ) {
					return { ...o, default: false };
				}
				return o;
			} ),
		} );
	const move = ( index, delta ) => {
		const options = [ ...field.options ];
		const [ item ] = options.splice( index, 1 );
		options.splice( index + delta, 0, item );
		onChange( { options } );
	};

	return (
		<div className="qpo-options-editor">
			<div className="qpo-options-editor__head" aria-hidden="true">
				<span>{ __( 'Choice', 'quilio-product-options' ) }</span>
				<span>
					{ priced ? __( 'Price', 'quilio-product-options' ) : '' }
				</span>
				<span />
			</div>
			{ field.options.map( ( option, index ) => (
				<div key={ option.id } className="qpo-option-row">
					{ proSlot( 'optionVisual', {
						field,
						option,
						onChange: ( patch ) => setOption( index, patch ),
					} ) }
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Choice label', 'quilio-product-options' ) }
						hideLabelFromVision
						value={ option.label }
						onChange={ ( label ) => setOption( index, { label } ) }
					/>
					{ priced && (
						<div className="qpo-price-input">
							<TextControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								type="number"
								step="any"
								label={ __(
									'Price',
									'quilio-product-options'
								) }
								hideLabelFromVision
								value={
									option.price === 0
										? ''
										: String( option.price )
								}
								placeholder="0"
								onChange={ ( price ) =>
									setOption( index, {
										price: Number( price ) || 0,
									} )
								}
							/>
							<SelectControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={ __(
									'Price type',
									'quilio-product-options'
								) }
								hideLabelFromVision
								value={ option.priceType }
								options={ [
									{
										value: 'flat',
										label:
											(
												window.quilioProductOptions ||
												{}
											).currency?.symbol || '$',
									},
									{ value: 'percent', label: '%' },
								] }
								onChange={ ( priceType ) =>
									setOption( index, { priceType } )
								}
							/>
						</div>
					) }
					<div className="qpo-option-row__actions">
						<CheckboxControl
							__nextHasNoMarginBottom
							label={ __( 'Default', 'quilio-product-options' ) }
							checked={ !! option.default }
							onChange={ ( value ) =>
								setOption( index, { default: value } )
							}
						/>
						<Button
							size="small"
							icon={ <Icon name="up" /> }
							label={ __( 'Move up', 'quilio-product-options' ) }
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
							disabled={ index === field.options.length - 1 }
							onClick={ () => move( index, 1 ) }
						/>
						<Button
							size="small"
							isDestructive
							icon={ <Icon name="close" /> }
							label={ __(
								'Remove choice',
								'quilio-product-options'
							) }
							disabled={ field.options.length < 2 }
							onClick={ () =>
								onChange( {
									options: field.options.filter(
										( _, i ) => i !== index
									),
								} )
							}
						/>
					</div>
				</div>
			) ) }
			<Button
				variant="link"
				icon={ <Icon name="plus" size={ 20 } /> }
				onClick={ () =>
					onChange( {
						options: [ ...field.options, newOption( '' ) ],
					} )
				}
			>
				{ __( 'Add choice', 'quilio-product-options' ) }
			</Button>
		</div>
	);
}

function ConditionsEditor( { field, fields, onChange } ) {
	const others = fields.filter(
		( f ) =>
			f.id !== field.id &&
			! [ 'heading', 'paragraph', 'formula' ].includes( f.type )
	);
	const c = field.conditions;
	const set = ( patch ) => onChange( { conditions: { ...c, ...patch } } );
	const setRule = ( index, patch ) =>
		set( {
			rules: c.rules.map( ( r, i ) =>
				i === index ? { ...r, ...patch } : r
			),
		} );

	if ( ! others.length ) {
		return (
			<p className="qpo-muted">
				{ __(
					'Add another field to show this one only when it is filled in a certain way.',
					'quilio-product-options'
				) }
			</p>
		);
	}

	return (
		<div className="qpo-conditions">
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __(
					'Show this field only when…',
					'quilio-product-options'
				) }
				checked={ c.enabled }
				onChange={ ( enabled ) =>
					set( {
						enabled,
						rules:
							enabled && ! c.rules.length
								? [
										{
											field: others[ 0 ].id,
											operator: 'not_empty',
											value: '',
										},
									]
								: c.rules,
					} )
				}
			/>
			{ c.enabled && (
				<Fragment>
					<div className="qpo-inline">
						<SelectControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __( 'Action', 'quilio-product-options' ) }
							hideLabelFromVision
							value={ c.action }
							options={ [
								{
									value: 'show',
									label: __(
										'Show',
										'quilio-product-options'
									),
								},
								{
									value: 'hide',
									label: __(
										'Hide',
										'quilio-product-options'
									),
								},
							] }
							onChange={ ( action ) => set( { action } ) }
						/>
						<span>
							{ __( 'this field if', 'quilio-product-options' ) }
						</span>
						<SelectControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __( 'Match', 'quilio-product-options' ) }
							hideLabelFromVision
							value={ c.match }
							options={ [
								{
									value: 'all',
									label: __(
										'all rules match',
										'quilio-product-options'
									),
								},
								{
									value: 'any',
									label: __(
										'any rule matches',
										'quilio-product-options'
									),
								},
							] }
							onChange={ ( match ) => set( { match } ) }
						/>
					</div>
					{ c.rules.map( ( rule, index ) => {
						const target = fields.find(
							( f ) => f.id === rule.field
						);
						const needsValue = ! [ 'empty', 'not_empty' ].includes(
							rule.operator
						);
						const choices =
							target && target.options && target.options.length
								? target.options
								: null;
						return (
							<div key={ index } className="qpo-rule">
								<SelectControl
									__nextHasNoMarginBottom
									__next40pxDefaultSize
									label={ __(
										'Field',
										'quilio-product-options'
									) }
									hideLabelFromVision
									value={ rule.field }
									options={ others.map( ( f ) => ( {
										value: f.id,
										label: f.label || f.id,
									} ) ) }
									onChange={ ( value ) =>
										setRule( index, {
											field: value,
											value: '',
										} )
									}
								/>
								<SelectControl
									__nextHasNoMarginBottom
									__next40pxDefaultSize
									label={ __(
										'Operator',
										'quilio-product-options'
									) }
									hideLabelFromVision
									value={ rule.operator }
									options={ OPERATORS }
									onChange={ ( operator ) =>
										setRule( index, { operator } )
									}
								/>
								{ needsValue &&
									( choices &&
									[ 'is', 'is_not' ].includes(
										rule.operator
									) ? (
										<SelectControl
											__nextHasNoMarginBottom
											__next40pxDefaultSize
											label={ __(
												'Value',
												'quilio-product-options'
											) }
											hideLabelFromVision
											value={ rule.value }
											options={ [
												{
													value: '',
													label: __(
														'Choose…',
														'quilio-product-options'
													),
												},
												...choices.map( ( o ) => ( {
													value: o.id,
													label: o.label,
												} ) ),
											] }
											onChange={ ( value ) =>
												setRule( index, { value } )
											}
										/>
									) : (
										<TextControl
											__nextHasNoMarginBottom
											__next40pxDefaultSize
											label={ __(
												'Value',
												'quilio-product-options'
											) }
											hideLabelFromVision
											value={ rule.value }
											onChange={ ( value ) =>
												setRule( index, { value } )
											}
										/>
									) ) }
								<Button
									size="small"
									icon={ <Icon name="close" /> }
									label={ __(
										'Remove rule',
										'quilio-product-options'
									) }
									onClick={ () =>
										set( {
											rules: c.rules.filter(
												( _, i ) => i !== index
											),
											enabled: c.rules.length > 1,
										} )
									}
								/>
							</div>
						);
					} ) }
					<Button
						variant="link"
						icon={ <Icon name="plus" size={ 20 } /> }
						onClick={ () =>
							set( {
								rules: [
									...c.rules,
									{
										field: others[ 0 ].id,
										operator: 'is',
										value: '',
									},
								],
							} )
						}
					>
						{ __( 'Add rule', 'quilio-product-options' ) }
					</Button>
				</Fragment>
			) }
		</div>
	);
}

export default function FieldSettings( { field, type, fields, onChange } ) {
	const isInput = type.input;
	const isText = [ 'text', 'textarea' ].includes( field.type );
	const isNumber = field.type === 'number';

	return (
		<div className="qpo-fieldsettings">
			<div className="qpo-grid">
				<TextControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={
						field.type === 'paragraph'
							? __(
									'Title (only for you)',
									'quilio-product-options'
								)
							: __( 'Label', 'quilio-product-options' )
					}
					value={ field.label }
					onChange={ ( label ) => onChange( { label } ) }
				/>
				{ ( isText || isNumber || field.type === 'select' ) && (
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Placeholder', 'quilio-product-options' ) }
						value={ field.placeholder }
						onChange={ ( placeholder ) =>
							onChange( { placeholder } )
						}
					/>
				) }
			</div>
			<TextareaControl
				__nextHasNoMarginBottom
				label={
					field.type === 'paragraph'
						? __( 'Text', 'quilio-product-options' )
						: __( 'Help text (optional)', 'quilio-product-options' )
				}
				value={ field.description }
				rows={ 2 }
				onChange={ ( description ) => onChange( { description } ) }
			/>

			{ isInput && (
				<div className="qpo-grid">
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Required', 'quilio-product-options' ) }
						checked={ field.required }
						onChange={ ( required ) => onChange( { required } ) }
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Hide the label',
							'quilio-product-options'
						) }
						checked={ field.hideLabel }
						onChange={ ( hideLabel ) => onChange( { hideLabel } ) }
					/>
				</div>
			) }

			{ ( isText || isNumber || MULTI_TYPES.includes( field.type ) ) && (
				<div className="qpo-grid">
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						type="number"
						label={ limitLabel( field.type, 'min' ) }
						value={ field.min === null ? '' : String( field.min ) }
						onChange={ ( min ) => onChange( { min: num( min ) } ) }
					/>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						type="number"
						label={ limitLabel( field.type, 'max' ) }
						value={ field.max === null ? '' : String( field.max ) }
						onChange={ ( max ) => onChange( { max: num( max ) } ) }
					/>
					{ isNumber && (
						<TextControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							type="number"
							label={ __( 'Step', 'quilio-product-options' ) }
							value={
								field.step === null ? '' : String( field.step )
							}
							onChange={ ( step ) =>
								onChange( { step: num( step ) } )
							}
						/>
					) }
				</div>
			) }

			{ type.options && (
				<Fragment>
					<h4 className="qpo-subhead">
						{ __( 'Choices', 'quilio-product-options' ) }
					</h4>
					<OptionsEditor
						field={ field }
						priced={ type.prices.length > 0 }
						onChange={ onChange }
					/>
				</Fragment>
			) }

			{ ! type.options &&
				type.prices &&
				type.prices.length > 0 &&
				field.priceType !== 'formula' && (
					<Fragment>
						<h4 className="qpo-subhead">
							{ __( 'Price', 'quilio-product-options' ) }
						</h4>
						<div className="qpo-grid">
							<TextControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								type="number"
								step="any"
								label={ __(
									'Amount',
									'quilio-product-options'
								) }
								help={ __(
									'Added when the field is filled in. Use a minus for a discount.',
									'quilio-product-options'
								) }
								value={
									field.price === 0
										? ''
										: String( field.price )
								}
								placeholder="0"
								onChange={ ( price ) =>
									onChange( { price: Number( price ) || 0 } )
								}
							/>
							<SelectControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={ __(
									'Price type',
									'quilio-product-options'
								) }
								value={ field.priceType }
								options={ type.prices.map( ( p ) => ( {
									value: p,
									label: PRICE_LABELS[ p ],
								} ) ) }
								onChange={ ( priceType ) =>
									onChange( { priceType } )
								}
							/>
						</div>
					</Fragment>
				) }

			{ type.prices && type.prices.length > 0 && (
				<SelectControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Charge', 'quilio-product-options' ) }
					value={ field.priceMode }
					options={ [
						{
							value: 'item',
							label: __(
								'For each item in the cart (× quantity)',
								'quilio-product-options'
							),
						},
						{
							value: 'line',
							label: __(
								'Once per order line, whatever the quantity',
								'quilio-product-options'
							),
						},
					] }
					onChange={ ( priceMode ) => onChange( { priceMode } ) }
				/>
			) }

			{ proSlot( 'fieldSettings', { field, fields, onChange } ) }

			<h4 className="qpo-subhead">
				{ __( 'Conditional logic', 'quilio-product-options' ) }
			</h4>
			<ConditionsEditor
				field={ field }
				fields={ fields }
				onChange={ onChange }
			/>

			<details className="qpo-advanced">
				<summary>
					{ __( 'Advanced', 'quilio-product-options' ) }
				</summary>
				<div className="qpo-grid">
					{ ! type.options && isInput && field.type !== 'toggle' && (
						<TextControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __(
								'Default value',
								'quilio-product-options'
							) }
							value={ field.default }
							onChange={ ( value ) =>
								onChange( { default: value } )
							}
						/>
					) }
					{ field.type === 'toggle' && (
						<ToggleControl
							__nextHasNoMarginBottom
							label={ __(
								'Ticked by default',
								'quilio-product-options'
							) }
							checked={ field.default !== '' }
							onChange={ ( on ) =>
								onChange( { default: on ? '1' : '' } )
							}
						/>
					) }
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'CSS class', 'quilio-product-options' ) }
						value={ field.className }
						onChange={ ( className ) => onChange( { className } ) }
					/>
				</div>
			</details>
		</div>
	);
}
