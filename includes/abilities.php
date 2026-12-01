<?php
/**
 * WordPress Abilities API: lets an AI agent list Wbcom Essential's components, read one, and compose a draft page.
 *
 * All three read includes/ai/component-index.json (built by npm run build:ai-catalog). Static blocks are composed
 * from the named variants in that index: each variant is a markup template whose slots take plain text, escaped
 * here exactly as the block's save() escapes it (plugins/gutenberg/tests/variant-template.js is the reference and
 * proves the equivalence). Dynamic blocks take attributes, checked against the registered block type's schema.
 * Raw markup is never accepted. The hooks only fire on WordPress 6.9+, so the file is inert on older sites.
 *
 * @package WBCOM_Essential
 * @since   4.7.4
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_abilities_api_categories_init', 'wbcom_essential_register_ability_category' );
add_action( 'wp_abilities_api_init', 'wbcom_essential_register_abilities' );

/** Stands in for a block's uniqueId inside a variant template. */
const WBCOM_ESSENTIAL_AI_UID = 'wbeuid00';

/**
 * Register the ability category.
 *
 * @return void
 */
function wbcom_essential_register_ability_category() {
	wp_register_ability_category(
		'wbcom-essential',
		array(
			'label'       => __( 'Wbcom Essential', 'wbcom-essential' ),
			'description' => __( 'Read the Wbcom Essential blocks and widgets catalog and compose draft pages from it.', 'wbcom-essential' ),
		)
	);
}

/**
 * Meta shared by the three abilities: visible in REST and to MCP clients (WordPress MCP Adapter reads meta.mcp.public
 * or meta.public).
 *
 * @param bool $read_only Whether the ability only reads.
 * @return array<string, mixed>
 */
function wbcom_essential_ability_meta( $read_only ) {
	return array(
		'show_in_rest' => true,
		'public'       => true,
		'mcp'          => array( 'public' => true ),
		'annotations'  => array(
			'readonly'    => $read_only,
			'destructive' => false,
			'idempotent'  => $read_only,
		),
	);
}

/**
 * Register the abilities.
 *
 * @return void
 */
