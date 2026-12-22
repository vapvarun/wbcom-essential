/**
 * One colour setting: a label and the theme palette, clearable. An empty value means "theme default".
 *
 * @package wbcom-essential
 */

import { BaseControl, ColorPalette } from '@wordpress/components';

export default function ColorField( { label, value, onChange } ) {
	return (
		<BaseControl label={ label }>
			<ColorPalette value={ value } onChange={ ( v ) => onChange( v || '' ) } clearable />
		</BaseControl>
	);
}
