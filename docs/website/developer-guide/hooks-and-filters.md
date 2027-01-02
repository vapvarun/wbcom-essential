# Hooks and Filters

Wbcom Essential offers actions and filters so you can change its behaviour from a small plugin or your child theme, without editing the plugin. Hook names that start with `wbcom_essential` are the supported ones. A handful of older hooks that start with `wbcom_` are listed at the end.

## Plugin lifecycle

| Hook | Type | When it fires |
|------|------|---------------|
| `wbcom_essential_activated` | Action | After the activation routine. Receives `$previous_version`, empty on a fresh install. |
| `wbcom_essential_deactivated` | Action | After deactivation. Use it to clear your own caches. Options are kept. |
| `wbcom_essential_upgraded` | Action | After upgrade routines finish. Receives `$stored`, the version the site was on before. |
| `wbcom_essential/init` | Action | When the Elementor part of the plugin has loaded. |
| `wbcom_essential/get_elements` | Filter | The list of Elementor widgets to register. Receives and returns the `$elements` array. |

Put these snippets in your child theme's `functions.php` or in a small plugin. Each one was tested with Wbcom Essential 4.7.2.

Remove one Elementor widget from the editor. The array key is the widget's folder and class name.

```php
add_filter( 'wbcom_essential/get_elements', function ( $elements ) {
	unset( $elements['WooCommerce/AddBanner'] );
	return $elements;
} );
```

Log each update. `$previous` is the version the site ran before.

```php
add_action( 'wbcom_essential_upgraded', function ( $previous ) {
	error_log( 'Wbcom Essential updated from ' . $previous . ' to ' . WBCOM_ESSENTIAL_VERSION );
} );
```

## Login security

See [Login Security](../features/login-security.md) for what these do.

| Hook | Type | Purpose |
|------|------|---------|
| `wbcom_essential_login_security_enabled` | Filter | Return `false` to turn off the lockout and the spam trap. Default `true`. |
| `wbcom_essential_login_security_trusted_proxies` | Filter | Array of proxy IP addresses or CIDR ranges (IPv4 or IPv6) whose forwarded IP headers are trusted. Default empty. |
| `wbcom_essential_single_post_sidebars` | Filter | Sidebar IDs the Classic post template checks, in order; the first with widgets is shown. Default `array( 'sidebar-1', 'sidebar-right' )`. |
| `wbcom_essential_login_security_client_ip` | Filter | The IP address used for the lockout. Receives `$ip`. |

Trust your load balancer's private range, so the lockout reads the visitor's real IP from `CF-Connecting-IP`, `X-Forwarded-For` or `X-Real-IP`. Requests from any other address still use `REMOTE_ADDR`.

```php
add_filter( 'wbcom_essential_login_security_trusted_proxies', function ( $proxies ) {
	$proxies[] = '10.0.0.0/8';
	return $proxies;
} );
```

## EDD account and checkout

| Hook | Type | Purpose |
|------|------|---------|
| `wbcom_essential_edd_dashboard_top` | Action | Runs at the top of the Account Dashboard tab. Receives `$customer`, an EDD customer or `false`. |
| `wbcom_essential_edd_dashboard_after_greeting` | Action | Runs after the greeting, before the marketing sections. Receives `$customer`. |
| `wbcom_essential_edd_free_plugins_top` | Action | Runs at the top of the Free Plugins tab. Receives `$customer`. |
| `wbcom_essential_edd_free_download_ids` | Filter | The download IDs shown on the Free Plugins tab. Receives an array of IDs. |
| `wbcom_essential_edd_offers_shop_url` | Filter | The shop URL the special-offers banner links to. |
| `wbcom_essential_cancel_feedback_email` | Filter | The email sent to the site admin when a customer cancels a subscription. Receives an array with `to`, `subject` and `body`, then the subscription, the reason key and the comment. |
| `wbcom_essential_edd_login_icon_html` | Filter | The brand mark shown on the Account Dashboard login card. Return your own `<img>`. |
| `wbcom_edd_checkout_trustpilot` | Filter | The Trustpilot data of the Checkout Social Proof block: `enabled`, `rating`, `total`, `url` and `reviews`. |
| `wbcom_essential_edd_free_claim_limit` | Filter | Free claims allowed per user per hour. Default `10`. |
| `wbcom_essential_free_claim` | Action | After a free product is claimed. Receives `$download_id`, `$user_id`, `$payment_id`. |
| `wbcom_essential_product_catalog_public_permission` | Filter | Whether the Product Catalog's product and category routes are public. Default `true`. Return `false` or a `WP_Error` to restrict them. |

