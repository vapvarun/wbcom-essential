<?php
/**
 * WordPress Abilities API, the content journey of a site owner for pages and posts built in the block editor:
 * list and read them, create one from catalog sections, change its fields (title, address, status, excerpt,
 * featured image, categories, tags, parent), move it to the Trash and back, and add, change, move or remove its
 * blocks and their text. list-media finds images for featured images.
 *
 * Every change to a page saves a revision first and is refused while someone else is editing it. Publishing needs
 * the account's own publish right. Nothing is ever deleted for good: the Trash keeps it until emptied in wp-admin.
 *
 * @package WBCOM_Essential
 * @since   4.8.0
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_abilities_api_init', 'wbcom_essential_register_content_abilities' );

/**
 * Register the content abilities: pages, posts, their blocks and the Media Library.
 *
 * @return void
 */
function wbcom_essential_register_content_abilities() {
	$strings        = array(
		'type'  => 'array',
		'items' => array( 'type' => 'string' ),
	);
	$links          = array(
		'edit_url' => array(
			'type'        => 'string',
			'description' => __( 'Opens it in the editor, where Revisions undoes a change.', 'wbcom-essential' ),
		),
		'view_url' => array(
			'type'        => 'string',
			'description' => __( 'The page on the site, or a preview link while it is not public.', 'wbcom-essential' ),
		),
	);
	$path_schema    = array(
		'type'        => 'string',
		'pattern'     => '^\\d+(\\.\\d+)*$',
		'description' => __( 'A block path from wbcom-essential/get-page-blocks.', 'wbcom-essential' ),
	);
	$dry_run_schema = array(
		'type'        => 'boolean',
		'default'     => false,
		'description' => __( 'Check the change and show what it would do, without saving.', 'wbcom-essential' ),
	);
	$revision_out   = array(
		'type'        => 'integer',
		'description' => __( 'The revision holding the page as it was before; 0 when revisions are off or with dry_run.', 'wbcom-essential' ),
	);
	$can_delete     = static function ( $input = array() ) {
		return current_user_can( 'delete_post', (int) ( $input['post_id'] ?? 0 ) );
	};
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
				'description'          => __( 'Slot path => plain text, from the variant\'s slots. Leave out what you do not know: an empty slot prints nothing, a list item without content is left out, and sample text is never used.', 'wbcom-essential' ),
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

	wbcom_essential_register_ability(
		'wbcom-essential/compose-page',
		array(
			'label'               => __( 'Create a page or blog post', 'wbcom-essential' ),
			'description'         => __( 'Creates a new page (or blog post, with post_type post) built from Wbcom Essential blocks and block patterns, top to bottom, with its title, address, excerpt, featured image, categories, tags and parent page. It is a draft unless status says otherwise; publishing needs an account that may publish. Static blocks take a variant and plain-text content for its slots; dynamic blocks take attributes; patterns are copied in as they are. Returns the edit and view links. Not for changing an existing page: use update-post for its details and insert-block, update-block, replace-text, move-block or remove-block for its content. To undo, move it to the Trash with trash-post.', 'wbcom-essential' ),
			'category'            => 'wbcom-essential',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_type' => array(
						'type'    => 'string',
						'enum'    => $block_types,
						'default' => 'page',
					),
					'builder'   => array(
						'type'    => 'string',
						'enum'    => array( 'blocks', 'elementor' ),
						'default' => 'blocks',
					),
					'layout'    => array(
						'type'        => 'string',
						'enum'        => array( 'default', 'landing' ),
						'description' => __( 'Page layout preset, applied when the active theme offers one. Pages built from sections default to landing (edge to edge, no sidebar); everything else keeps the site default.', 'wbcom-essential' ),
					),
					'sections'  => array(
						'type'     => 'array',
						'maxItems' => 30,
						'items'    => $section_schema,
					),
				) + wbcom_essential_ai_post_fields_schema(),
				'required'             => array( 'title' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'post_id'        => array( 'type' => 'integer' ),
					'post_type'      => array( 'type' => 'string' ),
					'status'         => array( 'type' => 'string' ),
					'edit_url'       => array( 'type' => 'string' ),
					'view_url'       => array(
						'type'        => 'string',
						'description' => __( 'The page on the site, or a preview link while it is not public.', 'wbcom-essential' ),
					),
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
				'required'   => array( 'post_id', 'post_type', 'status', 'edit_url', 'view_url', 'builder', 'layout_applied', 'skipped', 'notes' ),
			),
			'execute_callback'    => 'wbcom_essential_ability_compose_page',
			'permission_callback' => static function ( $input = array() ) {
				$type = get_post_type_object( (string) ( $input['post_type'] ?? 'page' ) );
				return $type && current_user_can( $type->cap->create_posts );
			},
			'meta'                => wbcom_essential_ability_meta( false, false ), // Each run adds another page.
		)
	);

	wbcom_essential_register_ability(
		'wbcom-essential/list-pages',
		array(
			'label'               => __( 'List pages', 'wbcom-essential' ),
			'description'         => __( 'Lists pages, or blog posts with post_type post, that this account may edit, newest change first, with their status, address and how many Wbcom Essential blocks each uses. Use search with words from the title to find the one the site owner means, and status trash to find removed ones for restore-post. Paged, 20 per page by default. Always find the page here first rather than guessing an ID.', 'wbcom-essential' ),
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
						'enum'    => array( 'any', 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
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

	wbcom_essential_register_ability(
		'wbcom-essential/get-page-blocks',
		array(
			'label'               => __( 'Read the blocks of a page', 'wbcom-essential' ),
			'description'         => __( 'Returns every block of a page or post built in the block editor, in order, nested blocks included, each with its path, settings and its text. The path is how update-block, insert-block, replace-text, move-block and remove-block find a block; read it again after any change, because positions move. Blocks marked editable have live-data settings update-block can change.', 'wbcom-essential' ),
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

	wbcom_essential_register_ability(
		'wbcom-essential/update-block',
		array(
			'label'               => __( 'Change a block\'s settings', 'wbcom-essential' ),
			'description'         => __( 'Changes what a live-data Wbcom Essential block shows (posts, members, groups, products and so on): how many, which ones, columns, layout. Find the block and its settings with get-page-blocks. Settings not given keep their value. The page is saved as a revision first, so Revisions in the editor undoes it. Refused while someone else is editing it. With dry_run, nothing is saved. Not for text on the page (replace-text) or the page\'s details (update-post).', 'wbcom-essential' ),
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
				) + $links,
				'required'   => array( 'post_id', 'path', 'dry_run', 'attributes', 'revision_id', 'notes', 'edit_url', 'view_url' ),
			),
			'execute_callback'    => 'wbcom_essential_ability_update_block',
			'permission_callback' => $can_edit,
			'meta'                => wbcom_essential_ability_meta( false ), // The same settings give the same page.
		)
	);

	wbcom_essential_register_ability(
		'wbcom-essential/insert-block',
		array(
			'label'               => __( 'Add a section to a page', 'wbcom-essential' ),
			'description'         => __( 'Adds one new section, a Wbcom Essential block or a block pattern (from list-components), to an existing page or post built in the block editor: at the start, at the end, or before or after the block at a path from get-page-blocks. The page is saved as a revision first, so Revisions in the editor undoes it, as does remove-block. Refused while someone else is editing it. With dry_run, nothing is saved and the reply shows the block markup.', 'wbcom-essential' ),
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
				) + $links,
				'required'   => array( 'post_id', 'position', 'path', 'dry_run', 'markup', 'revision_id', 'notes', 'edit_url', 'view_url' ),
			),
			'execute_callback'    => 'wbcom_essential_ability_insert_block',
			'permission_callback' => $can_edit,
			'meta'                => wbcom_essential_ability_meta( false, false ), // Each run adds the section again.
		)
	);

		wbcom_essential_register_ability(
		'wbcom-essential/update-post',
		array(
			'label'               => __( 'Change a page or post\'s details', 'wbcom-essential' ),
			'description'         => __( 'Changes the details of an existing page or blog post: title, web address (slug), status (publish, unpublish to draft, schedule, private), date, excerpt, featured image, categories, tags and parent page. Give only what to change; an empty excerpt, featured image 0 or an empty tag list removes it. Publishing needs an account that may publish. The page is saved as a revision first, and the reply lists the old and new value of each field, so a change can be undone by sending the old values back. Not for the page\'s content (use the block abilities) or its layout (the theme\'s page layout ability).', 'wbcom-essential' ),
			'category'            => 'wbcom-essential',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_id' => $post_id_schema,
					'dry_run' => $dry_run_schema,
				) + wbcom_essential_ai_post_fields_schema(),
				'required'             => array( 'post_id' ),
				'minProperties'        => 2,
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'post_id'     => array( 'type' => 'integer' ),
					'dry_run'     => array( 'type' => 'boolean' ),
					'changes'     => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'field' => array( 'type' => 'string' ),
								'old'   => array( 'type' => array( 'string', 'integer', 'array' ) ),
								'new'   => array( 'type' => array( 'string', 'integer', 'array' ) ),
							),
							'required'   => array( 'field', 'old', 'new' ),
						),
					),
					'revision_id' => $revision_out,
					'notes'       => $strings,
				) + $links,
				'required'   => array( 'post_id', 'dry_run', 'changes', 'revision_id', 'notes', 'edit_url', 'view_url' ),
			),
			'execute_callback'    => 'wbcom_essential_ability_update_post',
			'permission_callback' => $can_edit,
			'meta'                => wbcom_essential_ability_meta( false ),
		)
	);

	wbcom_essential_register_ability(
		'wbcom-essential/trash-post',
		array(
			'label'               => __( 'Move a page or post to the Trash', 'wbcom-essential' ),
			'description'         => __( 'Removes a page or blog post from the site by moving it to the Trash, as Move to Trash in wp-admin does. It is not deleted: wbcom-essential/restore-post brings it back, and only emptying the Trash in wp-admin deletes it. The site\'s homepage and blog page are refused; choose others in Settings > Reading first. Not for removing one section of a page: use remove-block.', 'wbcom-essential' ),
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
					'post_id'         => array( 'type' => 'integer' ),
					'title'           => array( 'type' => 'string' ),
					'previous_status' => array( 'type' => 'string' ),
					'trash_url'       => array(
						'type'        => 'string',
						'description' => __( 'The Trash in wp-admin, where it can be restored or deleted for good.', 'wbcom-essential' ),
					),
				),
				'required'   => array( 'post_id', 'title', 'previous_status', 'trash_url' ),
			),
			'execute_callback'    => 'wbcom_essential_ability_trash_post',
			'permission_callback' => $can_delete,
			'meta'                => wbcom_essential_ability_meta( false, true, true ),
		)
	);

	wbcom_essential_register_ability(
		'wbcom-essential/restore-post',
		array(
			'label'               => __( 'Restore a page or post from the Trash', 'wbcom-essential' ),
			'description'         => __( 'Brings a page or blog post back from the Trash with the status it had before (a published page comes back published if this account may publish, otherwise as a draft). Find pages in the Trash with list-pages and status trash.', 'wbcom-essential' ),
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
					'status'  => array( 'type' => 'string' ),
				) + $links,
				'required'   => array( 'post_id', 'status', 'edit_url', 'view_url' ),
			),
			'execute_callback'    => 'wbcom_essential_ability_restore_post',
			'permission_callback' => $can_delete,
			'meta'                => wbcom_essential_ability_meta( false ),
		)
	);

	$block_change = array(
		'post_id'     => array( 'type' => 'integer' ),
		'dry_run'     => array( 'type' => 'boolean' ),
		'revision_id' => $revision_out,
	) + $links;

	wbcom_essential_register_ability(
		'wbcom-essential/remove-block',
		array(
			'label'               => __( 'Remove a block from a page', 'wbcom-essential' ),
			'description'         => __( 'Removes one block (a section, heading, paragraph, image and so on, with everything inside it) from a page or post built in the block editor, found by its path from get-page-blocks. The page is saved as a revision first, so Revisions in the editor undoes it. Refused while someone else is editing the page. Not for removing the whole page: use trash-post.', 'wbcom-essential' ),
			'category'            => 'wbcom-essential',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_id' => $post_id_schema,
					'path'    => $path_schema,
					'dry_run' => $dry_run_schema,
				),
				'required'             => array( 'post_id', 'path' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => $block_change + array(
					'removed' => array(
						'type'       => 'object',
						'properties' => array(
							'name' => array( 'type' => 'string' ),
							'text' => array( 'type' => 'string' ),
						),
						'required'   => array( 'name', 'text' ),
					),
				),
				'required'   => array( 'post_id', 'dry_run', 'revision_id', 'edit_url', 'view_url', 'removed' ),
			),
			'execute_callback'    => 'wbcom_essential_ability_remove_block',
			'permission_callback' => $can_edit,
			'meta'                => wbcom_essential_ability_meta( false, false ), // Run twice, it removes the next block.
		)
	);

	wbcom_essential_register_ability(
		'wbcom-essential/move-block',
		array(
			'label'               => __( 'Move a block on a page', 'wbcom-essential' ),
			'description'         => __( 'Moves one block, with everything inside it, to the start or end of the page, or before or after another block, on a page or post built in the block editor. Paths come from get-page-blocks; read them again after a move, because positions change. The page is saved as a revision first, so Revisions in the editor undoes it.', 'wbcom-essential' ),
			'category'            => 'wbcom-essential',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_id'  => $post_id_schema,
					'path'     => $path_schema,
					'position' => array(
						'type' => 'string',
						'enum' => array( 'start', 'end', 'before', 'after' ),
					),
					'target'   => array(
						'type'        => 'string',
						'pattern'     => '^\\d+(\\.\\d+)*$',
						'description' => __( 'Needed for before and after: the path of the block to move next to.', 'wbcom-essential' ),
					),
					'dry_run'  => $dry_run_schema,
				),
				'required'             => array( 'post_id', 'path', 'position' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => $block_change + array(
					'moved' => array( 'type' => 'string' ),
				),
				'required'   => array( 'post_id', 'dry_run', 'revision_id', 'edit_url', 'view_url', 'moved' ),
			),
			'execute_callback'    => 'wbcom_essential_ability_move_block',
			'permission_callback' => $can_edit,
			'meta'                => wbcom_essential_ability_meta( false, false ),
		)
	);

	wbcom_essential_register_ability(
		'wbcom-essential/replace-text',
		array(
			'label'               => __( 'Change text on a page', 'wbcom-essential' ),
			'description'         => __( 'Replaces words on a page or post built in the block editor: every place the exact text appears, in one block (with path) or the whole page. Works for headings, paragraphs, buttons and Wbcom Essential blocks alike, and never touches HTML tags or links. Use get-page-blocks to see the current text. The page is saved as a revision first, so Revisions in the editor undoes it; with dry_run, nothing is saved and the reply says how many places would change. Not for the page title (update-post) or settings of a live-data block (update-block).', 'wbcom-essential' ),
			'category'            => 'wbcom-essential',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_id' => $post_id_schema,
					'find'    => array(
						'type'      => 'string',
						'minLength' => 2,
						'maxLength' => 2000,
					),
					'replace' => array(
						'type'      => 'string',
						'maxLength' => 2000,
					),
					'path'    => $path_schema,
					'dry_run' => $dry_run_schema,
				),
				'required'             => array( 'post_id', 'find', 'replace' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => $block_change + array(
					'replaced' => array( 'type' => 'integer' ),
				),
				'required'   => array( 'post_id', 'dry_run', 'revision_id', 'edit_url', 'view_url', 'replaced' ),
			),
			'execute_callback'    => 'wbcom_essential_ability_replace_text',
			'permission_callback' => $can_edit,
			'meta'                => wbcom_essential_ability_meta( false ), // The text is gone after the first run.
		)
	);

	wbcom_essential_register_ability(
		'wbcom-essential/list-media',
		array(
			'label'               => __( 'Find images in the Media Library', 'wbcom-essential' ),
			'description'         => __( 'Lists images in the Media Library, newest first, with their ID, title, alt text and size, optionally searched by words in the title, caption or alt text. Use an ID as a featured image (compose-page, update-post) or in an image block. Paged, 20 per page by default.', 'wbcom-essential' ),
			'category'            => 'wbcom-essential',
			'input_schema'        => array(
				'type'                 => 'object',
				'default'              => array(),
				'properties'           => array(
					'search'   => array( 'type' => 'string' ),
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
					'total'  => array( 'type' => 'integer' ),
					'images' => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'id'     => array( 'type' => 'integer' ),
								'title'  => array( 'type' => 'string' ),
								'alt'    => array( 'type' => 'string' ),
								'url'    => array( 'type' => 'string' ),
								'width'  => array( 'type' => 'integer' ),
								'height' => array( 'type' => 'integer' ),
							),
							'required'   => array( 'id', 'title', 'alt', 'url', 'width', 'height' ),
						),
					),
				),
				'required'   => array( 'total', 'images' ),
			),
			'execute_callback'    => 'wbcom_essential_ability_list_media',
			'permission_callback' => static function () {
				return current_user_can( 'upload_files' );
			},
			'meta'                => wbcom_essential_ability_meta( true ),
		)
	);
}

