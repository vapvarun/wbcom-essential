/**
 * Profile Completion Block - Editor Component
 *
 * @package wbcom-essential
 */

import { __ } from '@wordpress/i18n';
import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
	CheckboxControl,
	ColorPalette,
	BaseControl,
	__experimentalSpacer as Spacer,
} from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import ServerSideRender from '@wordpress/server-side-render';

import {
	SpacingControl,
	BoxShadowControl,
	BorderRadiusControl,
	DeviceVisibility,
} from '../../shared/components';
import { useUniqueId } from '../../shared/hooks';
import { generateBlockCSS } from '../../shared/utils/css';
import ElementStyles from '../../shared/components/ElementStyles';
import metadata from './block.json';

export default function Edit( { attributes, setAttributes, clientId } ) {
	const {
		uniqueId,
		displayStyle,
		countPhoto,
		countCover,
		fieldGroups,
		showSteps,
		hideComplete,
		heading,
		buttonText,
		progressColor,
		trackColor,
		cardBg,
		padding,
		paddingUnit,
		margin,
		marginUnit,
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

	// Field groups and which photo uploads BuddyPress allows.
	const [ options, setOptions ] = useState( { fieldGroups: [], photoOptions: [] } );
	useEffect( () => {
		apiFetch( { path: '/wbcom-essential/v1/xprofile-groups' } )
			.then( ( data ) => setOptions( { fieldGroups: data?.fieldGroups || [], photoOptions: data?.photoOptions || [] } ) )
			.catch( () => {} );
	}, [] );
	const photoAllowed = ( id ) => options.photoOptions.some( ( o ) => o.id === id );

	// An empty list counts every group, so ticking boxes narrows it down.
	const chosen = fieldGroups || [];
	const toggleGroup = ( id, on ) => {
		const all = options.fieldGroups.map( ( g ) => g.id );
		const current = chosen.length ? chosen : all;
		const next = on ? [ ...new Set( [ ...current, id ] ) ] : current.filter( ( g ) => g !== id );
		setAttributes( { fieldGroups: next.length === all.length ? [] : next } );
	};

	const blockCSS = generateBlockCSS( uniqueId, attributes );
	const blockProps = useBlockProps( {
		className: `wbe-block-${ uniqueId } wbe-profile-completion`,
	} );

	const colour = ( label, key, value ) => (
		<BaseControl label={ label }>
			<ColorPalette value={ value } onChange={ ( v ) => setAttributes( { [ key ]: v || '' } ) } clearable />
		</BaseControl>
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Content', 'wbcom-essential' ) } initialOpen={ true }>
					<SelectControl
						label={ __( 'Style', 'wbcom-essential' ) }
						value={ displayStyle }
						options={ [
							{ label: __( 'Bar', 'wbcom-essential' ), value: 'bar' },
							{ label: __( 'Ring', 'wbcom-essential' ), value: 'ring' },
						] }
						onChange={ ( value ) => setAttributes( { displayStyle: value } ) }
					/>
					<TextControl
						label={ __( 'Heading', 'wbcom-essential' ) }
						value={ heading }
						placeholder={ __( 'Complete your profile', 'wbcom-essential' ) }
						onChange={ ( value ) => setAttributes( { heading: value } ) }
					/>
					{ 'ring' === displayStyle && (
						<TextControl
							label={ __( 'Button text', 'wbcom-essential' ) }
							value={ buttonText }
							placeholder={ __( 'Finish profile', 'wbcom-essential' ) }
							onChange={ ( value ) => setAttributes( { buttonText: value } ) }
						/>
					) }
					<ToggleControl
						label={ __( 'Show the step list', 'wbcom-essential' ) }
						checked={ showSteps }
						onChange={ ( value ) => setAttributes( { showSteps: value } ) }
					/>
					<ToggleControl
						label={ __( 'Hide when the profile is complete', 'wbcom-essential' ) }
						help={ __( 'The editor keeps showing it so you can style it.', 'wbcom-essential' ) }
						checked={ hideComplete }
						onChange={ ( value ) => setAttributes( { hideComplete: value } ) }
					/>
				</PanelBody>

				<PanelBody title={ __( 'Steps counted', 'wbcom-essential' ) } initialOpen={ false }>
					{ photoAllowed( 'profile_photo' ) && (
						<CheckboxControl
							label={ __( 'Profile photo', 'wbcom-essential' ) }
							checked={ countPhoto }
							onChange={ ( value ) => setAttributes( { countPhoto: value } ) }
						/>
					) }
					{ photoAllowed( 'cover_photo' ) && (
						<CheckboxControl
							label={ __( 'Cover photo', 'wbcom-essential' ) }
							checked={ countCover }
							onChange={ ( value ) => setAttributes( { countCover: value } ) }
						/>
					) }
					{ options.fieldGroups.map( ( group ) => (
						<CheckboxControl
							key={ group.id }
							label={ group.name }
							checked={ ! chosen.length || chosen.includes( group.id ) }
							onChange={ ( value ) => toggleGroup( group.id, value ) }
						/>
					) ) }
				</PanelBody>

				<PanelBody title={ __( 'Style', 'wbcom-essential' ) } initialOpen={ false }>
					{ colour( __( 'Progress colour', 'wbcom-essential' ), 'progressColor', progressColor ) }
					{ colour( __( 'Track colour', 'wbcom-essential' ), 'trackColor', trackColor ) }
					{ colour( __( 'Card background', 'wbcom-essential' ), 'cardBg', cardBg ) }
				</PanelBody>

				<PanelBody title={ __( 'Spacing, Border & Visibility', 'wbcom-essential' ) } initialOpen={ false }>
					<SpacingControl
						label={ __( 'Padding', 'wbcom-essential' ) }
						values={ padding }
						unit={ paddingUnit }
						onChange={ ( value ) => setAttributes( { padding: value } ) }
						onUnitChange={ ( value ) => setAttributes( { paddingUnit: value } ) }
					/>
					<Spacer marginTop={ 3 } />
					<SpacingControl
						label={ __( 'Margin', 'wbcom-essential' ) }
						values={ margin }
						unit={ marginUnit }
						onChange={ ( value ) => setAttributes( { margin: value } ) }
						onUnitChange={ ( value ) => setAttributes( { marginUnit: value } ) }
					/>
					<Spacer marginTop={ 3 } />
					<BoxShadowControl
						enabled={ boxShadow }
						horizontal={ shadowHorizontal }
						vertical={ shadowVertical }
						blur={ shadowBlur }
						spread={ shadowSpread }
						color={ shadowColor }
						onChange={ ( value ) => setAttributes( value ) }
					/>
					<Spacer marginTop={ 3 } />
					<BorderRadiusControl
						values={ borderRadius }
						unit={ borderRadiusUnit }
						onChange={ ( value ) => setAttributes( { borderRadius: value } ) }
						onUnitChange={ ( value ) => setAttributes( { borderRadiusUnit: value } ) }
					/>
					<Spacer marginTop={ 3 } />
					<DeviceVisibility
						hideOnDesktop={ hideOnDesktop }
						hideOnTablet={ hideOnTablet }
						hideOnMobile={ hideOnMobile }
						onChange={ ( value ) => setAttributes( value ) }
					/>
				</PanelBody>
			</InspectorControls>
			<ElementStyles elements={ metadata.wbeElements } attributes={ attributes } setAttributes={ setAttributes } />

			<div { ...blockProps }>
				{ blockCSS && <style>{ blockCSS }</style> }
				<ServerSideRender block="wbcom-essential/profile-completion" attributes={ attributes } />
			</div>
		</>
	);
}
