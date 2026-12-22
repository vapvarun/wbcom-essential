/**
 * Community Header Bar Block - Editor Component
 *
 * @package wbcom-essential
 */

import { __ } from '@wordpress/i18n';
import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	ToggleControl,
	ColorPalette,
	BaseControl,
	__experimentalSpacer as Spacer,
} from '@wordpress/components';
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
		justify,
		showSearch,
		showMessages,
		showFriends,
		showNotifications,
		showCart,
		showUserMenu,
		showUserName,
		showRegister,
		iconColor,
		badgeColor,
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

	const blockCSS = generateBlockCSS( uniqueId, attributes );
	const blockProps = useBlockProps( {
		className: `wbe-block-${ uniqueId } wbe-community-bar-editor`,
	} );

	const toggle = ( label, key, value, help ) => (
		<ToggleControl
			label={ label }
			help={ help }
			checked={ value }
			onChange={ ( v ) => setAttributes( { [ key ]: v } ) }
		/>
	);
	const colour = ( label, key, value ) => (
		<BaseControl label={ label }>
			<ColorPalette value={ value } onChange={ ( v ) => setAttributes( { [ key ]: v || '' } ) } clearable />
		</BaseControl>
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Items', 'wbcom-essential' ) } initialOpen={ true }>
					{ toggle( __( 'Search', 'wbcom-essential' ), 'showSearch', showSearch ) }
					{ toggle( __( 'Messages', 'wbcom-essential' ), 'showMessages', showMessages, __( 'Needs the BuddyPress Private Messaging component.', 'wbcom-essential' ) ) }
					{ toggle( __( 'Friend requests', 'wbcom-essential' ), 'showFriends', showFriends, __( 'Needs the BuddyPress Friend Connections component.', 'wbcom-essential' ) ) }
					{ toggle( __( 'Notifications', 'wbcom-essential' ), 'showNotifications', showNotifications ) }
					{ toggle( __( 'Cart', 'wbcom-essential' ), 'showCart', showCart, __( 'Shows the WooCommerce mini cart.', 'wbcom-essential' ) ) }
					{ toggle( __( 'Member menu', 'wbcom-essential' ), 'showUserMenu', showUserMenu ) }
					{ showUserMenu && toggle( __( 'Show the member name', 'wbcom-essential' ), 'showUserName', showUserName ) }
					{ toggle( __( 'Register button for visitors', 'wbcom-essential' ), 'showRegister', showRegister, __( 'Shown only while sign-up is open.', 'wbcom-essential' ) ) }
				</PanelBody>

				<PanelBody title={ __( 'Layout and colours', 'wbcom-essential' ) } initialOpen={ false }>
					<SelectControl
						label={ __( 'Alignment', 'wbcom-essential' ) }
						value={ justify }
						options={ [
							{ label: __( 'Start', 'wbcom-essential' ), value: 'start' },
							{ label: __( 'Center', 'wbcom-essential' ), value: 'center' },
							{ label: __( 'End', 'wbcom-essential' ), value: 'end' },
						] }
						onChange={ ( value ) => setAttributes( { justify: value } ) }
					/>
					{ colour( __( 'Icon colour', 'wbcom-essential' ), 'iconColor', iconColor ) }
					{ colour( __( 'Count badge colour', 'wbcom-essential' ), 'badgeColor', badgeColor ) }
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
				<ServerSideRender block="wbcom-essential/community-bar" attributes={ attributes } />
			</div>
		</>
	);
}
