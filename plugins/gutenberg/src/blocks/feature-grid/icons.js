/**
 * Feature Grid Lucide icons for the editor: the picker and the preview.
 *
 * The drawings live in includes/lucide-icons.json, which BlockRegistrar::feature_grid_icons() also reads to fill
 * the saved placeholder on the page. Saved markup holds only data-wbe-icon="<name>" (post content filters strip
 * inline SVG for authors without unfiltered_html).
 *
 * @package wbcom-essential
 */

import { __ } from '@wordpress/i18n';
import { BaseControl, Button } from '@wordpress/components';
import lucide from '../../../includes/lucide-icons.json';

/** Accessible name per icon, in picker order. */
const LABELS = {
	zap: __( 'Lightning', 'wbcom-essential' ),
	'shield-check': __( 'Shield', 'wbcom-essential' ),
	lock: __( 'Lock', 'wbcom-essential' ),
	palette: __( 'Palette', 'wbcom-essential' ),
	smartphone: __( 'Phone', 'wbcom-essential' ),
	wrench: __( 'Wrench', 'wbcom-essential' ),
	'message-circle': __( 'Chat', 'wbcom-essential' ),
	rocket: __( 'Rocket', 'wbcom-essential' ),
	star: __( 'Star', 'wbcom-essential' ),
	heart: __( 'Heart', 'wbcom-essential' ),
	'circle-check': __( 'Check', 'wbcom-essential' ),
	users: __( 'People', 'wbcom-essential' ),
	globe: __( 'Globe', 'wbcom-essential' ),
	clock: __( 'Clock', 'wbcom-essential' ),
	'chart-column': __( 'Chart', 'wbcom-essential' ),
	'trending-up': __( 'Growth', 'wbcom-essential' ),
	gift: __( 'Gift', 'wbcom-essential' ),
	sparkles: __( 'Sparkles', 'wbcom-essential' ),
	settings: __( 'Settings', 'wbcom-essential' ),
	headphones: __( 'Support', 'wbcom-essential' ),
	'credit-card': __( 'Payment', 'wbcom-essential' ),
	truck: __( 'Delivery', 'wbcom-essential' ),
	lightbulb: __( 'Idea', 'wbcom-essential' ),
	award: __( 'Award', 'wbcom-essential' ),
};

/**
 * One Lucide icon as inline SVG (same attributes the page gets from PHP).
 *
 * @param {Object} props
 * @param {string} props.name Icon name.
 * @return {Element|null} SVG.
 */
export function LucideIcon( { name } ) {
	const paths = lucide.icons[ name ];
	if ( ! paths ) {
		return null;
	}
	return (
		<svg
			xmlns="http://www.w3.org/2000/svg"
			width="1em"
			height="1em"
			viewBox="0 0 24 24"
			fill="none"
			stroke="currentColor"
			strokeWidth="2"
			strokeLinecap="round"
			strokeLinejoin="round"
			aria-hidden="true"
			focusable="false"
			dangerouslySetInnerHTML={ { __html: paths } }
		/>
	);
}

/**
 * Icon picker: "None" keeps the emoji or text icon, any other choice shows that Lucide icon instead.
 *
 * @param {Object}   props
 * @param {string}   props.value    Picked icon name, or ''.
 * @param {Function} props.onChange Called with the new name ('' for none).
 * @return {Element} Control.
 */
export function IconPicker( { value, onChange } ) {
	return (
		<BaseControl label={ __( 'Icon', 'wbcom-essential' ) } help={ __( 'Pick an icon, or None to use the emoji or text above.', 'wbcom-essential' ) } __nextHasNoMarginBottom>
			<div className="wbe-feature-grid-icon-picker" role="group" aria-label={ __( 'Icon', 'wbcom-essential' ) }>
				<Button size="small" variant={ value ? 'secondary' : 'primary' } isPressed={ ! value } onClick={ () => onChange( '' ) }>
					{ __( 'None', 'wbcom-essential' ) }
				</Button>
				{ Object.keys( LABELS ).filter( ( name ) => lucide.icons[ name ] ).map( ( name ) => (
					<Button
						key={ name }
						size="small"
						icon={ <LucideIcon name={ name } /> }
						label={ LABELS[ name ] }
						showTooltip
						isPressed={ value === name }
						onClick={ () => onChange( name ) }
					/>
				) ) }
			</div>
		</BaseControl>
	);
}
