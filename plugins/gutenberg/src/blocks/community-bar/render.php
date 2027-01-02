<?php
/**
 * Server-side render for the Community Header Bar block.
 *
 * Signed-in members get search, messages, friend requests, notifications, the cart and their member
 * menu. Each panel is a native popover anchored to its button, so there is no script. Visitors get
 * search, the cart, Sign in and (when sign-up is open) Register. Parts whose BuddyPress component is
 * off are left out. On BuddyNext the bell and member menu are BuddyNext's own blocks.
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

$unique_id = ! empty( $attributes['uniqueId'] ) ? $attributes['uniqueId'] : '';
\WBCOM_ESSENTIAL\Gutenberg\WBE_CSS::add( $unique_id, $attributes );

$cb_user_id  = get_current_user_id();
$cb_has_bp   = function_exists( 'bp_is_active' );
$cb_bn       = defined( 'BUDDYNEXT_VERSION' );
$cb_registry = WP_Block_Type_Registry::get_instance();
$cb_list_max = 5;

// Lucide icons, inline so they take the text colour.
$cb_icon = static function ( $name ) {
	$paths = array(
		'search'  => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
		'mail'    => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
		'friends' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6"/><path d="M22 11h-6"/>',
		'bell'    => '<path d="M10.268 21a2 2 0 0 0 3.464 0"/><path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326"/>',
		'chevron' => '<path d="m6 9 6 6 6-6"/>',
	);
	return '<svg class="wbe-community-bar__svg" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
};

/*
 * One button + popover pair. $panel is already-escaped HTML. The button is tied to its panel with
 * popovertarget and to its position with a CSS anchor name.
 */
$cb_item = static function ( $key, $label, $button_inner, $panel, $count = 0, $button_class = 'wbe-community-bar__icon' ) {
	$id    = wp_unique_id( 'wbe-cb-' . $key . '-' );
	$badge = $count > 0
		? '<span class="wbe-community-bar__badge" aria-hidden="true">' . esc_html( wbcom_essential_get_header_counter_label( $count ) ) . '</span>'
		: '';
	/* translators: 1: item name such as "Messages", 2: unread count. */
	$aria = $count > 0 ? sprintf( __( '%1$s, %2$d new', 'wbcom-essential' ), $label, $count ) : $label;
	return '<div class="wbe-community-bar__item wbe-community-bar__item--' . esc_attr( $key ) . '">'
		. '<button type="button" class="' . esc_attr( $button_class ) . '" popovertarget="' . esc_attr( $id ) . '" aria-label="' . esc_attr( $aria ) . '" style="anchor-name:--' . esc_attr( $id ) . '">' . $button_inner . $badge . '</button>'
		. '<div id="' . esc_attr( $id ) . '" class="wbe-community-bar__panel" popover style="position-anchor:--' . esc_attr( $id ) . '">' . $panel . '</div>'
		. '</div>';
};

// Panel with a title, a list (or empty text) and a "see all" link.
$cb_panel = static function ( $title, $rows, $empty_text, $all_url, $all_label ) {
	$html  = '<p class="wbe-community-bar__panel-title">' . esc_html( $title ) . '</p>';
	$html .= $rows
		? '<ul class="wbe-community-bar__list">' . implode( '', $rows ) . '</ul>'
		: '<p class="wbe-community-bar__empty">' . esc_html( $empty_text ) . '</p>';
	if ( $all_url ) {
		$html .= '<a class="wbe-community-bar__all" href="' . esc_url( $all_url ) . '">' . esc_html( $all_label ) . '</a>';
	}
	return $html;
};

$items = array();

if ( ! empty( $attributes['showSearch'] ) ) {
	$items[] = $cb_item(
		'search',
		__( 'Search', 'wbcom-essential' ),
		$cb_icon( 'search' ),
		'<p class="wbe-community-bar__panel-title">' . esc_html__( 'Search', 'wbcom-essential' ) . '</p>' . do_blocks( '<!-- wp:search {"label":"' . esc_attr__( 'Search', 'wbcom-essential' ) . '","showLabel":false,"buttonText":"' . esc_attr__( 'Search', 'wbcom-essential' ) . '"} /-->' )
	);
}

