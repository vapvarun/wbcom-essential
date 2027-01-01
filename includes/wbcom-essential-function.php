<?php
/**
 * Wbcom essential plugin general functions.
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the admin area.
 *
 * @link       https://wbcomdesigns.com/plugins
 * @since      1.0.0
 *
 * @package    Wbcom_Essential
 * @subpackage Wbcom_Essential/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gets and includes template files.
 *
 * @since 3.0.0
 * @param string|array $template_name Get template name.
 * @param array        $args Additional arguments passed to the template.
 * @param string       $template_path Template path.
 * @param string       $default_path Default path.
 */
function wbcom_essential_get_template( $template_name, $args = array(), $template_path = '', $default_path = '' ) {
	if ( $args && is_array( $args ) ) {
		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- Please, forgive us.
		extract( $args );
	}

	include wbcom_essential_locate_template( $template_name, $template_path, $default_path );
}

/**
 * Locate template.
 *
 * Locate the called template.
 * Search Order:
 *
 * @since 3.0.0
 *
 * @param string|array $template_name Get template name.
 * @param string       $template_path Template path.
 * @param string       $default_path Default path.
 */
function wbcom_essential_locate_template( $template_name, $template_path, $default_path = '' ) {
	// Look within passed path within the theme - this is priority.
	$template = locate_template(
		array(
			trailingslashit( $template_path ) . $template_name,
			$template_name,
		)
	);

	// Get default template.
	if ( ! $template && false !== $default_path ) {
		$default_path = $default_path ? $default_path : WBCOM_ESSENTIAL_PATH . 'templates/';
		if ( file_exists( trailingslashit( $default_path . $template_path ) . $template_name ) ) {
			$template = trailingslashit( $default_path . $template_path ) . $template_name;
		}
	}
	return apply_filters( 'wbcom_essential_locate_template', $template, $template_name, $template_path, $default_path );
}

/**
 * Whether the active theme, or its parent, is the theme with this folder slug.
 *
 * Slugs do not change with the site language or a renamed display name.
 *
 * @param string $slug Theme folder slug, for example 'reign', 'buddyx' or 'buddyx-pro'.
 * @return bool
 */
function wbcom_essential_is_theme_active( $slug ) {
	static $known = null;
	if ( null === $known ) {
		// Folder slugs and the untranslated Theme Name headers of the active theme and its parent. A folder can
		// be renamed (Reign installs as reign-theme), and the display name is translated, so check both raw forms.
		$theme = wp_get_theme();
		$known = array( get_template(), get_stylesheet(), (string) $theme->get( 'Name' ) );
		if ( $theme->parent() ) {
			$known[] = (string) $theme->parent()->get( 'Name' );
		}
		$known = array_map( 'strtolower', array_filter( $known ) );
	}
	$slug = strtolower( (string) $slug );
	if ( in_array( $slug, $known, true ) ) {
		return true;
	}
	// Folder slugs as shipped: reign-theme, buddyx-pro.
	$aliases = array(
		'reign'      => array( 'reign-theme' ),
		'buddyx-pro' => array( 'buddyxpro' ),
	);
	return isset( $aliases[ $slug ] ) && (bool) array_intersect( $aliases[ $slug ], $known );
}

/**
 * Get column class
 *
 * @param string $type Type.
 * @param string $viewport Viewport.
 *
 * @return mixed|string
 */
function wbcom_essential_get_column_class( $type, $viewport = '' ) {

	$classes = array(
		'one'   => 'one',
		'two'   => 'two',
		'three' => 'three',
		'four'  => 'four',
	);

	if ( 'tablet' === $viewport ) {
		return 'md-' . $classes[ $type ];
	}

	if ( 'mobile' === $viewport ) {
		return 'sm-' . $classes[ $type ];
	}

	return $classes[ $type ];
}



if ( ! function_exists( 'wbcom_essential_notification_avatar' ) ) {
	/**
	 * BuddyPress notification for avatar.
	 *
	 * @return void
	 */
	function wbcom_essential_notification_avatar() {
		// Early return if BuddyPress is not active.
		if ( ! function_exists( 'buddypress' ) || ! bp_is_active( 'notifications' ) ) {
			return;
		}

		$notification = buddypress()->notifications->query_loop->notification;
		$component    = $notification->component_name;

		switch ( $component ) {
			case 'groups':
				if ( ! empty( $notification->item_id ) ) {
					$item_id = $notification->item_id;
					$object  = 'group';
				}
				break;
			case 'follow':
			case 'friends':
				if ( ! empty( $notification->item_id ) ) {
					$item_id = $notification->item_id;
					$object  = 'user';
				}
				break;
			case has_action( 'bb_notification_avatar_' . $component ):
				do_action( 'bb_notification_avatar_' . $component );
				break;
			default:
				if ( ! empty( $notification->secondary_item_id ) ) {
					$item_id = $notification->secondary_item_id;
					$object  = 'user';
				} else {
					$item_id = $notification->item_id;
					$object  = 'user';
				}
				break;
		}

		if ( isset( $item_id, $object ) ) {

			if ( 'group' === $object ) {
				$group = new BP_Groups_Group( $item_id );
				if ( function_exists( 'buddypress' ) && version_compare( buddypress()->version, '12.0', '>=' ) ) {
					$link = bp_get_group_url( $group );
				} else {
					$link = bp_get_group_permalink( $group );
				}
			} else {
				$link = wbcom_essential_get_user_domain( $item_id );
			}

			?>
			<a href="<?php echo esc_url( $link ); ?>">
				<?php
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bp_core_fetch_avatar() returns escaped HTML
				echo bp_core_fetch_avatar(
					array(
						'item_id' => $item_id,
						'object'  => $object,
					)
				);
				?>
				<?php ( 'group' !== $object ? wbcom_essential_user_status( $item_id ) : '' ); ?>
			</a>
			<?php
		}

	}
}


if ( ! function_exists( 'wbcom_essential_has_friend_requests_support' ) ) {
	/**
	 * Check whether the current site supports BuddyPress/BuddyBoss friend requests.
	 *
	 * @return bool
	 */
	function wbcom_essential_has_friend_requests_support() {
		return function_exists( 'bp_is_active' ) && bp_is_active( 'friends' ) && function_exists( 'friends_get_friendship_request_user_ids' );
	}
}

