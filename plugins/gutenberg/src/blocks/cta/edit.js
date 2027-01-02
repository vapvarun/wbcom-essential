/**
 * CTA Section Block - Editor Component
 *
 * @package wbcom-essential
 */

import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	RichText,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
	BaseControl,
	__experimentalDivider as Divider,
} from '@wordpress/components';
import LookPicker from '../../shared/components/LookPicker';
import ThemeColorPalette from '../../shared/components/ThemeColorPalette';

import {
	SpacingControl,
	BoxShadowControl,
	BorderRadiusControl,
	DeviceVisibility,
} from '../../../src/shared/components';
import { useUniqueId } from '../../../src/shared/hooks';
import { generateBlockCSS } from '../../../src/shared/utils/css';
import lookClass from '../../shared/utils/look';
import '../../../assets/shared/design-tokens.css';
import '../../../assets/shared/base.css';
import ElementStyles from '../../shared/components/ElementStyles';
import AiDraftPanel from '../../shared/components/AiDraftPanel';
import metadata from './block.json';

export default function Edit( { attributes, setAttributes, clientId } ) {
	const {
		uniqueId,
		heading,
		description,
		buttonText,
		buttonUrl,
		buttonNewTab,
		layout,
		backgroundColor,
		headingColor,
		descriptionColor,
		buttonBg,
		buttonColor,
		buttonBgHover,
		contentAlign,
		padding,
		paddingUnit,
		paddingTablet,
		paddingMobile,
		margin,
		marginUnit,
		marginTablet,
		marginMobile,
		boxShadow,
		shadowHorizontal,
		shadowVertical,
		shadowBlur,
		shadowSpread,
		shadowColor,
		borderRadius,
		borderRadiusUnit,
		hideOnDesktop,
		hideOnTablet,
		hideOnMobile,
	} = attributes;

	useUniqueId( clientId, uniqueId, setAttributes );

	const blockCSS = generateBlockCSS( uniqueId, attributes );

	const blockProps = useBlockProps( {
		className: `wbe-block-${ uniqueId } wbe-cta wbe-cta--${ layout } wbe-cta--align-${ contentAlign }${ lookClass( 'wbe-cta', attributes.look ) }`,
		style: { backgroundColor },
	} );

	return (
		<>
			<LookPicker name="wbcom-essential/cta" attributes={ attributes } setAttributes={ setAttributes } />
			<InspectorControls>
				{ /* Content Panel */ }
				<PanelBody title={ __( 'Content', 'wbcom-essential' ) } initialOpen={ true }>
					<TextControl
						label={ __( 'Button URL', 'wbcom-essential' ) }
						value={ buttonUrl }
						onChange={ ( value ) => setAttributes( { buttonUrl: value } ) }
						placeholder="https://"
					/>
					<ToggleControl
						label={ __( 'Open in new tab', 'wbcom-essential' ) }
						checked={ !! buttonNewTab }
						onChange={ ( v ) => setAttributes( { buttonNewTab: v } ) }
					/>
				</PanelBody>

				{ /* Layout Panel */ }
				<AiDraftPanel block="cta" current={ { heading, description, buttonText } } setAttributes={ setAttributes } />
				<PanelBody title={ __( 'Layout', 'wbcom-essential' ) } initialOpen={ false }>
					<SelectControl
						label={ __( 'Layout Style', 'wbcom-essential' ) }
						value={ layout }
						options={ [
							{ value: 'stacked', label: __( 'Stacked (Vertical)', 'wbcom-essential' ) },
							{ value: 'inline', label: __( 'Inline (Side by Side)', 'wbcom-essential' ) },
						] }
						onChange={ ( value ) => setAttributes( { layout: value } ) }
					/>
					<SelectControl
						label={ __( 'Content Alignment', 'wbcom-essential' ) }
						value={ contentAlign }
						options={ [
							{ value: 'left', label: __( 'Left', 'wbcom-essential' ) },
							{ value: 'center', label: __( 'Center', 'wbcom-essential' ) },
							{ value: 'right', label: __( 'Right', 'wbcom-essential' ) },
						] }
						onChange={ ( value ) => setAttributes( { contentAlign: value } ) }
					/>
				</PanelBody>

				{ /* Style Panel */ }
				<PanelBody title={ __( 'Style', 'wbcom-essential' ) } initialOpen={ false }>
					<BaseControl label={ __( 'Background Color', 'wbcom-essential' ) }>
						<ThemeColorPalette
							value={ backgroundColor }
							onChange={ ( value ) => setAttributes( { backgroundColor: value || '' } ) }
							clearable={ false }
						/>
					</BaseControl>
					<Divider />
					<BaseControl label={ __( 'Heading Color', 'wbcom-essential' ) }>
						<ThemeColorPalette
							value={ headingColor }
							onChange={ ( value ) => setAttributes( { headingColor: value || '' } ) }
							clearable={ false }
						/>
					</BaseControl>
					<BaseControl label={ __( 'Description Color', 'wbcom-essential' ) }>
						<ThemeColorPalette
							value={ descriptionColor }
							onChange={ ( value ) => setAttributes( { descriptionColor: value || '' } ) }
							clearable={ false }
						/>
					</BaseControl>
					<Divider />
					<BaseControl label={ __( 'Button Background', 'wbcom-essential' ) }>
						<ThemeColorPalette
							value={ buttonBg }
							onChange={ ( value ) => setAttributes( { buttonBg: value || '' } ) }
							clearable={ false }
						/>
					</BaseControl>
					<BaseControl label={ __( 'Button Text Color', 'wbcom-essential' ) }>
						<ThemeColorPalette
							value={ buttonColor }
							onChange={ ( value ) => setAttributes( { buttonColor: value || '' } ) }
							clearable={ false }
						/>
					</BaseControl>
					<BaseControl label={ __( 'Button Hover Background', 'wbcom-essential' ) }>
						<ThemeColorPalette
							value={ buttonBgHover }
							onChange={ ( value ) => setAttributes( { buttonBgHover: value || '' } ) }
							clearable={ false }
						/>
					</BaseControl>
				</PanelBody>

				{ /* Spacing, Border & Visibility panel */ }
				<PanelBody title={ __( 'Spacing, Border & Visibility', 'wbcom-essential' ) } initialOpen={ false }>
					<SpacingControl
						label={ __( 'Padding', 'wbcom-essential' ) }
						values={ padding }
						unit={ paddingUnit }
						onChange={ ( value ) => setAttributes( { padding: value } ) }
						onUnitChange={ ( value ) => setAttributes( { paddingUnit: value } ) }
					/>
					<SpacingControl
						label={ __( 'Margin', 'wbcom-essential' ) }
						values={ margin }
						unit={ marginUnit }
						onChange={ ( value ) => setAttributes( { margin: value } ) }
						onUnitChange={ ( value ) => setAttributes( { marginUnit: value } ) }
					/>
					<Divider />
					<BoxShadowControl
						enabled={ boxShadow }
						horizontal={ shadowHorizontal }
						vertical={ shadowVertical }
						blur={ shadowBlur }
						spread={ shadowSpread }
						color={ shadowColor }
						onToggle={ ( value ) => setAttributes( { boxShadow: value } ) }
						onChangeHorizontal={ ( value ) => setAttributes( { shadowHorizontal: value } ) }
						onChangeVertical={ ( value ) => setAttributes( { shadowVertical: value } ) }
						onChangeBlur={ ( value ) => setAttributes( { shadowBlur: value } ) }
						onChangeSpread={ ( value ) => setAttributes( { shadowSpread: value } ) }
						onChangeColor={ ( value ) => setAttributes( { shadowColor: value } ) }
					/>
					<Divider />
					<BorderRadiusControl
						values={ borderRadius }
						unit={ borderRadiusUnit }
						onChange={ ( value ) => setAttributes( { borderRadius: value } ) }
						onUnitChange={ ( value ) => setAttributes( { borderRadiusUnit: value } ) }
					/>
					<Divider />
					<DeviceVisibility
						hideOnDesktop={ hideOnDesktop }
						hideOnTablet={ hideOnTablet }
						hideOnMobile={ hideOnMobile }
						onChange={ ( value ) => setAttributes( value ) }
					/>
				</PanelBody>
			</InspectorControls>
			<ElementStyles elements={ metadata.wbeElements } attributes={ attributes } setAttributes={ setAttributes } />

			{ blockCSS && <style>{ blockCSS }</style> }

			<div { ...blockProps }>
				<div className="wbe-cta__body">
					<RichText
						tagName="h2"
						className="wbe-cta__heading"
						value={ heading }
						onChange={ ( value ) => setAttributes( { heading: value } ) }
						placeholder={ __( 'Enter heading...', 'wbcom-essential' ) }
						style={ { color: headingColor } }
					/>
					<RichText
						tagName="p"
						className="wbe-cta__description"
						value={ description }
						onChange={ ( value ) => setAttributes( { description: value } ) }
						placeholder={ __( 'Enter description...', 'wbcom-essential' ) }
						style={ { color: descriptionColor } }
					/>
				</div>
				<div className="wbe-cta__action">
					<RichText
						tagName="span"
						className="wbe-cta__btn"
						value={ buttonText }
						onChange={ ( value ) => setAttributes( { buttonText: value } ) }
						placeholder={ __( 'Button text...', 'wbcom-essential' ) }
						style={ {
							backgroundColor: buttonBg,
							color: buttonColor,
							'--wbe-cta-btn-hover-bg': buttonBgHover,
						} }
					/>
				</div>
			</div>
		</>
	);
}
