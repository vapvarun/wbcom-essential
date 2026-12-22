<?php
/**
 * Template: List
 *
 * Image-beside-text rows of the current posts (blog or archive) with pagination.
 *
 * @package    Wbcom_Essential
 * @subpackage Wbcom_Essential/templates/blog-index
 * @since      4.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

wbcom_essential_get_header();

/**
 * Fires after the header, before an Essential blog layout. A theme prints its content wrapper and left sidebar here.
 *
 * @since 4.7.5
 * @param string $layout Layout slug: grid, list, magazine or newspaper.
 */
do_action( 'wbcom_essential_before_blog_layout', 'list' );

global $wp_query;
?>

<div class="wbcom-blog wbcom-blog--list">
	<div class="wbcom-blog__container">
		<?php
		Wbcom_Blog_Index_Templates::render_page_header();
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- render_posts() escapes every value it prints.
		echo Wbcom_Blog_Index_Templates::render_posts(
			$wp_query,
			array(
				'type'          => 'posts_type4',
				'columns'       => 3,
				'excerpt_words' => 30,
				'paginate'      => true,
				'main'          => true,
			)
		);
		// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
	</div>
</div>

<?php
/**
 * Fires after an Essential blog layout, before the footer. A theme closes its wrapper and prints its right sidebar here.
 *
 * @since 4.7.5
 * @param string $layout Layout slug: grid, list, magazine or newspaper.
 */
do_action( 'wbcom_essential_after_blog_layout', 'list' );

wbcom_essential_get_footer();