if ( ! function_exists( 'wbcom_essential_get_user_domain' ) ) {
	/**
	 * Get a BuddyPress-compatible member URL.
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	function wbcom_essential_get_user_domain( $user_id = 0 ) {
		$user_id = absint( $user_id );

		if ( ! $user_id ) {
			$user_id = function_exists( 'bp_loggedin_user_id' ) ? bp_loggedin_user_id() : get_current_user_id();
		}

		if ( ! $user_id ) {
			return '';
		}

		if ( function_exists( 'buddypress' ) && version_compare( buddypress()->version, '12.0', '>=' ) && function_exists( 'bp_members_get_user_url' ) ) {
			return bp_members_get_user_url( $user_id );
		}

		if ( function_exists( 'bp_core_get_user_domain' ) ) {
			return bp_core_get_user_domain( $user_id );
		}

		return get_author_posts_url( $user_id );
	}
}

if ( ! function_exists( 'wbcom_essential_get_friend_requests_url' ) ) {
	/**
	 * Get the logged-in user's friend requests URL.
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	function wbcom_essential_get_friend_requests_url( $user_id = 0 ) {
		if ( ! wbcom_essential_has_friend_requests_support() || ! function_exists( 'bp_get_friends_slug' ) ) {
			return '';
		}

		$user_domain = wbcom_essential_get_user_domain( $user_id );

		if ( '' === $user_domain ) {
			return '';
		}

		return trailingslashit( trailingslashit( $user_domain ) . bp_get_friends_slug() . '/requests' );
	}
}

if ( ! function_exists( 'wbcom_essential_get_friend_requests_count' ) ) {
	/**
	 * Get the total pending friend requests count for a user.
	 *
	 * @param int $user_id User ID.
	 * @return int
	 */
	function wbcom_essential_get_friend_requests_count( $user_id = 0 ) {
		if ( ! wbcom_essential_has_friend_requests_support() ) {
			return 0;
		}

		$user_id = absint( $user_id );

		if ( ! $user_id ) {
			$user_id = function_exists( 'bp_loggedin_user_id' ) ? bp_loggedin_user_id() : get_current_user_id();
		}

		if ( ! $user_id ) {
			return 0;
		}

		if ( function_exists( 'bp_friend_get_total_requests_count' ) ) {
			return (int) bp_friend_get_total_requests_count( $user_id );
		}

		return count( friends_get_friendship_request_user_ids( $user_id ) );
	}
}

if ( ! function_exists( 'wbcom_essential_get_friend_request_action_url' ) ) {
	/**
	 * Build a BuddyPress/BuddyBoss friend request action URL without relying on loop globals.
	 *
	 * @param int    $friendship_id Friendship ID.
	 * @param string $action        Supported actions: accept or reject.
	 * @return string
	 */
	function wbcom_essential_get_friend_request_action_url( $friendship_id, $action ) {
		$friendship_id = absint( $friendship_id );
		$action        = sanitize_key( $action );

		if ( ! $friendship_id || ! in_array( $action, array( 'accept', 'reject' ), true ) || ! function_exists( 'bp_get_friends_slug' ) ) {
			return '';
		}

		$user_domain = wbcom_essential_get_user_domain();

		if ( '' === $user_domain ) {
			return '';
		}

		$nonce_action = ( 'accept' === $action ) ? 'friends_accept_friendship' : 'friends_reject_friendship';
		$url          = trailingslashit( $user_domain ) . bp_get_friends_slug() . '/requests/' . $action . '/' . $friendship_id . '/';

		return wp_nonce_url( $url, $nonce_action );
	}
}

if ( ! function_exists( 'wbcom_essential_get_header_counter_label' ) ) {
	/**
	 * Format compact header counters the same way as the existing header widgets.
	 *
	 * @param int $count Raw count.
	 * @return string
	 */
	function wbcom_essential_get_header_counter_label( $count ) {
		$count = absint( $count );

		return ( $count > 9 ) ? '9+' : (string) $count;
	}
}

if ( ! function_exists( 'wbcom_essential_get_friend_requests' ) ) {
	/**
	 * Build a normalized list of pending friend requests for dropdown UIs.
	 *
	 * BuddyPress/BuddyBoss already manage the friendship records, notifications,
	 * and accept/reject actions. This helper only prepares data for plugin UIs.
	 *
	 * @param int $user_id User ID.
	 * @param int $limit   Maximum number of requests to return.
	 * @return array<int, array<string, mixed>>
	 */
	function wbcom_essential_get_friend_requests( $user_id = 0, $limit = 10 ) {
		if ( ! wbcom_essential_has_friend_requests_support() ) {
			return array();
		}

		$user_id = absint( $user_id );
		$limit   = max( 1, absint( $limit ) );

		if ( ! $user_id ) {
			$user_id = function_exists( 'bp_loggedin_user_id' ) ? bp_loggedin_user_id() : get_current_user_id();
		}

		if ( ! $user_id ) {
			return array();
		}

		$request_user_ids = friends_get_friendship_request_user_ids( $user_id );

		if ( empty( $request_user_ids ) || ! is_array( $request_user_ids ) ) {
			return array();
		}

		$request_user_ids = array_slice( array_map( 'absint', $request_user_ids ), 0, $limit );
		$requests         = array();

		foreach ( $request_user_ids as $request_user_id ) {
			if ( ! $request_user_id ) {
				continue;
			}

			$friendship_id = function_exists( 'friends_get_friendship_id' ) ? absint( friends_get_friendship_id( $request_user_id, $user_id ) ) : 0;
			$last_activity = function_exists( 'bp_get_user_last_activity' ) ? bp_get_user_last_activity( $request_user_id ) : '';
			$last_active   = '';

			if ( ! empty( $last_activity ) && function_exists( 'bp_core_time_since' ) ) {
				$last_active = bp_core_time_since( strtotime( $last_activity ) );
			}

			$avatar_html = function_exists( 'bp_core_fetch_avatar' )
				? bp_core_fetch_avatar(
					array(
						'item_id' => $request_user_id,
						'type'    => 'thumb',
						'width'   => 40,
						'height'  => 40,
					)
				)
				: get_avatar( $request_user_id, 40 );

			$requests[] = array(
				'user_id'       => $request_user_id,
				'friendship_id' => $friendship_id,
				'name'          => function_exists( 'bp_core_get_user_displayname' ) ? bp_core_get_user_displayname( $request_user_id ) : get_the_author_meta( 'display_name', $request_user_id ),
				'link'          => wbcom_essential_get_user_domain( $request_user_id ),
				'avatar_html'   => $avatar_html,
				'last_active'   => $last_active,
				'accept_url'    => wbcom_essential_get_friend_request_action_url( $friendship_id, 'accept' ),
				'reject_url'    => wbcom_essential_get_friend_request_action_url( $friendship_id, 'reject' ),
			);
		}

		return apply_filters( 'wbcom_essential_friend_requests_data', $requests, $user_id, $limit );
	}
}


