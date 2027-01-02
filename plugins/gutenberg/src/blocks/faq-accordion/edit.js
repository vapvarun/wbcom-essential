/**
 * FAQ Accordion Block - Editor Component
 *
 * @package wbcom-essential
 */

import { __ } from '@wordpress/i18n';
import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import {
	PanelBody,
	Button,
	ToggleControl,
	SelectControl,
	TextControl,
	TextareaControl,
	__experimentalSpacer as Spacer,
} from '@wordpress/components';
import LookPicker from '../../shared/components/LookPicker';
import ThemeColorPalette from '../../shared/components/ThemeColorPalette';
import { useState } from '@wordpress/element';

import {
	SpacingControl,
	BoxShadowControl,
	BorderRadiusControl,
	DeviceVisibility,
} from '../../shared/components';
import { useUniqueId } from '../../shared/hooks';
import { generateBlockCSS } from '../../shared/utils/css';
import lookClass from '../../shared/utils/look';
import ElementStyles from '../../shared/components/ElementStyles';
import AiDraftPanel from '../../shared/components/AiDraftPanel';
import Hint from '../../shared/components/Hint';
import metadata from './block.json';

export default function Edit( { attributes, setAttributes, clientId } ) {
	const {
		uniqueId,
		faqs,
		allowMultiOpen,
		iconStyle,
		firstOpen,
		enableSchema,
		questionColor,
		answerColor,
		questionBg,
		borderColor,
		iconColor,
		padding,
		paddingTablet,
		paddingMobile,
		paddingUnit,
		margin,
		marginTablet,
		marginMobile,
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

	const [ selectedIndex, setSelectedIndex ] = useState( 0 );
	const [ openItems, setOpenItems ] = useState( [ 0 ] );

	const blockProps = useBlockProps( {
		className: `wbe-block-${ uniqueId } wbe-faq-accordion${ lookClass( 'wbe-faq-accordion', attributes.look ) }`,
		'data-icon-style': iconStyle,
	} );

	const css = generateBlockCSS( uniqueId, attributes );

	const addFaq = () => {
		const newFaqs = [
			...faqs,
			{
				question: '',
				answer: '',
			},
		];
		setAttributes( { faqs: newFaqs } );
		setSelectedIndex( newFaqs.length - 1 );
	};

	const removeFaq = ( index ) => {
		const newFaqs = faqs.filter( ( _, i ) => i !== index );
		setAttributes( { faqs: newFaqs } );
		setSelectedIndex( Math.max( 0, index - 1 ) );
	};

	const updateFaq = ( index, field, value ) => {
		const newFaqs = faqs.map( ( faq, i ) =>
			i === index ? { ...faq, [ field ]: value } : faq
		);
		setAttributes( { faqs: newFaqs } );
	};

	const togglePreviewItem = ( index ) => {
		setOpenItems( ( prev ) =>
			prev.includes( index )
				? prev.filter( ( i ) => i !== index )
				: [ ...prev, index ]
		);
	};

	const getIconChar = ( style, isOpen ) => {
		switch ( style ) {
			case 'plus':
				return isOpen ? '−' : '+';
			case 'arrow':
				return isOpen ? '↓' : '→';
			case 'chevron':
			default:
				return '▶'; // Turned by CSS when open.
		}
	};

	return (
		<>
			<LookPicker name="wbcom-essential/faq-accordion" attributes={ attributes } setAttributes={ setAttributes } />
			<InspectorControls>
				{ /* Content Panel */ }
				<PanelBody
					title={ __( 'FAQ Items', 'wbcom-essential' ) }
					initialOpen={ true }
				>
					<div className="wbe-faq-items-list">
						{ faqs.map( ( faq, index ) => (
							<div
								key={ index }
								className={ `wbe-faq-item-row${ selectedIndex === index ? ' is-selected' : '' }` }
								role="button"
								tabIndex={ 0 }
								onClick={ () => setSelectedIndex( index ) }
								onKeyDown={ ( e ) => {
									if ( e.key === 'Enter' || e.key === ' ' ) {
										e.preventDefault();
										setSelectedIndex( index );
									}
								} }
							>
								<span className="wbe-faq-item-num">{ index + 1 }</span>
								<span className="wbe-faq-item-q">
									{ faq.question || __( 'Untitled', 'wbcom-essential' ) }
								</span>
								<Button
									icon="trash"
									label={ __( 'Remove', 'wbcom-essential' ) }
									isDestructive
									size="small"
									onClick={ ( e ) => {
										e.stopPropagation();
										removeFaq( index );
									} }
								/>
							</div>
						) ) }
					</div>
					<Spacer marginTop={ 2 } />
					<Button variant="secondary" onClick={ addFaq }>
						{ __( '+ Add FAQ Item', 'wbcom-essential' ) }
					</Button>
				</PanelBody>
				<AiDraftPanel block="faq" current={ { faqs } } setAttributes={ setAttributes } />

				{ faqs[ selectedIndex ] && (
					<PanelBody
						title={ __( 'Edit Selected FAQ', 'wbcom-essential' ) }
						initialOpen={ true }
					>
						<TextControl
							label={ __( 'Question', 'wbcom-essential' ) }
							value={ faqs[ selectedIndex ].question }
							placeholder={ __( 'New Question?', 'wbcom-essential' ) }
							onChange={ ( val ) =>
								updateFaq( selectedIndex, 'question', val )
							}
						/>
						<TextareaControl
							label={ __( 'Answer', 'wbcom-essential' ) }
							value={ faqs[ selectedIndex ].answer }
							placeholder={ __( 'Your answer goes here.', 'wbcom-essential' ) }
							onChange={ ( val ) =>
								updateFaq( selectedIndex, 'answer', val )
							}
							rows={ 4 }
						/>
					</PanelBody>
				) }

				{ /* Layout Panel */ }
				<PanelBody
					title={ __( 'Layout', 'wbcom-essential' ) }
					initialOpen={ false }
				>
					<SelectControl
						label={ __( 'Icon Style', 'wbcom-essential' ) }
						value={ iconStyle }
						options={ [
							{ label: __( 'Chevron (▶/▼)', 'wbcom-essential' ), value: 'chevron' },
							{ label: __( 'Plus (+/−)', 'wbcom-essential' ), value: 'plus' },
							{ label: __( 'Arrow (→/↓)', 'wbcom-essential' ), value: 'arrow' },
						] }
						onChange={ ( val ) => setAttributes( { iconStyle: val } ) }
					/>
					<ToggleControl
						label={ __( 'Allow Multiple Open', 'wbcom-essential' ) }
						help={ __( 'Allow more than one item open at once.', 'wbcom-essential' ) }
						checked={ allowMultiOpen }
						onChange={ ( val ) => setAttributes( { allowMultiOpen: val } ) }
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={ __( 'Open First Item', 'wbcom-essential' ) }
						help={ __( 'Automatically open the first FAQ on load.', 'wbcom-essential' ) }
						checked={ firstOpen }
						onChange={ ( val ) => setAttributes( { firstOpen: val } ) }
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={ __( 'Enable FAQ Schema (JSON-LD)', 'wbcom-essential' ) }
						help={ __( 'Output FAQPage structured data for SEO.', 'wbcom-essential' ) }
						checked={ enableSchema }
						onChange={ ( val ) => setAttributes( { enableSchema: val } ) }
						__nextHasNoMarginBottom
					/>
				</PanelBody>

				{ /* Style Panel */ }
				<PanelBody
					title={ __( 'Style', 'wbcom-essential' ) }
					initialOpen={ false }
				>
					<p><strong>{ __( 'Question Color', 'wbcom-essential' ) }</strong></p>
					<ThemeColorPalette
						value={ questionColor }
						onChange={ ( val ) => setAttributes( { questionColor: val } ) }
						enableAlpha
					/>
					<p><strong>{ __( 'Question Background', 'wbcom-essential' ) }</strong></p>
					<ThemeColorPalette
						value={ questionBg }
						onChange={ ( val ) => setAttributes( { questionBg: val } ) }
						enableAlpha
					/>
					<p><strong>{ __( 'Answer Color', 'wbcom-essential' ) }</strong></p>
					<ThemeColorPalette
						value={ answerColor }
						onChange={ ( val ) => setAttributes( { answerColor: val } ) }
						enableAlpha
					/>
					<p><strong>{ __( 'Border Color', 'wbcom-essential' ) }</strong></p>
					<ThemeColorPalette
						value={ borderColor }
						onChange={ ( val ) => setAttributes( { borderColor: val } ) }
						enableAlpha
					/>
					<p><strong>{ __( 'Icon Color', 'wbcom-essential' ) }</strong></p>
					<ThemeColorPalette
						value={ iconColor }
						onChange={ ( val ) => setAttributes( { iconColor: val } ) }
						enableAlpha
					/>
					<Spacer marginTop={ 3 } />
					<BorderRadiusControl
						values={ borderRadius }
						unit={ borderRadiusUnit }
						onChange={ ( val ) => setAttributes( { borderRadius: val } ) }
						onUnitChange={ ( val ) => setAttributes( { borderRadiusUnit: val } ) }
					/>
					<Spacer marginTop={ 3 } />
					<BoxShadowControl
						enabled={ boxShadow }
						horizontal={ shadowHorizontal }
						vertical={ shadowVertical }
						blur={ shadowBlur }
						spread={ shadowSpread }
						color={ shadowColor }
						onChange={ ( val ) => setAttributes( val ) }
					/>
				</PanelBody>

				{ /* Visibility panel */ }
				<PanelBody
					title={ __( 'Spacing', 'wbcom-essential' ) }
					initialOpen={ false }
				>
					<SpacingControl
						label={ __( 'Padding', 'wbcom-essential' ) }
						values={ padding }
						unit={ paddingUnit }
						onChange={ ( val ) => setAttributes( { padding: val } ) }
						onUnitChange={ ( val ) => setAttributes( { paddingUnit: val } ) }
					/>
					<Spacer marginTop={ 3 } />
					<SpacingControl
						label={ __( 'Margin', 'wbcom-essential' ) }
						values={ margin }
						unit={ marginUnit }
						onChange={ ( val ) => setAttributes( { margin: val } ) }
						onUnitChange={ ( val ) => setAttributes( { marginUnit: val } ) }
					/>
				</PanelBody>

				<PanelBody
					title={ __( 'Visibility', 'wbcom-essential' ) }
					initialOpen={ false }
				>
					<DeviceVisibility
						hideOnDesktop={ hideOnDesktop }
						hideOnTablet={ hideOnTablet }
						hideOnMobile={ hideOnMobile }
						onChange={ ( val ) => setAttributes( val ) }
					/>
				</PanelBody>
			</InspectorControls>
			<ElementStyles elements={ metadata.wbeElements } attributes={ attributes } setAttributes={ setAttributes } />

			<div { ...blockProps }>
				{ css && (
					<style>{ css }</style>
				) }
				<div
					className="wbe-faq-accordion__list"
					style={ {
						'--wbe-faq-question-color': questionColor,
						'--wbe-faq-answer-color': answerColor,
						'--wbe-faq-question-bg': questionBg,
						'--wbe-faq-border-color': borderColor,
						'--wbe-faq-icon-color': iconColor || undefined,
					} }
				>
					{ faqs.map( ( faq, index ) => {
						const isOpen = openItems.includes( index );
						return (
							<div
								key={ index }
								className={ `wbe-faq-accordion__item${ isOpen ? ' is-open' : '' }` }
							>
								<button
									type="button"
									className="wbe-faq-accordion__question"
									onClick={ () => togglePreviewItem( index ) }
								>
									<span className="wbe-faq-accordion__question-text">
										<Hint value={ faq.question }>{ __( 'New Question?', 'wbcom-essential' ) }</Hint>
									</span>
									<span
										className="wbe-faq-accordion__icon"
										aria-hidden="true"
									>
										{ getIconChar( iconStyle, isOpen ) }
									</span>
								</button>
								{ isOpen && (
									<div className="wbe-faq-accordion__answer">
										<p><Hint value={ faq.answer }>{ __( 'Your answer goes here.', 'wbcom-essential' ) }</Hint></p>
									</div>
								) }
							</div>
						);
					} ) }
				</div>
			</div>
		</>
	);
}
