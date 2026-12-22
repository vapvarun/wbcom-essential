<?php
/**
 * Blog Index Layout Settings.
 *
 * Registers the global option, section configurator, and admin settings
 * for blog archive / index page layouts (Grid, List, Magazine, Newspaper).
 *
 * @package    Wbcom_Essential
 * @subpackage Wbcom_Essential/includes/blog-index
 * @since      4.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Wbcom_Blog_Index_Settings
 */
class Wbcom_Blog_Index_Settings {

	/**
	 * Post details shown on cards until the owner saves the setting.
	 *
	 * @var string[]
	 */
	const POST_META_DEFAULT = array( 'category', 'author', 'date' );

	/**
	 * Default sections per layout.
	 *
	 * @var array
	 */
	private static $layout_defaults = array();

	/**
	 * Initialize hooks.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_settings_js' ) );
	}

	/**
	 * Blog layouts, in display order. The empty key keeps the theme's own blog.
	 *
	 * @return array<string,array{label:string,desc:string}> Slug => label and short description.
	 */
	public static function layout_choices() {
		return array(
			''          => array(
				'label' => __( 'Theme default', 'wbcom-essential' ),
				'desc'  => __( 'Your theme decides', 'wbcom-essential' ),
			),
			'grid'      => array(
				'label' => __( 'Grid', 'wbcom-essential' ),
				'desc'  => __( 'Cards in columns', 'wbcom-essential' ),
			),
			'list'      => array(
				'label' => __( 'List', 'wbcom-essential' ),
				'desc'  => __( 'Horizontal cards', 'wbcom-essential' ),
			),
			'magazine'  => array(
				'label' => __( 'Magazine', 'wbcom-essential' ),
				'desc'  => __( 'Category sections', 'wbcom-essential' ),
			),
			'newspaper' => array(
				'label' => __( 'Newspaper', 'wbcom-essential' ),
				'desc'  => __( 'Ticker, slider and sections', 'wbcom-essential' ),
			),
		);
	}

	/**
	 * Section display styles.
	 *
	 * @return array
	 */
	public static function get_display_types() {
		return array(
			'posts_type1' => __( 'Hero + Sidebar', 'wbcom-essential' ),
			'posts_type2' => __( 'Featured + List', 'wbcom-essential' ),
			'posts_type3' => __( 'Grid (Columns)', 'wbcom-essential' ),
			'posts_type4' => __( 'Side by Side', 'wbcom-essential' ),
			'posts_type5' => __( 'Hero + Text Sidebar', 'wbcom-essential' ),
			'posts_type6' => __( 'Magazine (1+3+Rest)', 'wbcom-essential' ),
			'posts_type7' => __( 'Two Featured + List', 'wbcom-essential' ),
		);
	}

	/**
	 * Get layout defaults.
	 *
	 * @return array
	 */
	public static function get_layout_defaults() {
		if ( empty( self::$layout_defaults ) ) {
			self::$layout_defaults = array(
				'magazine'  => array(
					array(
						'title'        => __( 'Featured', 'wbcom-essential' ),
						'category'     => '',
						'display_type' => 'posts_type1',
						'posts_count'  => 5,
					),
					array(
						'title'        => '',
						'category'     => '',
						'display_type' => 'posts_type3',
						'posts_count'  => 6,
					),
					array(
						'title'        => '',
						'category'     => '',
						'display_type' => 'posts_type4',
						'posts_count'  => 4,
					),
					array(
						'title'        => '',
						'category'     => '',
						'display_type' => 'posts_type6',
						'posts_count'  => 5,
					),
				),
				'newspaper' => array(
					array(
						'title'        => '',
						'category'     => '',
						'display_type' => 'posts_type3',
						'posts_count'  => 6,
					),
					array(
						'title'        => '',
						'category'     => '',
						'display_type' => 'posts_type5',
						'posts_count'  => 5,
					),
					array(
						'title'        => '',
						'category'     => '',
						'display_type' => 'posts_type7',
						'posts_count'  => 6,
					),
					array(
						'title'        => '',
						'category'     => '',
						'display_type' => 'posts_type4',
						'posts_count'  => 4,
					),
				),
			);
		}
		return self::$layout_defaults;
	}

	/**
	 * Register global settings.
	 */
	public function register_settings() {
		register_setting(
			'wbcom_essential_blog',
			'wbcom_essential_blog_index_layout',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_layout_choice' ),
				'default'           => '',
			)
		);

