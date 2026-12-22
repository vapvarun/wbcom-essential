<?php
/**
 * Activity Feed block: the one card renderer.
 *
 * The block's first page (render.php, front end and editor preview) and every
 * Load More page (the REST route below) print their cards here, from the
 * BuddyPress activity REST endpoint called in-process. view.js never builds a
 * card, so the server markup and the Load More markup cannot drift apart.
 *
 * @package WBCOM_Essential
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Relative-time formats, shared with view.js for comment times.
 *
 * @return array<string, string>
 */
function wbcom_essential_activity_feed_time_i18n() {
	return array(
		/* translators: %s: number of minutes. Short relative time, e.g. "5 min ago". */
		'minutesAgo' => __( '%s min ago', 'wbcom-essential' ),
		/* translators: %s: number of hours. Short relative time, e.g. "3h ago". */
		'hoursAgo'   => __( '%sh ago', 'wbcom-essential' ),
		/* translators: %s: number of days. Short relative time, e.g. "2d ago". */
		'daysAgo'    => __( '%sd ago', 'wbcom-essential' ),
		/* translators: %s: number of months. Short relative time, e.g. "4mo ago". */
		'monthsAgo'  => __( '%smo ago', 'wbcom-essential' ),
		/* translators: %s: number of years. Short relative time, e.g. "1y ago". */
		'yearsAgo'   => __( '%sy ago', 'wbcom-essential' ),
		'justNow'    => __( 'Just now', 'wbcom-essential' ),
	);
}

/**
 * Short relative time for a GMT date, same steps as timeAgo() in view.js.
 *
 * @param string $date_gmt GMT date as BuddyPress REST returns it (Y-m-d\TH:i:s).
 * @return string
 */
function wbcom_essential_activity_feed_time_ago( $date_gmt ) {
	$i18n = wbcom_essential_activity_feed_time_i18n();
	$diff = time() - (int) strtotime( $date_gmt . ' UTC' );
	if ( $diff < 60 ) {
		return $i18n['justNow'];
	}
	$n = intdiv( $diff, 60 );
	foreach ( array( 'minutesAgo' => 60, 'hoursAgo' => 24, 'daysAgo' => 30, 'monthsAgo' => 12 ) as $key => $next ) {
		if ( $n < $next ) {
			return sprintf( $i18n[ $key ], number_format_i18n( $n ) );
		}
		$n = intdiv( $n, $next );
	}
	return sprintf( $i18n['yearsAgo'], number_format_i18n( $n ) );
}

/**
 * Display options for the cards, from block attributes or route params.
 *
 * @param array $source Block attributes (camelCase) or REST params (same keys).
 * @return array{page:int,per_page:int,type:string,avatarSize:int,showAvatar:bool,showTime:bool,showAction:bool,showContent:bool,showTypeIcon:bool,showFavoriteBtn:bool,showCommentCount:bool}
 */
function wbcom_essential_activity_feed_query( array $source ) {
	$query = array(
		'page'       => max( 1, absint( $source['page'] ?? 1 ) ),
		'per_page'   => min( 100, max( 1, absint( $source['per_page'] ?? ( $source['totalActivities'] ?? 10 ) ) ) ),
		'type'       => sanitize_key( $source['type'] ?? ( $source['activityType'] ?? '' ) ),
		'avatarSize' => absint( $source['avatarSize'] ?? 44 ),
	);
	foreach ( array( 'showAvatar', 'showTime', 'showAction', 'showContent', 'showTypeIcon', 'showFavoriteBtn', 'showCommentCount' ) as $flag ) {
		$query[ $flag ] = rest_sanitize_boolean( $source[ $flag ] ?? true );
	}
	return $query;
}

/**
 * One page of activity cards (plus the Load More button when more pages exist).
 *
 * @param array $query Output of wbcom_essential_activity_feed_query().
 * @return array{html:string,totalPages:int}
 */