if ( ! function_exists( 'wbcom_essential_is_user_online' ) ) {
	/**
	 * Is the current user online
	 *
	 * @param int $user_id User ID.
	 *
	 * @return bool
	 */
	function wbcom_essential_is_user_online( $user_id ) {

		if ( ! function_exists( 'bp_get_user_last_activity' ) ) {
			return false;
		}

		$last_activity = strtotime( bp_get_user_last_activity( $user_id ) );

		if ( empty( $last_activity ) ) {
			return false;
		}

		// the activity timeframe is 5 minutes.
		$activity_timeframe = 5 * MINUTE_IN_SECONDS;
		return ( time() - $last_activity <= $activity_timeframe );
	}
}


if ( ! function_exists( 'wbcom_essential_user_status' ) ) {
	/**
	 * BuddyPress user status
	 *
	 * @param int $user_id User ID.
	 */
	function wbcom_essential_user_status( $user_id ) {
		if ( wbcom_essential_is_user_online( $user_id ) ) {
			echo '<span class="member-status online"></span>';
		}
	}
}



if ( ! function_exists( 'wbcom_essential_theme_elementor_topic_link_attribute_change' ) ) {

	/**
	 * Changed elementor topic link attribute.
	 *
	 * @param  mixed $retval Link.
	 * @param  Array $r R.
	 * @param  mixed $args Arguments.
	 * @return void
	 */
	function wbcom_essential_theme_elementor_topic_link_attribute_change( $retval, $r, $args ) {
		// Early return if BuddyPress or bbPress is not active.
		if ( ! function_exists( 'buddypress' ) || ! class_exists( 'bbPress' ) ) {
			return $retval;
		}

		$url    = bbp_get_topic_last_reply_url( $r['id'] ) . '?bbp_reply_to=0#new-post';
		$retval = $r['link_before'] . '<a data-balloon=" ' . esc_html__( 'Reply', 'wbcom-essential' ) . ' " data-balloon-pos="up" href="' . esc_url( $url ) . '" class="bbp-reply-to-link"><i class="wbe-icon-reply"></i><span class="bb-forum-reply-text">' . esc_html( $r['reply_text'] ) . '</span></a>' . $r['link_after'];
		return apply_filters( 'bb_theme_topic_link_attribute_change', $retval, $r, $args );
	}
}

if ( ! function_exists( 'wbcom_essential_theme_elementor_reply_link_attribute_change' ) ) {
	/**
	 * Changed elementor reply link attribute.
	 *
	 * @param  mixed $retval Link.
	 * @param  Array $r R.
	 * @param  mixed $args Arguments.
	 * @return void
	 */
	function wbcom_essential_theme_elementor_reply_link_attribute_change( $retval, $r, $args ) {
		// Early return if BuddyPress or bbPress is not active.
		if ( ! function_exists( 'buddypress' ) || ! class_exists( 'bbPress' ) ) {
			return $retval;
		}

		// Get the reply to use it's ID and post_parent.
		$reply = bbp_get_reply( bbp_get_reply_id( (int) $r['id'] ) );

		// Bail if no reply or user cannot reply.
		if ( empty( $reply ) || ! bbp_current_user_can_access_create_reply_form() ) {
			return;
		}

		// If single user replies page then no need to open a modal for reply to.
		if ( bbp_is_single_user_replies() ) {
			return $retval;
		}

		// Build the URI and return value.
		$uri = remove_query_arg( array( 'bbp_reply_to' ) );
		$uri = add_query_arg( array( 'bbp_reply_to' => $reply->ID ), bbp_get_topic_permalink( bbp_get_reply_topic_id( $reply->ID ) ) );
		$uri = wp_nonce_url( $uri, 'respond_id_' . $reply->ID );
		$uri = $uri . '#new-post';

		// Only add onclick if replies are threaded.
		if ( bbp_thread_replies() ) {

			// Array of classes to pass to moveForm.
			$move_form = array(
				$r['add_below'] . '-' . $reply->ID,
				$reply->ID,
				$r['respond_id'],
				$reply->post_parent,
			);

			// Build the onclick.
			$onclick = ' onclick="return addReply.moveForm(\'' . implode( "','", $move_form ) . '\');"';

			// No onclick if replies are not threaded.
		} else {
			$onclick = '';
		}

		$modal = 'data-modal-id-inline="new-reply-' . $reply->post_parent . '"';

		// Add $uri to the array, to be passed through the filter.
		$r['uri'] = $uri;
		$retval   = $r['link_before'] . '<a data-balloon=" ' . esc_html__( 'Reply', 'wbcom-essential' ) . ' " data-balloon-pos="up" href="' . esc_url( $r['uri'] ) . '" class="bbp-reply-to-link ' . $reply->ID . ' "><i class="wbe-icon-reply"></i><span class="bb-forum-reply-text">' . esc_html( $r['reply_text'] ) . '</span></a>' . $r['link_after'];

		return $retval;
	}
}


/**
 * Get a refreshed cart fragment, including the mini cart HTML.
 *
 * @param Array $fragments WC Cart fragments.
 */
function wbcom_essential_header_cart_fragment( $fragments ) {

	$fragments['span.header-cart-count'] = '<span class="count header-cart-count">' . WC()->cart->get_cart_contents_count() . '</span>';

	return $fragments;
}
// Only add this filter if WooCommerce is active.
if ( class_exists( 'WooCommerce' ) ) {
	add_filter( 'woocommerce_add_to_cart_fragments', 'wbcom_essential_header_cart_fragment' );
}




/*
 * FUNCTION POST INFO
 *
 * @since 3.6.0
 */

