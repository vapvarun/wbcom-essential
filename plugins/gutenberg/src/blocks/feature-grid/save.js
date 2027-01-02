/**
 * Feature Grid Block - Save Component
 *
 * @package wbcom-essential
 */

import { useBlockProps, RichText } from '@wordpress/block-editor';
import { generateBlockCSS } from '../../shared/utils/css';
import lookClass from '../../shared/utils/look';

/**
 * Icon tile style. The colours are written only when picked, so blocks saved before they existed stay valid.
 *
 * @param {number} iconSize  Icon size in px.
 * @param {string} iconBg    Picked tile background.
 * @param {string} iconColor Picked icon colour.
 * @return {Object} Style.
 */
export function iconStyle( iconSize, iconBg, iconColor ) {
	return {
		fontSize: iconSize,
		...( iconBg ? { backgroundColor: iconBg } : {} ),
		...( iconColor ? { color: iconColor } : {} ),
	};
}

export default function save( { attributes } ) {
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
		hideOnDesktop,
		hideOnTablet,
		hideOnMobile,
	} = attributes;

	const visibilityClasses = [
		hideOnDesktop ? 'wbe-hide-desktop' : '',
		hideOnTablet ? 'wbe-hide-tablet' : '',
		hideOnMobile ? 'wbe-hide-mobile' : '',
	]
		.filter( Boolean )
		.join( ' ' );

	const blockProps = useBlockProps.save( {
		className: `wbe-block-${ uniqueId } wbe-feature-grid${ 'left' === contentAlign ? ' wbe-feature-grid--align-left' : '' }${ visibilityClasses ? ' ' + visibilityClasses : '' }${ lookClass( 'wbe-feature-grid', attributes.look ) }`,
	} );

	const css = generateBlockCSS( uniqueId, attributes );

	return (
		<div { ...blockProps }>
			{ css && <style>{ css }</style> }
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
						{ /* A Lucide icon is saved as an empty placeholder; BlockRegistrar::feature_grid_icons() draws it. */ }
						<div
							className="wbe-feature-grid__icon"
							style={ iconStyle( iconSize, iconBg, iconColor ) }
							aria-hidden="true"
							data-wbe-icon={ feat.lucide || undefined }
						>
							{ feat.lucide ? null : feat.icon }
						</div>
						<RichText.Content
							tagName="h3"
							className="wbe-feature-grid__title"
							value={ feat.title }
							style={ { color: titleColor } }
						/>
						<RichText.Content
							tagName="p"
							className="wbe-feature-grid__description"
							value={ feat.description }
							style={ { color: descriptionColor } }
						/>
					</div>
				) ) }
			</div>
		</div>
	);
}