/**
 * Input schema of the fields of a page or post, shared by compose-page and update-post.
 *
 * @return array<string, array<string, mixed>>
 */
function wbcom_essential_ai_post_fields_schema() {
	return array(
		'title'          => array(
			'type'      => 'string',
			'maxLength' => 200,
		),
		'slug'           => array(
			'type'        => 'string',
			'maxLength'   => 200,
			'description' => __( 'The last part of its web address. Empty makes one from the title.', 'wbcom-essential' ),
		),
		'status'         => array(
			'type'        => 'string',
			'enum'        => array( 'draft', 'pending', 'publish', 'future', 'private' ),
			'description' => __( 'draft (not public), pending (waiting for review), publish (public now), future (public at date) or private (only logged-in editors). publish, future and private need an account that may publish.', 'wbcom-essential' ),
		),
		'date'           => array(
			'type'        => 'string',
			'description' => __( 'Publish date and time in the site timezone, for example 2027-01-15 09:00. Needed for status future.', 'wbcom-essential' ),
		),
		'excerpt'        => array(
			'type'        => 'string',
			'maxLength'   => 2000,
			'description' => __( 'Short summary shown in blog lists and search results. Empty removes it.', 'wbcom-essential' ),
		),
		'featured_image' => array(
			'type'        => 'integer',
			'minimum'     => 0,
			'description' => __( 'Image ID from wbcom-essential/list-media. 0 removes it.', 'wbcom-essential' ),
		),
		'categories'     => array(
			'type'        => 'array',
			'maxItems'    => 20,
			'items'       => array( 'type' => array( 'string', 'integer' ) ),
			'description' => __( 'Blog posts: category names or IDs; this list replaces the current one. An empty list puts the post in the default category.', 'wbcom-essential' ),
		),
		'tags'           => array(
			'type'        => 'array',
			'maxItems'    => 40,
			'items'       => array( 'type' => 'string' ),
			'description' => __( 'Blog posts: tag names; new ones are created. This list replaces the current one; an empty list removes all tags.', 'wbcom-essential' ),
		),
		'parent'         => array(
			'type'        => 'integer',
			'minimum'     => 0,
			'description' => __( 'Pages: the page this one sits under. 0 makes it a top-level page.', 'wbcom-essential' ),
		),
	);
}

