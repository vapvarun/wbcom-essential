/**
 * Hero Section Block - Save Component
 *
 * @package wbcom-essential
 */

import { useBlockProps, RichText } from '@wordpress/block-editor';
import { generateBlockCSS } from '../../shared/utils/css';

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
		backgroundColor,
		gradientStart,
		gradientEnd,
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

	const backgroundStyle = {};
	if ( backgroundType === 'gradient' ) {
		backgroundStyle.background = `linear-gradient(135deg, ${ gradientStart } 0%, ${ gradientEnd } 100%)`;
	} else if ( backgroundType === 'color' ) {
		backgroundStyle.backgroundColor = backgroundColor;
	} else if ( backgroundType === 'image' && backgroundImage && backgroundImage.url ) {
		backgroundStyle.backgroundImage = `url(${ backgroundImage.url })`;
		backgroundStyle.backgroundSize = 'cover';
		backgroundStyle.backgroundPosition = 'center';
	}

	const blockProps = useBlockProps.save( {
		className: `wbe-block-${ uniqueId } wbe-hero${ visibilityClasses ? ' ' + visibilityClasses : '' }`,
		style: {
			minHeight: `${ minHeight }${ minHeightUnit }`,
			...backgroundStyle,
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
					style={ { color: headingColor } }
				/>
				<RichText.Content
					tagName="p"
					className="wbe-hero__subheading"
					value={ subheading }
					style={ { color: subheadingColor } }
				/>
				{ ( buttonOneText || buttonTwoText ) && (
					<div className="wbe-hero__buttons">
						{ buttonOneText && (
							<a
								className="wbe-hero__btn wbe-hero__btn--primary"
								href={ buttonOneUrl }
								target={ buttonOneNewTab ? '_blank' : undefined }
								rel={ buttonOneNewTab ? 'noopener noreferrer' : undefined }
								style={ { backgroundColor: buttonOneBg, color: buttonOneColor } }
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
									color: buttonTwoColor,
									border: `2px solid ${ buttonTwoColor }`,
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
