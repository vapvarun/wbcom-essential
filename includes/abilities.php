<?php
/**
 * WordPress Abilities API, the component catalog: lets an AI agent list Wbcom Essential's components and the site's
 * patterns, read how one works, and count the content its blocks would show. Building a section from the catalog
 * (wbcom_essential_ai_section_markup) lives here too; the abilities that create and change pages, posts and blocks
 * use it from abilities-content.php.
 *
 * The component abilities read includes/ai/component-index.json (built by npm run build:ai-catalog). Static blocks are composed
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
			'description' => __( 'Create, change and remove pages and blog posts and the blocks on them, using the Wbcom Essential blocks and widgets catalog.', 'wbcom-essential' ),
		)
	);
}

/**
 * Meta shared by the abilities: visible in REST and to MCP clients (WordPress MCP Adapter reads meta.mcp.public or
 * meta.public), with all four annotations set (Wbcom Abilities Standard). No ability calls the network or an LLM, so
 * open_world is always false. Changes to a page save a revision first, so only moving content to the Trash is
 * marked destructive.
 *
 * @param bool $read_only   Whether the ability only reads.
 * @param bool $idempotent  Whether the same input always leaves the same state (reads always do).
 * @param bool $destructive Whether it removes content from the site (to the Trash).
 * @return array<string, mixed>
 */
function wbcom_essential_ability_meta( $read_only, $idempotent = true, $destructive = false ) {
	return array(
		'show_in_rest' => true,
		'public'       => true,
		'mcp'          => array( 'public' => true ),
		'annotations'  => array(
			'readonly'    => $read_only,
			'destructive' => $destructive,
			'idempotent'  => $read_only || $idempotent,
			'open_world'  => false,
		),
	);
}

/**
 * Register one Wbcom Essential ability, admin only (Wbcom Abilities Standard rule 20, owner 2026-12-23): abilities
 * are the site owner's setup and page-building surface, so every one needs manage_options, the capability of the
 * Essential settings panel. The ability's own check (the page it edits, uploads) runs after it. In the permission
 * callback, not required_capabilities, because WordPress before 7.2 ignores that key.
 *
 * @param string               $name Ability name.
 * @param array<string, mixed> $args wp_register_ability() args.
 * @return void
 */
