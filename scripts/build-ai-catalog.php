<?php
/**
 * Builds the "widgets" half of the AI component catalog (includes/ai/component-index.json) from the booted
 * Elementor widgets, and docs/ai/COMPONENTS.md from the whole index. The "blocks" half comes from
 * plugins/gutenberg/tests/ai-catalog.test.js; `npm run build:ai-catalog` runs both.
 *
 * Run with WP-CLI on a site where this copy of the plugin and Elementor are active, plus BuddyPress (with the
 * Groups component), bbPress, WooCommerce and the Reign theme, so every widget in Plugins.php get_elements()
 * registers:
 *
 *   wp eval-file scripts/build-ai-catalog.php                     check: exit 1 when the committed files differ
 *   AI_CATALOG_WRITE=1 wp eval-file scripts/build-ai-catalog.php  write
 *
 * Last generated with Elementor 3.29.1.
 *
 * @package WBCOM_Essential
 */

defined( 'WP_CLI' ) || exit;

if ( ! defined( 'ELEMENTOR_VERSION' ) || ! class_exists( '\WBCOM_ESSENTIAL\ELEMENTOR\Plugin' ) ) {
	WP_CLI::error( 'Elementor and Wbcom Essential must be active for this WP-CLI run.' );
}

$wbe_ai_root = dirname( __DIR__ ) . '/';
if ( realpath( WBCOM_ESSENTIAL_PATH ) !== realpath( $wbe_ai_root ) ) {
	WP_CLI::error( 'The site runs Wbcom Essential from ' . WBCOM_ESSENTIAL_PATH . ', not from this checkout (' . $wbe_ai_root . ').' );
}

$wbe_ai_index_file = $wbe_ai_root . 'includes/ai/component-index.json';
$wbe_ai_md_file    = $wbe_ai_root . 'docs/ai/COMPONENTS.md';
$wbe_ai_lists      = array( 'use_when', 'avoid_when', 'sections', 'pairs_with', 'limits' );

// Elementor drops labels, options and style controls outside wp-admin (Performance::should_optimize_controls()).
require_once ABSPATH . 'wp-admin/includes/class-wp-screen.php';
require_once ABSPATH . 'wp-admin/includes/screen.php';
set_current_screen( 'post' );
switch_to_locale( 'en_US' );

/**
 * The plugin, theme and component gates around each $elements[...] entry in Plugins.php get_elements().
 *
 * @param string $file Plugins.php.
 * @return array<string, array{requires: string[], requires_theme: string}> Keyed by element key.
 */