function wbcom_essential_register_abilities() {
	$component = array(
		'type'       => 'object',
		'properties' => array(
			'slug'         => array( 'type' => 'string' ),
			'type'         => array(
				'type' => 'string',
				'enum' => array( 'block', 'widget' ),
			),
			'title'        => array( 'type' => 'string' ),
			'purpose'      => array( 'type' => 'string' ),
			'sections'     => array(
				'type'  => 'array',
				'items' => array( 'type' => 'string' ),
			),
			'dependencies' => array(
				'type'  => 'array',
				'items' => array( 'type' => 'string' ),
			),
			'available'    => array( 'type' => 'boolean' ),
		),
	);

	wp_register_ability(
		'wbcom-essential/list-components',
		array(
			'label'               => __( 'List Wbcom Essential components', 'wbcom-essential' ),
			'description'         => __( 'Lists the Wbcom Essential blocks and Elementor widgets with their purpose, the page sections they suit and the plugins they need. By default only components that work on this site are listed.', 'wbcom-essential' ),
			'category'            => 'wbcom-essential',
			'input_schema'        => array(
				'type'                 => 'object',
				'default'              => array(),
				'properties'           => array(
					'type'           => array(
						'type'        => 'string',
						'enum'        => array( 'block', 'widget' ),
						'description' => __( 'Only blocks or only Elementor widgets.', 'wbcom-essential' ),
					),
					'section'        => array(
						'type'        => 'string',
						'description' => __( 'Only components suited to this page section, for example hero, pricing or faq.', 'wbcom-essential' ),
					),
					'available_only' => array(
						'type'        => 'boolean',
						'default'     => true,
						'description' => __( 'Leave out components whose plugin, theme or builder is not active. Default true.', 'wbcom-essential' ),
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'components' => array(
						'type'  => 'array',
						'items' => $component,
					),
				),
			),
			'execute_callback'    => 'wbcom_essential_ability_list_components',
			'permission_callback' => static function () {
				return current_user_can( 'edit_posts' );
			},
			'meta'                => wbcom_essential_ability_meta( true ),
		)
	);

	wp_register_ability(
		'wbcom-essential/get-component',
		array(
			'label'               => __( 'Get a Wbcom Essential component', 'wbcom-essential' ),
			'description'         => __( 'Returns one catalog entry: its attributes or controls, guidance on when to use it, examples, and for static blocks the named variants with the text slots compose-page fills.', 'wbcom-essential' ),
			'category'            => 'wbcom-essential',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'slug' => array(
						'type'        => 'string',
						'minLength'   => 1,
						'description' => __( 'Block name (wbcom-essential/hero) or widget name (wbcom-header-bar).', 'wbcom-essential' ),
					),
					'type' => array(
						'type' => 'string',
						'enum' => array( 'block', 'widget' ),
					),
				),
				'required'             => array( 'slug' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array( 'type' => 'object' ),
			'execute_callback'    => 'wbcom_essential_ability_get_component',
			'permission_callback' => static function () {
				return current_user_can( 'edit_posts' );
			},
			'meta'                => wbcom_essential_ability_meta( true ),
		)
	);

	wp_register_ability(
		'wbcom-essential/compose-page',
		array(
			'label'               => __( 'Compose a draft page', 'wbcom-essential' ),
			'description'         => __( 'Creates a new draft page from Wbcom Essential blocks, top to bottom. Static blocks take a variant and plain-text content for its slots; dynamic blocks take attributes. Never publishes and never changes an existing page.', 'wbcom-essential' ),
			'category'            => 'wbcom-essential',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'title'    => array(
						'type'      => 'string',
						'minLength' => 1,
					),
					'builder'  => array(
						'type'    => 'string',
						'enum'    => array( 'blocks', 'elementor' ),
						'default' => 'blocks',
					),
					'layout'   => array(
						'type'        => 'string',
						'enum'        => array( 'default', 'landing' ),
						'default'     => 'landing',
						'description' => __( 'Page layout preset, applied when the active theme offers one.', 'wbcom-essential' ),
					),
					'sections' => array(
						'type'     => 'array',
						'minItems' => 1,
						'maxItems' => 30,
						'items'    => array(
							'type'                 => 'object',
							'properties'           => array(
								'component'  => array(
									'type'      => 'string',
									'minLength' => 1,
								),
								'variant'    => array( 'type' => 'string' ),
								'content'    => array(
									'type'                 => 'object',
									'description'          => __( 'Slot path => plain text, from the variant\'s slots. Missing slots keep the variant\'s sample text.', 'wbcom-essential' ),
									'additionalProperties' => array( 'type' => array( 'string', 'number' ) ),
								),
								'attributes' => array(
									'type'        => 'object',
									'description' => __( 'Dynamic blocks only: attribute values from the catalog entry.', 'wbcom-essential' ),
								),
							),
							'required'             => array( 'component' ),
							'additionalProperties' => false,
						),
					),
				),
				'required'             => array( 'title', 'sections' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'post_id'        => array( 'type' => 'integer' ),
					'edit_url'       => array( 'type' => 'string' ),
					'preview_url'    => array( 'type' => 'string' ),
					'builder'        => array( 'type' => 'string' ),
					'layout_applied' => array( 'type' => 'boolean' ),
					'skipped'        => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'component' => array( 'type' => 'string' ),
								'reason'    => array( 'type' => 'string' ),
							),
						),
					),
					'notes'          => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'component' => array( 'type' => 'string' ),
								'note'      => array( 'type' => 'string' ),
							),
						),
					),
				),
			),
			'execute_callback'    => 'wbcom_essential_ability_compose_page',
			'permission_callback' => static function () {
				return current_user_can( 'edit_pages' );
			},
			'meta'                => wbcom_essential_ability_meta( false ),
		)
	);
}

/**
 * The component catalog, read once per request.
 *
 * @return array{blocks: array<string, array<string, mixed>>, widgets: array<string, array<string, mixed>>}
 */