function wbcom_essential_posts_revolution_elementor_thumbs() {
	global $post;

	$single_image = has_post_thumbnail() ? wp_get_attachment_image_src( get_post_thumbnail_id( get_the_ID() ), 'wbcom-essential-elementor-type1' ) : false;

	// A post without a photo gets a quiet theme-coloured panel, not an "Image not found!" picture.
	$return = $single_image
		? '<img class="wb-megaposts-thumbs" src="' . esc_url( $single_image[0] ) . '" alt="' . esc_attr( get_the_title() ) . '">'
		: '<span class="wb-megaposts-thumbs wb-megaposts-thumbs--empty" aria-hidden="true"></span>';
	return apply_filters( 'wbcom_essential_posts_revolution_elementor_thumbs', $return, $post );
}


function wbcom_essential_posts_revolution_elementor_format_icon() {
	$id_post = get_the_id();
	$format  = get_post_format( $id_post );
	if ( empty( $format ) ) {
		$format = 'standard';
	}
	if ( $format == 'standard' ) {
		$return = '<span class="fa fa-file"></span>';
	}
	if ( $format == 'aside' ) {
		$return = '<span class="fa fa-file-o"></span>';
	}
	if ( $format == 'link' ) {
		$return = '<span class="fa fa-paperclip"></span>';
	}
	if ( $format == 'gallery' ) {
		$return = '<span class="fa fa-file-image-o"></span>';
	}
	if ( $format == 'video' ) {
		$return = '<span class="fa fa-play"></span>';
	}
	if ( $format == 'audio' ) {
		$return = '<span class="fa fa-headphones"></span>';
	}
	if ( $format == 'image' ) {
		$return = '<span class="fa fa-picture-o"></span>';
	}
	if ( $format == 'quote' ) {
		$return = '<span class="fa fa-quote-left"></span>';
	}
	if ( $format == 'status' ) {
		$return = '<span class="fa fa-comments"></span>';
	}

	return apply_filters( 'wbcom_essential_posts_revolution_elementor_format_icon', $return, $format );
}

/** Chinese and Japanese characters: written without spaces between words. */
const WBCOM_ESSENTIAL_CJK = '/[\p{Han}\p{Hiragana}\p{Katakana}]/u';

/**
 * Cut a text to a number of words. Chinese and Japanese have no spaces, so a word count sees one word: their display
 * width is capped instead (wide characters count twice).
 *
 * @param string $text  Plain text.
 * @param int    $words Number of words.
 * @return string
 */
function wbcom_essential_trim_words( $text, $words ) {
	if ( function_exists( 'mb_strimwidth' ) && wbcom_essential_is_cjk( $text ) ) {
		return mb_strimwidth( wp_strip_all_tags( $text ), 0, 8 * (int) $words, '…', 'UTF-8' );
	}
	return wp_trim_words( $text, (int) $words );
}

/**
 * Whether a text has Chinese or Japanese characters.
 *
 * @param string $text Text.
 * @return bool
 */
function wbcom_essential_is_cjk( $text ) {
	return 1 === preg_match( WBCOM_ESSENTIAL_CJK, $text );
}

/**
 * Cut a post excerpt to the widget's Excerpt Length (bytes, as before).
 *
 * The length is a text field: a value like "20 words" or "abc" used to reach substr() as a string and stop the
 * whole page with a fatal error. Numbers behave as before; leading digits are used ("20 words" is 20); anything
 * else falls back to 50, the widgets' default. The cut never splits a multibyte character.
 *
 * @param mixed $excerpt Excerpt length setting.
 * @return string
 */
function wbcom_essential_posts_revolution_elementor_excerpt( $excerpt ) {
	$length = absint( $excerpt );
	if ( ! is_numeric( $excerpt ) && 0 === $length ) {
		$length = 50;
	}
	$text = get_the_excerpt();
	if ( function_exists( 'mb_strcut' ) ) {
		return mb_strcut( $text, 0, $length, 'UTF-8' );
	}
	// Drop a character whose last bytes were cut off.
	return (string) preg_replace( '/(?:[\xC0-\xDF]|[\xE0-\xEF][\x80-\xBF]?|[\xF0-\xF7][\x80-\xBF]{0,2})$/D', '', substr( $text, 0, $length ) );
}

function wbcom_essential_posts_revolution_elementor_category( $wbcom_query_source, $wbcom_query_posts_type ) {
	$separator = ', ';
	$output    = '';
	if ( $wbcom_query_source == 'wp_posts' ) {
		$categories = get_the_category();
		if ( $categories ) {
			foreach ( $categories as $category ) {
				// translators: %s: category or term name.
				$output .= '<a href="' . get_category_link( $category->term_id ) . '" title="' . esc_attr( sprintf( __( 'View all posts in %s', 'wbcom-essential' ), $category->name ) ) . '">' . $category->cat_name . '</a>' . $separator;
			}
		}
	} elseif ( $wbcom_query_source == 'wp_custom_posts_type' ) {
		global $post;
		$taxonomy_names = get_object_taxonomies( $wbcom_query_posts_type );
		$term_list      = wp_get_post_terms( $post->ID, $taxonomy_names );
		if ( $term_list ) {
			foreach ( $term_list as $tax_term ) {
				// translators: %s: category or term name.
				$output .= '<a href="' . esc_attr( get_term_link( $tax_term, $wbcom_query_posts_type ) ) . '" title="' . sprintf( __( 'View all posts in %s', 'wbcom-essential' ), $tax_term->name ) . '">' . $tax_term->name . '</a>' . $separator;
			}
		}
	}
	$return = trim( $output, $separator );
	return $return;
}




/*
 * RGBA
 *
 * @since 3.6.0
 */

function wbcom_essential_posts_revolution_elementor_hex2rgb( $hex ) {

	$hex = str_replace( '#', '', $hex );

	if ( strlen( $hex ) == 3 ) {
		$r = hexdec( substr( $hex, 0, 1 ) . substr( $hex, 0, 1 ) );
		$g = hexdec( substr( $hex, 1, 1 ) . substr( $hex, 1, 1 ) );
		$b = hexdec( substr( $hex, 2, 1 ) . substr( $hex, 2, 1 ) );
	} else {
		$r = hexdec( substr( $hex, 0, 2 ) );
		$g = hexdec( substr( $hex, 2, 2 ) );
		$b = hexdec( substr( $hex, 4, 2 ) );
	}
	$rgb = array( $r, $g, $b );
	return $rgb;
}



