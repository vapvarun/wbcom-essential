<?php
/**
 * "Write with AI" for the Hero, Call to action, FAQ and Pricing table blocks.
 *
 * The one place Wbcom Essential calls a language model. It goes through the WordPress AI client
 * (wp_ai_client_prompt(), WordPress 7.0), using the provider the owner connected in Settings > Connectors.
 * There are no plugin keys and no other providers: without WordPress AI the editor panel is not shown.
 * The model returns JSON for the block's text fields only; it never sets prices, links or design.
 *
 * @package WBCOM_Essential
 * @since   4.8.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the current person may use "Write with AI". The site owner pays for every request, so it is for people who
 * build pages: edit_posts also covers members who only write blog posts.
 *
 * @return bool
 */
function wbcom_essential_ai_draft_allowed() {
	/**
	 * Filter the capability needed to use "Write with AI".
	 *
	 * @since 4.8.1
	 * @param string $capability Default 'edit_pages'.
	 */
	return current_user_can( (string) apply_filters( 'wbcom_essential_ai_draft_capability', 'edit_pages' ) );
}

/**
 * Count this request against the person's hourly limit.
 *
 * @return bool False when the limit is reached.
 */
function wbcom_essential_ai_draft_count() {
	/**
	 * Filter how many times one person can use "Write with AI" in an hour.
	 *
	 * @since 4.8.1
	 * @param int $max Default 20.
	 */
	$max = (int) apply_filters( 'wbcom_essential_ai_draft_hourly_limit', 20 );
	// The hour is part of the name, so steady use through the day never adds up.
	$key  = 'wbcom_ai_draft_' . get_current_user_id() . '_' . floor( time() / HOUR_IN_SECONDS );
	$used = (int) get_transient( $key ); // shortcut: requests sent at the same moment can pass the limit by a few, count in the database if that ever costs money.
	if ( $used >= $max ) {
		return false;
	}
	set_transient( $key, $used + 1, HOUR_IN_SECONDS );
	return true;
}

/**
 * Whether this site can write text with WordPress AI.
 *
 * @return bool
 */
function wbcom_essential_ai_draft_available() {
	return function_exists( 'wp_ai_client_prompt' )
		&& function_exists( 'wp_supports_ai' )
		&& wp_supports_ai()
		&& wp_ai_client_prompt()->is_supported_for_text_generation();
}

/**
 * What each block asks the model for. Lengths keep the text fitting the block's design.
 *
 * @param string               $block   Block key: hero, cta, faq or pricing.
 * @param array<string, mixed> $current The block's current text, from the editor.
 * @return array{task: string, schema: array<string, mixed>}|null
 */
