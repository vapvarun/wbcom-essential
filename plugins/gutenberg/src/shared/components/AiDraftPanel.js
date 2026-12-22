/**
 * "Write with AI" panel for the Hero, Call to action, FAQ and Pricing table blocks.
 *
 * Shown only where WordPress AI can write text (window.wbeEditor.aiDraft, set in gutenberg.php).
 * The server returns finished attributes; applying them is one undo step in the editor.
 *
 * @package wbcom-essential
 */

import { __ } from '@wordpress/i18n';
import { PanelBody, TextareaControl, Button, Notice } from '@wordpress/components';
import { useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';

export default function AiDraftPanel( { block, current, setAttributes } ) {
	const [ brief, setBrief ] = useState( '' );
	const [ busy, setBusy ] = useState( false );
	const [ message, setMessage ] = useState( null );

	if ( ! window.wbeEditor?.aiDraft ) {
		return null;
	}

	const write = () => {
		setBusy( true );
		setMessage( null );
		apiFetch( {
			path: '/wbcom-essential/v1/ai-draft',
			method: 'POST',
			data: { block, brief, current },
		} )
			.then( ( result ) => {
				setAttributes( result.attributes );
				setMessage( {
					status: 'success',
					text: __( 'Text written. Undo brings back the old text.', 'wbcom-essential' ),
				} );
			} )
			.catch( ( error ) =>
				setMessage( {
					status: 'error',
					text: error?.message || __( 'The text could not be written. Try again.', 'wbcom-essential' ),
				} )
			)
			.finally( () => setBusy( false ) );
	};

	return (
		<PanelBody title={ __( 'Write with AI', 'wbcom-essential' ) } initialOpen={ false }>
			<TextareaControl
				label={ __( 'What is this section about?', 'wbcom-essential' ) }
				help={ __( 'For example: weekend woodworking classes for beginners, small groups, tools provided. Only the text changes; prices, links and design stay.', 'wbcom-essential' ) }
				value={ brief }
				onChange={ setBrief }
				rows={ 4 }
			/>
			<Button
				variant="secondary"
				onClick={ write }
				isBusy={ busy }
				disabled={ busy || brief.trim().length < 3 }
				__next40pxDefaultSize
			>
				{ busy ? __( 'Writing…', 'wbcom-essential' ) : __( 'Write the text', 'wbcom-essential' ) }
			</Button>
			{ message && (
				<Notice status={ message.status } isDismissible={ false } className="wbe-ai-draft__notice">
					{ message.text }
				</Notice>
			) }
		</PanelBody>
	);
}