function wbcom_essential_activity_feed_page( array $query ) {
	$request = new WP_REST_Request( 'GET', wbcom_essential_bp_rest_route( 'activity' ) );
	$params  = array(
		'per_page'         => $query['per_page'],
		'page'             => $query['page'],
		'display_comments' => 'threaded',
	);
	if ( '' !== $query['type'] ) {
		$params['type'] = $query['type'];
	}
	$request->set_query_params( $params );

	// BuddyPress runs its own permission and visibility checks for the current member.
	$response = rest_do_request( $request );
	$items    = $response->is_error() ? array() : rest_get_server()->response_to_data( $response, false );
	$pages    = $response->is_error() ? 0 : (int) ( $response->get_headers()['X-WP-TotalPages'] ?? 1 );

	if ( empty( $items ) || ! is_array( $items ) ) {
		return array(
			'html'       => 1 === $query['page'] ? '<div class="wbe-af__empty"><p>' . esc_html__( 'No activity to show yet.', 'wbcom-essential' ) . '</p></div>' : '',
			'totalPages' => $pages,
		);
	}

	ob_start();
	foreach ( $items as $item ) {
		wbcom_essential_activity_feed_card( $item, $query );
	}
	if ( $query['page'] < $pages ) {
		echo '<div class="wbe-af__load-more-wrap"><button type="button" class="wbe-af__action-btn wbe-af__load-more">' . esc_html__( 'Load More', 'wbcom-essential' ) . '</button></div>';
	}
	return array(
		'html'       => (string) ob_get_clean(),
		'totalPages' => $pages,
	);
}

/**
 * Print one activity card from a BuddyPress REST activity item.
 *
 * @param array $item  Activity as the BuddyPress REST endpoint returns it.
 * @param array $query Output of wbcom_essential_activity_feed_query().
 */