if ( $cb_user_id && $cb_has_bp ) {
	$cb_home = trailingslashit( wbcom_essential_get_user_domain( $cb_user_id ) );

	if ( ! empty( $attributes['showMessages'] ) && bp_is_active( 'messages' ) ) {
		$rows = array();
		if ( bp_has_message_threads(
			array(
				'user_id'  => $cb_user_id,
				'box'      => 'inbox',
				'type'     => 'all',
				'per_page' => $cb_list_max,
				'max'      => $cb_list_max,
			)
		) ) {
			while ( bp_message_threads() ) {
				bp_message_thread();
				$rows[] = '<li class="wbe-community-bar__row' . ( bp_message_thread_has_unread() ? ' is-unread' : '' ) . '">'
					. bp_get_message_thread_avatar(
						array(
							'width'  => 36,
							'height' => 36,
						)
					)
					. '<a class="wbe-community-bar__row-text" href="' . esc_url( bp_get_message_thread_view_link() ) . '">'
					. '<strong>' . esc_html( wp_strip_all_tags( bp_get_message_thread_subject() ) ) . '</strong>'
					. '<span>' . esc_html( wp_strip_all_tags( bp_get_message_thread_excerpt() ) ) . '</span></a></li>';
			}
		}
		$items[] = $cb_item(
			'messages',
			__( 'Messages', 'wbcom-essential' ),
			$cb_icon( 'mail' ),
			$cb_panel( __( 'Messages', 'wbcom-essential' ), $rows, __( 'No messages yet.', 'wbcom-essential' ), $cb_home . bp_get_messages_slug() . '/', __( 'All messages', 'wbcom-essential' ) ),
			(int) messages_get_unread_count( $cb_user_id )
		);
	}

	if ( ! empty( $attributes['showFriends'] ) && wbcom_essential_has_friend_requests_support() ) {
		$requesters = array_slice( array_map( 'intval', (array) friends_get_friendship_request_user_ids( $cb_user_id ) ), 0, $cb_list_max );
		cache_users( $requesters );
		$rows = array();
		foreach ( $requesters as $requester ) {
			$friendship = friends_get_friendship_id( $requester, $cb_user_id );
			$name       = bp_core_get_user_displayname( $requester );
			$rows[]     = '<li class="wbe-community-bar__row">'
				. bp_core_fetch_avatar(
					array(
						'item_id' => $requester,
						'width'   => 36,
						'height'  => 36,
						'html'    => true,
					)
				)
				. '<a class="wbe-community-bar__row-text" href="' . esc_url( wbcom_essential_get_user_domain( $requester ) ) . '"><strong>' . esc_html( $name ) . '</strong></a>'
				. '<span class="wbe-community-bar__actions">'
				. '<a class="wbe-community-bar__action is-primary" href="' . esc_url( wbcom_essential_get_friend_request_action_url( $friendship, 'accept' ) ) . '">' . esc_html__( 'Accept', 'wbcom-essential' ) . '<span class="screen-reader-text"> ' . esc_html( $name ) . '</span></a>'
				. '<a class="wbe-community-bar__action" href="' . esc_url( wbcom_essential_get_friend_request_action_url( $friendship, 'reject' ) ) . '">' . esc_html__( 'Decline', 'wbcom-essential' ) . '<span class="screen-reader-text"> ' . esc_html( $name ) . '</span></a>'
				. '</span></li>';
		}
		$items[] = $cb_item(
			'friends',
			__( 'Friend requests', 'wbcom-essential' ),
			$cb_icon( 'friends' ),
			$cb_panel( __( 'Friend requests', 'wbcom-essential' ), $rows, __( 'No pending requests.', 'wbcom-essential' ), wbcom_essential_get_friend_requests_url( $cb_user_id ), __( 'All requests', 'wbcom-essential' ) ),
			wbcom_essential_get_friend_requests_count( $cb_user_id )
		);
	}

	if ( ! empty( $attributes['showNotifications'] ) && bp_is_active( 'notifications' ) ) {
		$rows = array();
		if ( bp_has_notifications(
			array(
				'user_id'  => $cb_user_id,
				'is_new'   => 1,
				'per_page' => $cb_list_max,
				'max'      => $cb_list_max,
			)
		) ) {
			while ( bp_the_notifications() ) {
				bp_the_notification();
				$rows[] = '<li class="wbe-community-bar__row is-unread"><span class="wbe-community-bar__row-text">'
					. wp_kses_post( bp_get_the_notification_description() )
					. '<span>' . esc_html( bp_get_the_notification_time_since() ) . '</span></span></li>';
			}
		}
		$items[] = $cb_item(
			'notifications',
			__( 'Notifications', 'wbcom-essential' ),
			$cb_icon( 'bell' ),
			$cb_panel( __( 'Notifications', 'wbcom-essential' ), $rows, __( 'You are all caught up.', 'wbcom-essential' ), $cb_home . bp_get_notifications_slug() . '/', __( 'All notifications', 'wbcom-essential' ) ),
			(int) bp_notifications_get_unread_notification_count( $cb_user_id )
		);
	}
} elseif ( $cb_user_id && $cb_bn && ! empty( $attributes['showNotifications'] ) && $cb_registry->is_registered( 'buddynext/notification-bell' ) ) {
	$items[] = '<div class="wbe-community-bar__item">' . do_blocks( '<!-- wp:buddynext/notification-bell /-->' ) . '</div>';
}

if ( ! empty( $attributes['showCart'] ) && class_exists( 'WooCommerce' ) && $cb_registry->is_registered( 'woocommerce/mini-cart' ) ) {
	$items[] = '<div class="wbe-community-bar__item wbe-community-bar__item--cart">' . do_blocks( '<!-- wp:woocommerce/mini-cart /-->' ) . '</div>';
}

