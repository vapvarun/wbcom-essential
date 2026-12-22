/**
 * Style settings for every part a block lists in block.json "wbeElements": one panel per part in the
 * block's Styles tab (text settings, a text colour where the block asks for one, hover colours for clickable parts), and the editor preview CSS.
 * The front end gets the same CSS from includes/class-wbe-elements.php.
 *
 * Usage in a block's edit.js: <ElementStyles elements={ metadata.wbeElements } attributes={ attributes } setAttributes={ setAttributes } />
 *
 * @package
 */

import { __ } from '@wordpress/i18n';
import * as blockEditor from '@wordpress/block-editor';
import { PanelBody } from '@wordpress/components';
import TypographyControl from './TypographyControl';
import { elementCSS } from '../utils/css';

const { InspectorControls, PanelColorSettings } = blockEditor;

const LABELS = {
	title: __( 'Title', 'wbcom-essential' ),
	heading: __( 'Heading', 'wbcom-essential' ),
	subheading: __( 'Subheading', 'wbcom-essential' ),
	text: __( 'Text', 'wbcom-essential' ),
	meta: __( 'Details', 'wbcom-essential' ),
	name: __( 'Name', 'wbcom-essential' ),
	excerpt: __( 'Excerpt', 'wbcom-essential' ),
	button: __( 'Button', 'wbcom-essential' ),
	buttonTwo: __( 'Second button', 'wbcom-essential' ),
	link: __( 'Links', 'wbcom-essential' ),
	label: __( 'Label', 'wbcom-essential' ),
	price: __( 'Price', 'wbcom-essential' ),
	number: __( 'Number', 'wbcom-essential' ),
	tab: __( 'Tabs', 'wbcom-essential' ),
	question: __( 'Question', 'wbcom-essential' ),
	answer: __( 'Answer', 'wbcom-essential' ),
	quote: __( 'Quote', 'wbcom-essential' ),
	author: __( 'Author', 'wbcom-essential' ),
	badge: __( 'Badge', 'wbcom-essential' ),
	date: __( 'Date', 'wbcom-essential' ),
	field: __( 'Fields', 'wbcom-essential' ),
	pager: __( 'Page numbers', 'wbcom-essential' ),
	percent: __( 'Percentage', 'wbcom-essential' ),
	step: __( 'Steps', 'wbcom-essential' ),
	icon: __( 'Icons', 'wbcom-essential' ),
	panelTitle: __( 'Panel titles', 'wbcom-essential' ),
};

/**
 * The theme's own fonts as options (WordPress font presets). Values are the preset variables, which
 * class-wbe-elements.php accepts.
 *
 * @return {Array} Options.
 */
function useFontOptions() {
	// useSettings arrived in WordPress 6.5; older versions have useSetting.
	const families = blockEditor.useSettings
		? blockEditor.useSettings( 'typography.fontFamilies' )[ 0 ]
		: blockEditor.useSetting( 'typography.fontFamilies' );
	const list = Array.isArray( families )
		? families
		: Object.values( families || {} ).flat();
	return [
		{ label: __( 'Default', 'wbcom-essential' ), value: '' },
		...list
			.filter( ( f ) => f && f.slug )
			.map( ( f ) => ( {
				label: f.name || f.slug,
				value: `var(--wp--preset--font-family--${ f.slug })`,
			} ) ),
	];
}

export default function ElementStyles( {
	elements,
	attributes,
	setAttributes,
} ) {
	const fontOptions = useFontOptions();
	if ( ! elements ) {
		return null;
	}
	const css = elementCSS( attributes.uniqueId, elements, attributes );

	return (
		<>
			<InspectorControls group="styles">
				{ Object.entries( elements ).map( ( [ part, args ] ) => (
					<PanelBody
						key={ part }
						title={ LABELS[ part ] || part }
						initialOpen={ false }
					>
						<TypographyControl
							part={ part }
							attributes={ attributes }
							setAttributes={ setAttributes }
							fontOptions={ fontOptions }
						/>
						{ ( args.hover || args.color ) && (
							<PanelColorSettings
								title={ __( 'Colours', 'wbcom-essential' ) }
								colorSettings={ [
									...( args.color
										? [
												{
													label: __(
														'Text',
														'wbcom-essential'
													),
													value: attributes[
														part + 'Color'
													],
													onChange: ( v ) =>
														setAttributes( {
															[ part + 'Color' ]:
																v,
														} ),
												},
											]
										: [] ),
									...( args.hover
										? [
												{
													label: __(
														'Text on hover',
														'wbcom-essential'
													),
													value: attributes[
														part + 'HoverColor'
													],
													onChange: ( v ) =>
														setAttributes( {
															[ part +
															'HoverColor' ]: v,
														} ),
												},
												{
													label: __(
														'Background on hover',
														'wbcom-essential'
													),
													value: attributes[
														part + 'HoverBg'
													],
													onChange: ( v ) =>
														setAttributes( {
															[ part +
															'HoverBg' ]: v,
														} ),
												},
											]
										: [] ),
								] }
							/>
						) }
					</PanelBody>
				) ) }
			</InspectorControls>
			{ css && <style>{ css }</style> }
		</>
	);
}