Allow the catalog routes for logged-in visitors only. Everyone else gets `401 rest_forbidden`.

```php
add_filter( 'wbcom_essential_product_catalog_public_permission', function () {
	return is_user_logged_in();
} );
```

## Write with AI

| Hook | Type | What it does |
|------|------|--------------|
| `wbcom_essential_ai_draft_capability` | Filter | The capability needed to use Write with AI in the editor. Default `edit_pages`. Since 4.8.1. |
| `wbcom_essential_ai_draft_hourly_limit` | Filter | How many times one person can use it in an hour. Default `20`. Since 4.8.1. |

## Ready-made looks

A look is a WordPress block variation in the block's `block.json`. The editor's **Ready-made look** list and the AI abilities (`get-component`, `compose-page`, `insert-block`) read the same ones, so the WordPress filter `get_block_type_variations` (WordPress 6.5) changes both.

This removes one look and adds another:

```php
add_filter( 'get_block_type_variations', function ( $looks, $block_type ) {
	if ( 'wbcom-essential/cta' !== $block_type->name ) {
		return $looks;
	}
	$looks = array_values( array_filter( $looks, fn( $look ) => 'inline' !== $look['name'] ) );
	foreach ( $looks as $look ) {
		if ( 'strip' === $look['name'] ) {
			$look['name']               = 'dark-strip';
			$look['title']              = 'Call to action: dark strip';
			$look['isActive']           = array( 'look' );
			$look['attributes']['look'] = 'strip dark';
			$looks[]                    = $look;
		}
	}
	return $looks;
}, 10, 2 );
```

The `look` value becomes classes on the block: `strip dark` gives `wbe-cta--look-strip wbe-cta--look-dark`. Style the new one in your theme:

```css
.wbe-cta--look-dark {
	--wbe-cta-strip-bg: #101828;
	--wbe-cta-strip-fg: #ffffff;
}
```

- Hero Section, Feature Grid, Testimonial Carousel, Promo Banner, Stats Counter, FAQ Accordion and CTA Section have the `look` attribute.
- Keep the other attributes of the look you copy. AI tools offer a new look only when its other attributes match one of ours, because PHP cannot run a block's `save()`. The editor lists it either way.
- Keep the scope `block`; a variation without it does not show in the list.

## Templates and theme detection

