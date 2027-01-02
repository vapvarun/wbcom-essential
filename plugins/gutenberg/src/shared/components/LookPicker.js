/**
 * "Ready-made look": the block variations of block.json as one list at the top of the sidebar. Picking one sets its
 * design attributes only; words, links and photos stay. WordPress's own control for this is labelled "Transform to
 * variation", so the looks use the "block" scope, which it does not list.
 *
 * @package wbcom-essential
 */

import { __ } from '@wordpress/i18n';
import { InspectorControls } from '@wordpress/block-editor';
import { store as blocksStore } from '@wordpress/blocks';
import { PanelBody, SelectControl } from '@wordpress/components';
import { useSelect } from '@wordpress/data';

export default function LookPicker( { name, attributes, setAttributes, hint } ) {
	const { looks, active } = useSelect(
		( select ) => ( {
			looks: select( blocksStore ).getBlockVariations( name, 'block' ),
			active: select( blocksStore ).getActiveBlockVariation( name, attributes, 'block' ),
		} ),
		[ name, attributes ]
	);
	if ( ! looks?.length ) {
		return null;
	}
	return (
		<InspectorControls>
			<PanelBody>
				<SelectControl
					label={ __( 'Ready-made look', 'wbcom-essential' ) }
					help={ hint || __( 'Changes the design only. Your words, links and photos stay.', 'wbcom-essential' ) }
					value={ active?.name || '' }
					options={ [
						...( active ? [] : [ { value: '', label: __( 'Your own settings', 'wbcom-essential' ) } ] ),
						...looks.map( ( look ) => ( { value: look.name, label: look.title } ) ),
					] }
					onChange={ ( picked ) => {
						const look = looks.find( ( item ) => picked === item.name );
						if ( look ) {
							setAttributes( look.attributes );
						}
					} }
					__next40pxDefaultSize
					__nextHasNoMarginBottom
				/>
			</PanelBody>
		</InspectorControls>
	);
}