/*
 * FUNCTION SHARE
 *
 * @since 3.6.0
 */


function wbcom_essential_posts_revolution_elementor_share() {
	global $post;
	$pinterestimage = wp_get_attachment_image_src( get_post_thumbnail_id( $post->ID ), 'full' );
	$pinterest_url = isset( $pinterestimage[0] ) ? $pinterestimage[0] : '';
	// Properly escape all URLs and text
    $permalink = esc_url( get_the_permalink() );
    $title = esc_attr( get_the_title() );
    $encoded_permalink = urlencode( $permalink );
    $encoded_title = urlencode( get_the_title() );
	$facebook_label  = esc_attr__( 'Share this post on Facebook', 'wbcom-essential' );
	$twitter_label   = esc_attr__( 'Share this post on Twitter', 'wbcom-essential' );
	$linkedin_label  = esc_attr__( 'Share this post on LinkedIn', 'wbcom-essential' );
	$pinterest_label = esc_attr__( 'Share this post on Pinterest', 'wbcom-essential' );

	$return = '<div class="adpostsnp-share">
        <div class="adpostsnp-share-item">
            <a target="_blank" rel="noopener noreferrer" class="fa fa-facebook-official"
               href="' . esc_url( "https://www.facebook.com/sharer.php?u={$encoded_permalink}&t={$encoded_title}" ) . '"
               title="' . $facebook_label . '" aria-label="' . $facebook_label . '"><span class="screen-reader-text">' . $facebook_label . '</span></a>
        </div>
        <div class="adpostsnp-share-item">
            <a target="_blank" rel="noopener noreferrer" class="fa fa-twitter-square"
               href="' . esc_url( "https://twitter.com/home?status={$encoded_permalink}" ) . '"
               title="' . $twitter_label . '" aria-label="' . $twitter_label . '"><span class="screen-reader-text">' . $twitter_label . '</span></a>
        </div>
        <div class="adpostsnp-share-item">
            <a target="_blank" rel="noopener noreferrer" class="fa fa-linkedin-square"
               href="' . esc_url( "https://www.linkedin.com/shareArticle?mini=true&url={$encoded_permalink}" ) . '"
               title="' . $linkedin_label . '" aria-label="' . $linkedin_label . '"><span class="screen-reader-text">' . $linkedin_label . '</span></a>
        </div>
        <div class="adpostsnp-share-item">
            <a target="_blank" rel="noopener noreferrer" class="fa fa-pinterest-square"
               href="' . esc_url( "https://pinterest.com/pin/create/button/?url={$encoded_permalink}&media=" . urlencode( $pinterest_url ) . "&description={$encoded_title}" ) . '"
               title="' . $pinterest_label . '" aria-label="' . $pinterest_label . '"><span class="screen-reader-text">' . $pinterest_label . '</span></a>
        </div>
    </div>';

	return $return;

}

/*
 * GET POST TYPE
 *
 * @since 3.6.0
 */
function wbcom_essential_all_post_types() {

	// Select all public post types
	$args = array(
		'public' => true,
	);

	$all_types = get_post_types( $args, 'names', 'and' );

	// Put them in an ordered array filtering the types you don't want

	$sel_types = array();

	foreach ( $all_types as $type ) {

		if ( $type != 'attachment' && $type != 'post' && $type != 'page' ) {
			$sel_types[] = $type;
		}
	}

	// Return Selected Post Types Array
	$return  = '';
	$return .= '<select id="wbcom_essential_posts_revolution_elementor_post_type">';
	foreach ( $sel_types as $slug ) {
		$return .= '<option value="' . $slug . '">' . $slug . '</option>';
	}
	$return .= '</select>';

	return $return;

}

/*
 * WP QUERY
 *
 * @since 3.6.0
 */

function wbcom_essential_posts_revolution_elementor_query(
	$wbcom_query_source,
	$wbcom_query_sticky_posts,
	$wbcom_query_posts_type,
	$wbcom_query_categories,
	$wbcom_query_order,
	$wbcom_query_orderby,
	$wbcom_query_pagination,
	$wbcom_query_pagination_type,
	$wbcom_query_number,
	$wbcom_query_posts_for_page
) {

	if ( $wbcom_query_source == 'wp_custom_posts_type' ) {
		$wbcom_query_sticky_posts = 'allposts';
	}

	if ( $wbcom_query_sticky_posts == 'allposts' ) {

		$query = 'post_type=Post&post_status=publish&orderby=' . $wbcom_query_orderby . '&order=' . $wbcom_query_order . '';

		// CUSTOM POST TYPE
		if ( $wbcom_query_source == 'wp_custom_posts_type' ) {
			$query .= '&post_type=' . $wbcom_query_posts_type . '';
		}

		// CATEGORIES
		if ( $wbcom_query_categories != '' && ! empty( $wbcom_query_categories ) && $wbcom_query_source == 'wp_custom_posts_type' ) {
			$taxonomy_names = get_object_taxonomies( $wbcom_query_posts_type );
			$query         .= '&' . $taxonomy_names[0] . '=' . $wbcom_query_categories . '';
		}

		if ( $wbcom_query_categories != '' && ! empty( $wbcom_query_categories ) && $wbcom_query_source == 'wp_posts' ) {
			$query .= '&category_name=' . $wbcom_query_categories . '';
		}

		if ( $wbcom_query_pagination == 'yes' ) {
			$query .= '&posts_per_page=' . $wbcom_query_posts_for_page . '';
		} else {
			if ( $wbcom_query_number == '' ) {
				$wbcom_query_number = '-1'; }
			$query .= '&posts_per_page=' . $wbcom_query_number . '';
		}

		// PAGINATION
		if ( $wbcom_query_pagination == 'yes' ) {
			if ( get_query_var( 'paged' ) ) {
				$paged = get_query_var( 'paged' );

			} elseif ( get_query_var( 'page' ) ) {
				$paged = get_query_var( 'page' );
			} else {
				$paged = 1;
			}
			$query .= '&paged=' . $paged . '';
		}
		// #PAGINATION

	} else {

		if ( $wbcom_query_pagination == 'yes' ) {
			$wbcom_query_number = $wbcom_query_posts_for_page;
		} else {
			if ( $wbcom_query_number == '' ) {
				$wbcom_query_number = '-1'; }
			$wbcom_query_number = $wbcom_query_number;
		}

		// PAGINATION

		if ( get_query_var( 'paged' ) ) {
			$paged = get_query_var( 'paged' );
		} elseif ( get_query_var( 'page' ) ) {
			$paged = get_query_var( 'page' );
		} else {
			$paged = 1;
		}

		// #PAGINATION

		/* STICKY POST DA FARE ARRAY PER SCRITTURA IN ARRAY */

		$sticky = get_option( 'sticky_posts' );
		$sticky = array_slice( $sticky, 0, 5 );
		$query  = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'orderby'             => $wbcom_query_orderby,
			'order'               => $wbcom_query_order,
			'category_name'       => $wbcom_query_categories,
			'posts_per_page'      => $wbcom_query_number,
			'paged'               => $paged,
			'post__in'            => $sticky,
			'ignore_sticky_posts' => 1,
		);

	}

	return $query;
}