| Hook | Type | Purpose |
|------|------|---------|
| `wbcom_essential_locate_template` | Filter | The resolved template path. Receives `$template`, `$template_name`, `$template_path`, `$default_path`. See [Template Overrides](template-overrides.md). |
| `wbcom_essential_friend_requests_data` | Filter | The friend requests shown in the header widgets. Receives `$requests`, `$user_id`, `$limit`. |
| `wbcom_essential_profile_progress` | Filter | A member's profile progress, before the Profile Completion block or widget shows it. Replaces `wbcom_essential_user_progress_formatted`, which no longer runs. Since 4.8.0. See below. |
| `wbcom_essential_posts_revolution_elementor_thumbs` | Filter | Thumbnail markup in Posts Revolution. Receives `$return`, `$post`. |
| `wbcom_essential_posts_revolution_elementor_format_icon` | Filter | The post format icon in Posts Revolution. Receives `$return`, `$format`. |
| `wbcom_essential_wp_cron_disabled` | Filter | Whether the background licence activation should treat WP-Cron as unusable. Return `false` if you run a real system cron with `DISABLE_WP_CRON`. |
| `wbcom_essential_header_user_menu_items` | Action | Runs inside the Header Bar user menu, so you can add items. |
| `wbcom_essential_before_blog_layout` | Action | Runs after `get_header()` in the Grid, List, Magazine and Newspaper blog layouts. Receives `$layout`. A theme opens its content wrapper and prints its left sidebar here. Since 4.7.5. |
| `wbcom_essential_after_blog_layout` | Action | Runs before `get_footer()` in the same layouts. Receives `$layout`. A theme closes its wrapper and prints its right sidebar here. Since 4.7.5. |
| `wbcom_essential_blog_theme_sidebar` | Filter | Whether a classic theme's `sidebar.php` prints beside the Grid, List, Magazine and Newspaper layouts. Receives `$show`, which is `false` when the theme marked the page as having no sidebar (body class `no-sidebar`, `ast-no-sidebar`, `full-width-content` or `content-full-width`). Return `false` to keep the posts full width, or `true` to keep the sidebar. Which side it goes on follows the theme's body classes (left: `left-sidebar`, `ast-left-sidebar`, `content-left-sidebar`, `sidebar-content`; two sidebars: GeneratePress `both-sidebars`, `both-left`, `both-right`). Since 4.8.0. |

Load the Members Grid loop from your own folder, `my-templates/` in the child theme, when the file exists.

```php
add_filter( 'wbcom_essential_locate_template', function ( $template, $template_name ) {
	if ( 'members/members-loop.php' === $template_name ) {
		$custom = get_stylesheet_directory() . '/my-templates/members-loop.php';
		if ( file_exists( $custom ) ) {
			return $custom;
		}
	}
	return $template;
}, 10, 2 );
```

### Profile progress

`wbcom_essential_profile_progress` replaces the removed filter `wbcom_essential_user_progress_formatted`. Update any code that used the old name.

It runs inside `wbcom_essential_profile_progress( $user_id, $args )`, which the Profile Completion block and the Elementor widget both use. The result is kept for the rest of the page view, once per member and set of steps.

| Argument | Type | Description |
|----------|------|-------------|
| `$result` | array | The progress, or an empty array when there is nothing to count. |
| `$user_id` | int | The member's ID. |
| `$args` | array | Steps counted: `photo` (bool), `cover` (bool) and `groups` (array of field group IDs, or `null` for every group). |

`$result` has these keys. Return the same shape.

| Key | Type | Description |
|-----|------|-------------|
| `percent` | int | Completion, 0 to 100. |
| `total` | int | Fields and photos counted. |
| `completed` | int | How many of them are filled in. |
| `edit_url` | string | The member's profile edit URL. |
| `steps` | array | One entry per step: `label`, `link`, `total`, `completed` and `done` (bool). |

Count a member as complete when their bio is filled in, whatever else is empty.

```php
add_filter( 'wbcom_essential_profile_progress', function ( $progress, $user_id ) {
	if ( $progress && get_user_meta( $user_id, 'description', true ) ) {
		$progress['percent'] = 100;
	}
	return $progress;
}, 10, 2 );
```

## Essential panel

The panel at **Wbcom Designs > Essential** is built from two lists. Add to either one from a theme or plugin, and the menu, the search box, saving, export, import and reset all pick it up.

| Hook | Type | Purpose |
|------|------|---------|
| `wbcom_essential_integrations` | Filter | The plugins Essential supports. Each entry: `label`, `icon` (a panel icon name, default `plug`), `active` (bool), `desc`, `url`, `block_categories` (block category slugs) and `widgets` (Elementor widget names). Blocks in those categories and those widgets are grouped under the plugin on the Blocks and Elementor widgets screens, and show **Needs** and the plugin name while it is inactive. |
| `wbcom_essential_settings_sections` | Filter | The panel's menu items. Each entry: `label`, `icon`, `desc`, `group` (`site`, `build`, `content`, `integrations` or `support`), `requires` (an integration id; the item hides while that plugin is inactive), `keywords` (extra search words), and either `render` (a callback that prints the screen) or `fields`. |