function wbcom_essential_ai_catalog() {
	static $catalog = null;
	if ( null === $catalog ) {
		$data    = wp_json_file_decode( WBCOM_ESSENTIAL_PATH . 'includes/ai/component-index.json', array( 'associative' => true ) );
		$catalog = array(
			'blocks'  => is_array( $data ) && isset( $data['blocks'] ) ? (array) $data['blocks'] : array(),
			'widgets' => is_array( $data ) && isset( $data['widgets'] ) ? (array) $data['widgets'] : array(),
		);
	}
	return $catalog;
}

/**
 * What a component needs: plugins, plus the theme for theme-bound widgets.
 *
 * @param array<string, mixed> $entry Catalog entry.
 * @return string[]
 */
function wbcom_essential_ai_dependencies( $entry ) {
	$needs = (array) ( $entry['requires'] ?? array() );
	if ( ! empty( $entry['requires_theme'] ) ) {
		$needs[] = 'theme:' . $entry['requires_theme'];
	}
	return $needs;
}

/**
 * Whether a component works on this site.
 *
 * Blocks: registered (BlockRegistrar skips blocks whose plugin is inactive). Widgets: Elementor loaded and every
 * gate from Plugins.php get_elements() met; the catalog stores class_exists() gates as the lower-cased class name.
 *
 * @param string               $type  block or widget.
 * @param string               $slug  Component slug.
 * @param array<string, mixed> $entry Catalog entry.
 * @return bool
 */
function wbcom_essential_ai_available( $type, $slug, $entry ) {
	if ( 'block' === $type ) {
		return WP_Block_Type_Registry::get_instance()->is_registered( $slug );
	}
	if ( ! did_action( 'elementor/loaded' ) ) {
		return false;
	}
	foreach ( (array) ( $entry['requires'] ?? array() ) as $need ) {
		if ( 0 === strpos( $need, 'buddypress-' ) ) {
			if ( ! function_exists( 'bp_is_active' ) || ! bp_is_active( substr( $need, 11 ) ) ) {
				return false;
			}
		} elseif ( ! class_exists( $need ) ) {
			return false;
		}
	}
	return empty( $entry['requires_theme'] ) || wbcom_essential_is_theme_active( $entry['requires_theme'] );
}

/**
 * Execute wbcom-essential/list-components.
 *
 * @param array<string, mixed> $input Input.
 * @return array{components: array<int, array<string, mixed>>}
 */
function wbcom_essential_ability_list_components( $input = array() ) {
	$input          = (array) $input;
	$available_only = $input['available_only'] ?? true;
	$components     = array();

	foreach ( wbcom_essential_ai_catalog() as $half => $entries ) {
		$type = 'blocks' === $half ? 'block' : 'widget';
		if ( ! empty( $input['type'] ) && $input['type'] !== $type ) {
			continue;
		}
		foreach ( $entries as $slug => $entry ) {
			$slug     = (string) $slug;
			$sections = (array) ( $entry['sections'] ?? array() );
			if ( ! empty( $input['section'] ) && ! in_array( $input['section'], $sections, true ) ) {
				continue;
			}
			$available = wbcom_essential_ai_available( $type, $slug, $entry );
			if ( $available_only && ! $available ) {
				continue;
			}
			$components[] = array(
				'slug'         => $slug,
				'type'         => $type,
				'title'        => (string) ( $entry['title'] ?? '' ),
				'purpose'      => (string) ( $entry['purpose'] ?? '' ),
				'sections'     => $sections,
				'dependencies' => wbcom_essential_ai_dependencies( $entry ),
				'available'    => $available,
			);
		}
	}
	return array( 'components' => $components );
}

/**
 * Execute wbcom-essential/get-component.
 *
 * @param array<string, mixed> $input Input.
 * @return array<string, mixed>|WP_Error
 */
