/**
 * One colour setting: a label and the theme palette, clearable. An empty value means "theme default".
 *
 * @package wbcom-essential
 */

import { BaseControl } from '@wordpress/components';
import ThemeColorPalette from './ThemeColorPalette';

export default function ColorField( { label, value, onChange } ) {
	return (
		<BaseControl label={ label }>
			<ThemeColorPalette value={ value } onChange={ ( v ) => onChange( v || '' ) } clearable />
		</BaseControl>
	);
}