if ( $cb_user_id && ! empty( $attributes['showUserMenu'] ) ) {
	if ( $cb_bn && $cb_registry->is_registered( 'buddynext/header-user-menu' ) ) {
		$items[] = '<div class="wbe-community-bar__item">' . do_blocks( '<!-- wp:buddynext/header-user-menu /-->' ) . '</div>';
	} else {
		$cb_user  = wp_get_current_user();
		$cb_name  = $cb_has_bp ? bp_core_get_user_displayname( $cb_user_id ) : $cb_user->display_name;
		$cb_links = array();
		if ( $cb_has_bp && function_exists( 'bp_get_nav_menu_items' ) && ! empty( buddypress()->members->nav ) && buddypress()->members->nav->get_primary() ) { // No member menu in the editor's preview: BuddyPress would warn.
			// The member's own BuddyPress navigation: follows the components the owner turned on.
			foreach ( bp_get_nav_menu_items( 'members' ) as $nav ) {
				if ( empty( $nav->parent ) ) { // Top-level items only.
					$cb_links[] = '<li><a href="' . esc_url( $nav->link ) . '">' . esc_html( wp_strip_all_tags( $nav->name ) ) . '</a></li>';
				}
			}
		} else {
			$cb_links[] = '<li><a href="' . esc_url( get_edit_profile_url( $cb_user_id ) ) . '">' . esc_html__( 'Edit profile', 'wbcom-essential' ) . '</a></li>';
		}
		$cb_links[] = '<li class="wbe-community-bar__logout"><a href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">' . esc_html__( 'Log out', 'wbcom-essential' ) . '</a></li>';

		$cb_head = '<div class="wbe-community-bar__me">' . get_avatar( $cb_user_id, 44 ) . '<span><strong>' . esc_html( $cb_name ) . '</strong>';
		if ( $cb_has_bp ) {
			$cb_head .= '<a href="' . esc_url( wbcom_essential_get_user_domain( $cb_user_id ) ) . '">' . esc_html__( 'View profile', 'wbcom-essential' ) . '</a>';
		}
		$cb_head .= '</span></div>';

		$items[] = $cb_item(
			'user',
			/* translators: %s: member display name. */
			sprintf( __( 'Account menu for %s', 'wbcom-essential' ), $cb_name ),
			get_avatar( $cb_user_id, 32, '', '', array( 'class' => 'wbe-community-bar__avatar' ) )
				. ( ! empty( $attributes['showUserName'] ) ? '<span class="wbe-community-bar__name">' . esc_html( $cb_name ) . '</span>' : '' )
				. $cb_icon( 'chevron' ),
			$cb_head . '<ul class="wbe-community-bar__menu">' . implode( '', $cb_links ) . '</ul>',
			0,
			'wbe-community-bar__user'
		);
	}
}

if ( ! $cb_user_id ) {
	// Back to the page the visitor is on (profiles, groups, forums, archives, search), as core's wp_login_form() does.
	// Login sends it through wp_safe_redirect(), so a forged host cannot leave the site.
	$cb_redirect = ( is_ssl() ? 'https://' : 'http://' ) . sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ?? '' ) ) . esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) );
	$cb_auth     = '<a class="wbe-community-bar__signin" href="' . esc_url( wp_login_url( $cb_redirect ) ) . '">' . esc_html__( 'Sign in', 'wbcom-essential' ) . '</a>';
	$cb_signups  = function_exists( 'bp_get_signup_allowed' ) ? bp_get_signup_allowed() : (bool) get_option( 'users_can_register' );
	if ( ! empty( $attributes['showRegister'] ) && $cb_signups ) {
		$cb_auth .= '<a class="wbe-community-bar__register" href="' . esc_url( wp_registration_url() ) . '">' . esc_html__( 'Register', 'wbcom-essential' ) . '</a>';
	}
	$items[] = '<div class="wbe-community-bar__item wbe-community-bar__item--auth">' . $cb_auth . '</div>';
}

if ( ! $items ) {
	return;
}

$style = \WBCOM_ESSENTIAL\Gutenberg\WBE_Elements::color_vars(
	$attributes,
	array(
		'iconColor'  => '--wbe-cb-icon',
		'badgeColor' => '--wbe-cb-badge',
	)
);

$justify = in_array( $attributes['justify'] ?? 'end', array( 'start', 'center', 'end' ), true ) ? $attributes['justify'] : 'end';
$wrapper = get_block_wrapper_attributes(
	array_filter(
		array(
			'class'      => trim( 'wbe-block-' . $unique_id . ' wbe-community-bar wbe-community-bar--' . $justify . ' ' . \WBCOM_ESSENTIAL\Gutenberg\WBE_CSS::get_visibility_classes( $attributes ) ),
			'style'      => $style,
			'aria-label' => __( 'Account', 'wbcom-essential' ),
		)
	)
);

echo '<nav ' . $wrapper . '>' . implode( '', $items ) . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Every part above is escaped where it is built; core and BuddyPress helpers return safe HTML.