/**
 * Edit and view links of a page or post: a preview link until it is public.
 *
 * @param int $post_id Post ID.
 * @return array{edit_url: string, view_url: string}
 */
function wbcom_essential_ai_post_links( $post_id ) {
	$post = get_post( $post_id );
	return array(
		'edit_url' => (string) get_edit_post_link( $post_id, 'raw' ),
		'view_url' => $post && 'publish' === $post->post_status ? (string) get_permalink( $post ) : (string) get_preview_post_link( $post ),
	);
}

/**
 * Check and clean the given page or post fields. Returns what to save, or why it cannot be saved, so nothing is
 * half-saved.
 *
 * @param string               $type  Post type.
 * @param array<string, mixed> $input Ability input.
 * @param WP_Post|null         $post  The post being changed, or null for a new one.
 * @param array<int, string>   $notes Notes for the reply.
 * @return array{args: array<string, mixed>, terms: array<string, array<int, int|string>>, thumbnail: int|null}|WP_Error
 */
function wbcom_essential_ai_post_fields( $type, $input, $post, &$notes ) {
	$object = get_post_type_object( $type );
	$args   = array();
	$terms  = array();
	$thumb  = null;
	$fail   = static fn( $code, $message, $data = array() ) => new WP_Error( $code, $message, array( 'status' => 400 ) + $data );

	if ( isset( $input['title'] ) ) {
		$args['post_title'] = sanitize_text_field( (string) $input['title'] );
	}
	if ( isset( $input['slug'] ) ) {
		$args['post_name'] = sanitize_title( (string) $input['slug'] );
	}
	if ( isset( $input['excerpt'] ) ) {
		$args['post_excerpt'] = sanitize_textarea_field( (string) $input['excerpt'] );
	}
	if ( isset( $input['status'] ) ) {
		$status = (string) $input['status'];
		if ( in_array( $status, array( 'publish', 'future', 'private' ), true ) && ! current_user_can( $object->cap->publish_posts ) ) {
			return new WP_Error( 'cannot_publish', __( 'This account may only save drafts or send them for review (status pending). Ask an editor or administrator to publish.', 'wbcom-essential' ), array( 'status' => 403 ) );
		}
		$args['post_status'] = $status;
	}
	if ( isset( $input['date'] ) && '' !== (string) $input['date'] ) {
		$date = date_create_immutable( (string) $input['date'], wp_timezone() );
		if ( ! $date ) {
			return $fail( 'invalid_date', __( 'Use a date like 2027-01-15 09:00.', 'wbcom-essential' ) );
		}
		$args['post_date']     = $date->format( 'Y-m-d H:i:s' );
		$args['post_date_gmt'] = get_gmt_from_date( $args['post_date'] );
		$args['edit_date']     = true;
	}
	if ( 'future' === ( $args['post_status'] ?? '' ) && ( empty( $args['post_date_gmt'] ) || strtotime( $args['post_date_gmt'] . ' UTC' ) <= time() ) ) {
		return $fail( 'date_required', __( 'Give a date in the future to schedule it, or use status publish to publish now.', 'wbcom-essential' ) );
	}
	if ( isset( $input['featured_image'] ) ) {
		$thumb = absint( $input['featured_image'] );
		if ( ! post_type_supports( $type, 'thumbnail' ) ) {
			return $fail( 'no_featured_image', __( 'This content type has no featured image.', 'wbcom-essential' ) );
		}
		if ( $thumb && ! wp_attachment_is_image( $thumb ) ) {
			return $fail( 'not_an_image', __( 'That ID is not an image in the Media Library. Find images with wbcom-essential/list-media.', 'wbcom-essential' ) );
		}
	}
	if ( isset( $input['parent'] ) ) {
		$parent = absint( $input['parent'] );
		if ( ! is_post_type_hierarchical( $type ) ) {
			return $fail( 'no_parent', __( 'Only pages can sit under another page.', 'wbcom-essential' ) );
		}
		if ( $parent && ( get_post_type( $parent ) !== $type || ( $post && $post->ID === $parent ) ) ) {
			return $fail( 'invalid_parent', __( 'The parent must be another page of the same type.', 'wbcom-essential' ) );
		}
		$args['post_parent'] = $parent;
	}

	$taxonomies = get_object_taxonomies( $type );
	if ( isset( $input['categories'] ) ) {
		if ( ! in_array( 'category', $taxonomies, true ) ) {
			return $fail( 'no_categories', __( 'This content type has no categories.', 'wbcom-essential' ) );
		}
		$ids     = array();
		$unknown = array();
		foreach ( (array) $input['categories'] as $category ) {
			$term = is_int( $category ) ? get_term( $category, 'category' ) : ( get_term_by( 'name', (string) $category, 'category' ) ?: get_term_by( 'slug', sanitize_title( (string) $category ), 'category' ) );
			if ( $term instanceof WP_Term ) {
				$ids[] = $term->term_id;
			} elseif ( is_string( $category ) && current_user_can( get_taxonomy( 'category' )->cap->edit_terms ) ) {
				$ids[] = $category; // Created after the checks pass, so nothing is half-saved.
			} else {
				$unknown[] = (string) $category;
			}
		}
		if ( $unknown ) {
			return $fail(
				'unknown_categories',
				/* translators: %s: comma-separated category names. */
				sprintf( __( 'These categories do not exist and this account may not create them: %s. Pick from the existing ones.', 'wbcom-essential' ), implode( ', ', $unknown ) ),
				array(
					'choices' => get_terms(
						array(
							'taxonomy'   => 'category',
							'hide_empty' => false,
							'fields'     => 'names',
							'number'     => 50,
						)
					),
				)
			);
		}
		$terms['category'] = $ids;
	}
	if ( isset( $input['tags'] ) ) {
		if ( ! in_array( 'post_tag', $taxonomies, true ) ) {
			return $fail( 'no_tags', __( 'This content type has no tags.', 'wbcom-essential' ) );
		}
		$terms['post_tag'] = array_map( 'sanitize_text_field', (array) $input['tags'] );
	}
	foreach ( array_keys( $terms ) as $taxonomy ) {
		if ( ! current_user_can( get_taxonomy( $taxonomy )->cap->assign_terms ) ) {
			return new WP_Error( 'cannot_assign_terms', __( 'This account may not change categories or tags.', 'wbcom-essential' ), array( 'status' => 403 ) );
		}
	}
	if ( isset( $args['post_excerpt'] ) && ! post_type_supports( $type, 'excerpt' ) ) {
		$notes[] = __( 'This content type does not show an excerpt, but it was saved.', 'wbcom-essential' );
	}
	return array(
		'args'      => $args,
		'terms'     => $terms,
		'thumbnail' => $thumb,
	);
}