function wbcom_essential_ai_draft_spec( $block, $current ) {
	$text = static fn( $max ) => array(
		'type'      => 'string',
		'maxLength' => $max,
	);
	switch ( $block ) {
		case 'hero':
			return array(
				'task'   => 'Write the hero section at the top of a web page: a short headline, one supporting sentence, and two button labels (main action, secondary action).',
				'schema' => array(
					'type'       => 'object',
					'properties' => array(
						'heading'       => $text( 70 ),
						'subheading'    => $text( 180 ),
						'buttonOneText' => $text( 24 ),
						'buttonTwoText' => $text( 24 ),
					),
					'required'   => array( 'heading', 'subheading', 'buttonOneText', 'buttonTwoText' ),
				),
			);
		case 'cta':
			return array(
				'task'   => 'Write a call-to-action band: a short heading, one sentence that gives the reason to act, and a button label.',
				'schema' => array(
					'type'       => 'object',
					'properties' => array(
						'heading'     => $text( 70 ),
						'description' => $text( 200 ),
						'buttonText'  => $text( 24 ),
					),
					'required'   => array( 'heading', 'description', 'buttonText' ),
				),
			);
		case 'faq':
			return array(
				'task'   => 'Write 5 frequently asked questions with clear, honest answers of one to three sentences. Do not promise anything the brief does not say.',
				'schema' => array(
					'type'       => 'object',
					'properties' => array(
						'faqs' => array(
							'type'     => 'array',
							'minItems' => 3,
							'maxItems' => 8,
							'items'    => array(
								'type'       => 'object',
								'properties' => array(
									'question' => $text( 120 ),
									'answer'   => $text( 500 ),
								),
								'required'   => array( 'question', 'answer' ),
							),
						),
					),
					'required'   => array( 'faqs' ),
				),
			);
		case 'pricing':
			$count = max( 1, min( 6, count( (array) ( $current['plans'] ?? array() ) ) ) );
			return array(
				'task'   => sprintf( 'Write the text for %d pricing plans, cheapest first: a plan name, 3 to 6 short feature lines, and a button label. Do not write prices; they stay as the owner set them.', $count ),
				'schema' => array(
					'type'       => 'object',
					'properties' => array(
						'plans' => array(
							'type'     => 'array',
							'minItems' => $count,
							'maxItems' => $count,
							'items'    => array(
								'type'       => 'object',
								'properties' => array(
									'name'       => $text( 30 ),
									'features'   => array(
										'type'     => 'array',
										'minItems' => 1,
										'maxItems' => 8,
										'items'    => $text( 60 ),
									),
									'buttonText' => $text( 24 ),
								),
								'required'   => array( 'name', 'features', 'buttonText' ),
							),
						),
					),
					'required'   => array( 'plans' ),
				),
			);
	}
	return null;
}

/**
 * Keep only what the schema asks for, as plain text: a model may add keys (a price, a link) and they must
 * never reach the block.
 *
 * @param mixed                $value  Part of the answer.
 * @param array<string, mixed> $schema Matching part of the schema.
 * @return mixed
 */
function wbcom_essential_ai_draft_pick( $value, $schema ) {
	if ( 'object' === $schema['type'] ) {
		$out = array();
		foreach ( $schema['properties'] as $key => $sub ) {
			if ( isset( $value[ $key ] ) ) {
				$out[ $key ] = wbcom_essential_ai_draft_pick( $value[ $key ], $sub );
			}
		}
		return $out;
	}
	if ( 'array' === $schema['type'] ) {
		$items = array_slice( array_values( (array) $value ), 0, $schema['maxItems'] ?? 8 );
		return array_map( static fn( $item ) => wbcom_essential_ai_draft_pick( $item, $schema['items'] ), $items );
	}
	return is_scalar( $value ) ? sanitize_textarea_field( (string) $value ) : '';
}

/**
 * The schema as AI providers accept it. Claude refuses an object that does not forbid extra keys, and a list
 * with a number of items; those limits go in the instructions, and the answer is checked against the full schema.
 *
 * @param array<string, mixed> $schema Schema, or part of it.
 * @return array<string, mixed>
 */
function wbcom_essential_ai_draft_provider_schema( $schema ) {
	unset( $schema['minItems'], $schema['maxItems'] );
	if ( isset( $schema['items'] ) ) {
		$schema['items'] = wbcom_essential_ai_draft_provider_schema( $schema['items'] );
	}
	if ( 'object' === $schema['type'] ) {
		$schema['properties']           = array_map( 'wbcom_essential_ai_draft_provider_schema', $schema['properties'] );
		$schema['additionalProperties'] = false;
	}
	return $schema;
}

/**
 * Turn the model's answer into block attributes: plain text only, pricing merged into the existing plans.
 *
 * @param string               $block   Block key.
 * @param array<string, mixed> $answer  Decoded and schema-checked answer.
 * @param array<string, mixed> $schema  The schema the answer was checked against.
 * @param array<string, mixed> $current The block's current text.
 * @return array<string, mixed>
 */
function wbcom_essential_ai_draft_attributes( $block, $answer, $schema, $current ) {
	$clean = wbcom_essential_ai_draft_pick( $answer, $schema );
	if ( 'pricing' !== $block ) {
		return $clean;
	}
	// Prices, periods, links and the featured flag stay as they were.
	$plans = array_values( (array) ( $current['plans'] ?? array() ) );
	foreach ( $plans as $i => $plan ) {
		if ( isset( $clean['plans'][ $i ] ) ) {
			$plans[ $i ] = array_merge( (array) $plan, $clean['plans'][ $i ] );
		}
	}
	return array( 'plans' => $plans );
}

