<?php
/**
 * WordPress Abilities API: lets an AI agent list Wbcom Essential's components and the site's patterns, compose a
 * draft page, read the blocks of a page, change a dynamic block's settings, and count the site's content.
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
			'description' => __( 'Read the Wbcom Essential blocks and widgets catalog, compose draft pages from it, and change the settings of its blocks on existing pages.', 'wbcom-essential' ),
		)
	);
}

/**
 * Meta shared by the abilities: visible in REST and to MCP clients (WordPress MCP Adapter reads meta.mcp.public or
 * meta.public), with all four annotations set (Wbcom Abilities Standard). No ability calls the network or an LLM, so
 * open_world is always false, and none overwrites without an undo: update-block saves a revision first and
 * compose-page only adds a draft.
 *
 * @param bool $read_only  Whether the ability only reads.
 * @param bool $idempotent Whether the same input always leaves the same state (reads always do).
 * @return array<string, mixed>
 */
function wbcom_essential_ability_meta( $read_only, $idempotent = true ) {
	return array(
		'show_in_rest' => true,
		'public'       => true,
		'mcp'          => array( 'public' => true ),
		'annotations'  => array(
			'readonly'    => $read_only,
			'destructive' => false,
			'idempotent'  => $read_only || $idempotent,
			'open_world'  => false,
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
	$section_schema = array(
		'type'                 => 'object',
		'properties'           => array(
			'component'  => array(
				'type'      => 'string',
				'minLength' => 1,
			),
			'pattern'    => array(
				'type'        => 'string',
				'minLength'   => 1,
				'description' => __( 'A registered block pattern slug, used instead of component. Its blocks are copied in as they are.', 'wbcom-essential' ),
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
		'additionalProperties' => false,
	);
	$note_list      = array(
		'type'  => 'array',
		'items' => array(
			'type'       => 'object',
			'properties' => array(
				'component' => array( 'type' => 'string' ),
				'note'      => array( 'type' => 'string' ),
			),
			'required'   => array( 'component', 'note' ),
		),
	);
	$block_types    = wbcom_essential_ai_block_post_types();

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
						'description' => __( 'Static blocks only: variant name => its text slots, for compose-page.', 'wbcom-essential' ),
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

	wp_register_ability(
		'wbcom-essential/compose-page',
		array(
			'label'               => __( 'Compose a draft page', 'wbcom-essential' ),
			'description'         => __( 'Creates a new draft page from Wbcom Essential blocks and registered block patterns, top to bottom. Static blocks take a variant and plain-text content for its slots; dynamic blocks take attributes; patterns are copied in as they are. Never publishes and never changes an existing page.', 'wbcom-essential' ),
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
						'items'    => $section_schema,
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
							'required'   => array( 'component', 'reason' ),
						),
					),
					'notes'          => $note_list,
				),
				'required'   => array( 'post_id', 'edit_url', 'preview_url', 'builder', 'layout_applied', 'skipped', 'notes' ),
			),
			'execute_callback'    => 'wbcom_essential_ability_compose_page',
			'permission_callback' => static function () {
				return current_user_can( 'edit_pages' );
			},
			'meta'                => wbcom_essential_ability_meta( false, false ), // Each run adds another draft.
		)
	);

	wp_register_ability(
		'wbcom-essential/list-pages',
		array(
			'label'               => __( 'List pages', 'wbcom-essential' ),
			'description'         => __( 'Lists pages (or another content type built in the block editor) the user may edit, newest change first, with how many Wbcom Essential blocks each one uses, to find where get-page-blocks, update-block and insert-block can work. Paged, 20 per page by default.', 'wbcom-essential' ),
			'category'            => 'wbcom-essential',
			'input_schema'        => array(
				'type'                 => 'object',
				'default'              => array(),
				'properties'           => array(
					'post_type'      => array(
						'type'    => 'string',
						'enum'    => $block_types,
						'default' => 'page',
					),
					'essential_only' => array(
						'type'        => 'boolean',
						'default'     => false,
						'description' => __( 'Only content that already uses a Wbcom Essential block.', 'wbcom-essential' ),
					),
					'search'   => array( 'type' => 'string' ),
					'status'   => array(
						'type'    => 'string',
						'enum'    => array( 'any', 'publish', 'draft', 'pending', 'private', 'future' ),
						'default' => 'any',
					),
					'page'     => array(
						'type'    => 'integer',
						'minimum' => 1,
						'default' => 1,
					),
					'per_page' => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 50,
						'default' => 20,
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'total' => array( 'type' => 'integer' ),
					'pages' => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'id'               => array( 'type' => 'integer' ),
								'title'            => array( 'type' => 'string' ),
								'status'           => array( 'type' => 'string' ),
								'modified'         => array( 'type' => 'string' ),
								'url'              => array( 'type' => 'string' ),
								'essential_blocks' => array( 'type' => 'integer' ),
							),
							'required'   => array( 'id', 'title', 'status', 'modified', 'url', 'essential_blocks' ),
						),
					),
				),
				'required'   => array( 'total', 'pages' ),
			),
			'execute_callback'    => 'wbcom_essential_ability_list_pages',
			'permission_callback' => static function () {
				return current_user_can( 'edit_posts' );
			},
			'meta'                => wbcom_essential_ability_meta( true ),
		)
	);

	$post_id_schema = array(
		'type'    => 'integer',
		'minimum' => 1,
	);
	$can_edit       = static function ( $input = array() ) {
		return current_user_can( 'edit_post', (int) ( $input['post_id'] ?? 0 ) );
	};

	wp_register_ability(
		'wbcom-essential/get-page-blocks',
		array(
			'label'               => __( 'Read the blocks of a page', 'wbcom-essential' ),
			'description'         => __( 'Returns every block of a page or post built in the block editor, in order, nested blocks included, each with its path, attributes and a short text excerpt. Blocks marked editable can be changed with wbcom-essential/update-block; a path is also where wbcom-essential/insert-block adds a section.', 'wbcom-essential' ),
			'category'            => 'wbcom-essential',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array( 'post_id' => $post_id_schema ),
				'required'             => array( 'post_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'post_id' => array( 'type' => 'integer' ),
					'title'   => array( 'type' => 'string' ),
					'blocks'  => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'path'       => array(
									'type'        => 'string',
									'description' => __( 'Position in the page: 2 is the third block, 2.0 the first block inside it.', 'wbcom-essential' ),
								),
								'name'       => array( 'type' => 'string' ),
								'editable'   => array( 'type' => 'boolean' ),
								'attributes' => array( 'type' => 'object' ),
								'text'       => array( 'type' => 'string' ),
							),
							'required'   => array( 'path', 'name', 'editable', 'attributes', 'text' ),
						),
					),
				),
				'required'   => array( 'post_id', 'title', 'blocks' ),
			),
			'execute_callback'    => 'wbcom_essential_ability_get_page_blocks',
			'permission_callback' => $can_edit,
			'meta'                => wbcom_essential_ability_meta( true ),
		)
	);

	wp_register_ability(
		'wbcom-essential/update-block',
		array(
			'label'               => __( 'Change a block\'s settings', 'wbcom-essential' ),
			'description'         => __( 'Changes settings of one dynamic Wbcom Essential block on a page or post built in the block editor (what it shows, how many, layout), found by the path from wbcom-essential/get-page-blocks. Settings not given keep their value. The page is saved as a revision first, so the change can be undone from the editor. Refused while someone else is editing it. With dry_run, nothing is saved.', 'wbcom-essential' ),
			'category'            => 'wbcom-essential',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_id'    => $post_id_schema,
					'path'       => array(
						'type'    => 'string',
						'pattern' => '^\\d+(\\.\\d+)*$',
					),
					'attributes' => array(
						'type'          => 'object',
						'minProperties' => 1,
					),
					'dry_run'    => array(
						'type'        => 'boolean',
						'default'     => false,
						'description' => __( 'Check the change and return the settings it would save, without saving.', 'wbcom-essential' ),
					),
				),
				'required'             => array( 'post_id', 'path', 'attributes' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'post_id'     => array( 'type' => 'integer' ),
					'path'        => array( 'type' => 'string' ),
					'dry_run'     => array( 'type' => 'boolean' ),
					'attributes'  => array(
						'type'        => 'object',
						'description' => __( 'All the block\'s saved settings after the change.', 'wbcom-essential' ),
					),
					'revision_id' => array(
						'type'        => 'integer',
						'description' => __( 'The revision holding the page as it was before; 0 when revisions are off.', 'wbcom-essential' ),
					),
					'notes'       => $strings,
				),
				'required'   => array( 'post_id', 'path', 'dry_run', 'attributes', 'revision_id', 'notes' ),
			),
			'execute_callback'    => 'wbcom_essential_ability_update_block',
			'permission_callback' => $can_edit,
			'meta'                => wbcom_essential_ability_meta( false ), // The same settings give the same page.
		)
	);

	wp_register_ability(
		'wbcom-essential/insert-block',
		array(
			'label'               => __( 'Add a section to a page', 'wbcom-essential' ),
			'description'         => __( 'Adds one section, a Wbcom Essential block or a registered block pattern given as in compose-page, to an existing page or post built in the block editor: at the start, at the end, or before or after the block at a path from wbcom-essential/get-page-blocks. The page is saved as a revision first, so the change can be undone from the editor. Refused while someone else is editing it. With dry_run, nothing is saved and the reply shows the block markup.', 'wbcom-essential' ),
			'category'            => 'wbcom-essential',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_id'  => $post_id_schema,
					'section'  => $section_schema,
					'position' => array(
						'type'    => 'string',
						'enum'    => array( 'start', 'end', 'before', 'after' ),
						'default' => 'end',
					),
					'path'     => array(
						'type'        => 'string',
						'pattern'     => '^\\d+(\\.\\d+)*$',
						'description' => __( 'Needed for before and after: the path of the block to add the section next to.', 'wbcom-essential' ),
					),
					'dry_run'  => array(
						'type'    => 'boolean',
						'default' => false,
					),
				),
				'required'             => array( 'post_id', 'section' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'post_id'     => array( 'type' => 'integer' ),
					'position'    => array( 'type' => 'string' ),
					'path'        => array( 'type' => 'string' ),
					'dry_run'     => array( 'type' => 'boolean' ),
					'markup'      => array(
						'type'        => 'string',
						'description' => __( 'The block markup added (or, with dry_run, that would be added).', 'wbcom-essential' ),
					),
					'revision_id' => array(
						'type'        => 'integer',
						'description' => __( 'The revision holding the page as it was before; 0 when revisions are off.', 'wbcom-essential' ),
					),
					'notes'       => $strings,
				),
				'required'   => array( 'post_id', 'position', 'path', 'dry_run', 'markup', 'revision_id', 'notes' ),
			),
			'execute_callback'    => 'wbcom_essential_ability_insert_block',
			'permission_callback' => $can_edit,
			'meta'                => wbcom_essential_ability_meta( false, false ), // Each run adds the section again.
		)
	);

	wp_register_ability(
		'wbcom-essential/site-counts',
		array(
			'label'               => __( 'Count the site\'s content', 'wbcom-essential' ),
			'description'         => __( 'Returns how much content each Wbcom Essential content block would show (published posts, members, groups, forum topics, products, downloads), with the blocks that show it, so a page only gets sections there is content for. A count is left out when none of its blocks works on this site.', 'wbcom-essential' ),
			'category'            => 'wbcom-essential',
			'input_schema'        => array(
				'type'                 => 'object',
				'default'              => array(),
				'properties'           => array(),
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
 * @return string Serialized block.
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
		$variants = (array) ( $entry['variants'] ?? array() );
		$variant  = (string) ( $section['variant'] ?? (string) array_key_first( $variants ) );
		if ( ! isset( $variants[ $variant ] ) ) {
			/* translators: 1: variant, 2: available variants. */
			return $skip( sprintf( __( 'Unknown variant "%1$s". Variants: %2$s.', 'wbcom-essential' ), $variant, implode( ', ', array_keys( $variants ) ) ) );
		}
		if ( ! empty( $section['attributes'] ) ) {
			$notes[] = __( 'Attributes are ignored on static blocks; the variant sets the design.', 'wbcom-essential' );
		}
		return wbcom_essential_ai_fill_variant( $name, $variants[ $variant ], (array) ( $section['content'] ?? array() ), $notes );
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
 * Post types an agent may read and change blocks in: the ones edited in the block editor (wp_* types such as
 * templates and navigation are left out).
 *
 * @return string[]
 */
function wbcom_essential_ai_block_post_types() {
	if ( ! function_exists( 'use_block_editor_for_post_type' ) ) {
		require_once ABSPATH . 'wp-admin/includes/post.php';
	}
	return array_values(
		array_filter(
			get_post_types( array( 'show_ui' => true ) ),
			static fn( $type ) => 0 !== strpos( $type, 'wp_' ) && use_block_editor_for_post_type( $type )
		)
	);
}

/**
 * The post an ability reads or changes blocks in, or why not: it must exist and be edited in the block editor; a
 * change is also refused while someone else is editing it.
 *
 * @param int  $post_id Post ID.
 * @param bool $write   Whether the ability will change the post.
 * @return WP_Post|WP_Error
 */
function wbcom_essential_ai_block_post( $post_id, $write ) {
	$post = get_post( (int) $post_id );
	if ( ! $post ) {
		return new WP_Error( 'not_found', __( 'No page or post has that ID.', 'wbcom-essential' ), array( 'status' => 404 ) );
	}
	if ( ! in_array( $post->post_type, wbcom_essential_ai_block_post_types(), true ) || ! use_block_editor_for_post( $post ) ) {
		return new WP_Error( 'not_block_editor', __( 'This content is not edited in the block editor.', 'wbcom-essential' ), array( 'status' => 400 ) );
	}
	$editor = $write ? wp_check_post_lock( $post->ID ) : false;
	if ( $editor ) {
		$user = get_userdata( $editor );
		/* translators: %s: name of the person editing the page. */
		return new WP_Error( 'post_locked', sprintf( __( '%s is editing this page right now. Try again when they are done.', 'wbcom-essential' ), $user ? $user->display_name : __( 'Someone', 'wbcom-essential' ) ), array( 'status' => 409 ) );
	}
	return $post;
}

/**
 * Save new content for a post, keeping it as it was in a revision first so the change can be undone from the editor.
 *
 * @param WP_Post $post    Post.
 * @param string  $content New post content.
 * @return int|WP_Error The revision holding the post as it was (0 when revisions are off).
 */
function wbcom_essential_ai_save_content( $post, $content ) {
	$revision = wp_save_post_revision( $post->ID );
	if ( ! $revision && wp_revisions_enabled( $post ) ) {
		// WordPress skips a revision that would match the latest one, which then already holds the post as it is.
		$revision = key( wp_get_post_revisions( $post->ID, array( 'posts_per_page' => 1 ) ) );
	}
	$updated = wp_update_post(
		wp_slash(
			array(
				'ID'           => $post->ID,
				'post_content' => $content,
			)
		),
		true
	);
	return is_wp_error( $updated ) ? $updated : (int) $revision;
}

/**
 * Insert parsed blocks before or after the block at a get-page-blocks path, nested blocks included.
 *
 * @param array<int, array<string, mixed>> $blocks Parsed blocks of the post.
 * @param string                           $path   Dotted path of the anchor block.
 * @param string                           $where  before or after.
 * @param array<int, array<string, mixed>> $insert Parsed blocks to insert.
 * @return array<int, array<string, mixed>>|null The new block list, or null when no block is at the path.
 */
function wbcom_essential_ai_insert_at( $blocks, $path, $where, $insert ) {
	$indexes = array_map( 'intval', explode( '.', $path ) );
	$last    = array_pop( $indexes );
	$list    = &$blocks;
	$parent  = null;
	foreach ( $indexes as $index ) {
		$real = array_keys( array_filter( $list, static fn( $b ) => ! empty( $b['blockName'] ) ) );
		if ( ! isset( $real[ $index ] ) ) {
			return null;
		}
		$parent = &$list[ $real[ $index ] ];
		$list   = &$parent['innerBlocks'];
	}
	$real = array_keys( array_filter( $list, static fn( $b ) => ! empty( $b['blockName'] ) ) );
	if ( ! isset( $real[ $last ] ) ) {
		return null;
	}
	$after = 'after' === $where;
	if ( null === $parent ) {
		// Top level: blank lines between blocks are freeform entries, as parse_blocks() reads them.
		$gap   = array(
			'blockName'    => null,
			'attrs'        => array(),
			'innerBlocks'  => array(),
			'innerHTML'    => "\n\n",
			'innerContent' => array( "\n\n" ),
		);
		$chunk = array();
		foreach ( $insert as $block ) {
			array_push( $chunk, ...( $after ? array( $gap, $block ) : array( $block, $gap ) ) );
		}
		array_splice( $list, $real[ $last ] + ( $after ? 1 : 0 ), 0, $chunk );
	} else {
		// Inside a block, innerContent marks each inner block with a null, in order.
		array_splice( $list, $last + ( $after ? 1 : 0 ), 0, $insert );
		$markers = array_keys( $parent['innerContent'], null, true );
		$chunk   = array();
		foreach ( $insert as $block ) {
			array_push( $chunk, ...( $after ? array( "\n\n", null ) : array( null, "\n\n" ) ) );
		}
		array_splice( $parent['innerContent'], $markers[ $last ] + ( $after ? 1 : 0 ), 0, $chunk );
	}
	unset( $list, $parent );
	return $blocks;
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

	$blocks  = array();
	$skipped = array();
	$notes   = array();

	foreach ( (array) $input['sections'] as $section ) {
		$name          = (string) ( $section['component'] ?? $section['pattern'] ?? '' );
		$section_notes = array();
		$markup        = wbcom_essential_ai_section_markup( (array) $section, $section_notes );
		if ( is_wp_error( $markup ) ) {
			$skipped[] = array(
				'component' => $name,
				'reason'    => $markup->get_error_message(),
			);
		} else {
			$blocks[] = $markup;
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

/**
 * Execute wbcom-essential/list-pages.
 *
 * @param array<string, mixed> $input Input.
 * @return array{total: int, pages: array<int, array<string, mixed>>}|WP_Error
 */
function wbcom_essential_ability_list_pages( $input = array() ) {
	$input  = (array) $input;
	$status = (string) ( $input['status'] ?? 'any' );
	$type   = (string) ( $input['post_type'] ?? 'page' );
	if ( ! in_array( $type, wbcom_essential_ai_block_post_types(), true ) ) {
		return new WP_Error( 'not_block_editor', __( 'This content is not edited in the block editor.', 'wbcom-essential' ), array( 'status' => 400 ) );
	}
	$only   = static function ( $where ) {
		global $wpdb;
		return $where . $wpdb->prepare( " AND {$wpdb->posts}.post_content LIKE %s", '%' . $wpdb->esc_like( '<!-- wp:wbcom-essential/' ) . '%' );
	};
	if ( ! empty( $input['essential_only'] ) ) {
		add_filter( 'posts_where', $only ); // ponytail: LIKE scan of the type's rows; fine at thousands, index-free.
	}
	$query  = new WP_Query(
		array(
			'post_type'              => $type,
			// An explicit list, because WP_Query ignores perm for "any".
			'post_status'            => 'any' === $status ? array( 'publish', 'draft', 'pending', 'private', 'future' ) : $status,
			'perm'                   => 'editable', // Only pages this user may edit: no one else's drafts or private pages.
			's'                      => (string) ( $input['search'] ?? '' ),
			'paged'                  => (int) ( $input['page'] ?? 1 ),
			'posts_per_page'         => (int) ( $input['per_page'] ?? 20 ),
			'orderby'                => 'modified',
			'order'                  => 'DESC',
			'update_post_term_cache' => false,
			'suppress_filters'       => false,
		)
	);
	remove_filter( 'posts_where', $only );
	$pages  = array();
	foreach ( $query->posts as $page ) {
		// A new draft has no GMT modified time; get_post_datetime() reads the local one with the site timezone.
		$modified = get_post_datetime( $page, 'modified' );
		$pages[]  = array(
			'id'               => $page->ID,
			'title'            => $page->post_title,
			'status'           => $page->post_status,
			'modified'         => $modified ? $modified->format( DATE_ATOM ) : '',
			'url'              => (string) get_permalink( $page ),
			'essential_blocks' => substr_count( $page->post_content, '<!-- wp:wbcom-essential/' ),
		);
	}
	return array(
		'total' => (int) $query->found_posts,
		'pages' => $pages,
	);
}

/**
 * Whether a block is one update-block may change: a dynamic Wbcom Essential block from the catalog.
 *
 * @param string|null $name Block name.
 * @return array<string, mixed>|null Catalog entry, or null.
 */
function wbcom_essential_ai_editable_entry( $name ) {
	$entry = wbcom_essential_ai_catalog()['blocks'][ (string) $name ] ?? null;
	return $entry && 'dynamic' === ( $entry['render'] ?? '' ) ? $entry : null;
}

/**
 * Flatten parsed blocks into a list with dotted paths (2.0 is the first block inside the third).
 *
 * @param array<int, array<string, mixed>> $blocks Parsed blocks.
 * @param string                           $prefix Path of the parent.
 * @return array<int, array<string, mixed>>
 */
function wbcom_essential_ai_block_list( $blocks, $prefix = '' ) {
	$list = array();
	foreach ( array_values( array_filter( $blocks, static fn( $b ) => ! empty( $b['blockName'] ) ) ) as $i => $block ) {
		$path   = $prefix . $i;
		$list[] = array(
			'path'       => $path,
			'name'       => $block['blockName'],
			'editable'   => null !== wbcom_essential_ai_editable_entry( $block['blockName'] ),
			'attributes' => (object) $block['attrs'],
			'text'       => wp_html_excerpt( trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $block['innerHTML'] ) ) ), 120, '...' ),
		);
		$list   = array_merge( $list, wbcom_essential_ai_block_list( $block['innerBlocks'], $path . '.' ) );
	}
	return $list;
}

/**
 * Execute wbcom-essential/get-page-blocks.
 *
 * @param array<string, mixed> $input Input.
 * @return array<string, mixed>|WP_Error
 */
function wbcom_essential_ability_get_page_blocks( $input = array() ) {
	$post = wbcom_essential_ai_block_post( $input['post_id'], false );
	if ( is_wp_error( $post ) ) {
		return $post;
	}
	return array(
		'post_id' => $post->ID,
		'title'   => get_the_title( $post ),
		'blocks'  => wbcom_essential_ai_block_list( parse_blocks( $post->post_content ) ),
	);
}

/**
 * Execute wbcom-essential/update-block.
 *
 * @param array<string, mixed> $input Input.
 * @return array<string, mixed>|WP_Error
 */
function wbcom_essential_ability_update_block( $input = array() ) {
	$dry_run = ! empty( $input['dry_run'] );
	$post    = wbcom_essential_ai_block_post( $input['post_id'], ! $dry_run );
	if ( is_wp_error( $post ) ) {
		return $post;
	}

	// Walk to the block by path; non-block whitespace entries are skipped, as in get-page-blocks.
	$blocks = parse_blocks( $post->post_content );
	$list   = &$blocks;
	$target = null;
	foreach ( explode( '.', (string) $input['path'] ) as $depth => $index ) {
		$real = array_keys( array_filter( $list, static fn( $b ) => ! empty( $b['blockName'] ) ) );
		if ( ! isset( $real[ (int) $index ] ) ) {
			$target = null;
			break;
		}
		$target = &$list[ $real[ (int) $index ] ];
		$list   = &$target['innerBlocks'];
	}
	unset( $list );
	if ( null === $target ) {
		return new WP_Error( 'no_block', __( 'No block at that path. Read the paths with wbcom-essential/get-page-blocks.', 'wbcom-essential' ), array( 'status' => 404 ) );
	}
	$entry = wbcom_essential_ai_editable_entry( $target['blockName'] );
	if ( ! $entry ) {
		return new WP_Error( 'not_editable', __( 'Only dynamic Wbcom Essential blocks can be changed this way. Edit other blocks in the editor.', 'wbcom-essential' ), array( 'status' => 400 ) );
	}

	$notes   = array();
	$changes = wbcom_essential_ai_dynamic_attrs( $target['blockName'], $entry, (array) $input['attributes'], $notes );
	if ( ! $changes ) {
		return new WP_Error(
			'nothing_to_change',
			__( 'None of the given settings could be applied, so the page was not changed.', 'wbcom-essential' ),
			array(
				'status' => 400,
				'notes'  => $notes,
			)
		);
	}
	$target['attrs'] = array_merge( (array) $target['attrs'], $changes );
	$attributes      = $target['attrs'];
	unset( $target );

	$revision = $dry_run ? 0 : wbcom_essential_ai_save_content( $post, serialize_blocks( $blocks ) );
	if ( is_wp_error( $revision ) ) {
		return $revision;
	}
	if ( ! $dry_run && ! wp_revisions_enabled( $post ) ) {
		$notes[] = __( 'Revisions are turned off for this content type, so this change cannot be undone from the editor.', 'wbcom-essential' );
	}

	return array(
		'post_id'     => $post->ID,
		'path'        => (string) $input['path'],
		'dry_run'     => $dry_run,
		'attributes'  => (object) $attributes,
		'revision_id' => $revision,
		'notes'       => $notes,
	);
}

/**
 * Execute wbcom-essential/insert-block.
 *
 * @param array<string, mixed> $input Input.
 * @return array<string, mixed>|WP_Error
 */
function wbcom_essential_ability_insert_block( $input = array() ) {
	$dry_run  = ! empty( $input['dry_run'] );
	$position = (string) ( $input['position'] ?? 'end' );
	$path     = (string) ( $input['path'] ?? '' );
	$post     = wbcom_essential_ai_block_post( $input['post_id'], ! $dry_run );
	if ( is_wp_error( $post ) ) {
		return $post;
	}
	if ( in_array( $position, array( 'before', 'after' ), true ) && '' === $path ) {
		return new WP_Error( 'path_required', __( 'Give the path of the block to add the section next to.', 'wbcom-essential' ), array( 'status' => 400 ) );
	}
	$notes  = array();
	$markup = wbcom_essential_ai_section_markup( (array) $input['section'], $notes );
	if ( is_wp_error( $markup ) ) {
		return $markup;
	}

	if ( 'start' === $position || 'end' === $position ) {
		$path    = '';
		$current = trim( $post->post_content );
		$content = '' === $current ? $markup : ( 'start' === $position ? $markup . "\n\n" . $current : $current . "\n\n" . $markup );
	} else {
		$blocks = wbcom_essential_ai_insert_at( parse_blocks( $post->post_content ), $path, $position, parse_blocks( $markup ) );
		if ( null === $blocks ) {
			return new WP_Error( 'no_block', __( 'No block at that path. Read the paths with wbcom-essential/get-page-blocks.', 'wbcom-essential' ), array( 'status' => 404 ) );
		}
		$content = serialize_blocks( $blocks );
	}

	$revision = $dry_run ? 0 : wbcom_essential_ai_save_content( $post, $content );
	if ( is_wp_error( $revision ) ) {
		return $revision;
	}
	if ( ! $dry_run && ! wp_revisions_enabled( $post ) ) {
		$notes[] = __( 'Revisions are turned off for this content type, so this change cannot be undone from the editor.', 'wbcom-essential' );
	}
	return array(
		'post_id'     => $post->ID,
		'position'    => $position,
		'path'        => $path,
		'dry_run'     => $dry_run,
		'markup'      => $markup,
		'revision_id' => $revision,
		'notes'       => $notes,
	);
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