/*
 * NUMERIC PAGINATION
 *
 * @since 3.6.0
 */

function wbcom_essential_posts_revolution_elementor_numeric_pagination( $pages = '', $range = 2, $loop = '' ) {
	$showitems = ( $range * 2 ) + 1;

	global $paged;
	if ( empty( $paged ) ) {
		$paged = 1; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- default the core page number when the query has none.
	}

	if ( $pages == '' ) {
		$pages = $loop->max_num_pages;
		if ( ! $pages ) {
			$pages = 1;
		}
	}

	$return = '';

	if ( 1 != $pages ) {
		$return .= "<div class='wb-pagination numeric'>";
		if ( $paged > 2 && $paged > $range + 1 && $showitems < $pages ) {
			$return .= "<a href='" . get_pagenum_link( 1 ) . "'>&laquo;</a>";
		}
		if ( $paged > 1 && $showitems < $pages ) {
			$return .= "<a href='" . get_pagenum_link( $paged - 1 ) . "'>&lsaquo;</a>";
		}

		for ( $i = 1; $i <= $pages; $i++ ) {
			if ( 1 != $pages && ( ! ( $i >= $paged + $range + 1 || $i <= $paged - $range - 1 ) || $pages <= $showitems ) ) {
				$return .= ( $paged == $i ) ? "<span class='current'>" . $i . '</span>' : "<a href='" . get_pagenum_link( $i ) . "' class='inactive' >" . $i . '</a>';
			}
		}

		if ( $paged < $pages && $showitems < $pages ) {
			$return .= "<a href='" . get_pagenum_link( $paged + 1 ) . "'>&rsaquo;</a>";
		}
		if ( $paged < $pages - 1 && $paged + $range - 1 < $pages && $showitems < $pages ) {
			$return .= "<a href='" . get_pagenum_link( $pages ) . "'>&raquo;</a>";
		}
		$return .= "</div>\n";
	}

	return $return;
}

/**
 * REST URL for a BuddyPress or BuddyBoss Platform route.
 *
 * BuddyPress serves its REST API under buddypress/v1 and BuddyBoss Platform
 * under buddyboss/v1; both expose the namespace through bp_rest_namespace()
 * and bp_rest_version(). Blocks must build their endpoints here instead of
 * hard-coding either namespace.
 *
 * @since 4.7.1
 *
 * @param string $route Route below the namespace, e.g. 'members'.
 * @return string Full REST URL.
 */
function wbcom_essential_bp_rest_url( $route ) {
	return rest_url( wbcom_essential_bp_rest_route( $route ) );
}

/**
 * Route path for a BuddyPress or BuddyBoss Platform endpoint, for rest_do_request().
 *
 * @since 4.7.4
 *
 * @param string $route Route below the namespace, e.g. 'activity'.
 * @return string Route path such as '/buddypress/v1/activity'.
 */
function wbcom_essential_bp_rest_route( $route ) {
	$namespace = function_exists( 'bp_rest_namespace' ) && function_exists( 'bp_rest_version' )
		? bp_rest_namespace() . '/' . bp_rest_version()
		: 'buddypress/v1';

	return '/' . $namespace . '/' . ltrim( $route, '/' );
}

if ( ! function_exists( '_is_theme_active' ) ) {
	/**
	 * Old name of wbcom_essential_is_theme_active(), kept for themes and child themes that call it.
	 *
	 * @deprecated 4.7.2 Use wbcom_essential_is_theme_active().
	 * @param string $theme Theme name or folder slug.
	 * @return bool
	 */
	function _is_theme_active( $theme ) {
		return wbcom_essential_is_theme_active( $theme );
	}
}

if ( ! function_exists( '_get_column_class' ) ) {
	/**
	 * Old name of wbcom_essential_get_column_class(), kept for themes and child themes that call it.
	 *
	 * @deprecated 4.7.2 Use wbcom_essential_get_column_class().
	 * @param string $type     Column count word.
	 * @param string $viewport Viewport.
	 * @return mixed|string
	 */
	function _get_column_class( $type, $viewport = '' ) {
		return wbcom_essential_get_column_class( $type, $viewport );
	}
}

/**
 * Tax query clause that keeps product lists to what a shopper can see in the shop: products hidden from the
 * catalog are left out, and out-of-stock ones too when WooCommerce > Settings > Products > Inventory hides them.
 * Uses WooCommerce's own visibility terms, the same check its shop loops make.
 *
 * @return array A tax_query clause, or an empty array when there is nothing to exclude.
 */
function wbcom_essential_product_visibility_tax_query() {
	if ( ! function_exists( 'wc_get_product_visibility_term_ids' ) ) {
		return array();
	}
	$ids     = wc_get_product_visibility_term_ids();
	$exclude = array();
	if ( ! empty( $ids['exclude-from-catalog'] ) ) {
		$exclude[] = (int) $ids['exclude-from-catalog'];
	}
	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) && ! empty( $ids['outofstock'] ) ) {
		$exclude[] = (int) $ids['outofstock'];
	}
	return $exclude
		? array(
			'taxonomy' => 'product_visibility',
			'field'    => 'term_taxonomy_id',
			'terms'    => $exclude,
			'operator' => 'NOT IN',
		)
		: array();
}

