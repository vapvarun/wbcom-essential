<?php
/**
 * Server-side render for the Forums block.
 *
 * Lists bbPress forums, recent topics or recent replies with paging. Topic and reply
 * queries are plain WP_Query calls, as bbPress's own widgets make them, so bbPress's
 * pre_get_posts rules keep private and hidden forums out for visitors who cannot see them.
 *
 * @package WBCOM_Essential
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Block content.
 * @var WP_Block $block      Block instance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'bbpress' ) ) {
	wbcom_essential_block_owner_notice( __( 'This block needs bbPress. Activate bbPress to use it.', 'wbcom-essential' ) );
	return;
}

$unique_id = ! empty( $attributes['uniqueId'] ) ? $attributes['uniqueId'] : '';
\WBCOM_ESSENTIAL\Gutenberg\WBE_CSS::add( $unique_id, $attributes );

$forums_show     = in_array( $attributes['show'] ?? '', array( 'forums', 'topics', 'replies' ), true ) ? $attributes['show'] : 'topics';
$forums_per_page = min( 50, max( 1, absint( $attributes['perPage'] ?? 10 ) ) );
$forum_id        = absint( $attributes['forumId'] ?? 0 );
if ( $forum_id && ! bbp_is_forum( $forum_id ) ) {
	wbcom_essential_block_owner_notice( __( 'The forum picked for this block no longer exists, so it shows all forums. Pick another forum in the block settings.', 'wbcom-essential' ) );
	$forum_id = 0;
}

// Each block pages on its own query argument, so two Forums blocks on one page page separately.
$page_key     = 'forums-' . ( $unique_id ? $unique_id : 'all' );
$forums_paged = ! empty( $attributes['paging'] ) ? max( 1, absint( wp_unslash( $_GET[ $page_key ] ?? 1 ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page number.

$args = array(
	'posts_per_page'      => $forums_per_page,
	'paged'               => $forums_paged,
	'ignore_sticky_posts' => true,
	'no_found_rows'       => empty( $attributes['paging'] ),
);
if ( 'forums' === $forums_show ) {
	$args += array(
		'post_type'   => bbp_get_forum_post_type(),
		'post_status' => bbp_get_public_status_id(),
		'post_parent' => $forum_id,
		'orderby'     => array(
			'menu_order' => 'ASC',
			'title'      => 'ASC',
		),
	);
} else {
	$args += array(
		'post_type'   => 'topics' === $forums_show ? bbp_get_topic_post_type() : bbp_get_reply_post_type(),
		'post_status' => array( bbp_get_public_status_id(), bbp_get_closed_status_id() ),
		'orderby'     => 'date',
		'order'       => 'DESC',
	);
	if ( $forum_id ) {
		$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- _bbp_forum_id is how bbPress links topics and replies to a forum.
			array(
				'key'   => '_bbp_forum_id',
				'value' => $forum_id,
			),
		);
	}
}
$query = new WP_Query( $args );

// One query each for authors and parent posts instead of one per row.
if ( $query->posts ) {
	cache_users( wp_list_pluck( $query->posts, 'post_author' ) );
	_prime_post_caches( array_unique( wp_list_pluck( $query->posts, 'post_parent' ) ), false, false );
}

// Colours are checked like the per-part styles: hex, rgb()/hsl() or a theme preset variable only.
$style = '';
foreach ( array(
	'itemBg'       => '--wbe-forums-item-bg',
	'dividerColor' => '--wbe-forums-divider',
) as $attr => $var ) {
	if ( \WBCOM_ESSENTIAL\Gutenberg\WBE_Elements::is_color( $attributes[ $attr ] ?? '' ) ) {
		$style .= $var . ':' . $attributes[ $attr ] . ';';
	}
}

$wrapper = get_block_wrapper_attributes(
	array_filter(
		array(
			'class' => trim( 'wbe-block-' . $unique_id . ' wbe-forums wbe-forums--' . $forums_show . ' ' . \WBCOM_ESSENTIAL\Gutenberg\WBE_CSS::get_visibility_classes( $attributes ) ),
			'style' => $style,
		)
	)
);

$empty = array(
	'forums'  => __( 'No forums yet.', 'wbcom-essential' ),
	'topics'  => __( 'No topics yet.', 'wbcom-essential' ),
	'replies' => __( 'No replies yet.', 'wbcom-essential' ),
);
?>
<div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<?php if ( ! $query->have_posts() ) : ?>
		<p class="wbe-forums__empty">
			<?php echo esc_html( $empty[ $forums_show ] ); ?>
			<?php if ( 'forums' !== $forums_show && current_user_can( 'publish_topics' ) ) : // phpcs:ignore WordPress.WP.Capabilities.Unknown -- bbPress capability. ?>
				<a href="<?php echo esc_url( $forum_id ? bbp_get_forum_permalink( $forum_id ) : bbp_get_forums_url() ); ?>"><?php esc_html_e( 'Start a discussion', 'wbcom-essential' ); ?></a>
			<?php endif; ?>
		</p>
	<?php else : ?>
		<ul class="wbe-forums__list">
			<?php
			foreach ( $query->posts as $item ) :
				$item_id = $item->ID;
				if ( 'forums' === $forums_show ) {
					$item_link  = bbp_get_forum_permalink( $item_id );
					$item_title = bbp_get_forum_title( $item_id );
					$excerpt    = bbp_get_forum_content( $item_id );
					$counts     = array(
						/* translators: %s: number of topics. */
						sprintf( _n( '%s topic', '%s topics', bbp_get_forum_topic_count( $item_id, true, true ), 'wbcom-essential' ), bbp_get_forum_topic_count( $item_id ) ),
						/* translators: %s: number of replies. */
						sprintf( _n( '%s reply', '%s replies', bbp_get_forum_reply_count( $item_id, true, true ), 'wbcom-essential' ), bbp_get_forum_reply_count( $item_id ) ),
					);
					$when       = bbp_get_forum_last_active_time( $item_id );
					$parent     = 0;
				} elseif ( 'topics' === $forums_show ) {
					$item_link  = bbp_get_topic_permalink( $item_id );
					$item_title = bbp_get_topic_title( $item_id );
					$excerpt    = bbp_get_topic_excerpt( $item_id, 140 );
					$counts     = array(
						/* translators: %s: number of replies. */
						sprintf( _n( '%s reply', '%s replies', bbp_get_topic_reply_count( $item_id, true ), 'wbcom-essential' ), bbp_get_topic_reply_count( $item_id ) ),
					);
					$when       = bbp_get_topic_last_active_time( $item_id );
					$parent     = bbp_get_topic_forum_id( $item_id );
				} else {
					$topic_id   = bbp_get_reply_topic_id( $item_id );
					$item_link  = bbp_get_reply_url( $item_id );
					$item_title = bbp_get_topic_title( $topic_id );
					$excerpt    = bbp_get_reply_excerpt( $item_id, 140 );
					$counts     = array();
					$when       = bbp_get_time_since( $item->post_date_gmt, false, true );
					$parent     = bbp_get_reply_forum_id( $item_id );
				}
				?>
				<li class="wbe-forums__item">
					<?php if ( ! empty( $attributes['showAvatar'] ) && 'forums' !== $forums_show ) : ?>
						<span class="wbe-forums__avatar"><?php echo get_avatar( $item->post_author, 40, '', '', array( 'loading' => 'lazy' ) ); ?></span>
					<?php endif; ?>
					<div class="wbe-forums__body">
						<a class="wbe-forums__title" href="<?php echo esc_url( $item_link ); ?>"><?php echo esc_html( $item_title ); ?></a>
						<?php if ( ! empty( $attributes['showExcerpt'] ) && '' !== trim( wp_strip_all_tags( $excerpt ) ) ) : ?>
							<p class="wbe-forums__excerpt"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $excerpt ), 24 ) ); ?></p>
						<?php endif; ?>
						<p class="wbe-forums__meta">
							<?php if ( 'replies' === $forums_show ) : ?>
								<span>
									<?php
									/* translators: %s: reply author's name. */
									echo esc_html( sprintf( __( '%s replied', 'wbcom-essential' ), get_the_author_meta( 'display_name', $item->post_author ) ) );
									?>
								</span>
							<?php endif; ?>
							<?php if ( ! empty( $attributes['showForum'] ) && $parent && ! $forum_id ) : ?>
								<span>
									<?php
									/* translators: %s: forum name, linked. */
									printf( esc_html__( 'in %s', 'wbcom-essential' ), '<a href="' . esc_url( bbp_get_forum_permalink( $parent ) ) . '">' . esc_html( bbp_get_forum_title( $parent ) ) . '</a>' );
									?>
								</span>
							<?php endif; ?>
							<?php if ( ! empty( $attributes['showCounts'] ) ) : ?>
								<?php foreach ( $counts as $count ) : ?>
									<span><?php echo esc_html( $count ); ?></span>
								<?php endforeach; ?>
							<?php endif; ?>
							<?php if ( $when ) : ?>
								<span><?php echo esc_html( $when ); ?></span>
							<?php endif; ?>
						</p>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
		if ( ! empty( $attributes['paging'] ) && $query->max_num_pages > 1 ) :
			$links = paginate_links(
				array(
					'base'      => esc_url_raw( add_query_arg( $page_key, '%#%' ) ),
					'format'    => '',
					'current'   => $forums_paged,
					'total'     => (int) $query->max_num_pages,
					'mid_size'  => 1,
					'prev_text' => __( 'Previous', 'wbcom-essential' ),
					'next_text' => __( 'Next', 'wbcom-essential' ),
				)
			);
			?>
			<nav class="wbe-forums__pager" aria-label="<?php esc_attr_e( 'Forum pages', 'wbcom-essential' ); ?>">
				<?php echo wp_kses_post( $links ); ?>
			</nav>
		<?php endif; ?>
	<?php endif; ?>
</div>