function wbcom_essential_ability_get_component( $input = array() ) {
	$slug    = (string) ( $input['slug'] ?? '' );
	$catalog = wbcom_essential_ai_catalog();
	foreach ( array(
		'block'  => 'blocks',
		'widget' => 'widgets',
	) as $type => $half ) {
		if ( ( empty( $input['type'] ) || $input['type'] === $type ) && isset( $catalog[ $half ][ $slug ] ) ) {
			$entry = $catalog[ $half ][ $slug ];
			return array(
				'slug'         => $slug,
				'type'         => $type,
				'available'    => wbcom_essential_ai_available( $type, $slug, $entry ),
				'dependencies' => wbcom_essential_ai_dependencies( $entry ),
			) + $entry;
		}
	}
	return new WP_Error( 'not_found', __( 'No Wbcom Essential component has that slug. Use wbcom-essential/list-components.', 'wbcom-essential' ), array( 'status' => 404 ) );
}

/**
 * Escape a slot value for one place in a template, exactly as save() (@wordpress/element renderToString) does.
 *
 * @param string           $context text, attr, raw, json, jsonattr, initial or num.
 * @param string|int|float $value   Stored attribute value.
 * @return string
 */
function wbcom_essential_ai_escape( $context, $value ) {
	$value = (string) $value;
	$amp   = static function ( $v ) {
		return (string) preg_replace( '/&(?!([a-z0-9]+|#[0-9]+|#x[a-f0-9]+);)/i', '&amp;', $v );
	};
	$attr  = static function ( $v ) use ( $amp ) {
		return str_replace( array( '"', '<', '>' ), array( '&quot;', '&lt;', '&gt;' ), $amp( $v ) );
	};
	$json  = static function ( $v ) {
		return substr( (string) wp_json_encode( $v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS ), 1, -1 );
	};
	switch ( $context ) {
		case 'text':
			return str_replace( '<', '&lt;', $amp( $value ) );
		case 'attr':
			return $attr( $value );
		case 'json':
			return $json( $value );
		case 'jsonattr':
			return $attr( $json( $value ) );
		case 'initial':
			return str_replace( '<', '&lt;', $amp( mb_strtoupper( mb_substr( $value, 0, 1 ) ) ) );
		default: // raw (stored HTML, already escaped) and num.
			return $value;
	}
}

/**
 * Fill a static block variant's slots and serialize the block.
 *
 * @param string               $name    Block name.
 * @param array<string, mixed> $variant Variant from the catalog.
 * @param array<string, mixed> $content Slot path => plain text.
 * @param array<int, string>   $notes   Notes for the caller, appended to.
 * @return string|WP_Error Serialized block.
 */
function wbcom_essential_ai_fill_variant( $name, $variant, $content, &$notes ) {
	$markup = (string) $variant['markup'];
	$stored = array();

	foreach ( array_diff( array_keys( $content ), array_keys( (array) $variant['slots'] ) ) as $unknown ) {
		/* translators: %s: slot path. */
		$notes[] = sprintf( __( 'Content "%s" is not a slot of this variant and was ignored.', 'wbcom-essential' ), $unknown );
	}

	foreach ( (array) $variant['slots'] as $path => $slot ) {
		$value = $content[ $path ] ?? '';
		$value = is_scalar( $value ) ? trim( wp_check_invalid_utf8( (string) $value, true ) ) : '';
		if ( 'number' === $slot['kind'] ) {
			$value = is_numeric( $value ) ? $value + 0 : $slot['default'];
		} elseif ( 'url' === $slot['kind'] ) {
			$value = '' === $value ? '' : esc_url_raw( $value );
			$value = '' === $value ? $slot['default'] : $value;
		} elseif ( '' === $value ) {
			$value = $slot['default']; // An empty slot would change the markup save() writes (buttons disappear).
		}
		// JSON in a script element (FAQ schema) is written unescaped by save(); a "<" there could end the script.
		if ( false !== strpos( (string) $value, '<' ) && false !== strpos( $markup, '{{' . $path . '|json}}' ) ) {
			/* translators: %s: slot path. */
			return new WP_Error( 'unsafe_text', sprintf( __( 'Text for "%s" cannot contain "<": it is also written into the page\'s structured data.', 'wbcom-essential' ), $path ) );
		}
		$stored[ $path ] = empty( $slot['html'] ) ? $value : wbcom_essential_ai_escape( 'text', $value );
	}

	$uid   = substr( str_replace( '-', '', wp_generate_uuid4() ), 0, 8 );
	$attrs = (array) $variant['attributes'];
	array_walk_recursive(
		$attrs,
		static function ( &$leaf ) use ( $stored, $uid ) {
			if ( ! is_string( $leaf ) ) {
				return;
			}
			if ( preg_match( '/^\{\{([\w.]+)\}\}$/', $leaf, $m ) && array_key_exists( $m[1], $stored ) ) {
				$leaf = $stored[ $m[1] ];
				return;
			}
			$leaf = str_replace( WBCOM_ESSENTIAL_AI_UID, $uid, $leaf );
		}
	);
	$markup = (string) preg_replace_callback(
		'/\{\{([\w.]+)\|(\w+)\}\}/',
		static function ( $m ) use ( $stored ) {
			return wbcom_essential_ai_escape( $m[2], $stored[ $m[1] ] ?? '' );
		},
		str_replace( WBCOM_ESSENTIAL_AI_UID, $uid, $markup )
	);

	return serialize_block(
		array(
			'blockName'    => $name,
			'attrs'        => $attrs,
			'innerBlocks'  => array(),
			'innerHTML'    => $markup,
			'innerContent' => array( $markup ),
		)
	);
}