function wbcom_essential_register_ability( $name, $args ) {
	$own                         = $args['permission_callback'] ?? '__return_true';
	$args['permission_callback'] = static function ( $input = null ) use ( $own ) {
		return current_user_can( 'manage_options' ) && call_user_func( $own, $input );
	};
	wp_register_ability( $name, $args );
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
				'enum' => array( 'block', 'widget', 'pattern' ),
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
		'required'   => array( 'slug', 'type', 'title', 'purpose', 'sections', 'dependencies', 'available' ),
	);
	$strings        = array(
		'type'  => 'array',
		'items' => array( 'type' => 'string' ),
	);

	wbcom_essential_register_ability(
		'wbcom-essential/list-components',
		array(
			'label'               => __( 'List Wbcom Essential components', 'wbcom-essential' ),
			'description'         => __( 'Lists the Wbcom Essential blocks and Elementor widgets with their purpose, the page sections they suit (hero, pricing, faq, testimonials, team, members and so on) and the plugins they need. Start here when the site owner asks for a new section in their own words, then read the chosen one with get-component. By default only components that work on this site are listed; with type pattern it lists block patterns.', 'wbcom-essential' ),
			'category'            => 'wbcom-essential',
			'input_schema'        => array(
				'type'                 => 'object',
				'default'              => array(),
				'properties'           => array(
					'type'           => array(
						'type'        => 'string',
						'enum'        => array( 'block', 'widget', 'pattern' ),
						'description' => __( 'Only blocks, only Elementor widgets, or the registered block patterns (theme, core and plugins) compose-page can copy in. Patterns are listed only when asked for.', 'wbcom-essential' ),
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
				'required'   => array( 'components' ),
			),
			'execute_callback'    => 'wbcom_essential_ability_list_components',
			'permission_callback' => static function () {
				return current_user_can( 'edit_posts' );
			},
			'meta'                => wbcom_essential_ability_meta( true ),
		)
	);

	wbcom_essential_register_ability(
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
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'slug'           => array( 'type' => 'string' ),
					'type'           => array(
						'type' => 'string',
						'enum' => array( 'block', 'widget' ),
					),
					'title'          => array( 'type' => 'string' ),
					'description'    => array( 'type' => 'string' ),
					'purpose'        => array( 'type' => 'string' ),
					'available'      => array( 'type' => 'boolean' ),
					'dependencies'   => $strings,
					'requires'       => $strings,
					'requires_theme' => array( 'type' => 'string' ),
					'render'         => array(
						'type'        => 'string',
						'description' => __( 'Blocks only: static (saved markup, filled through variants) or dynamic (rendered from attributes).', 'wbcom-essential' ),
					),
					'category'       => array( 'type' => 'string' ),
					'categories'     => $strings,
					'keywords'       => $strings,
					'use_when'       => $strings,
					'avoid_when'     => $strings,
					'sections'       => $strings,
					'pairs_with'     => $strings,
					'limits'         => $strings,
					'attributes'     => array(
						'type'        => 'object',
						'description' => __( 'Blocks only: attribute name => type, default and allowed values.', 'wbcom-essential' ),
					),
					'supports'       => array( 'type' => 'object' ),
					'controls'       => array(
						'type'        => 'object',
						'description' => __( 'Elementor widgets only: control name => type and default.', 'wbcom-essential' ),
					),
					'examples'       => array( 'type' => 'object' ),
					'variants'       => array(
						'type'        => 'object',
						'description' => __( 'Static blocks only: variant name => its slots, for compose-page. A sample shows what belongs in a slot; it is never published.', 'wbcom-essential' ),
					),
				),
				'required'   => array( 'slug', 'type', 'title', 'purpose', 'available', 'dependencies', 'requires', 'use_when', 'avoid_when', 'sections', 'pairs_with', 'limits', 'examples' ),
			),
			'execute_callback'    => 'wbcom_essential_ability_get_component',
			'permission_callback' => static function () {
				return current_user_can( 'edit_posts' );
			},
			'meta'                => wbcom_essential_ability_meta( true ),
		)
	);

	wbcom_essential_register_ability(
		'wbcom-essential/site-counts',
		array(
			'label'               => __( 'Count the site\'s content', 'wbcom-essential' ),
			'description'         => __( 'Returns how much content each Wbcom Essential content block would show (published posts, members, groups, forum topics, products, downloads), with the blocks that show it, so a page only gets sections there is content for. A count is left out when none of its blocks works on this site.', 'wbcom-essential' ),
			'category'            => 'wbcom-essential',
			'input_schema'        => array(
				'type'                 => 'object',
				'default'              => array(),
				'properties'           => new \ArrayObject(), // An object in JSON: AI providers refuse an empty list here.
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'                 => 'object',
				'additionalProperties' => array(
					'type'       => 'object',
					'properties' => array(
						'count'  => array( 'type' => 'integer' ),
						'blocks' => $strings,
					),
					'required'   => array( 'count', 'blocks' ),
				),
			),
			'execute_callback'    => 'wbcom_essential_ability_site_counts',
			'permission_callback' => static function () {
				return current_user_can( 'edit_posts' );
			},
			'meta'                => wbcom_essential_ability_meta( true ),
		)
	);

	$value = array(
		'anyOf' => array(
			array( 'type' => 'string' ),
			array( 'type' => 'integer' ),
			array( 'type' => 'boolean' ),
			$strings,
		),
	);

	wbcom_essential_register_ability(
		'wbcom-essential/get-settings',
		array(
			'label'               => __( 'Get blog design settings', 'wbcom-essential' ),
			'description'         => __( 'The design settings of the blog page and single posts, with their value, default and choices. Search by a word such as "layout". An empty layout or template means the theme decides. The sections of the magazine and newspaper layouts are set on the settings screen only.', 'wbcom-essential' ),
			'category'            => 'wbcom-essential',
			'input_schema'        => array(
				'type'                 => 'object',
				'default'              => array(),
				'properties'           => array(
					'search' => array( 'type' => 'string' ),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'settings' => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'id'      => array( 'type' => 'string' ),
								'label'   => array( 'type' => 'string' ),
								'where'   => array( 'type' => 'string' ),
								'link'    => array( 'type' => 'string' ),
								'type'    => array( 'type' => 'string' ),
								'value'   => $value,
								'default' => $value,
								'choices' => array(
									'type'  => 'array',
									'items' => array(
										'type'       => 'object',
										'properties' => array(
											'value' => array( 'type' => 'string' ),
											'label' => array( 'type' => 'string' ),
										),
									),
								),
							),
							'required'   => array( 'id', 'label', 'where', 'link', 'type', 'value', 'default', 'choices' ),
						),
					),
				),
				'required'   => array( 'settings' ),
			),
			'execute_callback'    => 'wbcom_essential_ability_get_settings',
			'permission_callback' => '__return_true',
			'meta'                => wbcom_essential_ability_meta( true ),
		)
	);

	wbcom_essential_register_ability(
		'wbcom-essential/update-settings',
		array(
			'label'               => __( 'Change blog design settings', 'wbcom-essential' ),
			'description'         => __( 'Changes the design of the blog page and single posts by setting ID. When one value is wrong, nothing is changed. The answer has the old values, so a change can be put back.', 'wbcom-essential' ),
			'category'            => 'wbcom-essential',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'settings' => array(
						'type'                 => 'object',
						'description'          => __( 'Setting ID => new value, with the IDs from get-settings.', 'wbcom-essential' ),
						'minProperties'        => 1,
						'additionalProperties' => $value,
					),
					'dry_run'  => array(
						'type'        => 'boolean',
						'default'     => false,
						'description' => __( 'Check the values and return what would change, without saving.', 'wbcom-essential' ),
					),
				),
				'required'             => array( 'settings' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'changed' => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'id'  => array( 'type' => 'string' ),
								'old' => $value,
								'new' => $value,
							),
							'required'   => array( 'id', 'old', 'new' ),
						),
					),
				),
				'required'   => array( 'changed' ),
			),
			'execute_callback'    => 'wbcom_essential_ability_update_settings',
			'permission_callback' => '__return_true',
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
 * Blocks: registered, and the plugin (and BuddyPress component) each one reads is active: every block
 * registers, and one without them shows visitors nothing. Widgets: Elementor loaded and every gate from Plugins.php get_elements() met; the
 * catalog stores class_exists() gates as the lower-cased class name.
 *
 * @param string               $type  block or widget.
 * @param string               $slug  Component slug.
 * @param array<string, mixed> $entry Catalog entry.
 * @return bool
 */
