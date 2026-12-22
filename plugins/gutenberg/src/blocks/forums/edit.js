/**
 * Forums Block - Editor Component
 *
 * @package wbcom-essential
 */

import { __ } from '@wordpress/i18n';
import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	RangeControl,
	ToggleControl,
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
		show,
		forumId,
		perPage,
		paging,
		showAvatar,
		showExcerpt,
		showForum,
		showCounts,
		itemBg,
		dividerColor,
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

	const [ forums, setForums ] = useState( [] );
	useEffect( () => {
		apiFetch( { path: '/wbcom-essential/v1/forums' } )
			.then( ( list ) => setForums( Array.isArray( list ) ? list : [] ) )
			.catch( () => setForums( [] ) );
	}, [] );

	const blockCSS = generateBlockCSS( uniqueId, attributes );
	const blockProps = useBlockProps( {
		className: `wbe-block-${ uniqueId } wbe-forums`,
	} );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Content', 'wbcom-essential' ) } initialOpen={ true }>
					<SelectControl
						label={ __( 'Show', 'wbcom-essential' ) }
						value={ show }
						options={ [
							{ label: __( 'Forums', 'wbcom-essential' ), value: 'forums' },
							{ label: __( 'Recent topics', 'wbcom-essential' ), value: 'topics' },
							{ label: __( 'Recent replies', 'wbcom-essential' ), value: 'replies' },
						] }
						onChange={ ( value ) => setAttributes( { show: value } ) }
					/>
					<SelectControl
						label={ 'forums' === show ? __( 'Sub-forums of', 'wbcom-essential' ) : __( 'Forum', 'wbcom-essential' ) }
						value={ forumId }
						options={ [
							{
								label: 'forums' === show ? __( 'Top level', 'wbcom-essential' ) : __( 'All forums', 'wbcom-essential' ),
								value: 0,
							},
							...forums.map( ( f ) => ( { label: f.title, value: f.id } ) ),
						] }
						onChange={ ( value ) => setAttributes( { forumId: parseInt( value, 10 ) || 0 } ) }
					/>
					<RangeControl
						label={ __( 'Items per page', 'wbcom-essential' ) }
						value={ perPage }
						onChange={ ( value ) => setAttributes( { perPage: value } ) }
						min={ 1 }
						max={ 50 }
					/>
					<ToggleControl
						label={ __( 'Paging', 'wbcom-essential' ) }
						checked={ paging }
						onChange={ ( value ) => setAttributes( { paging: value } ) }
					/>
					{ 'forums' !== show && (
						<ToggleControl
							label={ __( 'Show avatar', 'wbcom-essential' ) }
							checked={ showAvatar }
							onChange={ ( value ) => setAttributes( { showAvatar: value } ) }
						/>
					) }
					<ToggleControl
						label={ __( 'Show excerpt', 'wbcom-essential' ) }
						checked={ showExcerpt }
						onChange={ ( value ) => setAttributes( { showExcerpt: value } ) }
					/>
					{ 'forums' !== show && (
						<ToggleControl
							label={ __( 'Show forum name', 'wbcom-essential' ) }
							checked={ showForum }
							onChange={ ( value ) => setAttributes( { showForum: value } ) }
						/>
					) }
					{ 'replies' !== show && (
						<ToggleControl
							label={ __( 'Show counts', 'wbcom-essential' ) }
							checked={ showCounts }
							onChange={ ( value ) => setAttributes( { showCounts: value } ) }
						/>
					) }
				</PanelBody>

				<PanelBody title={ __( 'Style', 'wbcom-essential' ) } initialOpen={ false }>
					<BaseControl label={ __( 'Row background', 'wbcom-essential' ) }>
						<ColorPalette
							value={ itemBg }
							onChange={ ( value ) => setAttributes( { itemBg: value || '' } ) }
							clearable
						/>
					</BaseControl>
					<BaseControl label={ __( 'Divider colour', 'wbcom-essential' ) }>
						<ColorPalette
							value={ dividerColor }
							onChange={ ( value ) => setAttributes( { dividerColor: value || '' } ) }
							clearable
						/>
					</BaseControl>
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
				<ServerSideRender block="wbcom-essential/forums" attributes={ attributes } />
			</div>
		</>
	);
}