/**
 * Serialize a dynamic block from attributes the catalog lists, validated against the registered schema.
 *
 * @param string               $name  Block name.
 * @param array<string, mixed> $entry Catalog entry.
 * @param array<string, mixed> $given Requested attributes.
 * @param array<int, string>   $notes Notes for the caller, appended to.
 * @return string
 */
function wbcom_essential_ai_dynamic_block( $name, $entry, $given, &$notes ) {
	$type  = WP_Block_Type_Registry::get_instance()->get_registered( $name );
	$attrs = array();
	foreach ( $given as $key => $value ) {
		$schema = $type && isset( $type->attributes[ $key ] ) ? $type->attributes[ $key ] : null;
		if ( 'uniqueId' === $key || ! isset( $entry['attributes'][ $key ] ) || ! $schema || isset( $schema['source'] ) ) {
			/* translators: %s: attribute name. */
			$notes[] = sprintf( __( 'Attribute "%s" is not settable on this block and was dropped.', 'wbcom-essential' ), $key );
			continue;
		}
		$valid = rest_validate_value_from_schema( $value, $schema, $key );
		if ( is_wp_error( $valid ) ) {
			/* translators: 1: attribute name, 2: validation message. */
			$notes[] = sprintf( __( 'Attribute "%1$s" was dropped: %2$s', 'wbcom-essential' ), $key, $valid->get_error_message() );
			continue;
		}
		// Plain text only: strings lose any markup.
		$attrs[ $key ] = map_deep(
			rest_sanitize_value_from_schema( $value, $schema, $key ),
			static function ( $v ) {
				return is_string( $v ) ? sanitize_text_field( $v ) : $v;
			}
		);
	}
	if ( $type && isset( $type->attributes['uniqueId'] ) ) {
		$attrs['uniqueId'] = substr( str_replace( '-', '', wp_generate_uuid4() ), 0, 8 );
	}
	return serialize_block(
		array(
			'blockName'    => $name,
			'attrs'        => $attrs,
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		)
	);
}

/**
 * Execute wbcom-essential/compose-page.
 *
 * @param array<string, mixed> $input Input.
 * @return array<string, mixed>|WP_Error
 */