function wbe_ai_widget_gates( $file ) {
	$tokens = token_get_all( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local source file.
	$count  = count( $tokens );
	$gates  = array();
	$open   = array(); // Brace depth => condition opened at that depth.
	$depth  = 0;
	$cond   = null;
	$inside = false;

	for ( $i = 0; $i < $count; $i++ ) {
		$token = $tokens[ $i ];
		$text  = is_array( $token ) ? $token[1] : $token;

		if ( ! $inside ) {
			// Start at "function get_elements" and stop at its closing brace.
			if ( is_array( $token ) && T_FUNCTION === $token[0] && 'get_elements' === ( $tokens[ $i + 2 ][1] ?? '' ) ) {
				$inside = true;
			}
			continue;
		}
		if ( is_array( $token ) && in_array( $token[0], array( T_ELSE, T_ELSEIF ), true ) ) {
			WP_CLI::error( 'get_elements() uses else/elseif; teach wbe_ai_widget_gates() what that branch means.' );
		}
		if ( is_array( $token ) && T_IF === $token[0] ) {
			$parens = 0;
			$cond   = '';
			// Consume the condition's tokens up to its closing parenthesis.
			while ( ++$i < $count ) {
				$part =is_array( $tokens[ $i ] ) ? $tokens[ $i ][1] : $tokens[ $i ];
				if ( '(' === $part && 0 === $parens++ ) {
					continue;
				}
				if ( ')' === $part && 0 === --$parens ) {
					break;
				}
				$cond .= $part;
			}
			$cond = trim( (string) preg_replace( '/\s+/', ' ', $cond ) );
			continue;
		}
		if ( '{' === $text || ( is_array( $token ) && in_array( $token[0], array( T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ), true ) ) ) {
			++$depth;
			if ( null !== $cond ) {
				$open[ $depth ] = $cond;
				$cond           = null;
			}
			continue;
		}
		if ( '}' === $text ) {
			unset( $open[ $depth ] );
			if ( 0 === --$depth ) {
				break;
			}
			continue;
		}
		if ( is_array( $token ) && T_VARIABLE === $token[0] && '$elements' === $token[1] && '[' === $tokens[ $i + 1 ] && is_array( $tokens[ $i + 2 ] ) && T_CONSTANT_ENCAPSED_STRING === $tokens[ $i + 2 ][0] ) {
			$gate = array(
				'requires'       => array(),
				'requires_theme' => '',
			);
			foreach ( $open as $condition ) {
				if ( preg_match( "/^class_exists\( '(\w+)' \)$/", $condition, $m ) ) {
					$gate['requires'][] = strtolower( $m[1] );
				} elseif ( preg_match( "/^bp_is_active\( '(\w+)' \)$/", $condition, $m ) ) {
					$gate['requires'][] = 'buddypress-' . $m[1];
				} elseif ( preg_match( "/^wbcom_essential_is_theme_active\( '([\w-]+)' \)$/", $condition, $m ) ) {
					$gate['requires_theme'] = $m[1];
				} else {
					WP_CLI::error( "Unknown widget gate in get_elements(): {$condition}" );
				}
			}
			$gates[ trim( $tokens[ $i + 2 ][1], '\'"' ) ] = $gate;
		}
	}
	return $gates;
}

/**
 * A JSON file decoded to objects, so {} and [] survive a rewrite.
 *
 * @param string $file Path.
 * @return mixed
 */
function wbe_ai_read_json( $file ) {
	$data = json_decode( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
	if ( null === $data ) {
		WP_CLI::error( "{$file} is not valid JSON." );
	}
	return $data;
}

/**
 * JSON as the jest half writes it (4-space indent, slashes and Unicode as is).
 *
 * @param mixed $data Data.
 * @return string
 */
function wbe_ai_encode( $data ) {
	return wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS ) . "\n";
}

/**
 * A table cell: one line, pipes escaped.
 *
 * @param string $text Text.
 * @return string
 */
function wbe_ai_cell( $text ) {
	return str_replace( array( '|', "\n" ), array( '\|', ' ' ), (string) $text );
}

/**
 * The readable catalog, generated from the index.
 *
 * @param object $index Decoded index.
 * @return string Markdown.
 */
function wbe_ai_markdown( $index ) {
	$halves = array(
		'Gutenberg blocks'  => (array) $index->blocks,
		'Elementor widgets' => (array) $index->widgets,
	);
	$md     = "# Wbcom Essential components\n\n";
	$md    .= "Generated from `includes/ai/component-index.json` by `npm run build:ai-catalog`; do not edit by hand.\n";
	$md    .= "The index holds every attribute and control and a ready-to-insert example for each component.\n";

	foreach ( $halves as $heading => $items ) {
		$md .= "\n## {$heading} (" . count( $items ) . ")\n\n| Name | Title | Needs | Sections | Purpose |\n|---|---|---|---|---|\n";
		foreach ( $items as $name => $item ) {
			$needs = $item->requires;
			if ( ! empty( $item->requires_theme ) ) {
				$needs[] = 'theme: ' . $item->requires_theme;
			}
			$md .= sprintf( "| `%s` | %s | %s | %s | %s |\n", $name, wbe_ai_cell( $item->title ), $needs ? implode( ', ', $needs ) : '-', $item->sections ? implode( ', ', $item->sections ) : '-', wbe_ai_cell( $item->purpose ) );
		}
	}

	$md .= "\n## Guidance\n";
	foreach ( $halves as $items ) {
		foreach ( $items as $name => $item ) {
			$lines = '';
			foreach ( array(
				'use_when'   => 'Use when',
				'avoid_when' => 'Avoid when',
				'pairs_with' => 'Pairs with',
				'limits'     => 'Limits',
			) as $key => $label ) {
				if ( $item->$key ) {
					$lines .= "- **{$label}:** " . implode( '; ', $item->$key ) . "\n";
				}
			}
			if ( $lines ) {
				$md .= "\n### `{$name}`\n\n{$lines}";
			}
		}
	}
	return $md;
}

$wbe_ai_gates    = wbe_ai_widget_gates( $wbe_ai_root . 'plugins/elementor/Plugins.php' );
$wbe_ai_elements = \WBCOM_ESSENTIAL\ELEMENTOR\Plugin::get_instance()->get_elements();
$wbe_ai_missing  = array_diff( array_keys( $wbe_ai_gates ), array_keys( $wbe_ai_elements ) );
if ( $wbe_ai_missing ) {
	WP_CLI::error( 'Not registered on this site (activate what they need): ' . implode( ', ', $wbe_ai_missing ) );
}

// Layout-only control types: they hold no setting.
$wbe_ai_ui_types = array( 'section', 'tabs', 'tab', 'divider', 'heading', 'raw_html', 'alert', 'notice', 'deprecated_notice', 'button' );
// Controls whose choices are this site's own menus, terms, people and post types: they say nothing about a customer's site.
$wbe_ai_site_data = array( 'menu', 'profile_dropdown_menu', 'profile_types', 'post_type', 'taxonomy', 'tags', 'authors', 'wbcom_query_posts_type', 'wbcom_query_categories' );
$wbe_ai_widgets  = array();
$wbe_ai_errors   = array();

foreach ( $wbe_ai_gates as $wbe_ai_key => $wbe_ai_gate ) {
	$wbe_ai_name   = $wbe_ai_elements[ $wbe_ai_key ]['name'];
	$wbe_ai_widget = \Elementor\Plugin::$instance->widgets_manager->get_widget_types( $wbe_ai_name );
	if ( ! $wbe_ai_widget ) {
		WP_CLI::error( "Elementor did not register {$wbe_ai_name}." );
	}

	$wbe_ai_controls = array();
	foreach ( $wbe_ai_widget->get_stack( false )['controls'] as $wbe_ai_id => $wbe_ai_control ) {
		// Device copies (title_size_tablet ...) carry a parent; the desktop control stands for them.
		if ( in_array( $wbe_ai_control['type'], $wbe_ai_ui_types, true ) || ! empty( $wbe_ai_control['parent'] ) ) {
			continue;
		}
		if ( preg_match( '/^profile_field_\d+$/', $wbe_ai_id ) ) {
			continue; // One switch per profile field group of this site.
		}
		$wbe_ai_controls[ $wbe_ai_id ] = array_intersect_key( $wbe_ai_control, array_flip( array( 'type', 'label', 'options', 'default', 'section', 'tab' ) ) );
		if ( in_array( $wbe_ai_id, $wbe_ai_site_data, true ) ) {
			unset( $wbe_ai_controls[ $wbe_ai_id ]['options'], $wbe_ai_controls[ $wbe_ai_id ]['default'] );
		}
		if ( 'date_time' === $wbe_ai_control['type'] ) {
			unset( $wbe_ai_controls[ $wbe_ai_id ]['default'] ); // Computed from the current time (Countdown: now + 30 days), so it never matches twice.
		}
		if ( str_contains( (string) wp_json_encode( $wbe_ai_controls[ $wbe_ai_id ]['default'] ?? '', JSON_UNESCAPED_SLASHES ), home_url() ) ) {
			unset( $wbe_ai_controls[ $wbe_ai_id ]['default'] ); // An address on the site that built this list.
		}
	}

	$wbe_ai_sidecar_file = $wbe_ai_root . "plugins/elementor/widgets/ai/{$wbe_ai_name}.json";
	if ( ! file_exists( $wbe_ai_sidecar_file ) ) {
		$wbe_ai_errors[] = "Missing sidecar plugins/elementor/widgets/ai/{$wbe_ai_name}.json";
		continue;
	}
	$wbe_ai_sidecar  = (array) wbe_ai_read_json( $wbe_ai_sidecar_file );
	$wbe_ai_settings = (array) ( $wbe_ai_sidecar['example_settings'] ?? array() );
	unset( $wbe_ai_sidecar['example_settings'] );

	$wbe_ai_keys = array_keys( $wbe_ai_sidecar );
	sort( $wbe_ai_keys );
	$wbe_ai_want = array_merge( array( 'purpose' ), $wbe_ai_lists );
	sort( $wbe_ai_want );
	if ( $wbe_ai_keys !== $wbe_ai_want || ! is_string( $wbe_ai_sidecar['purpose'] ) || '' === $wbe_ai_sidecar['purpose'] ) {
		$wbe_ai_errors[] = "{$wbe_ai_name}.json needs exactly: purpose (text), " . implode( ', ', $wbe_ai_lists ) . ', optional example_settings';
		continue;
	}
	foreach ( $wbe_ai_lists as $wbe_ai_list ) {
		if ( ! is_array( $wbe_ai_sidecar[ $wbe_ai_list ] ) ) {
			$wbe_ai_errors[] = "{$wbe_ai_name}.json: {$wbe_ai_list} must be a list";
		}
	}
	$wbe_ai_unknown = array_diff( array_keys( $wbe_ai_settings ), array_keys( $wbe_ai_controls ) );
	if ( $wbe_ai_unknown ) {
		$wbe_ai_errors[] = "{$wbe_ai_name}.json example_settings has no such control: " . implode( ', ', $wbe_ai_unknown );
	}

	$wbe_ai_entry = array(
		'title'      => $wbe_ai_widget->get_title(),
		'categories' => $wbe_ai_widget->get_categories(),
		'keywords'   => $wbe_ai_widget->get_keywords(),
		'requires'   => $wbe_ai_gate['requires'],
	);
	if ( $wbe_ai_gate['requires_theme'] ) {
		$wbe_ai_entry['requires_theme'] = $wbe_ai_gate['requires_theme'];
	}
	$wbe_ai_example = array(
		'elType'     => 'widget',
		'widgetType' => $wbe_ai_name,
	);

	$wbe_ai_widgets[ $wbe_ai_name ] = $wbe_ai_entry + $wbe_ai_sidecar + array(
		'controls' => $wbe_ai_controls,
		'examples' => array(
			'minimal' => $wbe_ai_example + array( 'settings' => new stdClass() ),
			'rich'    => $wbe_ai_example + array( 'settings' => (object) $wbe_ai_settings ),
		),
	);
}

foreach ( $wbe_ai_widgets as $wbe_ai_name => $wbe_ai_entry ) {
	foreach ( $wbe_ai_entry['pairs_with'] as $wbe_ai_pair ) {
		if ( 0 === strpos( $wbe_ai_pair, 'wbcom-' ) && 0 !== strpos( $wbe_ai_pair, 'wbcom-essential/' ) && ! isset( $wbe_ai_widgets[ $wbe_ai_pair ] ) ) {
			$wbe_ai_errors[] = "{$wbe_ai_name}.json pairs_with an unknown widget: {$wbe_ai_pair}";
		}
	}
}
if ( $wbe_ai_errors ) {
	WP_CLI::error( implode( "\n", $wbe_ai_errors ) );
}

// Round-trip through JSON so the new half compares and encodes exactly like the committed one.
$wbe_ai_built          = json_decode( wbe_ai_encode( $wbe_ai_widgets ) );
$wbe_ai_index          = wbe_ai_read_json( $wbe_ai_index_file );
$wbe_ai_drift_widgets  = wbe_ai_encode( $wbe_ai_index->widgets ) !== wbe_ai_encode( $wbe_ai_built );
$wbe_ai_index->widgets = $wbe_ai_built;
$wbe_ai_markdown       = wbe_ai_markdown( $wbe_ai_index );
$wbe_ai_drift_md       = ! file_exists( $wbe_ai_md_file ) || file_get_contents( $wbe_ai_md_file ) !== $wbe_ai_markdown; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.

if ( getenv( 'AI_CATALOG_WRITE' ) ) {
	file_put_contents( $wbe_ai_index_file, wbe_ai_encode( $wbe_ai_index ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- CLI build step writing a repo file.
	file_put_contents( $wbe_ai_md_file, $wbe_ai_markdown ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- CLI build step writing a repo file.
	WP_CLI::success( sprintf( 'Wrote %d widgets (Elementor %s) and docs/ai/COMPONENTS.md.', count( $wbe_ai_widgets ), ELEMENTOR_VERSION ) );
} elseif ( $wbe_ai_drift_widgets || $wbe_ai_drift_md ) {
	WP_CLI::error( 'AI catalog drift in ' . implode( ' and ', array_filter( array( $wbe_ai_drift_widgets ? 'the widgets half of includes/ai/component-index.json' : '', $wbe_ai_drift_md ? 'docs/ai/COMPONENTS.md' : '' ) ) ) . '. Run npm run build:ai-catalog.' );
} else {
	WP_CLI::success( sprintf( 'AI catalog matches: %d widgets.', count( $wbe_ai_widgets ) ) );
}