/**
 * Save the featured image and terms checked by wbcom_essential_ai_post_fields().
 *
 * @param int                                                                      $post_id Post ID.
 * @param array{terms: array<string, array<int, int|string>>, thumbnail: int|null} $fields  Checked fields.
 * @param array<int, string>                                                       $notes   Notes for the reply.
 * @return void
 */
function wbcom_essential_ai_save_post_extras( $post_id, $fields, &$notes ) {
	if ( null !== $fields['thumbnail'] ) {
		if ( $fields['thumbnail'] ) {
			set_post_thumbnail( $post_id, $fields['thumbnail'] );
		} else {
			delete_post_thumbnail( $post_id );
		}
	}
	foreach ( $fields['terms'] as $taxonomy => $values ) {
		if ( 'category' === $taxonomy ) {
			foreach ( $values as $i => $value ) {
				if ( is_string( $value ) ) {
					$made         = wp_insert_term( $value, 'category' );
					$values[ $i ] = is_wp_error( $made ) ? (int) $made->get_error_data( 'term_exists' ) : (int) $made['term_id'];
					/* translators: %s: category name. */
					$notes[] = sprintf( __( 'Created the category "%s".', 'wbcom-essential' ), $value );
				}
			}
			$values = array_filter( array_map( 'intval', $values ) );
		}
		wp_set_post_terms( $post_id, $values, $taxonomy );
	}
}

