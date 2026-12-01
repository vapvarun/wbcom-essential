<?php
/**
 * Activity Feed Block — Server-Side Render
 *
 * Prints the first page of activity cards on the server (front end and editor
 * preview alike); view.js adds Load More pages, favorites and comments.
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

if ( wbcom_essential_bp_block_unavailable( 'activity' ) ) {
	return;
}

// ── Attributes ───────────────────────────────────────────────────────────────
$unique_id          = ! empty( $attributes['uniqueId'] ) ? $attributes['uniqueId'] : '';
$layout             = sanitize_text_field( $attributes['layout'] ?? 'cards' );
$show_media         = $attributes['showMediaPreview'] ?? true;
$avatar_size        = absint( $attributes['avatarSize'] ?? 44 );
$accent_color       = sanitize_text_field( $attributes['accentColor'] ?? '' );
$icon_bg            = sanitize_text_field( $attributes['iconBg'] ?? '' );
$card_bg            = sanitize_text_field( $attributes['cardBg'] ?? '' );
$name_color         = sanitize_text_field( $attributes['nameColor'] ?? '' );
$content_color      = sanitize_text_field( $attributes['contentColor'] ?? '' );
$time_color         = sanitize_text_field( $attributes['timeColor'] ?? '' );
$border_color       = sanitize_text_field( $attributes['borderColor'] ?? '' );

// ── Scoped CSS + Visibility ──────────────────────────────────────────────────
$vis_classes = \WBCOM_ESSENTIAL\Gutenberg\WBE_CSS::get_visibility_classes( $attributes );
\WBCOM_ESSENTIAL\Gutenberg\WBE_CSS::add( $unique_id, $attributes );

// ── Design tokens ────────────────────────────────────────────────────────────
// Only colours the owner picked (a colour value, nothing that can close the declaration); empty ones
// follow the theme in light and dark mode (style.css). Set on the wrapper's style attribute instead of a printed style element.
$token_style = '';
foreach (
	array(
		'--wbe-af-card-bg' => $card_bg,
		'--wbe-af-name'    => $name_color,
		'--wbe-af-content' => $content_color,
		'--wbe-af-time'    => $time_color,
		'--wbe-af-border'  => $border_color,
		'--wbe-af-accent'  => $accent_color,
		'--wbe-af-icon-bg' => $icon_bg,
	) as $wbe_af_property => $wbe_af_value
) {
	if ( '' !== $wbe_af_value && preg_match( '/^[#a-zA-Z0-9(),.%\s-]+$/', $wbe_af_value ) ) {
		$token_style .= $wbe_af_property . ': ' . $wbe_af_value . '; ';
	}
}
$token_style .= '--wbe-af-avatar: ' . absint( $avatar_size ) . 'px;';

$layout_class = 'wbe-af--' . esc_attr( $layout );
$wrapper      = get_block_wrapper_attributes(
	array(
		'class' => trim( "wbe-activity-feed {$layout_class}" . ( $show_media ? '' : ' wbe-af--no-media' ) . ( $unique_id ? ' wbe-block-' . esc_attr( $unique_id ) : '' ) . ( $vis_classes ? ' ' . $vis_classes : '' ) ),
		'style' => $token_style,
	)
);

// ── First page on the server ─────────────────────────────────────────────────
// The front end and the editor preview print the same cards as Load More (one renderer in
// includes/activity-feed.php), so the feed arrives at full height and nothing jumps when view.js starts.
$query = wbcom_essential_activity_feed_query( $attributes );
$first = wbcom_essential_activity_feed_page( $query );
unset( $query['page'] );

$config = array(
	'cardsUrl'  => rest_url( 'wbcom-essential/v1/activity-feed' ),
	'query'     => $query,
	'restUrl'   => wbcom_essential_bp_rest_url( 'activity' ),
	'restNonce' => wp_create_nonce( 'wp_rest' ),
	'loggedIn'  => is_user_logged_in(),
	'i18n'      => array_merge(
		wbcom_essential_activity_feed_time_i18n(),
		array(
			'comment'            => __( 'Comment', 'wbcom-essential' ),
			'favorite'           => __( 'Mark as Favorite', 'wbcom-essential' ),
			'favorited'          => __( 'Favorited', 'wbcom-essential' ),
			'loadMore'           => __( 'Load More', 'wbcom-essential' ),
			'loading'            => __( 'Loading...', 'wbcom-essential' ),
			'commentPlaceholder' => __( 'Write a comment...', 'wbcom-essential' ),
			'postComment'        => __( 'Post', 'wbcom-essential' ),
			'posting'            => __( 'Posting...', 'wbcom-essential' ),
			'commentError'       => __( 'Could not post comment. Please try again.', 'wbcom-essential' ),
		)
	),
);
?>

<div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="wbe-af__list" role="feed" aria-label="<?php esc_attr_e( 'Activity Feed', 'wbcom-essential' ); ?>" data-wbe-af-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
		<?php echo $first['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped piece by piece in wbcom_essential_activity_feed_card(). ?>
	</div>
</div>