function wbcom_essential_ai_available( $type, $slug, $entry ) {
	if ( 'block' === $type ) {
		$active = array(
			'buddypress'               => function_exists( 'buddypress' ),
			'bbpress'                  => function_exists( 'bbpress' ),
			'woocommerce'              => class_exists( 'WooCommerce' ),
			'edd'                      => function_exists( 'EDD' ),
			'edd-recommended-products' => function_exists( 'edd_rp_get_multi_suggestions' ),
		);
		foreach ( (array) ( $entry['requires'] ?? array() ) as $need ) {
			if ( 0 === strpos( $need, 'buddypress-' ) ) {
				if ( ! $active['buddypress'] || ! bp_is_active( substr( $need, 11 ) ) ) {
					return false;
				}
			} elseif ( empty( $active[ $need ] ) ) {
				return false;
			}
		}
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

	if ( 'pattern' === ( $input['type'] ?? '' ) ) {
		foreach ( WP_Block_Patterns_Registry::get_instance()->get_all_registered() as $pattern ) {
			$sections = array_map( 'strval', (array) ( $pattern['categories'] ?? array() ) );
			if ( ( isset( $pattern['inserter'] ) && ! $pattern['inserter'] ) || ( ! empty( $input['section'] ) && ! in_array( $input['section'], $sections, true ) ) ) {
				continue;
			}
			$components[] = array(
				'slug'         => (string) $pattern['name'],
				'type'         => 'pattern',
				'title'        => (string) $pattern['title'],
				'purpose'      => (string) ( $pattern['description'] ?? '' ),
				'sections'     => $sections,
				'dependencies' => array(),
				'available'    => true,
			);
		}
		return array( 'components' => $components );
	}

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
			if ( isset( $entry['variants'] ) ) {
				$entry['variants'] = wbcom_essential_ai_variants( $slug, $entry );
			}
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
 * One letter as a capital, for PHP without mbstring.
 *
 * shortcut: knows the letters HTML has names for (é, ü, ø, Greek); others stay as typed. Enough for a rare server.
 *
 * @param string $letter One UTF-8 character.
 * @return string
 */
function wbcom_essential_ai_upper( $letter ) {
	$entity = htmlentities( $letter, ENT_NOQUOTES | ENT_HTML401, 'UTF-8' );
	if ( '&' !== $entity[0] ) {
		return strtoupper( $letter );
	}
	$upper = html_entity_decode( '&' . ucfirst( substr( $entity, 1 ) ), ENT_NOQUOTES | ENT_HTML401, 'UTF-8' );
	return '&' === $upper[0] ? $letter : $upper; // No such capital.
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
	$json  = static function ( $v, $flags = 0 ) {
		return substr( (string) wp_json_encode( $v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS | $flags ), 1, -1 );
	};
	switch ( $context ) {
		case 'text':
			return str_replace( '<', '&lt;', $amp( $value ) );
		case 'attr':
			return $attr( $value );
		case 'json': // In a script element: save() escapes <, > and & as \u003C \u003E \u0026.
			return $json( $value, JSON_HEX_TAG | JSON_HEX_AMP );
		case 'jsonattr':
			return $attr( $json( $value ) );
		case 'initial':
			$first = mb_substr( $value, 0, 1, 'UTF-8' ); // WordPress brings mb_substr() where PHP lacks it, but not mb_strtoupper().
			return str_replace( '<', '&lt;', $amp( function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $first, 'UTF-8' ) : wbcom_essential_ai_upper( $first ) ) );
		default: // raw (stored HTML, already escaped) and num.
			return $value;
	}
}

/**
 * Keep the content that fills a variant's slots, and leave out the list items nobody gave content for.
 *
 * An item stays when it has a text or a number and every number it needs. Items after a left-out one move up, so
 * the kept items are always the first ones.
 *
 * @param array<string, mixed> $variant Variant from the catalog.
 * @param array<string, mixed> $content Slot path => plain text.
 * @param array<int, string>   $notes   Notes for the caller, appended to.
 * @return array{0: array<string, string|int|float>, 1: array<string, int>} Slot path => value given, and list path => items kept.
 */
function wbcom_essential_ai_given_content( $variant, $content, &$notes ) {
	$slots  = (array) $variant['slots'];
	$given  = array();
	$counts = array();
	foreach ( $content as $path => $value ) {
		if ( ! isset( $slots[ $path ] ) ) {
			/* translators: %s: slot path. */
			$notes[] = sprintf( __( 'Content "%s" is not a slot of this variant and was ignored.', 'wbcom-essential' ), $path );
			continue;
		}
		$value = is_scalar( $value ) ? trim( wp_check_invalid_utf8( (string) $value, true ) ) : '';
		if ( 'number' === $slots[ $path ]['kind'] ) {
			$value = is_numeric( $value ) ? $value + 0 : '';
		} elseif ( 'url' === $slots[ $path ]['kind'] ) {
			// A photo goes into CSS url() inside a style attribute, where the browser turns &#41; back into a bracket.
			$value = esc_url_raw( html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			$value = str_replace( array( '(', ')', "'" ), array( '%28', '%29', '%27' ), (string) preg_replace( '/(&#?\w+);/', '$1%3B', $value ) );
		}
		if ( '' !== $value ) {
			$given[ $path ] = $value;
		}
	}

	// Inner lists first (a plan's features before the plans), so their items move along with them.
	foreach ( array_reverse( array_keys( (array) ( $variant['lists'] ?? array() ) ) ) as $list ) {
		$kept  = 0;
		$items = array();
		foreach ( $slots as $path => $slot ) {
			if ( preg_match( '/^' . preg_quote( $list, '/' ) . '\.(\d+)(?:\.|$)/', (string) $path, $m ) ) {
				$items[ $m[1] ][ $path ] = $slot['kind'];
			}
		}
		foreach ( $items as $index => $kinds ) {
			$found   = array_intersect_key( $given, $kinds );
			$numbers = array_keys( $kinds, 'number', true );
			$text    = array_diff_key( $found, array_flip( array_keys( $kinds, 'url', true ) ) );
			$given   = array_diff_key( $given, $kinds );
			if ( $text && array_diff( $numbers, array_keys( $found ) ) ) {
				/* translators: 1: list item, 2: number slot. */
				$notes[] = sprintf( __( 'Item "%1$s" was left out: it needs a number in "%2$s".', 'wbcom-essential' ), $list . '.' . $index, implode( ', ', array_diff( $numbers, array_keys( $found ) ) ) );
				continue;
			}
			if ( ! $text ) {
				continue;
			}
			foreach ( $found as $path => $value ) {
				$moved = $list . '.' . $kept . substr( (string) $path, strlen( $list . '.' . $index ) );
				if ( isset( $slots[ $moved ] ) ) {
					$given[ $moved ] = $value;
				} else {
					/* translators: %s: slot path. */
					$notes[] = sprintf( __( 'Content "%s" is not a slot of this variant and was ignored.', 'wbcom-essential' ), $path );
				}
			}
			++$kept;
		}
	}
	foreach ( array_keys( (array) ( $variant['lists'] ?? array() ) ) as $list ) {
		$counts[ $list ] = 0;
		while ( preg_grep( '/^' . preg_quote( $list . '.' . $counts[ $list ], '/' ) . '(\.|$)/', array_keys( $given ) ) ) {
			++$counts[ $list ];
		}
	}
	return array( $given, $counts );
}

/**
 * Fill a static block variant's slots and serialize the block. A slot without content stays empty: the variant's
 * sample text never reaches the page.
 *
 * @param string               $name    Block name.
 * @param array<string, mixed> $variant Variant from the catalog.
 * @param array<string, mixed> $content Slot path => plain text.
 * @param array<int, string>   $notes   Notes for the caller, appended to.
 * @return string Serialized block, or an empty string when there is no content for it.
 */
function wbcom_essential_ai_fill_variant( $name, $variant, $content, &$notes ) {
	list( $given, $counts ) = wbcom_essential_ai_given_content( $variant, $content, $notes );
	if ( ! array_filter( array_keys( $given ), static fn( $path ) => 'url' !== $variant['slots'][ $path ]['kind'] ) ) {
		return '';
	}

	$attrs  = (array) $variant['attributes'];
	$stored = array();
	$shown  = array(); // Slots with content and items kept: the conditions of the template's optional parts.
	$empty  = array(); // Named in a note, so the agent can fill them.
	foreach ( $counts as $list => $count ) {
		$items = &$attrs;
		foreach ( explode( '.', (string) $list ) as $key ) {
			if ( ! isset( $items[ $key ] ) ) {
				continue 2; // Inside an item that was left out.
			}
			$items = &$items[ $key ];
		}
		$items = array_slice( $items, 0, max( $count, (int) $variant['lists'][ $list ] ) );
		for ( $i = 0; $i < $count; $i++ ) {
			$shown[ $list . '.' . $i ] = true;
		}
		unset( $items );
	}
	foreach ( (array) $variant['slots'] as $path => $slot ) {
		$value = $given[ $path ] ?? $slot['default'] ?? '';
		if ( '' !== $value ) {
			$shown[ $path ] = true;
		} elseif ( ! preg_match( '/\.\d+$/', (string) $path ) && ( ! preg_match( '/^(.+\.\d+)\./', (string) $path, $m ) || isset( $shown[ $m[1] ] ) ) ) {
			$empty[] = $path;
		}
		$stored[ $path ] = empty( $slot['html'] ) ? $value : wbcom_essential_ai_escape( 'text', $value );
	}
	if ( $empty ) {
		/* translators: %s: comma-separated slot paths. */
		$notes[] = sprintf( __( 'Left empty, because no content was given: %s.', 'wbcom-essential' ), implode( ', ', $empty ) );
	}
	if ( isset( $variant['fit'] ) ) {
		$stored[ $variant['fit']['attribute'] ] = max( 1, min( $variant['fit']['max'], $counts[ $variant['fit']['list'] ] ) );
	}

	// Drop the optional parts nothing was given for, innermost first.
	$markup = (string) $variant['markup'];
	do {
		$markup = (string) preg_replace_callback(
			'/\{\{#([\w.|]+)\}\}([^{]*+(?:\{(?!\{[#\/])[^{]*+)*+)\{\{\/\}\}/',
			static fn( $m ) => array_intersect_key( $shown, array_flip( explode( '|', $m[1] ) ) ) ? $m[2] : '',
			$markup,
			-1,
			$parts
		);
	} while ( $parts );

	$uid = substr( str_replace( '-', '', wp_generate_uuid4() ), 0, 8 );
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
		'/\{\{([\w.]+)\|(\w+)(?:\|([^}]*))?\}\}/',
		static function ( $m ) use ( $stored ) {
			$value = $stored[ $m[1] ] ?? '';
			return '' === $value ? $m[3] ?? '' : wbcom_essential_ai_escape( $m[2], $value );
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
 * Check requested attributes of a dynamic block against the catalog and the registered schema.
 *
 * Only attributes the catalog lists are settable; uniqueId never is. Strings lose any markup.
 *
 * @param string               $name  Block name.
 * @param array<string, mixed> $entry Catalog entry.
 * @param array<string, mixed> $given Requested attributes.
 * @param array<int, string>   $notes Notes for the caller, appended to.
 * @return array<string, mixed> The attributes that passed.
 */
function wbcom_essential_ai_dynamic_attrs( $name, $entry, $given, &$notes ) {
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
		$attrs[ $key ] = map_deep(
			rest_sanitize_value_from_schema( $value, $schema, $key ),
			static function ( $v ) {
				return is_string( $v ) ? sanitize_text_field( $v ) : $v;
			}
		);
	}
	return $attrs;
}

/**
 * Serialize a dynamic block from checked attributes, with a fresh uniqueId.
 *
 * @param string               $name  Block name.
 * @param array<string, mixed> $entry Catalog entry.
 * @param array<string, mixed> $given Requested attributes.
 * @param array<int, string>   $notes Notes for the caller, appended to.
 * @return string
 */
function wbcom_essential_ai_dynamic_block( $name, $entry, $given, &$notes ) {
	$attrs = wbcom_essential_ai_dynamic_attrs( $name, $entry, $given, $notes );
	$type  = WP_Block_Type_Registry::get_instance()->get_registered( $name );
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
 * The looks of a static block, as the editor offers them: a look removed with the core filter
 * get_block_type_variations is gone here too, and an added one is offered when it copies the design of one of ours
 * and only names its own "look" (a CSS class), because PHP cannot run the block's save().
 *
 * @param string               $name  Block name.
 * @param array<string, mixed> $entry Catalog entry.
 * @return array<string, array<string, mixed>> Variant name => variant.
 */
function wbcom_essential_ai_variants( $name, $entry ) {
	$variants = (array) ( $entry['variants'] ?? array() );
	$type     = WP_Block_Type_Registry::get_instance()->get_registered( $name );
	if ( ! $type ) {
		return $variants;
	}
	// WordPress 6.5 added get_variations(), with its filter; before that it is a plain property.
	$looks   = array_column( method_exists( $type, 'get_variations' ) ? $type->get_variations() : (array) ( get_object_vars( $type )['variations'] ?? array() ), null, 'name' );
	$base    = 'wbe-' . substr( $name, strlen( 'wbcom-essential/' ) );
	$classes = static fn( $look ) => '' === $look ? '' : ' ' . implode( ' ', array_map( static fn( $part ) => $base . '--look-' . sanitize_html_class( $part ), explode( ' ', $look ) ) );
	$added   = array();
	foreach ( array_diff_key( $looks, $variants ) as $key => $look ) {
		$design = (array) ( $look['attributes'] ?? array() );
		$own    = (string) ( $design['look'] ?? '' );
		unset( $design['look'] );
		foreach ( $variants as $variant ) {
			$same = (array) ( $variant['design'] ?? array() );
			$from = (string) ( $same['look'] ?? '' );
			unset( $same['look'] );
			if ( '' === $own || ! isset( $variant['design']['look'] ) || $same != $design ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseNotEqual -- key order does not matter.
				continue;
			}
			$variant['markup']             = '' === $from
				? (string) preg_replace( '/ class="[^"]*/', '$0' . $classes( $own ), $variant['markup'], 1 )
				: str_replace( $classes( $from ) . '"', $classes( $own ) . '"', $variant['markup'] );
			$variant['attributes']['look'] = $own;
			$variant['design']['look']     = $own;
			$added[ $key ]                 = $variant;
			break;
		}
	}
	$variants += $added;
	foreach ( $variants as $key => $variant ) {
		if ( ! isset( $variant['design'] ) ) {
			continue; // Only for AI tools; the editor does not list it.
		}
		if ( ! isset( $looks[ $key ] ) ) {
			unset( $variants[ $key ] );
			continue;
		}
		$variants[ $key ]['title']       = (string) ( $looks[ $key ]['title'] ?? $key );
		$variants[ $key ]['description'] = (string) ( $looks[ $key ]['description'] ?? '' );
	}
	return $variants;
}

/**
 * Block markup for one compose-page section: a catalog block (a static variant filled with text, or a dynamic block
 * with attributes) or a registered pattern copied in. Shared by compose-page and insert-block.
 *
 * @param array<string, mixed> $section Section input.
 * @param string[]             $notes   Notes for the agent, appended to.
 * @return string|WP_Error Block markup, or the reason the section was skipped.
 */
function wbcom_essential_ai_section_markup( $section, &$notes ) {
	$catalog = wbcom_essential_ai_catalog();
	$name    = (string) ( $section['component'] ?? $section['pattern'] ?? '' );
	$entry   = $catalog['blocks'][ $name ] ?? null;
	$skip    = static fn( $reason ) => new WP_Error( 'section_skipped', $reason, array( 'status' => 400 ) );

	if ( isset( $section['pattern'] ) ) {
		// A registered pattern (theme, core or plugin) is copied in, so the page stays editable after a theme switch.
		$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( $name );
		if ( isset( $section['component'] ) ) {
			return $skip( __( 'Give either component or pattern, not both.', 'wbcom-essential' ) );
		}
		if ( ! $pattern ) {
			return $skip( __( 'Unknown pattern. Use wbcom-essential/list-components with type "pattern".', 'wbcom-essential' ) );
		}
		return trim( (string) $pattern['content'] );
	}
	if ( '' === $name ) {
		return $skip( __( 'Each section needs a component or a pattern.', 'wbcom-essential' ) );
	}
	if ( ! $entry ) {
		return $skip(
			isset( $catalog['widgets'][ $name ] )
				? __( 'This is an Elementor widget; block pages take blocks.', 'wbcom-essential' )
				: __( 'Unknown component. Use wbcom-essential/list-components.', 'wbcom-essential' )
		);
	}
	if ( ! wbcom_essential_ai_available( 'block', $name, $entry ) ) {
		/* translators: %s: plugins the block needs. */
		return $skip( sprintf( __( 'Not available on this site; needs: %s.', 'wbcom-essential' ), implode( ', ', wbcom_essential_ai_dependencies( $entry ) ) ) );
	}
	if ( 'static' === $entry['render'] ) {
		$variants = wbcom_essential_ai_variants( $name, $entry );
		$variant  = (string) ( $section['variant'] ?? (string) array_key_first( $variants ) );
		if ( ! isset( $variants[ $variant ] ) ) {
			/* translators: 1: variant, 2: available variants. */
			return $skip( sprintf( __( 'Unknown variant "%1$s". Variants: %2$s.', 'wbcom-essential' ), $variant, implode( ', ', array_keys( $variants ) ) ) );
		}
		$needs = $variants[ $variant ]['needs'] ?? null;
		if ( $needs && '' === esc_url_raw( trim( (string) ( $section['content'][ $needs['slot'] ] ?? '' ) ) ) ) {
			if ( ! isset( $variants[ $needs['without'] ] ) ) {
				/* translators: 1: variant, 2: slot path. */
				return $skip( sprintf( __( 'Variant "%1$s" needs an image address in "%2$s".', 'wbcom-essential' ), $variant, $needs['slot'] ) );
			}
			/* translators: 1: variant, 2: slot path, 3: variant used instead. */
			$notes[] = sprintf( __( 'Variant "%1$s" needs an image address in "%2$s"; "%3$s" was used instead.', 'wbcom-essential' ), $variant, $needs['slot'], $needs['without'] );
			$variant = $needs['without'];
		}
		if ( ! empty( $section['attributes'] ) ) {
			$notes[] = __( 'Attributes are ignored on static blocks; the variant sets the design.', 'wbcom-essential' );
		}
		$markup = wbcom_essential_ai_fill_variant( $name, $variants[ $variant ], (array) ( $section['content'] ?? array() ), $notes );
		return '' === $markup ? $skip( __( 'No content was given for this block, and its sample text is never published. Fill its slots; wbcom-essential/get-component lists them.', 'wbcom-essential' ) ) : $markup;
	}
	if ( isset( $section['variant'] ) ) {
		return $skip( __( 'Dynamic blocks have no variants; pass attributes instead.', 'wbcom-essential' ) );
	}
	if ( ! empty( $section['content'] ) ) {
		$notes[] = __( 'Content is ignored on dynamic blocks; they show live site data.', 'wbcom-essential' );
	}
	return wbcom_essential_ai_dynamic_block( $name, $entry, (array) ( $section['attributes'] ?? array() ), $notes );
}

/**
 * Execute wbcom-essential/site-counts. Every count is one cached core or plugin call.
 *
 * @return array<string, array{count: int, blocks: string[]}>
 */
function wbcom_essential_ability_site_counts() {
	$sources = array(
		'posts'        => array( array( 'post-carousel', 'posts-ticker', 'category-grid' ), static fn() => wp_count_posts( 'post' )->publish ),
		'members'      => array( array( 'members-grid', 'members-carousel' ), static fn() => bp_get_total_member_count() ),
		'groups'       => array( array( 'groups-grid', 'group-carousel' ), static fn() => groups_get_total_group_count() ),
		'forum_topics' => array( array( 'forums' ), static fn() => wp_count_posts( bbp_get_topic_post_type() )->publish ),
		'products'     => array( array( 'product-grid', 'product-carousel', 'customer-reviews' ), static fn() => wp_count_posts( 'product' )->publish ),
		'downloads'    => array( array( 'product-catalog' ), static fn() => wp_count_posts( 'download' )->publish ),
	);
	$catalog = wbcom_essential_ai_catalog()['blocks'];
	$counts  = array();
	foreach ( $sources as $key => $source ) {
		// Available = switched on and its plugin active, so the plugin's count function exists.
		$blocks = array();
		foreach ( $source[0] as $slug ) {
			$name = 'wbcom-essential/' . $slug;
			if ( isset( $catalog[ $name ] ) && wbcom_essential_ai_available( 'block', $name, $catalog[ $name ] ) ) {
				$blocks[] = $name;
			}
		}
		if ( $blocks ) {
			$counts[ $key ] = array(
				'count'  => (int) $source[1](),
				'blocks' => $blocks,
			);
		}
	}
	return $counts;
}

/**
 * The design settings of the blog page and single posts, as on Wbcom Designs > Essential.
 *
 * @return array<string, array<string, mixed>> Option name => label, screen, JSON schema of the value, default, choices.
 */
function wbcom_essential_ai_settings() {
	$blog   = \Wbcom_Blog_Index_Settings::class;
	$names  = static fn( $items ) => array_map( static fn( $item ) => $item['label'], $items );
	$choice = static fn( $label, $screen, $choices ) => array(
		'label'   => $label,
		'screen'  => $screen,
		'schema'  => array(
			'type' => 'string',
			'enum' => array_map( 'strval', array_keys( $choices ) ),
		),
		'default' => '',
		'choices' => $choices,
	);
	$toggle = static fn( $label ) => array(
		'label'   => $label,
		'screen'  => 'blog',
		'schema'  => array( 'type' => 'boolean' ),
		'default' => true,
		'choices' => array(),
	);

	return array(
		'wbcom_essential_blog_index_layout'      => $choice( __( 'Blog layout', 'wbcom-essential' ), 'blog', $names( $blog::layout_choices() ) ),
		'wbcom_essential_blog_post_meta'         => array(
			'label'   => __( 'Post details on cards', 'wbcom-essential' ),
			'screen'  => 'blog',
			'schema'  => array(
				'type'        => 'array',
				'uniqueItems' => true,
				'items'       => array(
					'type' => 'string',
					'enum' => array_keys( $blog::post_meta_choices() ),
				),
			),
			'default' => $blog::POST_META_DEFAULT,
			'choices' => $blog::post_meta_choices(),
		),
		'wbcom_essential_blog_posts_per_page'    => array(
			'label'   => __( 'Posts per page', 'wbcom-essential' ),
			'screen'  => 'blog',
			'schema'  => array(
				'type'    => 'integer',
				'minimum' => 0,
				'maximum' => 50,
			),
			'default' => 0,
			'choices' => array(),
		),
		'wbcom_essential_blog_show_category_nav' => $toggle( __( 'Category bar', 'wbcom-essential' ) ),
		'wbcom_essential_blog_show_ticker'       => $toggle( __( 'Breaking news ticker', 'wbcom-essential' ) ),
		'wbcom_essential_blog_show_slider'       => $toggle( __( 'Hero slider', 'wbcom-essential' ) ),
		'wbcom_essential_single_post_template'   => $choice(
			__( 'Default post template', 'wbcom-essential' ),
			'single',
			array( '' => __( 'Theme default', 'wbcom-essential' ) ) + $names( \Wbcom_Single_Post_Settings::templates() )
		),
	);
}

/**
 * A setting's saved value in the type its schema names.
 *
 * @param string               $id      Option name.
 * @param array<string, mixed> $setting Entry of wbcom_essential_ai_settings().
 * @return mixed
 */
function wbcom_essential_ai_setting_value( $id, $setting ) {
	$value = rest_sanitize_value_from_schema( get_option( $id, $setting['default'] ), $setting['schema'], $id );
	return is_wp_error( $value ) ? $setting['default'] : $value;
}

/**
 * Execute wbcom-essential/get-settings.
 *
 * @param array<string, mixed> $input Ability input.
 * @return array{settings: array<int, array<string, mixed>>}
 */
function wbcom_essential_ability_get_settings( $input = array() ) {
	$search  = trim( (string) ( $input['search'] ?? '' ) );
	$screens = \WBCOM_ESSENTIAL\Wbcom_Essential_Settings::sections();
	$out     = array();
	foreach ( wbcom_essential_ai_settings() as $id => $setting ) {
		$place = $screens[ $setting['screen'] ]['label'];
		if ( '' !== $search && false === stripos( "$id {$setting['label']} $place", $search ) ) {
			continue;
		}
		$choices = array();
		foreach ( $setting['choices'] as $value => $label ) {
			$choices[] = array(
				'value' => (string) $value,
				'label' => $label,
			);
		}
		$out[] = array(
			'id'      => $id,
			'label'   => $setting['label'],
			'where'   => 'Wbcom Designs > Essential > ' . $place,
			'link'    => admin_url( 'admin.php?page=wbcom-essential&tab=' . $setting['screen'] ),
			'type'    => $setting['schema']['type'],
			'value'   => wbcom_essential_ai_setting_value( $id, $setting ),
			'default' => $setting['default'],
			'choices' => $choices,
		);
	}
	return array( 'settings' => $out );
}

/**
 * Execute wbcom-essential/update-settings. Every value is checked before the first one is saved.
 *
 * @param array<string, mixed> $input Ability input.
 * @return array{changed: array<int, array<string, mixed>>}|WP_Error
 */
function wbcom_essential_ability_update_settings( $input ) {
	$known   = wbcom_essential_ai_settings();
	$changed = array();
	foreach ( (array) $input['settings'] as $id => $new ) {
		if ( ! isset( $known[ $id ] ) ) {
			/* translators: %s: setting ID. */
			return new WP_Error( 'wbcom_essential_unknown_setting', sprintf( __( 'There is no setting "%s". Read the IDs with get-settings.', 'wbcom-essential' ), $id ), array( 'status' => 400 ) );
		}
		$valid = rest_validate_value_from_schema( $new, $known[ $id ]['schema'], $id );
		if ( is_wp_error( $valid ) ) {
			$valid->add_data( array( 'status' => 400 ) );
			return $valid;
		}
		$old = wbcom_essential_ai_setting_value( $id, $known[ $id ] );
		$new = rest_sanitize_value_from_schema( $new, $known[ $id ]['schema'], $id );
		if ( $old !== $new ) {
			$changed[] = array(
				'id'  => $id,
				'old' => $old,
				'new' => $new,
			);
		}
	}
	if ( empty( $input['dry_run'] ) ) {
		foreach ( $changed as $row ) {
			// WordPress skips saving false for an option that was never stored, so off is saved as 0.
			update_option( $row['id'], is_bool( $row['new'] ) ? (int) $row['new'] : $row['new'] );
		}
	}
	return array( 'changed' => $changed );
}
