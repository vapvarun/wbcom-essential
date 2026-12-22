<?php
/**
 * Blog Index Template Loader.
 *
 * Hooks into home_template / archive_template to serve custom blog layouts.
 * Uses the global setting from Wbcom_Blog_Index_Settings.
 *
 * @package    Wbcom_Essential
 * @subpackage Wbcom_Essential/includes/blog-index
 * @since      4.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Wbcom_Blog_Index_Templates
 */
class Wbcom_Blog_Index_Templates {

	/**
	 * Where a classic theme puts its sidebars on this blog page: right, left, both-sidebars, both-left or both-right.
	 *
	 * @var string
	 */
	private $sidebar_side = 'right';

	/**
	 * Chinese and Japanese characters: written without spaces between words.
	 */
	const CJK = '/[\p{Han}\p{Hiragana}\p{Katakana}]/u';

	/**
	 * Whether the theme printed a sidebar before the layout opened (Twenty Fifteen does in header.php).
	 *
	 * @var bool
	 */
	private $theme_printed_sidebar = false;

	/**
	 * Valid layout slugs.
	 *
	 * @var array
	 */
	private $valid_layouts = array( 'grid', 'list', 'magazine', 'newspaper' );

	/**
	 * Initialize hooks.
	 */
	public function __construct() {
		add_filter( 'home_template', array( $this, 'override_blog_template' ), 99 );
		add_filter( 'archive_template', array( $this, 'override_blog_template' ), 99 );
		add_filter( 'body_class', array( $this, 'add_body_classes' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'pre_get_posts', array( $this, 'modify_posts_per_page' ) );
		add_action( 'template_redirect', array( $this, 'add_theme_wrapper' ) );
	}

	/**
	 * Get the resolved layout slug.
	 *
	 * @return string Layout slug or empty string.
	 */
	public function get_resolved_layout() {
		$layout = get_option( 'wbcom_essential_blog_index_layout', '' );

		if ( ! $layout || ! in_array( $layout, $this->valid_layouts, true ) ) {
			return '';
		}

		// Magazine and Newspaper are built from fixed sections, so they only fit the posts page. A category,
		// tag, author or date archive shows its own posts in the Grid layout instead.
		if ( in_array( $layout, array( 'magazine', 'newspaper' ), true ) && ! is_home() ) {
			return 'grid';
		}

		return $layout;
	}

	/**
	 * Override the blog/archive template.
	 *
	 * @param string $template Default template path.
	 * @return string Modified template path.
	 */
	public function override_blog_template( $template ) {
		if ( is_admin() || ! $this->is_blog_page() ) {
			return $template;
		}

		$slug = $this->get_resolved_layout();

		if ( ! $slug ) {
			return $template;
		}

		$custom_template = WBCOM_ESSENTIAL_PATH . 'templates/blog-index/template-' . $slug . '.php';

		if ( file_exists( $custom_template ) ) {
			return $custom_template;
		}

		return $template;
	}

	/**
	 * Keeps the theme's blog sidebar around an Essential layout.
	 *
	 * A theme that hooks the wbcom_essential_before/after_blog_layout seam (Reign) prints its own wrapper.
	 * BuddyX and BuddyX Pro get their archive markup here; any other classic theme with a sidebar.php gets
	 * a two-column wrapper with get_sidebar(). A theme without one (Twenty Twenty-One prints its widgets in
	 * the footer) gets none: core's fallback sidebar would print them twice. Never both wrappers.
	 */
	public function add_theme_wrapper() {
		if ( ! $this->is_blog_page() || ! $this->get_resolved_layout() || has_action( 'wbcom_essential_before_blog_layout' ) ) {
			return;
		}

		if ( function_exists( '\BuddyxPro\BuddyxPro\buddyxpro' ) || function_exists( '\BuddyX\Buddyx\buddyx' ) ) {
			add_action( 'wbcom_essential_before_blog_layout', array( $this, 'open_buddyx_layout' ) );
			add_action( 'wbcom_essential_after_blog_layout', array( $this, 'close_buddyx_layout' ) );
		} elseif ( ! wp_is_block_theme() && self::theme_has_file( 'sidebar.php' ) && self::theme_shows_sidebar() ) {
			$this->sidebar_side = self::theme_sidebar_side();
			add_action( 'wbcom_essential_before_blog_layout', array( $this, 'open_fallback_layout' ) );
			add_action( 'wbcom_essential_after_blog_layout', array( $this, 'close_fallback_layout' ) );
		}
	}

	/**
	 * BuddyX / BuddyX Pro template tags and the blog sidebar side (none, left, right or both), as their archive.php resolves it.
	 *
	 * @return array{0: object, 1: string}
	 */
	private function buddyx_context() {
		$pro  = function_exists( '\BuddyxPro\BuddyxPro\buddyxpro' );
		$tags = $pro ? \BuddyxPro\BuddyxPro\buddyxpro() : \BuddyX\Buddyx\buddyx();
		$side = (string) get_theme_mod( 'sidebar_option', function_exists( 'buddyx_defaults' ) ? buddyx_defaults( 'sidebar-option' ) : 'right' );
		if ( $pro ) {
			$override = (string) get_theme_mod( 'blog_archive_sidebar', '' );
			if ( in_array( $override, array( 'none', 'left', 'right', 'both' ), true ) ) {
				$side = $override;
			}
		}
		return array( $tags, $side );
	}

	/**
	 * Opens a BuddyX / BuddyX Pro layout like the theme's archive.php: styles, left sidebar, main column.
	 */
	public function open_buddyx_layout() {
		list( $tags, $side ) = $this->buddyx_context();
		$prefix              = function_exists( '\BuddyxPro\BuddyxPro\buddyxpro' ) ? 'buddyxpro' : 'buddyx';
		$tags->print_styles( $prefix . '-content' );
		$tags->print_styles( $prefix . '-sidebar', $prefix . '-widgets' );

		/** This action is documented in the BuddyX theme's 404.php. */
		do_action( 'buddyx_before_content' );
		if ( in_array( $side, array( 'left', 'both' ), true ) ) {
			echo '<aside id="secondary-left" class="left-sidebar widget-area"><div class="sticky-sidebar">';
			$tags->display_left_sidebar();
			echo '</div></aside>';
		}
		echo '<main id="primary" class="site-main">';
	}

	/**
	 * Closes a BuddyX / BuddyX Pro layout: main column, right sidebar.
	 */
	public function close_buddyx_layout() {
		list( $tags, $side ) = $this->buddyx_context();
		echo '</main>';
		if ( in_array( $side, array( 'right', 'both' ), true ) ) {
			echo '<aside id="secondary" class="primary-sidebar widget-area"><div class="sticky-sidebar">';
			$tags->display_right_sidebar();
			echo '</div></aside>';
		}
		/** This action is documented in the BuddyX theme's 404.php. */
		do_action( 'buddyx_after_content' );
	}

	/**
	 * Whether the active theme (child or parent) ships a file. Unlike locate_template(), never core's theme-compat fallback.
	 *
	 * @param string $file File name in the theme root.
	 * @return bool
	 */
	private static function theme_has_file( $file ) {
		return file_exists( get_stylesheet_directory() . '/' . $file ) || file_exists( get_template_directory() . '/' . $file );
	}

	/**
	 * Where the theme puts its sidebars on this blog page, read from the body classes it sets.
	 *
	 * Left: left-sidebar (GeneratePress), ast-left-sidebar (Astra), content-left-sidebar (OceanWP),
	 * sidebar-content (Genesis). Two sidebars: GeneratePress both-sidebars, both-left and both-right.
	 *
	 * @return string right, left, both-sidebars, both-left or both-right.
	 */
	private static function theme_sidebar_side() {
		$classes = get_body_class();
		foreach ( array( 'both-sidebars', 'both-left', 'both-right' ) as $both ) {
			if ( in_array( $both, $classes, true ) ) {
				return $both;
			}
		}
		$left = array( 'left-sidebar', 'ast-left-sidebar', 'content-left-sidebar', 'sidebar-content' );
		return array_intersect( $left, $classes ) ? 'left' : 'right';
	}

	/**
	 * Print the theme's sidebars that sit on one side of the posts, in the order the theme shows them.
	 *
	 * @param string $position before or after the posts.
	 */
	private function print_sidebars( $position ) {
		// A theme that already printed its sidebar on this page keeps that one.
		if ( $this->theme_printed_sidebar ) {
			return;
		}
		$parts = array(
			'right'         => array( 'after' => array( '' ) ),
			'left'          => array( 'before' => array( '' ) ),
			'both-sidebars' => array(
				'before' => array( 'left' ),
				'after'  => array( '' ),
			),
			'both-left'     => array( 'before' => array( 'left', '' ) ),
			'both-right'    => array( 'after' => array( 'left', '' ) ),
		);
		foreach ( $parts[ $this->sidebar_side ][ $position ] ?? array() as $name ) {
			if ( '' === $name ) {
				get_sidebar();
			} elseif ( self::theme_has_file( 'sidebar-' . $name . '.php' ) ) {
				get_sidebar( $name );
			}
		}
	}

	/**
	 * Whether a classic theme wants its sidebar on this blog page.
	 *
	 * Themes such as GeneratePress and Astra decide "no sidebar" in their own index.php, which an Essential
	 * layout replaces, but they still mark it on the body: no-sidebar (GeneratePress, Twenty Sixteen),
	 * ast-no-sidebar (Astra), full-width-content (Genesis), content-full-width (OceanWP).
	 *
	 * @return bool
	 */
	private static function theme_shows_sidebar() {
		$no_sidebar = array( 'no-sidebar', 'ast-no-sidebar', 'full-width-content', 'content-full-width' );
		$show       = ! array_intersect( $no_sidebar, get_body_class() );

		/**
		 * Filters whether the theme's sidebar.php prints beside an Essential blog layout on a classic theme.
		 *
		 * @since 4.8.0
		 *
		 * @param bool $show False when the body has a known "no sidebar" class.
		 */
		return (bool) apply_filters( 'wbcom_essential_blog_theme_sidebar', $show );
	}

	/**
	 * Reading time of a post in minutes, at 250 words a minute, never less than 1.
	 *
	 * Counts words in any script. Chinese and Japanese have no spaces, so two characters count as one word.
	 *
	 * @param int|WP_Post|null $post Post; the current post when omitted.
	 * @return int
	 */
	public static function reading_minutes( $post = null ) {
		$text  = wp_check_invalid_utf8( wp_strip_all_tags( (string) get_post_field( 'post_content', $post ) ), true );
		$chars = (int) preg_match_all( self::CJK, $text );
		$words = (int) preg_match_all( '/\S+/u', (string) preg_replace( self::CJK, ' ', $text ) );
		return max( 1, (int) ceil( ( $words + $chars / 2 ) / 250 ) );
	}

	/**
	 * Opens the wrapper for other classic themes and prints the sidebars that sit before the posts.
	 */
	public function open_fallback_layout() {
		$this->theme_printed_sidebar = did_action( 'get_sidebar' ) > 0;
		echo '<div class="wbcom-blog-layout wbcom-blog-layout--' . esc_attr( $this->sidebar_side ) . '">';
		$this->print_sidebars( 'before' );
		echo '<div class="wbcom-blog-layout__main">';
	}

	/**
	 * Closes the posts column, prints the sidebars that sit after the posts, closes the wrapper.
	 */
	public function close_fallback_layout() {
		echo '</div>';
		$this->print_sidebars( 'after' );
		echo '</div>';
	}

	/**
	 * Check if current page is a blog listing page.
	 *
	 * @return bool
	 */
	private function is_blog_page() {
		return is_home() || is_category() || is_tag() || is_author() || is_date();
	}

	/**
	 * Add body classes when a custom layout is active.
	 *
	 * @param array $classes Existing body classes.
	 * @return array Modified body classes.
	 */
	public function add_body_classes( $classes ) {
		if ( ! $this->is_blog_page() ) {
			return $classes;
		}

		$slug = $this->get_resolved_layout();

		if ( $slug ) {
			$classes[] = 'wbcom-blog-active';
			$classes[] = 'wbcom-blog--' . $slug;
		}

		return $classes;
	}

	/**
	 * Enqueue CSS assets for active layouts.
	 */
	public function enqueue_assets() {
		if ( ! $this->is_blog_page() ) {
			return;
		}

		$slug = $this->get_resolved_layout();

		if ( ! $slug ) {
			return;
		}

		$base_url = WBCOM_ESSENTIAL_URL . 'assets/blog-index/css/';
		$version  = WBCOM_ESSENTIAL_VERSION;

		wp_enqueue_style(
			'wbcom-blog-base',
			$base_url . 'blog-index-base.css',
			wp_style_is( 'wbe-design-tokens', 'registered' ) ? array( 'wbe-design-tokens' ) : array(),
			$version
		);

		$layout_css_file = WBCOM_ESSENTIAL_PATH . 'assets/blog-index/css/layout-' . $slug . '.css';
		if ( file_exists( $layout_css_file ) ) {
			wp_enqueue_style(
				'wbcom-blog-' . $slug,
				$base_url . 'layout-' . $slug . '.css',
				array( 'wbcom-blog-base' ),
				$version
			);
		}
	}

	/**
	 * Modify posts per page based on plugin setting.
	 * Only for simple layouts (grid/list). Magazine/Newspaper manage their own queries.
	 *
	 * @param \WP_Query $query Main query.
	 */
	public function modify_posts_per_page( $query ) {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( ! $this->is_blog_page() ) {
			return;
		}

		$layout = $this->get_resolved_layout();

		// Only simple layouts use posts_per_page override.
		if ( ! in_array( $layout, array( 'grid', 'list' ), true ) ) {
			return;
		}

		$per_page = (int) get_option( 'wbcom_essential_blog_posts_per_page', 0 );

		if ( $per_page > 0 ) {
			$query->set( 'posts_per_page', $per_page );
		}
	}

	/**
	 * Render a block programmatically using render_block().
	 *
	 * @param string $block_name Block name (e.g., 'wbcom-essential/posts-ticker').
	 * @param array  $attrs      Block attributes.
	 * @return string Rendered HTML.
	 */
	public static function render_block( $block_name, $attrs = array() ) {
		return render_block(
			array(
				'blockName'    => $block_name,
				'attrs'        => $attrs,
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);
	}

	/**
	 * Heading for the blog page: the posts page title on the blog, the archive title elsewhere.
	 */
	public static function render_page_header() {
		if ( is_home() ) {
			$posts_page = (int) get_option( 'page_for_posts' );
			$title      = $posts_page ? get_the_title( $posts_page ) : __( 'Blog', 'wbcom-essential' );
		} else {
			$title = get_the_archive_title();
		}
		?>
		<header class="wbcom-blog__header">
			<h1 class="wbcom-blog__title"><?php echo wp_kses_post( $title ); ?></h1>
			<?php if ( ! is_home() && get_the_archive_description() ) : ?>
				<div class="wbcom-blog__description"><?php echo wp_kses_post( get_the_archive_description() ); ?></div>
			<?php endif; ?>
		</header>
		<?php
	}

	/**
	 * How each section display type arranges its posts: groups of [ how many (0 = the rest), card style ].
	 * The layout of the groups (side by side, stacked, grid) is in blog-index-base.css per type.
	 *
	 * @param string $type Display type slug (posts_type1 to posts_type7).
	 * @return array<int, array{0:int,1:string}>
	 */
	private static function type_groups( $type ) {
		// posts_type1 Hero + Sidebar, 2 Featured + List, 3 Grid, 4 Side by Side, 5 Hero + Text Sidebar,
		// 6 Magazine (1 + 3 + rest), 7 Two Featured + List.
		$map = array(
			'posts_type1' => array( array( 1, 'feature' ), array( 0, 'compact' ) ),
			'posts_type2' => array( array( 1, 'feature' ), array( 0, 'row' ) ),
			'posts_type3' => array( array( 0, 'card' ) ),
			'posts_type4' => array( array( 0, 'row' ) ),
			'posts_type5' => array( array( 1, 'feature' ), array( 0, 'text' ) ),
			'posts_type6' => array( array( 1, 'feature' ), array( 3, 'compact' ), array( 0, 'card' ) ),
			'posts_type7' => array( array( 2, 'feature' ), array( 0, 'row' ) ),
		);
		return $map[ $type ] ?? $map['posts_type3'];
	}

	/**
	 * Render a set of posts in one of the section display types.
	 *
	 * @param \WP_Query $query Posts to show (the main query or a section query).
	 * @param array     $args  {
	 *     @type string $type          Display type, posts_type1 to posts_type7. Default posts_type3.
	 *     @type int    $columns       Columns for the card grid. Default 3.
	 *     @type string $label         Section heading. Default none.
	 *     @type bool   $excerpt       Show excerpts. Default true.
	 *     @type int    $excerpt_words Excerpt length in words. Default 20.
	 *     @type bool   $paginate      Print pagination after the posts. Default false.
	 *     @type bool   $main          The query is the main query (uses the core posts pagination). Default false.
	 * }
	 * @return string HTML.
	 */
	public static function render_posts( $query, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'type'          => 'posts_type3',
				'columns'       => 3,
				'label'         => '',
				'excerpt'       => true,
				'excerpt_words' => 20,
				'paginate'      => false,
				'main'          => false,
			)
		);

		if ( ! $query->have_posts() ) {
			return $args['main'] ? '<p class="wbcom-blog__empty">' . esc_html__( 'No posts found.', 'wbcom-essential' ) . '</p>' : '';
		}

		update_post_thumbnail_cache( $query );
		if ( function_exists( 'update_post_author_caches' ) ) {
			update_post_author_caches( $query->posts );
		}

		$type    = sanitize_key( $args['type'] );
		$groups  = self::type_groups( $type );
		$level   = '' !== $args['label'] ? 3 : 2;
		$posts   = $query->posts;
		$offset  = 0;
		$columns = max( 1, min( 4, (int) $args['columns'] ) );

		ob_start();
		?>
		<section class="wbcom-posts wbcom-posts--<?php echo esc_attr( str_replace( 'posts_', '', $type ) ); ?>" style="--wbcom-posts-cols: <?php echo (int) $columns; ?>;">
			<?php if ( '' !== $args['label'] ) : ?>
				<h2 class="wbcom-posts__label"><?php echo esc_html( $args['label'] ); ?></h2>
			<?php endif; ?>
			<div class="wbcom-posts__groups">
				<?php
				foreach ( $groups as $index => $group ) :
					$slice   = $group[0] ? array_slice( $posts, $offset, $group[0] ) : array_slice( $posts, $offset );
					$offset += count( $slice );
					if ( ! $slice ) {
						continue;
					}
					?>
					<div class="wbcom-posts__group wbcom-posts__group--<?php echo (int) $index + 1; ?> wbcom-posts__group--<?php echo esc_attr( $group[1] ); ?>">
						<?php
						foreach ( $slice as $post ) {
							self::render_card( $post, $group[1], $level, $args );
						}
						?>
					</div>
				<?php endforeach; ?>
			</div>
			<?php
			if ( $args['paginate'] ) {
				if ( $args['main'] ) {
					the_posts_pagination( array( 'class' => 'wbcom-blog__pagination' ) );
				} elseif ( $query->max_num_pages > 1 ) {
					$links = paginate_links(
						array(
							'total'   => (int) $query->max_num_pages,
							'current' => max( 1, (int) get_query_var( 'paged' ) ),
						)
					);
					if ( $links ) {
						printf( '<nav class="navigation pagination wbcom-blog__pagination" aria-label="%s"><div class="nav-links">%s</div></nav>', esc_attr__( 'Posts', 'wbcom-essential' ), wp_kses_post( $links ) );
					}
				}
			}
			?>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Post details shown on every card, in display order (Blog Index > Post details on cards).
	 *
	 * @return string[] Subset of category, author, date, comments, reading.
	 */
	public static function post_meta_items() {
		$items = get_option( 'wbcom_essential_blog_post_meta', Wbcom_Blog_Index_Settings::POST_META_DEFAULT );
		return is_array( $items ) ? $items : Wbcom_Blog_Index_Settings::POST_META_DEFAULT;
	}

	/**
	 * One post card.
	 *
	 * @param \WP_Post $post  Post.
	 * @param string   $style feature, card, row, compact or text.
	 * @param int      $level Heading level for the post title.
	 * @param array    $args  render_posts() arguments.
	 */
	private static function render_card( $post, $style, $level, $args ) {
		$link      = get_permalink( $post );
		$title     = get_the_title( $post );
		$has_image = 'text' !== $style && has_post_thumbnail( $post );
		$size      = in_array( $style, array( 'compact' ), true ) ? 'thumbnail' : ( 'feature' === $style ? 'large' : 'medium_large' );
		$show      = self::post_meta_items();
		$category  = in_array( 'category', $show, true ) ? get_the_category( $post->ID ) : array();
		$excerpt   = $args['excerpt'] && in_array( $style, array( 'feature', 'card', 'row' ), true )
			? wp_trim_words( get_the_excerpt( $post ), (int) $args['excerpt_words'] )
			: '';
		$tag       = 'h' . (int) $level;
		// Chinese and Japanese have no spaces, so wp_trim_words() sees one word: cap their display width instead (wide characters count twice).
		if ( $excerpt && function_exists( 'mb_strimwidth' ) && preg_match( self::CJK, $excerpt ) ) {
			$excerpt = mb_strimwidth( $excerpt, 0, 8 * (int) $args['excerpt_words'], '…' );
		}
		?>
		<article class="wbcom-post wbcom-post--<?php echo esc_attr( $style ); ?><?php echo $has_image ? '' : ' wbcom-post--no-image'; ?>">
			<?php if ( $has_image ) : ?>
				<a class="wbcom-post__media" href="<?php echo esc_url( $link ); ?>" tabindex="-1" aria-hidden="true">
					<?php echo get_the_post_thumbnail( $post, $size, array( 'alt' => '' ) ); ?>
				</a>
			<?php endif; ?>
			<div class="wbcom-post__body">
				<?php if ( $category ) : ?>
					<a class="wbcom-post__category" href="<?php echo esc_url( get_category_link( $category[0] ) ); ?>"><?php echo esc_html( $category[0]->name ); ?></a>
				<?php endif; ?>
				<<?php echo esc_html( $tag ); ?> class="wbcom-post__title"><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( wp_strip_all_tags( $title ) ); ?></a></<?php echo esc_html( $tag ); ?>>
				<?php
				$meta = array();
				if ( in_array( 'author', $show, true ) ) {
					$meta[] = '<span class="wbcom-post__author">' . esc_html( get_the_author_meta( 'display_name', (int) $post->post_author ) ) . '</span>';
				}
				if ( in_array( 'date', $show, true ) ) {
					$meta[] = '<time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_date( '', $post ) ) . '</time>';
				}
				if ( in_array( 'comments', $show, true ) && ( comments_open( $post ) || $post->comment_count > 0 ) ) {
					/* translators: %s: number of comments. */
					$meta[] = '<span class="wbcom-post__comments">' . esc_html( sprintf( _n( '%s comment', '%s comments', (int) $post->comment_count, 'wbcom-essential' ), number_format_i18n( (int) $post->comment_count ) ) ) . '</span>';
				}
				if ( in_array( 'reading', $show, true ) ) {
					$minutes = self::reading_minutes( $post );
					/* translators: %s: reading time in minutes. */
					$meta[] = '<span class="wbcom-post__reading">' . esc_html( sprintf( _n( '%s min read', '%s min read', $minutes, 'wbcom-essential' ), number_format_i18n( $minutes ) ) ) . '</span>';
				}
				if ( $meta ) {
					echo '<div class="wbcom-post__meta">' . implode( '', $meta ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each part escaped above.
				}
				?>
				<?php if ( $excerpt ) : ?>
					<p class="wbcom-post__excerpt"><?php echo esc_html( $excerpt ); ?></p>
				<?php endif; ?>
			</div>
		</article>
		<?php
	}

	/**
	 * Query for one Magazine or Newspaper section.
	 *
	 * @param array $section  Resolved section (category slug, posts_count).
	 * @param bool  $paginate Whether this section carries the page's pagination.
	 * @return \WP_Query
	 */
	public static function section_query( $section, $paginate = false ) {
		$args = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, min( 50, (int) ( $section['posts_count'] ?? 6 ) ) ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => ! $paginate,
			'paged'               => $paginate ? max( 1, (int) get_query_var( 'paged' ) ) : 1,
		);
		if ( ! empty( $section['category'] ) && '__all__' !== $section['category'] ) {
			$args['category_name'] = sanitize_title( $section['category'] );
		}
		return new \WP_Query( $args );
	}

	/**
	 * Get resolved sections for composite layouts.
	 *
	 * @param string $layout Layout slug.
	 * @return array Resolved sections.
	 */
	public static function get_sections( $layout ) {
		$sections = get_option( 'wbcom_essential_blog_sections', array() );

		// Fall back to defaults if nothing saved.
		if ( empty( $sections ) ) {
			$sections = Wbcom_Blog_Index_Settings::get_defaults( $layout );
		}

		// Still empty? Build minimal defaults.
		if ( empty( $sections ) ) {
			$sections = array(
				array(
					'title'        => '',
					'category'     => '',
					'display_type' => 'posts_type3',
					'posts_count'  => 9,
				),
			);
		}

		return Wbcom_Blog_Index_Settings::resolve_section_categories( $sections );
	}
}