/**
 * A readable snapshot of the fields update-post can change, for its old and new values.
 *
 * @param WP_Post $post Post.
 * @return array<string, mixed>
 */
function wbcom_essential_ai_post_snapshot( $post ) {
	$names = static fn( $taxonomy ) => is_object_in_taxonomy( $post->post_type, $taxonomy ) ? wp_get_post_terms( $post->ID, $taxonomy, array( 'fields' => 'names' ) ) : array();
	return array(
		'title'          => $post->post_title,
		'slug'           => $post->post_name,
		'status'         => $post->post_status,
		'date'           => $post->post_date,
		'excerpt'        => $post->post_excerpt,
		'featured_image' => (int) get_post_thumbnail_id( $post ),
		'categories'     => $names( 'category' ),
		'tags'           => $names( 'post_tag' ),
		'parent'         => (int) $post->post_parent,
	);
}

/**
 * Take the block at a get-page-blocks path out of a block list.
 *
 * @param array<int, array<string, mixed>> $blocks Parsed blocks.
 * @param string                           $path   Dotted path.
 * @return array{0: array<int, array<string, mixed>>, 1: array<string, mixed>}|null New list and the block, or null.
 */
function wbcom_essential_ai_take_at( $blocks, $path ) {
	$indexes = array_map( 'intval', explode( '.', $path ) );
	$last    = array_pop( $indexes );
	$list    = &$blocks;
	$parent  = null;
	foreach ( $indexes as $index ) {
		$real = wbcom_essential_ai_real_keys( $list );
		if ( ! isset( $real[ $index ] ) ) {
			return null;
		}
		$parent = &$list[ $real[ $index ] ];
		$list   = &$parent['innerBlocks'];
	}
	$real = wbcom_essential_ai_real_keys( $list );
	if ( ! isset( $real[ $last ] ) ) {
		return null;
	}
	$key   = $real[ $last ];
	$taken = $list[ $key ];
	if ( null === $parent ) {
		// Top level: drop the blank-line entry after it too, so no gap is left behind.
		$gap = isset( $list[ $key + 1 ] ) && empty( $list[ $key + 1 ]['blockName'] ) && '' === trim( (string) $list[ $key + 1 ]['innerHTML'] );
		array_splice( $list, $key, $gap ? 2 : 1 );
	} else {
		// Inside a block: drop its null marker in innerContent, and the whitespace before it.
		array_splice( $list, $last, 1 );
		$marker = array_keys( $parent['innerContent'], null, true )[ $last ];
		$space  = $marker > 0 && is_string( $parent['innerContent'][ $marker - 1 ] ) && '' === trim( $parent['innerContent'][ $marker - 1 ] );
		array_splice( $parent['innerContent'], $space ? $marker - 1 : $marker, $space ? 2 : 1 );
	}
	unset( $list, $parent );
	return array( $blocks, $taken );
}

/**
 * Replace text in a block and the blocks inside it: in its text (never inside HTML tags) and in its string settings.
 *
 * @param array<string, mixed> $block   Parsed block.
 * @param string               $find    Text to find.
 * @param string               $replace New text.
 * @return array{0: array<string, mixed>, 1: int} The block and how many places in its text changed.
 */
