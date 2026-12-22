/**
 * Text settings for one part of a block: font, size per device, weight, line height, letter spacing, case.
 *
 * Reads and writes {part}FontFamily, {part}FontSize, {part}FontSizeTablet, {part}FontSizeMobile,
 * {part}FontSizeUnit, {part}FontWeight, {part}LineHeight, {part}LetterSpacing, {part}TextTransform
 * (registered by includes/class-wbe-elements.php from block.json "wbeElements").
 *
 * @package
 */

import { __ } from '@wordpress/i18n';
import {
	SelectControl,
	__experimentalNumberControl as NumberControl,
	Flex,
	FlexItem,
} from '@wordpress/components';
import ResponsiveControl from './ResponsiveControl';

const FONT_WEIGHTS = [
	{ label: __( 'Default', 'wbcom-essential' ), value: '' },
	{ label: __( 'Light', 'wbcom-essential' ), value: '300' },
	{ label: __( 'Regular', 'wbcom-essential' ), value: '400' },
	{ label: __( 'Medium', 'wbcom-essential' ), value: '500' },
	{ label: __( 'Semi bold', 'wbcom-essential' ), value: '600' },
	{ label: __( 'Bold', 'wbcom-essential' ), value: '700' },
	{ label: __( 'Extra bold', 'wbcom-essential' ), value: '800' },
];

const TEXT_TRANSFORMS = [
	{ label: __( 'Default', 'wbcom-essential' ), value: '' },
	{ label: __( 'None', 'wbcom-essential' ), value: 'none' },
	{ label: __( 'Uppercase', 'wbcom-essential' ), value: 'uppercase' },
	{ label: __( 'Lowercase', 'wbcom-essential' ), value: 'lowercase' },
	{ label: __( 'Capitalize', 'wbcom-essential' ), value: 'capitalize' },
];

const SIZE_UNITS = [
	{ label: 'px', value: 'px' },
	{ label: 'em', value: 'em' },
	{ label: 'rem', value: 'rem' },
	{ label: 'vw', value: 'vw' },
];

const SIZE_KEY = {
	Desktop: 'FontSize',
	Tablet: 'FontSizeTablet',
	Mobile: 'FontSizeMobile',
};

const toNumber = ( val ) =>
	val === '' || val === undefined ? undefined : Number( val );

export default function TypographyControl( {
	part,
	attributes,
	setAttributes,
	fontOptions,
} ) {
	const set = ( key, value ) => setAttributes( { [ part + key ]: value } );

	return (
		<div className="wbe-typography-control">
			{ fontOptions.length > 1 && (
				<SelectControl
					label={ __( 'Font', 'wbcom-essential' ) }
					value={ attributes[ part + 'FontFamily' ] || '' }
					options={ fontOptions }
					onChange={ ( v ) => set( 'FontFamily', v || undefined ) }
					__nextHasNoMarginBottom
				/>
			) }
			<ResponsiveControl label={ __( 'Size', 'wbcom-essential' ) }>
				{ ( device ) => (
					<Flex align="flex-end" gap={ 2 }>
						<FlexItem isBlock>
							<NumberControl
								label={ __( 'Size', 'wbcom-essential' ) }
								hideLabelFromVision
								value={
									attributes[ part + SIZE_KEY[ device ] ] ??
									''
								}
								onChange={ ( v ) =>
									set( SIZE_KEY[ device ], toNumber( v ) )
								}
								min={ 0 }
								max={ 200 }
								step={ 0.5 }
							/>
						</FlexItem>
						<FlexItem>
							<SelectControl
								label={ __( 'Unit', 'wbcom-essential' ) }
								hideLabelFromVision
								value={
									attributes[ part + 'FontSizeUnit' ] || 'px'
								}
								options={ SIZE_UNITS }
								onChange={ ( v ) => set( 'FontSizeUnit', v ) }
								__nextHasNoMarginBottom
							/>
						</FlexItem>
					</Flex>
				) }
			</ResponsiveControl>
			<SelectControl
				label={ __( 'Weight', 'wbcom-essential' ) }
				value={ attributes[ part + 'FontWeight' ] || '' }
				options={ FONT_WEIGHTS }
				onChange={ ( v ) => set( 'FontWeight', v || undefined ) }
				__nextHasNoMarginBottom
			/>
			<Flex align="flex-end" gap={ 2 }>
				<FlexItem isBlock>
					<NumberControl
						label={ __( 'Line height', 'wbcom-essential' ) }
						value={ attributes[ part + 'LineHeight' ] ?? '' }
						onChange={ ( v ) => set( 'LineHeight', toNumber( v ) ) }
						min={ 0 }
						max={ 5 }
						step={ 0.1 }
					/>
				</FlexItem>
				<FlexItem isBlock>
					<NumberControl
						label={ __( 'Letter spacing (px)', 'wbcom-essential' ) }
						value={ attributes[ part + 'LetterSpacing' ] ?? '' }
						onChange={ ( v ) =>
							set( 'LetterSpacing', toNumber( v ) )
						}
						min={ -5 }
						max={ 20 }
						step={ 0.1 }
					/>
				</FlexItem>
			</Flex>
			<SelectControl
				label={ __( 'Letter case', 'wbcom-essential' ) }
				value={ attributes[ part + 'TextTransform' ] || '' }
				options={ TEXT_TRANSFORMS }
				onChange={ ( v ) => set( 'TextTransform', v || undefined ) }
				__nextHasNoMarginBottom
			/>
		</div>
	);
}