/**
 * Image URL a widget may show: Elementor's grey placeholder only ever appears in the editor.
 *
 * Widgets default their image controls to Elementor's placeholder so the editor preview has
 * something to show; an item the owner never gave an image must not publish it to visitors.
 *
 * @param array|string $image Elementor media control value, or a URL.
 * @return string The URL to print, or '' for nothing.
 */
function wbcom_essential_widget_image_url( $image ) {
	$url = is_array( $image ) ? (string) ( $image['url'] ?? '' ) : (string) $image;
	if ( '' === $url || ! class_exists( '\Elementor\Utils' ) || \Elementor\Utils::get_placeholder_image_src() !== $url ) {
		return $url;
	}
	return \Elementor\Plugin::instance()->editor->is_edit_mode() ? $url : '';
}

/**
 * Editor-only empty state for an Elementor widget that has no content yet.
 *
 * Widgets start with empty content instead of sample copy, so nothing placeholder-like
 * reaches visitors. In the Elementor editor this prints a short prompt telling the
 * owner what to fill in; on the live page it prints nothing.
 *
 * @param string $message What the owner should add, already translated.
 * @return void
 */
function wbcom_essential_elementor_empty_state( $message ) {
	if ( ! class_exists( '\Elementor\Plugin' ) || ! \Elementor\Plugin::instance()->editor->is_edit_mode() ) {
		return;
	}
	echo '<p class="wbcom-essential-empty-state" style="margin:0;padding:16px;border:1px dashed currentColor;border-radius:4px;opacity:.75;text-align:center;">' . esc_html( $message ) . '</p>';
}

/**
 * Load the attachment posts and meta for a widget's repeater images in two queries.
 *
 * Repeater widgets (slides, team members, timeline items, portfolio items) look up
 * each item's image while rendering; without this every item costs its own post
 * and meta query.
 *
 * @param array    $items Repeater rows from the widget settings.
 * @param string[] $keys  Row keys that hold an Elementor media value ( array( 'id' => ... ) ).
 * @return void
 */
function wbcom_essential_prime_repeater_images( $items, $keys = array( 'image' ) ) {
	$ids = array();
	foreach ( (array) $items as $item ) {
		foreach ( (array) $keys as $key ) {
			if ( ! empty( $item[ $key ]['id'] ) ) {
				$ids[] = absint( $item[ $key ]['id'] );
			}
		}
	}
	if ( $ids ) {
		_prime_post_caches( array_unique( $ids ), false, true );
	}
}

/**
 * The category-like taxonomy of a post type: the hierarchical REST taxonomy whose name has 'cat' in it,
 * else the first hierarchical one (category, product_cat, ld_course_category...). '' when it has none.
 *
 * @since 4.7.4
 *
 * @param string $post_type Post type.
 * @return string Taxonomy name or ''.
 */
function wbcom_essential_category_taxonomy( $post_type ) {
	$found = '';
	foreach ( get_object_taxonomies( (string) $post_type, 'objects' ) as $taxonomy ) {
		if ( ! $taxonomy->hierarchical || ! $taxonomy->show_in_rest ) {
			continue;
		}
		// A post type can have several (WooCommerce: product_brand and product_cat): prefer the category one.
		if ( false !== strpos( $taxonomy->name, 'cat' ) ) {
			return $taxonomy->name;
		}
		$found = '' !== $found ? $found : $taxonomy->name;
	}
	return $found;
}

/**
 * A date and time saved without a time zone (e.g. '2026-12-04 18:00'), read in the site's time zone
 * (Settings > General; not a per-member display zone, so the moment is the same for everyone),
 * as an ISO 8601 string with offset, so every visitor's browser counts to the same moment.
 *
 * @since 4.7.4
 *
 * @param string $local Saved date and time.
 * @return string ISO 8601 date, or '' when it cannot be read.
 */
function wbcom_essential_site_datetime_to_iso( $local ) {
	$local = trim( (string) $local );
	$date  = '' !== $local ? date_create_immutable( $local, wp_timezone() ) : false;
	return $date ? $date->format( 'c' ) : '';
}

/**
 * How complete a member's BuddyPress profile is, step by step.
 *
 * Shared by the Profile completion block and Elementor widget. Each profile field group is one step
 * (a repeater group counts its first set of fields only), plus the profile and cover photo when
 * uploads for them are on. Worked out once per page view per member and set of steps.
 *
 * @since 4.8.0
 *
 * @param int   $user_id Member ID.
 * @param array $args {
 *     Steps to count.
 *
 *     @type bool  $photo  Count the profile photo. Default true.
 *     @type bool  $cover  Count the cover photo. Default true.
 *     @type int[]|null $groups Field group IDs to count; null counts every group. Default null.
 * }
 * @return array{percent:int,total:int,completed:int,edit_url:string,steps:array<int,array{label:string,link:string,total:int,completed:int,done:bool}>}|array Empty when there is nothing to count.
 */