function wbcom_essential_ai_replace_in_block( $block, $find, $replace ) {
	// Text in markup is escaped (a & on the page is &amp; in the HTML), so look for both spellings.
	$in_html  = static function ( string $html ) use ( $find, $replace ): array {
		$hits  = 0;
		$parts = preg_split( '/(<[^>]*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
		foreach ( $parts as $i => $part ) {
			if ( '' !== $part && '<' !== $part[0] ) {
				$parts[ $i ] = str_replace( array( $find, esc_html( $find ) ), esc_html( $replace ), $part, $n );
				$hits       += $n;
			}
		}
		return array( implode( '', $parts ), $hits );
	};
	$in_attrs = static function ( $value ) use ( &$in_attrs, $find, $replace ) {
		if ( is_string( $value ) ) {
			return str_replace( $find, $replace, $value );
		}
		return is_array( $value ) ? array_map( $in_attrs, $value ) : $value;
	};
	$attr_hits          = substr_count( (string) wp_json_encode( $block['attrs'] ), trim( (string) wp_json_encode( $find ), '"' ) ); // Both sides encoded alike.
	$html_hits          = 0;
	$block['attrs']     = $in_attrs( (array) $block['attrs'] );
	$block['innerHTML'] = $in_html( (string) $block['innerHTML'] )[0]; // innerContent holds the same text.
	foreach ( $block['innerContent'] as $i => $chunk ) {
		if ( is_string( $chunk ) ) {
			list( $block['innerContent'][ $i ], $n ) = $in_html( $chunk );
			$html_hits                              += $n;
		}
	}
	$count = max( $html_hits, $attr_hits ); // The same words can sit in both a setting and the markup.
	foreach ( $block['innerBlocks'] as $i => $inner ) {
		list( $block['innerBlocks'][ $i ], $n ) = wbcom_essential_ai_replace_in_block( $inner, $find, $replace );
		$count                                 += $n;
	}
	return array( $block, $count );
}

/**
 * Array keys of the real blocks in a parsed list, skipping the blank freeform entries between them.
 *
 * @param array<int, array<string, mixed>> $blocks Parsed blocks.
 * @return int[]
 */
function wbcom_essential_ai_real_keys( $blocks ) {
	return array_keys( array_filter( $blocks, static fn( $b ) => ! empty( $b['blockName'] ) ) );
}

/**
 * Post types an agent may read and change blocks in: the ones edited in the block editor (wp_* types such as
 * templates and navigation are left out).
 *
 * @return string[]
 */
function wbcom_essential_ai_block_post_types() {
	// wp_check_post_lock() and, before WordPress 7.2, use_block_editor_for_post_type() live in this admin file,
	// which REST and MCP requests do not load. Guard on the function that is always admin-only.
	if ( ! function_exists( 'wp_check_post_lock' ) ) {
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
		$real = wbcom_essential_ai_real_keys( $list );
		if ( ! isset( $real[ $index ] ) ) {
			return null;
		}
		$parent = &$list[ $real[ $index ] ];
		$list   = &$parent['innerBlocks'];
	}
	$real = wbcom_essential_ai_real_keys( $list );
	if ( ! isset( $real[ $last ] ) ) {
		return null;
	}
	$after = 'after' === $where;
	if ( null === $parent ) {
		// Top level: blank lines between blocks are freeform entries, as parse_blocks() reads them.
		$gap   = parse_blocks( "\n\n" )[0];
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
	$type    = (string) ( $input['post_type'] ?? 'page' );
	if ( 'blocks' !== $builder ) {
		return new WP_Error( 'not_supported_yet', __( 'Composing Elementor pages is not supported yet. Use builder "blocks".', 'wbcom-essential' ), array( 'status' => 400 ) );
	}
	if ( ! in_array( $type, wbcom_essential_ai_block_post_types(), true ) ) {
		return new WP_Error( 'not_block_editor', __( 'This content is not edited in the block editor.', 'wbcom-essential' ), array( 'status' => 400 ) );
	}

	$blocks   = array();
	$skipped  = array();
	$notes    = array();
	$sections = (array) ( $input['sections'] ?? array() );
	foreach ( $sections as $section ) {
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
	if ( $sections && ! $blocks ) {
		return new WP_Error(
			'nothing_to_compose',
			__( 'No section could be composed, so nothing was created.', 'wbcom-essential' ),
			array(
				'status'  => 400,
				'skipped' => $skipped,
			)
		);
	}

	$field_notes = array();
	$fields      = wbcom_essential_ai_post_fields( $type, $input, null, $field_notes );
	if ( is_wp_error( $fields ) ) {
		return $fields;
	}
	$post_id = wp_insert_post(
		wp_slash(
			$fields['args'] + array(
				'post_type'    => $type,
				'post_status'  => 'draft',
				'post_content' => implode( "\n\n", $blocks ),
			)
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}
	wbcom_essential_ai_save_post_extras( $post_id, $fields, $field_notes );
	foreach ( $field_notes as $note ) {
		$notes[] = array(
			'component' => '',
			'note'      => $note,
		);
	}

	// The theme owns layout: it declares add_theme_support( 'wbcom-page-layout', array( 'apply' => '<ability id>' ) ).
	$layout         = $input['layout'] ?? ( 'page' === $type && $blocks ? 'landing' : null );
	$layout_applied = false;
	$support        = get_theme_support( 'wbcom-page-layout' );
	$support        = is_array( $support ) && isset( $support[0] ) && is_array( $support[0] ) ? $support[0] : $support;
	$apply          = null !== $layout && is_array( $support ) && ! empty( $support['apply'] ) ? wp_get_ability( (string) $support['apply'] ) : null;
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
		'post_type'      => $type,
		'status'         => (string) get_post_status( $post_id ),
		'builder'        => $builder,
		'layout_applied' => $layout_applied,
		'skipped'        => $skipped,
		'notes'          => $notes,
	) + wbcom_essential_ai_post_links( $post_id );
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
			'text'       => html_entity_decode( wp_html_excerpt( trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $block['innerHTML'] ) ) ), 120, '...' ), ENT_QUOTES | ENT_HTML5 ),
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
		$real = wbcom_essential_ai_real_keys( $list );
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
	) + wbcom_essential_ai_post_links( $post->ID );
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
	) + wbcom_essential_ai_post_links( $post->ID );
}

/**
 * Execute wbcom-essential/update-post.
 *
 * @param array<string, mixed> $input Input.
 * @return array<string, mixed>|WP_Error
 */