/**
 * REST callback: write the block's text from the owner's brief.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function wbcom_essential_ai_draft( WP_REST_Request $request ) {
	if ( ! wbcom_essential_ai_draft_available() ) {
		return new WP_Error( 'ai_unavailable', __( 'Writing with AI needs WordPress 7.0 and an AI provider connected in Settings > Connectors.', 'wbcom-essential' ), array( 'status' => 503 ) );
	}
	if ( ! wbcom_essential_ai_draft_count() ) {
		return new WP_Error( 'ai_limit', __( 'You have asked a lot in a short time. Try again later.', 'wbcom-essential' ), array( 'status' => 429 ) );
	}

	$block   = (string) $request['block'];
	$current = (array) $request['current'];
	$spec    = wbcom_essential_ai_draft_spec( $block, $current );

	$system = 'You write copy for website sections. Write plain text: no markdown, no HTML, no emoji, no quotation marks around the text. '
		. 'Write in the language of the brief. Keep the tone of the site. Never invent facts, prices, numbers or claims the brief does not give. '
		. 'Answer only with JSON matching this schema, including its limits: ' . wp_json_encode( $spec['schema'] );
	$prompt = $spec['task'] . "\n\n"
		. 'Site: ' . get_bloginfo( 'name' ) . ' - ' . get_bloginfo( 'description' ) . "\n"
		. 'Brief from the site owner: ' . sanitize_textarea_field( (string) $request['brief'] ) . "\n"
		// Only the block's own text fields go to the model, and only so much of them.
		. 'Current text, for tone and context: ' . mb_substr( (string) wp_json_encode( wbcom_essential_ai_draft_pick( $current, $spec['schema'] ) ), 0, 4000 );

	try {
		$text = wp_ai_client_prompt( $prompt )
			->using_system_instruction( $system )
			->as_json_response( wbcom_essential_ai_draft_provider_schema( $spec['schema'] ) )
			->generate_text();
	} catch ( Throwable $e ) {
		return new WP_Error( 'ai_failed', __( 'The AI provider did not answer. Try again in a moment.', 'wbcom-essential' ), array( 'status' => 502 ) );
	}
	if ( is_wp_error( $text ) ) {
		return new WP_Error( 'ai_failed', __( 'The AI provider did not answer. Try again in a moment.', 'wbcom-essential' ), array( 'status' => 502 ) );
	}

	// Some providers wrap JSON in a code fence.
	$answer = json_decode( (string) preg_replace( '/^\s*```(?:json)?\s*|\s*```\s*$/', '', (string) $text ), true );
	if ( ! is_array( $answer ) || is_wp_error( rest_validate_value_from_schema( $answer, $spec['schema'], 'answer' ) ) ) {
		return new WP_Error( 'ai_bad_answer', __( 'The AI answer did not fit this block. Try again, or reword the brief.', 'wbcom-essential' ), array( 'status' => 502 ) );
	}

	return rest_ensure_response( array( 'attributes' => wbcom_essential_ai_draft_attributes( $block, $answer, $spec['schema'], $current ) ) );
}

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'wbcom-essential/v1',
			'/ai-draft',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => 'wbcom_essential_ai_draft',
				'permission_callback' => 'wbcom_essential_ai_draft_allowed',
				'args'                => array(
					'block'   => array(
						'type'     => 'string',
						'enum'     => array( 'hero', 'cta', 'faq', 'pricing' ),
						'required' => true,
					),
					'brief'   => array(
						'type'      => 'string',
						'minLength' => 3,
						'maxLength' => 1000,
						'required'  => true,
					),
					'current' => array(
						'type'    => 'object',
						'default' => array(),
					),
				),
			)
		);
	}
);
