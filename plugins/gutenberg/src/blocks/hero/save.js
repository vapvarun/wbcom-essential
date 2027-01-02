/**
 * Hero Section Block - Save Component
 *
 * @package wbcom-essential
 */

import { useBlockProps, RichText } from '@wordpress/block-editor';
import { generateBlockCSS } from '../../shared/utils/css';
import lookClass from '../../shared/utils/look';

/**
 * Background of the hero. With no gradient picked it has the theme's button colors, from style.css; so does a photo
 * hero without a photo.
 *
 * @param {Object} attributes Block attributes.
 * @return {{themed: boolean, style: Object}} Whether style.css draws it, and the inline style.
 */
export function heroBackground( { backgroundType, backgroundColor, gradientStart, gradientEnd, backgroundImage } ) {
	const photo = 'image' === backgroundType && backgroundImage?.url;
	const picked = gradientStart || gradientEnd;
	const style = {};
	if ( photo ) {
		style.backgroundImage = `url(${ photo })`;
		style.backgroundSize = 'cover';
		style.backgroundPosition = 'center';
	} else if ( 'color' === backgroundType ) {
		style.backgroundColor = backgroundColor;
	} else if ( 'gradient' === backgroundType && picked ) {
		style.background = `linear-gradient(135deg, ${ gradientStart || picked } 0%, ${ gradientEnd || picked } 100%)`;
	}
	return { themed: ! picked && ! photo && 'color' !== backgroundType, style };
}

export default function save( { attributes } ) {
	const {
		uniqueId,
		heading,
		subheading,
		buttonOneText,
		buttonOneUrl,
		buttonOneNewTab,
		buttonTwoText,
		buttonTwoUrl,
		buttonTwoNewTab,
		backgroundType,
		backgroundImage,
		overlayColor,
		overlayOpacity,
		headingColor,
		subheadingColor,
		buttonOneBg,
		buttonOneColor,
		buttonTwoBg,
		buttonTwoColor,
		contentAlign,
		headingLevel,
		contentWidth,
		minHeight,
		minHeightUnit,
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

	const background = heroBackground( attributes );
	const blockProps = useBlockProps.save( {
		className: `wbe-block-${ uniqueId } wbe-hero${ background.themed ? ' wbe-hero--theme' : '' }${ visibilityClasses ? ' ' + visibilityClasses : '' }${ lookClass( 'wbe-hero', attributes.look ) }`,
		style: {
			minHeight: `${ minHeight }${ minHeightUnit }`,
			...background.style,
		},
	} );

	const css = generateBlockCSS( uniqueId, attributes );

	return (
		<div { ...blockProps }>
			{ css && <style>{ css }</style> }
			{ backgroundType === 'image' && backgroundImage?.url && (
				<div
					className="wbe-hero__overlay"
					style={ { backgroundColor: overlayColor, opacity: overlayOpacity / 100 } }
				/>
			) }
			<div
				className={ `wbe-hero__content wbe-hero__content--${ contentAlign }` }
				style={ contentWidth && contentWidth !== 860 ? { maxWidth: `${ contentWidth }px` } : undefined }
			>
				<RichText.Content
					tagName={ headingLevel || 'h1' }
					className="wbe-hero__heading"
					value={ heading }
					style={ { color: headingColor || undefined } }
				/>
				<RichText.Content
					tagName="p"
					className="wbe-hero__subheading"
					value={ subheading }
					style={ { color: subheadingColor || undefined } }
				/>
				{ ( buttonOneText || buttonTwoText ) && (
					<div className="wbe-hero__buttons">
						{ buttonOneText && (
							<a
								className="wbe-hero__btn wbe-hero__btn--primary"
								href={ buttonOneUrl }
								target={ buttonOneNewTab ? '_blank' : undefined }
								rel={ buttonOneNewTab ? 'noopener noreferrer' : undefined }
								style={ { backgroundColor: buttonOneBg || undefined, color: buttonOneColor || undefined } }
							>
								<RichText.Content value={ buttonOneText } />
							</a>
						) }
						{ buttonTwoText && (
							<a
								className="wbe-hero__btn wbe-hero__btn--secondary"
								href={ buttonTwoUrl }
								target={ buttonTwoNewTab ? '_blank' : undefined }
								rel={ buttonTwoNewTab ? 'noopener noreferrer' : undefined }
								style={ {
									backgroundColor: buttonTwoBg,
									color: buttonTwoColor || undefined,
									border: buttonTwoColor ? `2px solid ${ buttonTwoColor }` : undefined,
								} }
							>
								<RichText.Content value={ buttonTwoText } />
							</a>
						) }
					</div>
				) }
			</div>
		</div>
	);
}