function wbcom_essential_ability_compose_page( $input = array() ) {
	$builder = $input['builder'] ?? 'blocks';
	$layout  = $input['layout'] ?? 'landing';
	if ( 'blocks' !== $builder ) {
		return new WP_Error( 'not_supported_yet', __( 'Composing Elementor pages is not supported yet. Use builder "blocks".', 'wbcom-essential' ), array( 'status' => 400 ) );
	}

	$catalog = wbcom_essential_ai_catalog();
	$blocks  = array();
	$skipped = array();
	$notes   = array();

	foreach ( (array) $input['sections'] as $section ) {
		$name    = (string) $section['component'];
		$entry   = $catalog['blocks'][ $name ] ?? null;
		$reason  = '';
		$section_notes = array();

		if ( ! $entry ) {
			$reason = isset( $catalog['widgets'][ $name ] )
				? __( 'This is an Elementor widget; block pages take blocks.', 'wbcom-essential' )
				: __( 'Unknown component. Use wbcom-essential/list-components.', 'wbcom-essential' );
		} elseif ( ! wbcom_essential_ai_available( 'block', $name, $entry ) ) {
			/* translators: %s: plugins the block needs. */
			$reason = sprintf( __( 'Not available on this site; needs: %s.', 'wbcom-essential' ), implode( ', ', wbcom_essential_ai_dependencies( $entry ) ) );
		} elseif ( 'static' === $entry['render'] ) {
			$variants = (array) ( $entry['variants'] ?? array() );
			$variant  = (string) ( $section['variant'] ?? (string) array_key_first( $variants ) );
			if ( ! isset( $variants[ $variant ] ) ) {
				/* translators: 1: variant, 2: available variants. */
				$reason = sprintf( __( 'Unknown variant "%1$s". Variants: %2$s.', 'wbcom-essential' ), $variant, implode( ', ', array_keys( $variants ) ) );
			} else {
				if ( ! empty( $section['attributes'] ) ) {
					$section_notes[] = __( 'Attributes are ignored on static blocks; the variant sets the design.', 'wbcom-essential' );
				}
				$block = wbcom_essential_ai_fill_variant( $name, $variants[ $variant ], (array) ( $section['content'] ?? array() ), $section_notes );
				if ( is_wp_error( $block ) ) {
					$reason = $block->get_error_message();
				} else {
					$blocks[] = $block;
				}
			}
		} elseif ( isset( $section['variant'] ) ) {
			$reason = __( 'Dynamic blocks have no variants; pass attributes instead.', 'wbcom-essential' );
		} else {
			if ( ! empty( $section['content'] ) ) {
				$section_notes[] = __( 'Content is ignored on dynamic blocks; they show live site data.', 'wbcom-essential' );
			}
			$blocks[] = wbcom_essential_ai_dynamic_block( $name, $entry, (array) ( $section['attributes'] ?? array() ), $section_notes );
		}

		if ( $reason ) {
			$skipped[] = array(
				'component' => $name,
				'reason'    => $reason,
			);
		}
		foreach ( $section_notes as $note ) {
			$notes[] = array(
				'component' => $name,
				'note'      => $note,
			);
		}
	}

	if ( ! $blocks ) {
		return new WP_Error(
			'nothing_to_compose',
			__( 'No section could be composed, so no page was created.', 'wbcom-essential' ),
			array(
				'status'  => 400,
				'skipped' => $skipped,
			)
		);
	}

	$post_id = wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => sanitize_text_field( (string) $input['title'] ),
				'post_content' => implode( "\n\n", $blocks ),
			)
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}

	// The theme owns layout: it declares add_theme_support( 'wbcom-page-layout', array( 'apply' => '<ability id>' ) ).
	$layout_applied = false;
	$support        = get_theme_support( 'wbcom-page-layout' );
	$support        = is_array( $support ) && isset( $support[0] ) && is_array( $support[0] ) ? $support[0] : $support;
	$apply          = is_array( $support ) && ! empty( $support['apply'] ) ? wp_get_ability( (string) $support['apply'] ) : null;
	if ( $apply ) {
		$result         = $apply->execute(
			array(
				'post_id' => $post_id,
				'preset'  => $layout,
			)
		);
		$layout_applied = ! is_wp_error( $result ) && false !== $result;
	}

	return array(
		'post_id'        => $post_id,
		'edit_url'       => (string) get_edit_post_link( $post_id, 'raw' ),
		'preview_url'    => (string) get_preview_post_link( $post_id ),
		'builder'        => $builder,
		'layout_applied' => $layout_applied,
		'skipped'        => $skipped,
		'notes'          => $notes,
	);
}