A section with `fields` needs no render code. Each field is registered with `register_setting()` and shown in the REST API, saved to the option `wbcom_essential_{section}_{key}`, and checked by its type: `toggle`, `select` (`choices`), `number` (`min`, `max`), `color` or `text`. Read it back with `\WBCOM_ESSENTIAL\Wbcom_Essential_Settings::get( $section, $key )`. Add the filter when your plugin loads: the panel reads both lists on `init`.

```php
add_filter( 'wbcom_essential_settings_sections', function ( $sections ) {
	$sections['my_feature'] = array(
		'label'    => __( 'My feature', 'my-plugin' ),
		'icon'     => 'plug',
		'group'    => 'integrations',
		'requires' => 'woocommerce',
		'fields'   => array(
			'enabled' => array( 'type' => 'toggle', 'label' => __( 'Turn it on', 'my-plugin' ), 'default' => true ),
			'columns' => array( 'type' => 'number', 'label' => __( 'Columns', 'my-plugin' ), 'default' => 3, 'min' => 1, 'max' => 6 ),
		),
	);
	return $sections;
} );
```

Icons: `home`, `grid`, `box`, `plug`, `news`, `file`, `tool`, `help`, `users`, `cart`, `chat`, `star`, `book`, `link`.

Blocks and widgets an owner switches off are stored in `wbcom_essential_disabled_blocks` (block names) and `wbcom_essential_disabled_widgets` (widget names).

## Widget extension points