		register_setting(
			'wbcom_essential_blog',
			'wbcom_essential_blog_posts_per_page',
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
				'default'           => 0,
			)
		);

		register_setting(
			'wbcom_essential_blog',
			'wbcom_essential_blog_show_ticker',
			array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
				'default'           => true,
			)
		);

		register_setting(
			'wbcom_essential_blog',
			'wbcom_essential_blog_show_category_nav',
			array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
				'default'           => true,
			)
		);

		register_setting(
			'wbcom_essential_blog',
			'wbcom_essential_blog_show_slider',
			array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
				'default'           => true,
			)
		);

		register_setting(
			'wbcom_essential_blog',
			'wbcom_essential_blog_sections',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_sections' ),
				'default'           => array(),
			)
		);

		register_setting(
			'wbcom_essential_blog',
			'wbcom_essential_blog_post_meta',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_post_meta' ),
				'default'           => self::POST_META_DEFAULT,
			)
		);
	}

	/**
	 * Post details a card can show, in display order.
	 *
	 * @return array<string,string> Key => label.
	 */
	public static function post_meta_choices() {
		return array(
			'category' => __( 'Category', 'wbcom-essential' ),
			'author'   => __( 'Author', 'wbcom-essential' ),
			'date'     => __( 'Date', 'wbcom-essential' ),
			'comments' => __( 'Comments', 'wbcom-essential' ),
			'reading'  => __( 'Reading time', 'wbcom-essential' ),
		);
	}

	/**
	 * Keeps only known post detail keys, in display order. An empty list (all unchecked) is kept.
	 *
	 * @param mixed $value Submitted value.
	 * @return string[]
	 */
	public function sanitize_post_meta( $value ) {
		$value = is_array( $value ) ? array_map( 'sanitize_key', $value ) : array();
		return array_values( array_intersect( array_keys( self::post_meta_choices() ), $value ) );
	}

	/**
	 * Open a settings card. Cards tagged with layouts show only while one of those layouts is picked.
	 *
	 * @param string   $id      Card slug, used for the heading id.
	 * @param string   $title   Card title.
	 * @param string   $desc    Short description, or empty.
	 * @param string[] $layouts Layouts the card belongs to; empty for every layout.
	 * @param string   $docs    Docs URL, or empty.
	 */
	private static function card_open( $id, $title, $desc = '', $layouts = array(), $docs = '' ) {
		$current = get_option( 'wbcom_essential_blog_index_layout', '' );
		$hidden  = $layouts && ! in_array( $current, $layouts, true );
		$id      = 'wbe-card-' . $id;
		printf(
			'<section class="wbe-card" aria-labelledby="%s"%s%s>',
			esc_attr( $id ),
			$layouts ? ' data-wbe-layouts="' . esc_attr( implode( ' ', $layouts ) ) . '"' : '',
			$hidden ? ' hidden' : ''
		);
		echo '<div class="wbe-card__head"><div><h2 class="wbe-card__title" id="' . esc_attr( $id ) . '">' . esc_html( $title ) . '</h2>';
		if ( $desc ) {
			echo '<p class="wbe-card__desc">' . esc_html( $desc ) . '</p>';
		}
		echo '</div>';
		if ( $docs ) {
			echo '<a class="button wbe-docs" href="' . esc_url( $docs ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Docs', 'wbcom-essential' ) . '</a>';
		}
		echo '</div><div class="wbe-card__body">';
	}

	/**
	 * Render the Blog page cards on Wbcom Designs > Essential > Blog page.
	 */
	public static function render_cards() {
		$layout = get_option( 'wbcom_essential_blog_index_layout', '' );
		$all    = array( 'grid', 'list', 'magazine', 'newspaper' );

		self::card_open(
			'layout',
			__( 'Blog layout', 'wbcom-essential' ),
			__( "The blog page and category, tag, author and date archives. Your theme's sidebar stays.", 'wbcom-essential' ),
			array(),
			'https://docs.wbcomdesigns.com/wordpress-family/wbcom-essential/features/blog-and-post-templates/'
		);
		echo '<div class="wbe-tiles" role="radiogroup" aria-labelledby="wbe-card-layout">';
		foreach ( self::layout_choices() as $value => $choice ) {
			printf(
				'<label class="wbe-tile"><input type="radio" name="wbcom_essential_blog_index_layout" value="%s"%s /><span class="wbe-tile__label">%s</span><span class="wbe-tile__desc">%s</span></label>',
				esc_attr( $value ),
				checked( $layout, $value, false ),
				esc_html( $choice['label'] ),
				esc_html( $choice['desc'] )
			);
		}
		echo '</div></div></section>';

		echo '<p class="wbe-note" data-wbe-layouts=""' . ( '' === $layout ? '' : ' hidden' ) . '>' . esc_html__( 'Your theme shows the blog. Pick a layout above to style it with Essential.', 'wbcom-essential' ) . '</p>';

		self::card_open( 'details', __( 'Post details on cards', 'wbcom-essential' ), __( 'Same details, same order, on every card. Comments show only on posts that have comments or are open for them.', 'wbcom-essential' ), $all );
		$current = Wbcom_Blog_Index_Templates::post_meta_items();
		echo '<fieldset class="wbe-checks"><legend class="screen-reader-text">' . esc_html__( 'Post details on cards', 'wbcom-essential' ) . '</legend>';
		// Hidden empty value so unchecking every box saves an empty list instead of keeping the old one.
		echo '<input type="hidden" name="wbcom_essential_blog_post_meta[]" value="" />';
		foreach ( self::post_meta_choices() as $key => $label ) {
			echo '<label><input type="checkbox" name="wbcom_essential_blog_post_meta[]" value="' . esc_attr( $key ) . '" ' . checked( in_array( $key, $current, true ), true, false ) . ' /> ' . esc_html( $label ) . '</label>';
		}
		echo '</fieldset></div></section>';

		self::card_open( 'per-page', __( 'Posts per page', 'wbcom-essential' ), '', array( 'grid', 'list' ) );
		printf(
			'<label class="wbe-field"><span class="screen-reader-text">%s</span><input type="number" name="wbcom_essential_blog_posts_per_page" id="wbcom_essential_blog_posts_per_page" value="%s" min="0" max="50" step="1" class="small-text" /></label><p class="wbe-help">%s</p>',
			esc_html__( 'Posts per page', 'wbcom-essential' ),
			esc_attr( get_option( 'wbcom_essential_blog_posts_per_page', 0 ) ),
			esc_html(
				sprintf(
					/* translators: %d: posts per page from Settings > Reading. */
					__( '0 uses Settings > Reading (%d).', 'wbcom-essential' ),
					(int) get_option( 'posts_per_page', 10 )
				)
			)
		);
		echo '</div></section>';

		self::card_open( 'magazine', __( 'Magazine page parts', 'wbcom-essential' ), __( 'Shown above the sections.', 'wbcom-essential' ), array( 'magazine' ) );
		echo '<div class="wbe-checks">';
		self::checkbox( 'wbcom_essential_blog_show_category_nav', __( 'Category bar', 'wbcom-essential' ) );
		echo '</div></div></section>';

		self::card_open( 'newspaper', __( 'Newspaper page parts', 'wbcom-essential' ), __( 'Shown above the sections.', 'wbcom-essential' ), array( 'newspaper' ) );
		echo '<div class="wbe-checks">';
		self::checkbox( 'wbcom_essential_blog_show_ticker', __( 'Breaking news ticker', 'wbcom-essential' ) );
		self::checkbox( 'wbcom_essential_blog_show_slider', __( 'Hero slider', 'wbcom-essential' ) );
		echo '</div></div></section>';

		self::card_open( 'sections', __( 'Sections', 'wbcom-essential' ), __( 'Drag to reorder. The last section carries the page numbers. Leave Category on Auto to fill it with a category that has posts.', 'wbcom-essential' ), array( 'magazine', 'newspaper' ) );
		self::render_sections_field();
		echo '</div></section>';
	}

	/**
	 * Render one on/off option saved as a boolean.
	 *
	 * @param string $option Option name.
	 * @param string $label  Label.
	 */
	private static function checkbox( $option, $label ) {
		printf(
			'<label><input type="checkbox" name="%1$s" value="1" %2$s /> %3$s</label>',
			esc_attr( $option ),
			checked( (bool) get_option( $option, true ), true, false ),
			esc_html( $label )
		);
	}

	/**
	 * Render the sections configurator.
	 */
	private static function render_sections_field() {
		$layout   = get_option( 'wbcom_essential_blog_index_layout', '' );
		$sections = get_option( 'wbcom_essential_blog_sections', array() );

		// If no sections saved yet, use defaults for the current layout.
		if ( empty( $sections ) ) {
			$sections = self::get_defaults( $layout );
		}

		// Get categories with posts.
		$categories = get_categories(
			array(
				'hide_empty' => true,
				'orderby'    => 'count',
				'order'      => 'DESC',
			)
		);
		?>
		<div class="wbcom-sections-list" id="wbcom-sections-list">
			<?php
			foreach ( $sections as $index => $section ) {
				self::render_section_row( $index, $section, $categories );
			}
			?>
		</div>
		<button type="button" class="button" id="wbcom-add-section"><?php esc_html_e( 'Add section', 'wbcom-essential' ); ?></button>

		<template id="tmpl-wbcom-section-row">
			<?php self::render_section_row( '{{INDEX}}', array(), $categories ); ?>
		</template>
		<?php
	}

	/**
	 * Render a single section configuration row.
	 *
	 * @param int|string $index      Section index.
	 * @param array      $section    Section data.
	 * @param array      $categories Categories list.
	 */
	private static function render_section_row( $index, $section, $categories ) {
		$section = wp_parse_args(
			$section,
			array(
				'title'        => '',
				'category'     => '',
				'display_type' => 'posts_type3',
				'posts_count'  => 6,
			)
		);

		$name_prefix = 'wbcom_essential_blog_sections[' . $index . ']';
		?>
		<div class="wbcom-section-row" data-index="<?php echo esc_attr( $index ); ?>">
			<div class="wbcom-section-row__header">
				<span class="wbcom-section-row__handle dashicons dashicons-menu" aria-hidden="true"></span>
				<span class="wbcom-section-row__number"><?php echo esc_html( is_numeric( $index ) ? $index + 1 : '#' ); ?></span>
				<input type="text"
					name="<?php echo esc_attr( $name_prefix ); ?>[title]"
					value="<?php echo esc_attr( $section['title'] ); ?>"
					placeholder="<?php esc_attr_e( 'Title from category', 'wbcom-essential' ); ?>"
					aria-label="<?php esc_attr_e( 'Section title', 'wbcom-essential' ); ?>"
					class="wbcom-section-row__title" />
				<button type="button" class="wbcom-section-row__remove" aria-label="<?php esc_attr_e( 'Remove section', 'wbcom-essential' ); ?>">
					<span class="dashicons dashicons-trash" aria-hidden="true"></span>
				</button>
			</div>
			<div class="wbcom-section-row__fields">
				<label>
					<span><?php esc_html_e( 'Category', 'wbcom-essential' ); ?></span>
					<select name="<?php echo esc_attr( $name_prefix ); ?>[category]">
						<option value=""><?php esc_html_e( 'Auto (random with posts)', 'wbcom-essential' ); ?></option>
						<option value="__all__" <?php selected( $section['category'], '__all__' ); ?>><?php esc_html_e( 'All Categories (Latest)', 'wbcom-essential' ); ?></option>
						<?php foreach ( $categories as $cat ) : ?>
							<option value="<?php echo esc_attr( $cat->slug ); ?>" <?php selected( $section['category'], $cat->slug ); ?>>
								<?php echo esc_html( $cat->name . ' (' . $cat->count . ')' ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</label>
				<label>
					<span><?php esc_html_e( 'Display Style', 'wbcom-essential' ); ?></span>
					<select name="<?php echo esc_attr( $name_prefix ); ?>[display_type]">
						<?php foreach ( self::get_display_types() as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $section['display_type'], $value ); ?>>
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</label>
				<label>
					<span><?php esc_html_e( 'Posts', 'wbcom-essential' ); ?></span>
					<input type="number"
						name="<?php echo esc_attr( $name_prefix ); ?>[posts_count]"
						value="<?php echo esc_attr( $section['posts_count'] ); ?>"
						min="1" max="20" class="small-text" />
				</label>
			</div>
		</div>
		<?php
	}

	/**
	 * Enqueue settings page JS for section configurator.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public function enqueue_settings_js( $hook_suffix ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

		if ( 'wbcom-essential' !== $page || ! in_array( $tab, array( 'blog', 'settings' ), true ) ) {
			return;
		}

		wp_enqueue_script(
			'wbcom-essential-blog-index-settings',
			WBCOM_ESSENTIAL_URL . 'assets/js/blog-index-settings.js',
			array( 'jquery', 'jquery-ui-sortable' ),
			WBCOM_ESSENTIAL_VERSION,
			true
		);
		wp_localize_script(
			'wbcom-essential-blog-index-settings',
			'wbcomBlogIndexSettings',
			array( 'layoutDefaults' => self::get_layout_defaults() )
		);
	}

	/**
	 * Sanitize sections array.
	 *
	 * @param mixed $value Input value.
	 * @return array Sanitized sections.
	 */
	public function sanitize_sections( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$sanitized = array();
		$valid_types = array_keys( self::get_display_types() );

		foreach ( $value as $section ) {
			if ( ! is_array( $section ) ) {
				continue;
			}

			$title        = isset( $section['title'] ) ? sanitize_text_field( $section['title'] ) : '';
			$category     = isset( $section['category'] ) ? sanitize_text_field( $section['category'] ) : '';
			$display_type = isset( $section['display_type'] ) ? sanitize_text_field( $section['display_type'] ) : 'posts_type3';
			$posts_count  = isset( $section['posts_count'] ) ? absint( $section['posts_count'] ) : 6;

			if ( ! in_array( $display_type, $valid_types, true ) ) {
				$display_type = 'posts_type3';
			}

			$posts_count = max( 1, min( 20, $posts_count ) );

			$sanitized[] = array(
				'title'        => $title,
				'category'     => $category,
				'display_type' => $display_type,
				'posts_count'  => $posts_count,
			);
		}

		return $sanitized;
	}

	/**
	 * Sanitize layout choice.
	 *
	 * @param string $value Input value.
	 * @return string Sanitized value.
	 */
	public function sanitize_layout_choice( $value ) {
		return is_string( $value ) && isset( self::layout_choices()[ $value ] ) ? $value : '';
	}

	/**
	 * Get default sections for a layout.
	 *
	 * @param string $layout Layout slug.
	 * @return array Default sections.
	 */
	public static function get_defaults( $layout ) {
		$defaults = self::get_layout_defaults();
		return isset( $defaults[ $layout ] ) ? $defaults[ $layout ] : array();
	}

	/**
	 * Get categories with posts, ordered by count.
	 *
	 * @param int $limit Max categories to return.
	 * @return array Array of category objects.
	 */
	public static function get_auto_categories( $limit = 10 ) {
		$cats = get_categories(
			array(
				'hide_empty' => true,
				'orderby'    => 'count',
				'order'      => 'DESC',
				'number'     => $limit,
			)
		);

		// Exclude "Uncategorized" if it's the only one.
		if ( count( $cats ) > 1 ) {
			$default_cat = (int) get_option( 'default_category' );
			$cats        = array_filter(
				$cats,
				function ( $cat ) use ( $default_cat ) {
					return $cat->term_id !== $default_cat;
				}
			);
			$cats = array_values( $cats );
		}

		return $cats;
	}

	/**
	 * Resolve section categories - fills "auto" slots with real categories.
	 *
	 * @param array $sections Sections config.
	 * @return array Resolved sections with category slugs filled in.
	 */
	public static function resolve_section_categories( $sections ) {
		if ( empty( $sections ) ) {
			return $sections;
		}

		$auto_cats = self::get_auto_categories( count( $sections ) + 5 );
		$used      = array();

		// Collect already-assigned categories.
		foreach ( $sections as $section ) {
			if ( ! empty( $section['category'] ) && '__all__' !== $section['category'] ) {
				$used[] = $section['category'];
			}
		}

		// Fill auto slots.
		$auto_index = 0;
		$auto_total = count( $auto_cats );
		foreach ( $sections as &$section ) {
			if ( empty( $section['category'] ) ) {
				// Find next unused category.
				while ( $auto_index < $auto_total ) {
					$cat_slug = $auto_cats[ $auto_index ]->slug;
					$auto_index++;
					if ( ! in_array( $cat_slug, $used, true ) ) {
						$section['category']       = $cat_slug;
						$section['_auto_resolved']  = true;
						$section['_category_name']  = $auto_cats[ $auto_index - 1 ]->name;
						$used[]                    = $cat_slug;
						break;
					}
				}
			} elseif ( '__all__' === $section['category'] ) {
				$section['category']      = '';
				$section['_category_name'] = __( 'Latest', 'wbcom-essential' );
			}

			// Auto-fill title from category name if empty.
			if ( empty( $section['title'] ) ) {
				if ( ! empty( $section['_category_name'] ) ) {
					$section['title'] = $section['_category_name'];
				} elseif ( ! empty( $section['category'] ) ) {
					$cat = get_category_by_slug( $section['category'] );
					if ( $cat ) {
						$section['title'] = $cat->name;
					}
				}
			}
		}
		unset( $section );

		return $sections;
	}
}