function wbcom_essential_ability_update_post( $input = array() ) {
	$dry_run = ! empty( $input['dry_run'] );
	$post    = wbcom_essential_ai_block_post( $input['post_id'], ! $dry_run );
	if ( is_wp_error( $post ) ) {
		return $post;
	}
	if ( 'trash' === $post->post_status ) {
		return new WP_Error( 'in_trash', __( 'This is in the Trash. Bring it back with wbcom-essential/restore-post first.', 'wbcom-essential' ), array( 'status' => 400 ) );
	}
	$notes  = array();
	$fields = wbcom_essential_ai_post_fields( $post->post_type, $input, $post, $notes );
	if ( is_wp_error( $fields ) ) {
		return $fields;
	}
	$given    = array_keys( array_intersect_key( wbcom_essential_ai_post_fields_schema(), $input ) );
	$old      = wbcom_essential_ai_post_snapshot( $post );
	$revision = 0;
	if ( ! $dry_run ) {
		$revision = wp_save_post_revision( $post->ID );
		if ( ! $revision && wp_revisions_enabled( $post ) ) {
			$revision = key( wp_get_post_revisions( $post->ID, array( 'posts_per_page' => 1 ) ) );
		}
		if ( $fields['args'] ) {
			$updated = wp_update_post( wp_slash( array( 'ID' => $post->ID ) + $fields['args'] ), true );
			if ( is_wp_error( $updated ) ) {
				return $updated;
			}
		}
		wbcom_essential_ai_save_post_extras( $post->ID, $fields, $notes );
		$new = wbcom_essential_ai_post_snapshot( get_post( $post->ID ) );
	} else {
		$new = array_merge( $old, array_intersect_key( $input, array_flip( $given ) ) );
	}
	$changes = array();
	foreach ( $given as $field ) {
		$changes[] = array(
			'field' => $field,
			'old'   => $old[ $field ],
			'new'   => $new[ $field ],
		);
	}
	return array(
		'post_id'     => $post->ID,
		'dry_run'     => $dry_run,
		'changes'     => $changes,
		'revision_id' => (int) $revision,
		'notes'       => $notes,
	) + wbcom_essential_ai_post_links( $post->ID );
}

/**
 * Execute wbcom-essential/trash-post.
 *
 * @param array<string, mixed> $input Input.
 * @return array<string, mixed>|WP_Error
 */
function wbcom_essential_ability_trash_post( $input = array() ) {
	$post = wbcom_essential_ai_block_post( $input['post_id'], true );
	if ( is_wp_error( $post ) ) {
		return $post;
	}
	if ( in_array( $post->ID, array( (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ) ), true ) ) {
		return new WP_Error( 'site_page', __( 'This is the site\'s homepage or blog page. Choose another one in Settings > Reading before removing it.', 'wbcom-essential' ), array( 'status' => 400 ) );
	}
	$previous = 'trash' === $post->post_status ? (string) get_post_meta( $post->ID, '_wp_trash_meta_status', true ) : $post->post_status;
	if ( 'trash' !== $post->post_status && ! wp_trash_post( $post->ID ) ) {
		return new WP_Error( 'trash_failed', __( 'WordPress could not move it to the Trash.', 'wbcom-essential' ), array( 'status' => 500 ) );
	}
	return array(
		'post_id'         => $post->ID,
		'title'           => $post->post_title,
		'previous_status' => $previous,
		'trash_url'       => admin_url( 'edit.php?post_status=trash&post_type=' . $post->post_type ),
	);
}

/**
 * Execute wbcom-essential/restore-post: back with its earlier status, as far as this account may publish.
 *
 * @param array<string, mixed> $input Input.
 * @return array<string, mixed>|WP_Error
 */
function wbcom_essential_ability_restore_post( $input = array() ) {
	$post = get_post( (int) $input['post_id'] );
	if ( ! $post || 'trash' !== $post->post_status ) {
		return new WP_Error( 'not_in_trash', __( 'Nothing with that ID is in the Trash. List the Trash with list-pages and status trash.', 'wbcom-essential' ), array( 'status' => 404 ) );
	}
	$publish = current_user_can( get_post_type_object( $post->post_type )->cap->publish_posts );
	$restore = static fn( $status, $id, $previous ) => $publish || ! in_array( $previous, array( 'publish', 'future', 'private' ), true ) ? $previous : 'draft';
	add_filter( 'wp_untrash_post_status', $restore, 10, 3 );
	$done = wp_untrash_post( $post->ID );
	remove_filter( 'wp_untrash_post_status', $restore, 10 );
	if ( ! $done ) {
		return new WP_Error( 'restore_failed', __( 'WordPress could not restore it.', 'wbcom-essential' ), array( 'status' => 500 ) );
	}
	return array(
		'post_id' => $post->ID,
		'status'  => (string) get_post_status( $post->ID ),
	) + wbcom_essential_ai_post_links( $post->ID );
}

/**
 * Save changed blocks of a post (revision first) unless it is a dry run, and build the shared reply.
 *
 * @param WP_Post                          $post    Post.
 * @param array<int, array<string, mixed>> $blocks  New block list.
 * @param bool                             $dry_run Whether to save nothing.
 * @param array<string, mixed>             $extra   Ability-specific reply fields.
 * @return array<string, mixed>|WP_Error
 */
function wbcom_essential_ai_save_blocks( $post, $blocks, $dry_run, $extra ) {
	$revision = $dry_run ? 0 : wbcom_essential_ai_save_content( $post, serialize_blocks( $blocks ) );
	if ( is_wp_error( $revision ) ) {
		return $revision;
	}
	return array(
		'post_id'     => $post->ID,
		'dry_run'     => $dry_run,
		'revision_id' => $revision,
	) + $extra + wbcom_essential_ai_post_links( $post->ID );
}

/**
 * Execute wbcom-essential/remove-block.
 *
 * @param array<string, mixed> $input Input.
 * @return array<string, mixed>|WP_Error
 */