| Hook | Type | Purpose |
|------|------|---------|
| `wbcom_essential/widget/branding/settings` | Action | Add controls to the Branding widget. Receives the widget. |
| `wbcom_essential_branding_elementor_controls` | Action | Add controls to the Branding widget. Receives the widget. |
| `wbcom_essential/widget/members-listing/settings` | Action | Add controls to the Members Grid and Members Carousel widgets. |
| `wbcom_essential/widget/groups-listing/settings` | Action | Add controls to the Group Carousel widget. |
| `wbcom_essential/widget/groups-grid/settings` | Action | Add controls to the Groups Grid widget. |
| `wbcom_essential/members-loop/before/template` | Filter | Settings passed to the members loop before it renders. |
| `wbcom_essential/members-loop/after/template` | Filter | Settings passed to the members loop after it renders. |
| `wbcom_essential/groups-loop/before/template` | Filter | Settings passed to the groups loop before it renders. |
| `wbcom_essential/groups-loop/after/template` | Filter | Settings passed to the groups loop after it renders. |
| `reign_wp_menu_elementor_controls` | Action | Add controls to the Notification Area and Group Carousel widgets. Receives the widget. The name comes from the Reign theme, but it fires with any theme. |
| `reign_notification_area_output` | Filter | The finished HTML of the Notification Area widget. Receives `$html`, the desktop and tablet notification visibility (`yes` or `no`), the widget `$settings`, and (from 4.7.3) the mobile visibility. Before 4.7.3 the tablet argument repeated the desktop value. |
| `reign_before_group_avatar_group_directory` | Action | In each group card of the Groups Grid widget, before the avatar, when the theme is Reign (the same hook Reign's own groups directory fires). No arguments. Reign also fires the old name `wbtm_before_group_avatar_group_directory` for code still hooked to it. Before 4.7.3 the widget did not fire it. |
| `wbtm_bp_directory_groups_data` | Action | Inside each group card of the Groups Grid widget, when the theme is Reign. No arguments. Runs in the group loop, so `bp_get_group_*()` functions work. |

Add a switch to the Members Grid and Members Carousel widgets. Read it in your own code with `$widget->get_settings_for_display( 'my_show_badge' )`.

```php
add_action( 'wbcom_essential/widget/members-listing/settings', function ( $widget ) {
	$widget->start_controls_section(
		'my_extra_section',
		array( 'label' => 'My options' )
	);
	$widget->add_control(
		'my_show_badge',
		array(
			'label'   => 'Show badge',
			'type'    => \Elementor\Controls_Manager::SWITCHER,
			'default' => 'yes',
		)
	);
	$widget->end_controls_section();
} );
```

Add a Help link after the icons of the Notification Area widget.

```php
add_filter( 'reign_notification_area_output', function ( $html ) {
	return $html . '<a class="my-help-link" href="' . esc_url( home_url( '/help/' ) ) . '">Help</a>';
} );
```

Show when each group was last active on the Groups Grid cards (Reign).

```php
add_action( 'wbtm_bp_directory_groups_data', function () {
	echo '<span class="my-group-active">' . esc_html( bp_get_group_last_active() ) . '</span>';
} );
```

## Older `wbcom_` hooks

These are used by the WooCommerce widgets and a few others and are still supported.

| Hook | Type | Purpose |
|------|------|---------|
| `wbcom_product_query_args` | Filter | Query arguments of the product widgets. |
| `wbcom_sale_badge_text` | Filter | The sale badge text. Default "Sale!". |
| `wbcom_custom_saleflash_text` | Filter | Custom sale flash text. |
| `wbcom_show_custom_product_badge` | Filter | Whether to show the custom product badge. |
| `wbcom_shop_out_of_stock_text` | Filter | The "Out of stock" label. |
| `wbcom_universal_before_title`, `wbcom_universal_after_title`, `wbcom_universal_before_price`, `wbcom_universal_after_price` | Action | Around the title and price in the Universal Product widget. |
| `wbcom_addon_after_price` | Action | After the price in the Product Tab widget. |
| `wbcom_btn_skins` | Filter | The button animation choices in the Flip Box, Pricing Table and Post Timeline widgets. |
| `wbcom_allowed_html_tags`, `wbcom_default_html_tag` | Filter | The heading tags the WooCommerce widgets accept, and the tag used when an invalid one is given. |
| `wbcom_post_name_options`, `wbcom_post_name_query_args`, `wbcom_taxonomy_list_options` | Filter | The post and taxonomy choices offered in widget settings. |
| `wba_number_of_users_per_query` | Filter | How many users the widget settings load at a time. Default 50. |
| `wbcom_submenu_label` | Filter | The label of a plugin's entry in the shared **Wbcom Designs** admin menu. |
| `wbcom_recaptcha_login_form` | Action | Inside the Login Form widget, for a captcha add-on. |
| `wbcom_ele_notification_login_url` | Filter | Login URL in the Header Notification Area widget. |
| `wbcom_ele_notification_registration_url` | Filter | Registration URL in the Header Notification Area widget. |

## Helper functions

| Function | What it does |
|----------|--------------|
| `wbcom_essential_is_theme_active( $slug )` | `true` when the active theme, or its parent, has that folder slug, for example `'reign'`, `'buddyx'` or `'buddyx-pro'`. It compares slugs, not display names, so it works in any site language. |
| `wbcom_essential_product_visibility_tax_query()` | A WooCommerce `tax_query` clause that leaves out products hidden from the catalog, and out-of-stock products when your store hides them. Returns an empty array when there is nothing to exclude. Use it in your own product queries so they match the shop. |
| `wbcom_essential_licence_request( array $params )` | One licence-server request (activate, deactivate or check) through the bundled update library. Returns the decoded reply or `false`. |
| `wbcom_essential_get_template( $name, $args, $path, $default )` | Includes a plugin template, letting your theme override it. See [Template Overrides](template-overrides.md). |
| `wbcom_essential_get_column_class( $type, $viewport )` | The CSS column class for a column count. |

Example: show only visible products in your own query.

```php
$args = array(
	'post_type'  => 'product',
	'tax_query'  => array_filter( array( wbcom_essential_product_visibility_tax_query() ) ),
);
```

`_is_theme_active()` and `_get_column_class()` are older names that still work and are deprecated since 4.7.2. Use the `wbcom_essential_` names.

## Related

- [REST API, AJAX and Shortcode](rest-api-and-ajax.md)
- [Template Overrides](template-overrides.md)
- [Login Security](../features/login-security.md)