function wbcom_essential_profile_progress( $user_id, $args = array() ) {
	static $cache = array();

	$user_id = absint( $user_id );
	$args    = wp_parse_args(
		$args,
		array(
			'photo'  => true,
			'cover'  => true,
			'groups' => null,
		)
	);
	$groups  = null === $args['groups'] ? null : array_filter( array_map( 'absint', (array) $args['groups'] ) );
	$key     = $user_id . '|' . (int) $args['photo'] . (int) $args['cover'] . '|' . ( null === $groups ? 'all' : implode( ',', $groups ) );
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	if ( ! $user_id || ! function_exists( 'bp_is_active' ) || ! bp_is_active( 'xprofile' ) ) {
		$cache[ $key ] = array();
		return array();
	}

	$url = static function ( $chunks ) use ( $user_id ) {
		return trailingslashit( trailingslashit( wbcom_essential_get_user_domain( $user_id ) ) . implode( '/', $chunks ) );
	};

	$steps = array();
	foreach ( bp_xprofile_get_groups(
		array(
			'user_id'          => $user_id,
			'fetch_fields'     => true,
			'fetch_field_data' => true,
		)
	) as $group ) {
		if ( empty( $group->fields ) || ( null !== $groups && ! in_array( (int) $group->id, $groups, true ) ) ) {
			continue;
		}
		$repeater = 'on' === bp_xprofile_get_meta( $group->id, 'group', 'is_repeater_enabled', true );
		$total    = 0;
		$done     = 0;
		foreach ( $group->fields as $field ) {
			if ( $repeater && (int) bp_xprofile_get_meta( $field->id, 'field', '_clone_number', true ) > 1 ) {
				continue;
			}
			++$total;
			if ( ! empty( maybe_unserialize( $field->data->value ?? '' ) ) ) {
				++$done;
			}
		}
		$steps[] = array(
			'label'     => $group->name,
			'link'      => $url( array( bp_get_profile_slug(), 'edit', 'group', (int) $group->id ) ),
			'total'     => $total,
			'completed' => $done,
			'done'      => $total === $done,
		);
	}
	if ( $args['photo'] && ! bp_disable_avatar_uploads() ) {
		$has     = (int) bp_get_user_has_avatar( $user_id );
		$steps[] = array(
			'label'     => __( 'Profile Photo', 'wbcom-essential' ),
			'link'      => $url( array( bp_get_profile_slug(), 'change-avatar' ) ),
			'total'     => 1,
			'completed' => $has,
			'done'      => (bool) $has,
		);
	}
	if ( $args['cover'] && ! bp_disable_cover_image_uploads() ) {
		$has     = (int) bp_attachments_get_user_has_cover_image( $user_id );
		$steps[] = array(
			'label'     => __( 'Cover Photo', 'wbcom-essential' ),
			'link'      => $url( array( bp_get_profile_slug(), 'change-cover-image' ) ),
			'total'     => 1,
			'completed' => $has,
			'done'      => (bool) $has,
		);
	}

	$total     = array_sum( wp_list_pluck( $steps, 'total' ) );
	$completed = array_sum( wp_list_pluck( $steps, 'completed' ) );
	$result    = $total ? array(
		'percent'   => (int) round( $completed * 100 / $total ),
		'total'     => $total,
		'completed' => $completed,
		'steps'     => $steps,
		'edit_url'  => $url( array( bp_get_profile_slug(), 'edit' ) ),
	) : array();

	/**
	 * Filters a member's profile progress before the block or widget shows it.
	 *
	 * @since 4.8.0
	 * @param array $result  Progress: percent, total, completed, steps, edit_url.
	 * @param int   $user_id Member ID.
	 * @param array $args    Steps counted.
	 */
	$cache[ $key ] = (array) apply_filters( 'wbcom_essential_profile_progress', $result, $user_id, $args );
	return $cache[ $key ];
}

if ( ! function_exists( 'wbcom_essential_get_header' ) ) {
	/**
	 * Opens an Essential page template. A classic theme gets get_header(). A block theme has no header.php, so this
	 * renders the theme's header template part and buffers the template; wbcom_essential_get_footer() prints the page.
	 *
	 * @since 4.8.0
	 */
	function wbcom_essential_get_header() {
		if ( ! wp_is_block_theme() ) {
			get_header();
			return;
		}
		$GLOBALS['wbcom_essential_block_header'] = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' );
		ob_start();
	}
}

if ( ! function_exists( 'wbcom_essential_get_footer' ) ) {
	/**
	 * Closes an Essential page template: get_footer() on a classic theme. On a block theme it prints the whole page
	 * as core's template-canvas.php does: everything is rendered before wp_head(), because a block theme prints
	 * block-support styles (layout, spacing) in the head only.
	 *
	 * @since 4.8.0
	 */
	function wbcom_essential_get_footer() {
		if ( ! wp_is_block_theme() ) {
			get_footer();
			return;
		}
		$content = (string) ob_get_clean();
		$footer  = do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' );
		$header  = (string) ( $GLOBALS['wbcom_essential_block_header'] ?? '' );
		if ( ! has_action( 'wp_head', '_block_template_viewport_meta_tag' ) ) {
			add_action( 'wp_head', '_block_template_viewport_meta_tag', 0 );
		}
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
		<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
		<?php wp_body_open(); ?>
<div class="wp-site-blocks">
		<?php
		echo $header . $content . $footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered block markup and the template's own escaped output.
		?>
</div>
		<?php wp_footer(); ?>
</body>
</html>
		<?php
	}
}

if ( ! function_exists( 'wbcom_essential_comments' ) ) {
	/**
	 * Prints the comments of the current post: comments_template() on a classic theme, core's Comments block on a
	 * block theme (it has no comments.php, so comments_template() would print core's unstyled fallback).
	 *
	 * @since 4.8.0
	 */
	function wbcom_essential_comments() {
		if ( ! wp_is_block_theme() ) {
			comments_template();
			return;
		}
		// Core's default Comments block layout, as the block editor inserts it.
		$markup = '<!-- wp:comments --><div class="wp-block-comments">'
			. '<!-- wp:comments-title /-->'
			. '<!-- wp:comment-template -->'
			. '<!-- wp:group {"layout":{"type":"flex","flexWrap":"nowrap","verticalAlignment":"top"}} --><div class="wp-block-group">'
			. '<!-- wp:avatar {"size":40,"style":{"border":{"radius":"20px"}}} /-->'
			. '<!-- wp:group {"layout":{"type":"default"}} --><div class="wp-block-group">'
			. '<!-- wp:comment-author-name {"fontSize":"small"} /-->'
			. '<!-- wp:group {"layout":{"type":"flex"},"style":{"spacing":{"margin":{"top":"0px","bottom":"0px"}}}} --><div class="wp-block-group" style="margin-top:0px;margin-bottom:0px">'
			. '<!-- wp:comment-date {"fontSize":"small"} /--><!-- wp:comment-edit-link {"fontSize":"small"} /-->'
			. '</div><!-- /wp:group -->'
			. '<!-- wp:comment-content /--><!-- wp:comment-reply-link {"fontSize":"small"} /-->'
			. '</div><!-- /wp:group -->'
			. '</div><!-- /wp:group -->'
			. '<!-- /wp:comment-template -->'
			. '<!-- wp:comments-pagination --><!-- wp:comments-pagination-previous /--><!-- wp:comments-pagination-numbers /--><!-- wp:comments-pagination-next /--><!-- /wp:comments-pagination -->'
			. '<!-- wp:post-comments-form /-->'
			. '</div><!-- /wp:comments -->';
		$context = array(
			'postId'   => get_the_ID(),
			'postType' => get_post_type(),
		);
		foreach ( parse_blocks( $markup ) as $block ) {
			echo ( new WP_Block( $block, $context ) )->render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered block markup.
		}
	}
}