function wbcom_essential_ability_remove_block( $input = array() ) {
	$dry_run = ! empty( $input['dry_run'] );
	$post    = wbcom_essential_ai_block_post( $input['post_id'], ! $dry_run );
	if ( is_wp_error( $post ) ) {
		return $post;
	}
	$taken = wbcom_essential_ai_take_at( parse_blocks( $post->post_content ), (string) $input['path'] );
	if ( null === $taken ) {
		return new WP_Error( 'no_block', __( 'No block at that path. Read the paths with wbcom-essential/get-page-blocks.', 'wbcom-essential' ), array( 'status' => 404 ) );
	}
	$removed = wbcom_essential_ai_block_list( array( $taken[1] ) )[0];
	return wbcom_essential_ai_save_blocks(
		$post,
		$taken[0],
		$dry_run,
		array(
			'removed' => array(
				'name' => $removed['name'],
				'text' => $removed['text'],
			),
		)
	);
}

/**
 * Execute wbcom-essential/move-block.
 *
 * @param array<string, mixed> $input Input.
 * @return array<string, mixed>|WP_Error
 */
function wbcom_essential_ability_move_block( $input = array() ) {
	$dry_run  = ! empty( $input['dry_run'] );
	$path     = (string) $input['path'];
	$target   = (string) ( $input['target'] ?? '' );
	$position = (string) $input['position'];
	$post     = wbcom_essential_ai_block_post( $input['post_id'], ! $dry_run );
	if ( is_wp_error( $post ) ) {
		return $post;
	}
	$next_to = in_array( $position, array( 'before', 'after' ), true );
	if ( $next_to && '' === $target ) {
		return new WP_Error( 'target_required', __( 'Give the path of the block to move it next to.', 'wbcom-essential' ), array( 'status' => 400 ) );
	}
	if ( $next_to && ( $target === $path || 0 === strpos( $target . '.', $path . '.' ) ) ) {
		return new WP_Error( 'inside_itself', __( 'A block cannot move next to itself or into its own inner blocks.', 'wbcom-essential' ), array( 'status' => 400 ) );
	}
	$taken = wbcom_essential_ai_take_at( parse_blocks( $post->post_content ), $path );
	if ( null === $taken ) {
		return new WP_Error( 'no_block', __( 'No block at that path. Read the paths with wbcom-essential/get-page-blocks.', 'wbcom-essential' ), array( 'status' => 404 ) );
	}
	if ( $next_to ) {
		// Taking the block out shifts later siblings up by one, so the target path may need to follow.
		$from  = array_map( 'intval', explode( '.', $path ) );
		$to    = array_map( 'intval', explode( '.', $target ) );
		$depth = count( $from ) - 1;
		if ( count( $to ) > $depth && array_slice( $to, 0, $depth ) === array_slice( $from, 0, $depth ) && $to[ $depth ] > $from[ $depth ] ) {
			--$to[ $depth ];
		}
		$blocks = wbcom_essential_ai_insert_at( $taken[0], implode( '.', $to ), $position, array( $taken[1] ) );
		if ( null === $blocks ) {
			return new WP_Error( 'no_block', __( 'No block at the target path. Read the paths with wbcom-essential/get-page-blocks.', 'wbcom-essential' ), array( 'status' => 404 ) );
		}
	} else {
		$gap    = parse_blocks( "\n\n" ); // The blank line parse_blocks() keeps between top-level blocks.
		$blocks = 'start' === $position ? array_merge( array( $taken[1] ), $gap, $taken[0] ) : array_merge( $taken[0], $gap, array( $taken[1] ) );
	}
	return wbcom_essential_ai_save_blocks( $post, $blocks, $dry_run, array( 'moved' => (string) $taken[1]['blockName'] ) );
}

/**
 * Execute wbcom-essential/replace-text.
 *
 * @param array<string, mixed> $input Input.
 * @return array<string, mixed>|WP_Error
 */
function wbcom_essential_ability_replace_text( $input = array() ) {
	$dry_run = ! empty( $input['dry_run'] );
	$post    = wbcom_essential_ai_block_post( $input['post_id'], ! $dry_run );
	if ( is_wp_error( $post ) ) {
		return $post;
	}
	$find    = (string) $input['find'];
	$replace = sanitize_text_field( (string) $input['replace'] );
	$path    = (string) ( $input['path'] ?? '' );
	$blocks  = parse_blocks( $post->post_content );
	$count   = 0;
	if ( '' === $path ) {
		foreach ( $blocks as $i => $block ) {
			if ( ! empty( $block['blockName'] ) ) {
				list( $blocks[ $i ], $n ) = wbcom_essential_ai_replace_in_block( $block, $find, $replace );
				$count                   += $n;
			}
		}
	} else {
		$list   = &$blocks;
		$target = null;
		foreach ( explode( '.', $path ) as $index ) {
			$real = wbcom_essential_ai_real_keys( $list );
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
		list( $target, $count ) = wbcom_essential_ai_replace_in_block( $target, $find, $replace );
		unset( $target );
	}
	if ( ! $count ) {
		return new WP_Error( 'text_not_found', __( 'That exact text is not on the page. Read the current text with wbcom-essential/get-page-blocks.', 'wbcom-essential' ), array( 'status' => 404 ) );
	}
	return wbcom_essential_ai_save_blocks( $post, $blocks, $dry_run, array( 'replaced' => $count ) );
}

/**
 * Execute wbcom-essential/list-media.
 *
 * @param array<string, mixed> $input Input.
 * @return array{total: int, images: array<int, array<string, mixed>>}
 */
function wbcom_essential_ability_list_media( $input = array() ) {
	$query  = new WP_Query(
		array(
			'post_type'              => 'attachment',
			'post_status'            => 'inherit',
			'post_mime_type'         => 'image',
			's'                      => (string) ( $input['search'] ?? '' ),
			'paged'                  => (int) ( $input['page'] ?? 1 ),
			'posts_per_page'         => (int) ( $input['per_page'] ?? 20 ),
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'update_post_term_cache' => false,
		)
	);
	$images = array();
	foreach ( $query->posts as $image ) {
		$meta     = wp_get_attachment_metadata( $image->ID );
		$images[] = array(
			'id'     => $image->ID,
			'title'  => $image->post_title,
			'alt'    => (string) get_post_meta( $image->ID, '_wp_attachment_image_alt', true ),
			'url'    => (string) wp_get_attachment_image_url( $image->ID, 'medium' ),
			'width'  => (int) ( $meta['width'] ?? 0 ),
			'height' => (int) ( $meta['height'] ?? 0 ),
		);
	}
	return array(
		'total'  => (int) $query->found_posts,
		'images' => $images,
	);
}