function wbcom_essential_activity_feed_card( array $item, array $query ) {
	$type_labels = array(
		'activity_update'     => __( 'Activity', 'wbcom-essential' ),
		'new_member'          => __( 'New Member', 'wbcom-essential' ),
		'friendship_created'  => __( 'Friendship', 'wbcom-essential' ),
		'friendship_accepted' => __( 'Friendship', 'wbcom-essential' ),
		'joined_group'        => __( 'Group', 'wbcom-essential' ),
		'created_group'       => __( 'Group', 'wbcom-essential' ),
		'new_blog_post'       => __( 'Blog Post', 'wbcom-essential' ),
		'new_blog_comment'    => __( 'Comment', 'wbcom-essential' ),
		'updated_profile'     => __( 'Profile', 'wbcom-essential' ),
	);
	$type        = (string) ( $item['type'] ?? '' );
	$id          = absint( $item['id'] ?? 0 );
	$avatar      = html_entity_decode( (string) ( $item['user_avatar']['full'] ?? ( $item['user_avatar']['thumb'] ?? '' ) ) ); // decode-ok: BuddyPress REST returns &amp; in the URL; printed only through esc_url().
	$title       = trim( (string) ( $item['title'] ?? '' ) );
	$content     = (string) ( $item['content']['rendered'] ?? '' );
	$comments    = is_array( $item['comments'] ?? null ) ? $item['comments'] : array();
	$count       = absint( $item['comment_count'] ?? count( $comments ) );
	$show_fav    = $query['showFavoriteBtn'] && is_user_logged_in();
	$is_fav      = ! empty( $item['favorited'] );
	$size        = $query['avatarSize'];
	?>
	<article class="wbe-af__card">
		<?php if ( $query['showTypeIcon'] ) : ?>
			<div class="wbe-af__card-head"><span class="wbe-af__type-label"><?php echo esc_html( $type_labels[ $type ] ?? str_replace( '_', ' ', $type ) ); ?></span></div>
		<?php endif; ?>
		<div class="wbe-af__item-head">
			<?php if ( $query['showAvatar'] && $avatar ) : ?>
				<div class="wbe-af__avatar-wrap"><img src="<?php echo esc_url( $avatar ); ?>" class="wbe-af__avatar" width="<?php echo absint( $size ); ?>" height="<?php echo absint( $size ); ?>" alt="" loading="lazy"></div>
			<?php endif; ?>
			<div class="wbe-af__header">
				<?php if ( $query['showAction'] && $title ) : ?>
					<p>
						<?php
						// The member who posted was deleted: the action reads "posted an update" with no name.
						if ( empty( $item['user_id'] ) ) {
							echo '<strong>' . esc_html__( 'Someone', 'wbcom-essential' ) . '</strong> ';
						}
						echo wp_kses_post( $title );
						?>
					</p>
				<?php endif; ?>
				<?php if ( $query['showTime'] ) : ?>
					<a href="<?php echo esc_url( $item['link'] ?? '#' ); ?>" class="activity-time-since"><span class="time-since"><?php echo esc_html( wbcom_essential_activity_feed_time_ago( (string) ( $item['date_gmt'] ?? ( $item['date'] ?? '' ) ) ) ); ?></span></a>
				<?php endif; ?>
			</div>
		</div>
		<?php if ( $query['showContent'] && $content ) : ?>
			<?php // BuddyPress filtered this the way its own activity templates print it (kses plus embeds). ?>
			<div class="wbe-af__body"><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		<?php endif; ?>
		<?php if ( $show_fav || $query['showCommentCount'] ) : ?>
			<div class="wbe-af__comments" data-activity-id="<?php echo absint( $id ); ?>" style="display:none"<?php echo $comments ? ' data-comments-json="' . esc_attr( wp_json_encode( $comments ) ) . '"' : ''; ?>></div>
			<div class="wbe-af__footer">
				<?php if ( $query['showCommentCount'] ) : ?>
					<button type="button" class="wbe-af__action-btn wbe-af__comment-toggle" data-activity-id="<?php echo absint( $id ); ?>">
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
						<?php echo esc_html( ' ' . __( 'Comment', 'wbcom-essential' ) . ( $count ? ' (' . number_format_i18n( $count ) . ')' : '' ) ); ?>
					</button>
				<?php endif; ?>
				<?php if ( $show_fav ) : ?>
					<button type="button" class="wbe-af__action-btn wbe-af__fav-toggle<?php echo $is_fav ? ' wbe-af__action-btn--fav' : ''; ?>" data-activity-id="<?php echo absint( $id ); ?>" data-favorited="<?php echo $is_fav ? '1' : '0'; ?>">
						<svg width="14" height="14" viewBox="0 0 24 24" fill="<?php echo $is_fav ? 'currentColor' : 'none'; ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
						<span><?php echo $is_fav ? esc_html__( 'Favorited', 'wbcom-essential' ) : esc_html__( 'Mark as Favorite', 'wbcom-essential' ); ?></span>
					</button>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</article>
	<?php
}

/**
 * Load More: the next page of cards as HTML, printed by the same card renderer.
 */
add_action(
	'rest_api_init',
	function () {
		if ( ! function_exists( 'bp_is_active' ) || ! bp_is_active( 'activity' ) ) {
			return;
		}
		$flag = array(
			'type'    => 'boolean',
			'default' => true,
		);
		register_rest_route(
			'wbcom-essential/v1',
			'/activity-feed',
			array(
				'methods'             => 'GET',
				// Public like the BuddyPress activity list; that endpoint checks visibility inside the request.
				'permission_callback' => '__return_true',
				'args'                => array(
					'page'             => array(
						'type'    => 'integer',
						'minimum' => 1,
						'default' => 1,
					),
					'per_page'         => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 100,
						'default' => 10,
					),
					'type'             => array(
						'type'    => 'string',
						'default' => '',
					),
					'avatarSize'       => array(
						'type'    => 'integer',
						'minimum' => 0,
						'maximum' => 512,
						'default' => 44,
					),
					'showAvatar'       => $flag,
					'showTime'         => $flag,
					'showAction'       => $flag,
					'showContent'      => $flag,
					'showTypeIcon'     => $flag,
					'showFavoriteBtn'  => $flag,
					'showCommentCount' => $flag,
				),
				'callback'            => function ( WP_REST_Request $request ) {
					return rest_ensure_response( wbcom_essential_activity_feed_page( wbcom_essential_activity_feed_query( $request->get_params() ) ) );
				},
			)
		);
	}
);
