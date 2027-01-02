/**
 * Feature Grid Block - Editor Component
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
	RangeControl,
	SelectControl,
	TextControl,
	Button,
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
import metadata from './block.json';
import { iconStyle } from './save';
import { IconPicker, LucideIcon } from './icons';

export default function Edit( { attributes, setAttributes, clientId } ) {
	const {
		uniqueId,
		columns,
		cardStyle,
		features,
		cardBg,
		titleColor,
		descriptionColor,
		iconSize,
		iconBg,
		iconColor,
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
		className: `wbe-block-${ uniqueId } wbe-feature-grid${ 'left' === contentAlign ? ' wbe-feature-grid--align-left' : '' }${ lookClass( 'wbe-feature-grid', attributes.look ) }`,
	} );

	/** Update a single feature field */
	const updateFeature = ( index, key, value ) => {
		const updated = features.map( ( feat, i ) =>
			i === index ? { ...feat, [ key ]: value } : feat
		);
		setAttributes( { features: updated } );
	};

	const addFeature = () => {
		setAttributes( {
			features: [
				...features,
				{ icon: '', title: '', description: '' },
			],
		} );
	};

	const removeFeature = ( index ) => {
		if ( features.length <= 1 ) return;
		setAttributes( { features: features.filter( ( _, i ) => i !== index ) } );
	};

	return (
		<>
			<LookPicker name="wbcom-essential/feature-grid" attributes={ attributes } setAttributes={ setAttributes } />
			<InspectorControls>
				{ /* Content Panel */ }
				<PanelBody title={ __( 'Content', 'wbcom-essential' ) } initialOpen={ true }>
					{ features.map( ( feat, index ) => (
						<PanelBody
							key={ index }
							title={ feat.title || `${ __( 'Feature', 'wbcom-essential' ) } ${ index + 1 }` }
							initialOpen={ false }
						>
							<TextControl
								label={ __( 'Icon / Emoji', 'wbcom-essential' ) }
								value={ feat.icon }
								placeholder="✨"
								onChange={ ( value ) => updateFeature( index, 'icon', value ) }
							/>
							<IconPicker
								value={ feat.lucide || '' }
								onChange={ ( value ) => updateFeature( index, 'lucide', value || undefined ) }
							/>
							<TextControl
								label={ __( 'Title', 'wbcom-essential' ) }
								value={ feat.title }
								onChange={ ( value ) => updateFeature( index, 'title', value ) }
								placeholder={ __( 'Feature title', 'wbcom-essential' ) }
							/>
							<TextControl
								label={ __( 'Description', 'wbcom-essential' ) }
								value={ feat.description }
								onChange={ ( value ) => updateFeature( index, 'description', value ) }
								placeholder={ __( 'Feature description', 'wbcom-essential' ) }
							/>
							{ features.length > 1 && (
								<Button
									isDestructive
									variant="link"
									onClick={ () => removeFeature( index ) }
									style={ { marginTop: 4 } }
								>
									{ __( 'Remove feature', 'wbcom-essential' ) }
								</Button>
							) }
						</PanelBody>
					) ) }
					<Button
						variant="primary"
						onClick={ addFeature }
						style={ { marginTop: 8, width: '100%', justifyContent: 'center' } }
					>
						{ __( '+ Add Feature', 'wbcom-essential' ) }
					</Button>
				</PanelBody>

				{ /* Layout Panel */ }
				<PanelBody title={ __( 'Layout', 'wbcom-essential' ) } initialOpen={ false }>
					<RangeControl
						label={ __( 'Columns', 'wbcom-essential' ) }
						value={ columns }
						onChange={ ( value ) => setAttributes( { columns: value } ) }
						min={ 1 }
						max={ 4 }
					/>
					<SelectControl
						label={ __( 'Card Style', 'wbcom-essential' ) }
						value={ cardStyle }
						options={ [
							{ value: 'elevated', label: __( 'Elevated (Shadow)', 'wbcom-essential' ) },
							{ value: 'bordered', label: __( 'Bordered', 'wbcom-essential' ) },
							{ value: 'flat', label: __( 'Flat', 'wbcom-essential' ) },
						] }
						onChange={ ( value ) => setAttributes( { cardStyle: value } ) }
					/>
					<SelectControl
						label={ __( 'Card Alignment', 'wbcom-essential' ) }
						value={ contentAlign }
						options={ [
							{ label: __( 'Center', 'wbcom-essential' ), value: 'center' },
							{ label: __( 'Left', 'wbcom-essential' ), value: 'left' },
						] }
						onChange={ ( value ) => setAttributes( { contentAlign: value } ) }
					/>
				</PanelBody>

				{ /* Style Panel */ }
				<PanelBody title={ __( 'Style', 'wbcom-essential' ) } initialOpen={ false }>
					<RangeControl
						label={ __( 'Icon Size (px)', 'wbcom-essential' ) }
						value={ iconSize }
						onChange={ ( value ) => setAttributes( { iconSize: value } ) }
						min={ 24 }
						max={ 96 }
					/>
					<BaseControl label={ __( 'Icon Background', 'wbcom-essential' ) }>
						<ThemeColorPalette
							value={ iconBg }
							onChange={ ( value ) => setAttributes( { iconBg: value || '' } ) }
						/>
					</BaseControl>
					<BaseControl label={ __( 'Icon Color', 'wbcom-essential' ) }>
						<ThemeColorPalette
							value={ iconColor }
							onChange={ ( value ) => setAttributes( { iconColor: value || '' } ) }
						/>
					</BaseControl>
					<BaseControl label={ __( 'Card Background', 'wbcom-essential' ) }>
						<ThemeColorPalette
							value={ cardBg }
							onChange={ ( value ) => setAttributes( { cardBg: value || '' } ) }
							clearable={ false }
						/>
					</BaseControl>
					<BaseControl label={ __( 'Title Color', 'wbcom-essential' ) }>
						<ThemeColorPalette
							value={ titleColor }
							onChange={ ( value ) => setAttributes( { titleColor: value || '' } ) }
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
				<div
					className={ `wbe-feature-grid__grid wbe-feature-grid__grid--style-${ cardStyle }` }
					style={ { '--wbe-feature-cols': columns } }
				>
					{ features.map( ( feat, index ) => (
						<div
							key={ index }
							className={ `wbe-feature-grid__card wbe-feature-grid__card--${ cardStyle }` }
							style={ { backgroundColor: cardBg } }
						>
							<div
								className="wbe-feature-grid__icon"
								style={ iconStyle( iconSize, iconBg, iconColor ) }
								aria-hidden="true"
								data-wbe-icon={ feat.lucide || undefined }
							>
								{ feat.lucide ? <LucideIcon name={ feat.lucide } /> : feat.icon }
							</div>
							<RichText
								tagName="h3"
								className="wbe-feature-grid__title"
								value={ feat.title }
								onChange={ ( value ) => updateFeature( index, 'title', value ) }
								placeholder={ __( 'Feature title', 'wbcom-essential' ) }
								style={ { color: titleColor } }
							/>
							<RichText
								tagName="p"
								className="wbe-feature-grid__description"
								value={ feat.description }
								onChange={ ( value ) => updateFeature( index, 'description', value ) }
								placeholder={ __( 'Feature description', 'wbcom-essential' ) }
								style={ { color: descriptionColor } }
							/>
						</div>
					) ) }
				</div>
			</div>
		</>
	);
}
