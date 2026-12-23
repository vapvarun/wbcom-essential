import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import {
	ButtonGroup,
	Button,
	BaseControl,
} from '@wordpress/components';
import ThemeColorPalette from './ThemeColorPalette';

export default function ColorHoverControl( {
	label,
	color,
	hoverColor,
	onChangeColor,
	onChangeHoverColor,
} ) {
	const [ tab, setTab ] = useState( 'normal' );

	return (
		<BaseControl label={ label } className="wbe-color-hover-control">
			<ButtonGroup className="wbe-color-hover-control__tabs">
				<Button
					isPressed={ tab === 'normal' }
					onClick={ () => setTab( 'normal' ) }
					size="small"
				>
					{ __( 'Normal', 'wbcom-essential' ) }
				</Button>
				<Button
					isPressed={ tab === 'hover' }
					onClick={ () => setTab( 'hover' ) }
					size="small"
				>
					{ __( 'Hover', 'wbcom-essential' ) }
				</Button>
			</ButtonGroup>
			<div className="wbe-color-hover-control__picker">
				{ tab === 'normal' ? (
					<ThemeColorPalette
						value={ color }
						onChange={ onChangeColor }
						clearable
					/>
				) : (
					<ThemeColorPalette
						value={ hoverColor }
						onChange={ onChangeHoverColor }
						clearable
					/>
				) }
			</div>
		</BaseControl>
	);
}
