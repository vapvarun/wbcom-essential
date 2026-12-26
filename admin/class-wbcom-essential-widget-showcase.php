<?php
/**
 * The Essential panel (Wbcom Designs > Essential).
 *
 * Same shell as the Reign Settings panel: header with settings search and one primary button, a left menu,
 * and cards. What the menu lists and what each section saves comes from Wbcom_Essential_Settings.
 *
 * @package WBCOM_Essential
 */

namespace WBCOM_ESSENTIAL;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-wbcom-essential-settings.php';

/**
 * Admin panel.
 */
class Wbcom_Essential_Widget_Showcase {

	const DOCS = 'https://docs.wbcomdesigns.com/wordpress-family/wbcom-essential/';

	/**
	 * Hooks.
	 */
	public function __construct() {
		Wbcom_Essential_Settings::init();
		if ( ! $this->should_use_wrapper() ) {
			add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		}
		add_action( 'admin_menu', array( $this, 'take_over_dashboard' ), 999 );
		add_action( 'load-toplevel_page_wbcom-designs', array( $this, 'open_panel' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Whether the shared Wbcom Designs menu is available to register into.
	 *
	 * @return bool
	 */
	private function should_use_wrapper() {
		if ( ! class_exists( 'Wbcom_Shared_Loader' ) ) {
			$loader = WBCOM_ESSENTIAL_PATH . '/includes/shared-admin/class-wbcom-shared-loader.php';
			if ( file_exists( $loader ) ) {
				require_once $loader;
			}
		}
		return class_exists( 'Wbcom_Shared_Loader' ) || function_exists( 'wbcom_integrate_plugin' );
	}

	/**
	 * Render callback for the shared menu.
	 */
	public static function render_admin_page() {
		( new self() )->render_page();
	}

	/**
	 * Own menu, used only when the shared menu is missing.
	 */
	public function add_admin_menu() {
		add_menu_page( 'Wbcom Designs', 'Wbcom Designs', 'manage_options', 'wbcom-designs', array( $this, 'render_page' ), 'dashicons-screenoptions', 58.5 );
		add_submenu_page( 'wbcom-designs', __( 'Essential', 'wbcom-essential' ), __( 'Essential', 'wbcom-essential' ), 'manage_options', 'wbcom-essential', array( $this, 'render_page' ) );
	}

	/**
	 * The shared "Dashboard" item is replaced by this panel's Home: the top menu opens Essential.
	 */
	public function take_over_dashboard() {
		remove_submenu_page( 'wbcom-designs', 'wbcom-designs' );
	}

	/**
	 * Anyone landing on the old dashboard URL goes to Home.
	 */
	public function open_panel() {
		wp_safe_redirect( admin_url( 'admin.php?page=wbcom-essential' ) );
		exit;
	}

	/**
	 * Styles and the small panel script, on this page only.
	 */
	public function enqueue_assets() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'wbcom-essential' !== ( isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '' ) ) {
			return;
		}
		$url = plugin_dir_url( __FILE__ );
		wp_enqueue_style( 'wbcom-essential-admin', $url . 'css/admin.css', array(), WBCOM_ESSENTIAL_VERSION );
		wp_enqueue_script( 'wbcom-essential-admin', $url . 'js/panel.js', array( 'wp-i18n' ), WBCOM_ESSENTIAL_VERSION, true );
		wp_set_script_translations( 'wbcom-essential-admin', 'wbcom-essential', WBCOM_ESSENTIAL_PATH . 'languages' );
	}

	/**
	 * Lucide icon.
	 *
	 * @param string $name Icon name.
	 * @return string SVG markup.
	 */
	public static function icon( $name ) {
		$paths = array(
			'home'   => '<path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .7-1.5l7-6a2 2 0 0 1 2.6 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
			'grid'   => '<rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>',
			'box'    => '<path d="M21 8a2 2 0 0 0-1-1.7l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.7l7 4a2 2 0 0 0 2 0l7-4a2 2 0 0 0 1-1.7Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
			'plug'   => '<path d="M12 22v-5"/><path d="M9 8V2"/><path d="M15 8V2"/><path d="M18 8v5a4 4 0 0 1-4 4h-4a4 4 0 0 1-4-4V8Z"/>',
			'news'   => '<path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/>',
			'file'   => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/>',
			'tool'   => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.8-3.8a6 6 0 0 1-7.9 7.9l-6.9 6.9a2.1 2.1 0 0 1-3-3l6.9-6.9a6 6 0 0 1 7.9-7.9z"/>',
			'help'   => '<circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 4.3 4.3"/><path d="m14.8 9.2 4.3-4.3"/><path d="m14.8 14.8 4.3 4.3"/><path d="m9.2 14.8-4.3 4.3"/><circle cx="12" cy="12" r="4"/>',
			'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
			'check'  => '<path d="M20 6 9 17l-5-5"/>',
			'dot'    => '<circle cx="12" cy="12" r="3"/>',
			'book'   => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
			'copy'   => '<rect width="14" height="14" x="8" y="8" rx="2"/><path d="M4 16a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2"/>',
			'down'   => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
			'up'     => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/>',
			'undo'   => '<path d="M3 12a9 9 0 1 0 9-9 9.8 9.8 0 0 0-6.7 2.7L3 8"/><path d="M3 3v5h5"/>',
			'star'   => '<path d="M12 3l2.6 5.6 6 .7-4.5 4.1 1.2 6L12 16.5 6.7 19.4l1.2-6L3.4 9.3l6-.7z"/>',
			'users'  => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/>',
			'cart'   => '<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2 2h2l2.7 12.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L22 7H5.1"/>',
			'chat'   => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
			'link'   => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
		);
		return '<svg class="wbe-i" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ( $paths[ $name ] ?? $paths['grid'] ) . '</svg>';
	}

	/**
	 * A layout picker: one radio tile per choice, each with a wireframe of what it looks like.
	 * Used by Blog page and Single posts, so every layout choice in the panel reads the same.
	 *
	 * @param string $name     Option name.
	 * @param array  $choices  Value => [label, desc].
	 * @param string $current  Saved value.
	 * @param string $label_id Id of the heading that names the group.
	 * @param string $kind     'blog' or 'post', picks the wireframe set.
	 */
	public static function layout_tiles( $name, $choices, $current, $label_id, $kind ) {
		echo '<div class="wbe-tiles" role="radiogroup" aria-labelledby="' . esc_attr( $label_id ) . '">';
		foreach ( $choices as $value => $choice ) {
			printf(
				'<label class="wbe-tile"><span class="wbe-tile__preview">%1$s</span><span class="wbe-tile__text"><input type="radio" name="%2$s" value="%3$s"%4$s /><span><span class="wbe-tile__label">%5$s</span><span class="wbe-tile__desc">%6$s</span></span></span></label>',
				self::wireframe( $kind . '-' . ( '' === $value ? 'theme' : $value ) ), // phpcs:ignore WordPress.Security.EscapeOutput -- Static SVG.
				esc_attr( $name ),
				esc_attr( $value ),
				checked( (string) $current, (string) $value, false ),
				esc_html( $choice['label'] ),
				esc_html( $choice['desc'] )
			);
		}
		echo '</div>';
	}

	/**
	 * Wireframe of a layout: blocks of tone, no words, 120 by 75.
	 *
	 * @param string $id Kind and layout, e.g. blog-grid.
	 * @return string SVG markup.
	 */
	private static function wireframe( $id ) {
		// Shapes: [x, y, w, h, tone] where tone 1 = image or accent, 2 = text line, 3 = panel.
		$card  = static fn( $x, $y, $w, $h ) => array( array( $x, $y, $w, $h * .55, 1 ), array( $x, $y + $h * .65, $w * .9, 3, 2 ), array( $x, $y + $h * .65 + 6, $w * .6, 3, 2 ) );
		$lines = static fn( $x, $y, $w, $n ) => array_map( static fn( $i ) => array( $x, $y + $i * 7, 0 === $i % 3 ? $w * .7 : $w, 3, 2 ), range( 0, $n - 1 ) );
		$sets  = array(
			'blog-theme'     => array_merge( array( array( 8, 8, 104, 8, 3 ) ), $lines( 8, 24, 70, 6 ), array( array( 86, 24, 26, 43, 3 ) ) ),
			'blog-grid'      => array_merge( $card( 8, 8, 32, 28 ), $card( 44, 8, 32, 28 ), $card( 80, 8, 32, 28 ), $card( 8, 42, 32, 28 ), $card( 44, 42, 32, 28 ), $card( 80, 42, 32, 28 ) ),
			'blog-list'      => array_merge(
				array( array( 8, 8, 30, 17, 1 ), array( 8, 29, 30, 17, 1 ), array( 8, 50, 30, 17, 1 ) ),
				$lines( 44, 10, 68, 2 ),
				$lines( 44, 31, 68, 2 ),
				$lines( 44, 52, 68, 2 )
			),
			'blog-magazine'  => array_merge( array( array( 8, 8, 28, 3, 2 ), array( 8, 16, 62, 38, 1 ) ), $card( 76, 16, 36, 17 ), $card( 76, 37, 36, 17 ), $lines( 8, 60, 104, 2 ) ),
			'blog-newspaper' => array_merge( array( array( 8, 8, 104, 5, 3 ), array( 8, 17, 104, 28, 1 ) ), $card( 8, 50, 32, 20 ), $card( 44, 50, 32, 20 ), $card( 80, 50, 32, 20 ) ),
			'post-classic'   => array_merge( array( array( 8, 8, 70, 5, 2 ), array( 8, 18, 70, 24, 1 ) ), $lines( 8, 48, 70, 3 ), array( array( 86, 8, 26, 59, 3 ) ) ),
			'post-magazine'  => array_merge( array( array( 0, 0, 120, 36, 1 ), array( 20, 22, 80, 4, 3 ) ), $lines( 20, 44, 80, 4 ) ),
			'post-minimal'   => array_merge( array( array( 35, 10, 50, 5, 2 ) ), $lines( 30, 24, 60, 7 ) ),
			'post-modern'    => array_merge( array( array( 0, 0, 72, 3, 1 ), array( 8, 12, 22, 40, 3 ), array( 36, 12, 60, 5, 2 ), array( 104, 12, 8, 8, 3 ), array( 104, 24, 8, 8, 3 ) ), $lines( 36, 24, 60, 6 ) ),
		);
		$out = '';
		// Theme default (blog or post) and anything unknown: a plain page with the theme's sidebar.
		foreach ( $sets[ $id ] ?? $sets['blog-theme'] as $s ) {
			$out .= sprintf( '<rect x="%s" y="%s" width="%s" height="%s" rx="1.5" class="t%d"/>', $s[0], $s[1], round( $s[2], 1 ), round( $s[3], 1 ), $s[4] );
		}
		return '<svg viewBox="0 0 120 75" aria-hidden="true" focusable="false">' . $out . '</svg>';
	}

	/**
	 * Sections the menu shows on this site.
	 *
	 * @return array
	 */
	private function visible_sections() {
		return array_filter( Wbcom_Essential_Settings::sections(), static fn( $s ) => $s['available'] );
	}

	/**
	 * The open section.
	 *
	 * @return string
	 */
	private function current() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview';
		if ( 'settings' === $tab ) {
			$tab = 'blog';
		}
		return isset( $this->visible_sections()[ $tab ] ) ? $tab : 'overview';
	}

	/**
	 * URL of a section.
	 *
	 * @param string $tab  Section id.
	 * @param array  $args Extra query args.
	 * @return string
	 */
	public static function url( $tab = 'overview', $args = array() ) {
		$base = admin_url( 'admin.php?page=wbcom-essential' );
		return add_query_arg( 'overview' === $tab ? $args : array( 'tab' => $tab ) + $args, $base );
	}

	/**
	 * Everything the header search can find: [label, where, url].
	 *
	 * @param array $sections Visible sections.
	 * @return array
	 */
	private function search_index( $sections ) {
		$index = array();
		foreach ( $sections as $id => $s ) {
			$index[] = array( $s['label'], __( 'Section', 'wbcom-essential' ), self::url( $id ) );
			foreach ( $s['keywords'] as $word ) {
				$index[] = array( $word, $s['label'], self::url( $id ) );
			}
			foreach ( $s['fields'] as $field ) {
				$index[] = array( $field['label'], $s['label'], self::url( $id ) );
			}
		}
		foreach ( Wbcom_Essential_Settings::blocks() as $block ) {
			$index[] = array( $block['title'], __( 'Blocks', 'wbcom-essential' ), self::url( 'blocks', array( 's' => $block['title'] ) ) );
		}
		if ( isset( $sections['widgets'] ) ) {
			foreach ( Wbcom_Essential_Settings::widgets() as $widget ) {
				$index[] = array( $widget['title'], __( 'Elementor widgets', 'wbcom-essential' ), self::url( 'widgets', array( 's' => $widget['title'] ) ) );
			}
		}
		return $index;
	}

	/**
	 * The page.
	 */
	public function render_page() {
		$sections = $this->visible_sections();
		$tab      = $this->current();
		$section  = $sections[ $tab ];
		$form     = $section['form'];
		$groups   = array(
			'site'         => '',
			'build'        => __( 'Build', 'wbcom-essential' ),
			'content'      => __( 'Content', 'wbcom-essential' ),
			'integrations' => __( 'Integrations', 'wbcom-essential' ),
			'support'      => _x( 'Support', 'admin menu heading', 'wbcom-essential' ),
		);
		?>
		<div class="wrap wbe-page">
			<h1 class="screen-reader-text"><?php echo esc_html( 'Wbcom Essential: ' . $section['label'] ); ?></h1>
			<hr class="wp-header-end">
			<?php $this->notices(); ?>
			<div class="wbe-shell">
				<header class="wbe-header">
					<div class="wbe-brand"><span class="wbe-brand__mark"><?php echo self::icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Static SVG. ?></span><span class="wbe-brand__name"><?php esc_html_e( 'Essential', 'wbcom-essential' ); ?></span><span class="wbe-version">v<?php echo esc_html( WBCOM_ESSENTIAL_VERSION ); ?></span></div>
					<div class="wbe-search" role="search">
						<?php echo self::icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Static SVG. ?>
						<label class="screen-reader-text" for="wbe-search"><?php esc_html_e( 'Search settings', 'wbcom-essential' ); ?></label>
						<input type="search" id="wbe-search" autocomplete="off" placeholder="<?php esc_attr_e( 'Search settings...', 'wbcom-essential' ); ?>" aria-controls="wbe-search-results" aria-expanded="false" data-index="<?php echo esc_attr( wp_json_encode( $this->search_index( $sections ) ) ); ?>">
						<div class="wbe-search__results" id="wbe-search-results" role="listbox" hidden></div>
					</div>
					<div class="wbe-header__actions">
						<a class="wbe-btn wbe-btn--ghost" href="<?php echo esc_url( self::DOCS ); ?>" target="_blank" rel="noopener noreferrer"><?php echo self::icon( 'book' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Static SVG. ?><?php esc_html_e( 'Docs', 'wbcom-essential' ); ?></a>
						<?php if ( $form ) : ?>
							<button type="submit" form="wbe-form" class="wbe-btn"><?php esc_html_e( 'Save changes', 'wbcom-essential' ); ?></button>
						<?php endif; ?>
					</div>
				</header>
				<div class="wbe-body">
					<nav class="wbe-nav" aria-label="<?php esc_attr_e( 'Essential settings', 'wbcom-essential' ); ?>">
						<?php
						foreach ( $groups as $group => $group_label ) {
							$items = array_filter( $sections, static fn( $s ) => $s['group'] === $group );
							if ( ! $items ) {
								continue;
							}
							if ( $group_label ) {
								echo '<span class="wbe-nav__group">' . esc_html( $group_label ) . '</span>';
							}
							foreach ( $items as $id => $s ) {
								printf(
									'<a href="%1$s"%2$s>%3$s<span>%4$s</span></a>',
									esc_url( self::url( $id ) ),
									$id === $tab ? ' aria-current="page"' : '',
									self::icon( $s['icon'] ), // phpcs:ignore WordPress.Security.EscapeOutput -- Static SVG.
									esc_html( $s['label'] )
								);
							}
						}
						?>
					</nav>
					<main class="wbe-main">
						<div class="wbe-screen-head">
							<h2><?php echo esc_html( $section['label'] ); ?></h2>
							<p><?php echo esc_html( $section['desc'] ); ?></p>
						</div>
						<?php
						if ( $form ) {
							echo '<form id="wbe-form" method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
							settings_fields( $form );
						}
						if ( is_callable( $section['render'] ) ) {
							call_user_func( $section['render'] );
						}
						if ( $section['fields'] ) {
							$this->render_fields( $section );
						}
						if ( $form ) {
							echo '<p class="wbe-form-foot"><button type="submit" class="wbe-btn">' . esc_html__( 'Save changes', 'wbcom-essential' ) . '</button></p></form>';
						}
						?>
					</main>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Saved and Tools notices.
	 */
	private function notices() {
		settings_errors();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$code = isset( $_GET['wbe-notice'] ) ? sanitize_key( wp_unslash( $_GET['wbe-notice'] ) ) : '';
		$n    = isset( $_GET['wbe-n'] ) ? absint( $_GET['wbe-n'] ) : 0;
		// phpcs:enable
		$messages = array(
			/* translators: %d: number of settings. */
			'imported'   => array( 'success', sprintf( _n( '%d setting imported.', '%d settings imported.', $n, 'wbcom-essential' ), $n ) ),
			'import-bad' => array( 'error', __( 'That file is not a Wbcom Essential settings file. Nothing was changed.', 'wbcom-essential' ) ),
			'reset'      => array( 'success', __( 'The section is back to its defaults.', 'wbcom-essential' ) ),
			'reset-none' => array( 'warning', __( 'Choose a section and tick the box to reset it. Nothing was changed.', 'wbcom-essential' ) ),
		);
		if ( isset( $messages[ $code ] ) ) {
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $messages[ $code ][0] ), esc_html( $messages[ $code ][1] ) );
		}
	}

	/**
	 * Card opening markup.
	 *
	 * @param string $title Title.
	 * @param string $desc  Description.
	 * @param string $aside Trusted HTML for the right side of the head.
	 * @param bool   $body  Whether rows follow the head.
	 */
	private static function card_open( $title, $desc = '', $aside = '', $body = true ) {
		$id = 'wbe-card-' . sanitize_title( $title );
		echo '<section class="wbe-card' . ( $body ? '' : ' wbe-card--head-only' ) . '" aria-labelledby="' . esc_attr( $id ) . '"><div class="wbe-card__head"><div><h3 class="wbe-card__title" id="' . esc_attr( $id ) . '">' . esc_html( $title ) . '</h3>';
		if ( $desc ) {
			echo '<p class="wbe-card__desc">' . esc_html( $desc ) . '</p>';
		}
		echo '</div>' . $aside . '</div>' . ( $body ? '<div class="wbe-card__body">' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- $aside is built from escaped parts by callers.
	}

	/**
	 * A row: status dot, title, detail and an action link.
	 *
	 * @param bool   $done   Configured.
	 * @param string $title  Title.
	 * @param string $detail Detail.
	 * @param string $url    Action URL.
	 * @param string $label  Action label.
	 */
	private static function row( $done, $title, $detail, $url = '', $label = '' ) {
		echo '<div class="wbe-row"><span class="wbe-dot' . ( $done ? ' is-done' : '' ) . '">' . self::icon( $done ? 'check' : 'dot' ) . '</span><div class="wbe-row__text"><strong>' . esc_html( $title ) . '</strong><span>' . esc_html( $detail ) . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Static SVG.
		if ( $url ) {
			echo '<a class="wbe-btn wbe-btn--outline wbe-btn--sm" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</div>';
	}

	/**
	 * Fields declared in the registry, drawn as one card.
	 *
	 * @param array $section Section args.
	 */
	private function render_fields( $section ) {
		self::card_open( __( 'Settings', 'wbcom-essential' ) );
		foreach ( $section['fields'] as $f ) {
			$id    = 'wbe-f-' . sanitize_key( $f['option'] );
			$value = get_option( $f['option'], $f['default'] );
			echo '<div class="wbe-setting"><label for="' . esc_attr( $id ) . '"><strong>' . esc_html( $f['label'] ) . '</strong>';
			if ( $f['help'] ) {
				echo '<span>' . esc_html( $f['help'] ) . '</span>';
			}
			echo '</label><div>';
			switch ( $f['type'] ) {
				case 'toggle':
					printf( '<input type="hidden" name="%1$s" value="0"><input class="wbe-switch" type="checkbox" role="switch" id="%2$s" name="%1$s" value="1"%3$s>', esc_attr( $f['option'] ), esc_attr( $id ), checked( (bool) $value, true, false ) );
					break;
				case 'select':
					echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $f['option'] ) . '">';
					foreach ( $f['choices'] as $k => $label ) {
						echo '<option value="' . esc_attr( $k ) . '"' . selected( (string) $value, (string) $k, false ) . '>' . esc_html( $label ) . '</option>';
					}
					echo '</select>';
					break;
				case 'number':
					printf( '<input type="number" id="%1$s" name="%2$s" value="%3$d" min="%4$d" max="%5$d">', esc_attr( $id ), esc_attr( $f['option'] ), (int) $value, (int) $f['min'], (int) $f['max'] );
					break;
				case 'color':
					printf( '<input type="color" id="%1$s" name="%2$s" value="%3$s">', esc_attr( $id ), esc_attr( $f['option'] ), esc_attr( (string) $value ) );
					break;
				default:
					printf( '<input type="text" class="regular-text" id="%1$s" name="%2$s" value="%3$s">', esc_attr( $id ), esc_attr( $f['option'] ), esc_attr( (string) $value ) );
			}
			echo '</div></div>';
		}
		echo '</div></section>';
	}

	/**
	 * Home.
	 */
	public static function screen_home() {
		$theme     = wp_get_theme();
		$dedicated = array(
			'reign-theme' => 'Reign',
			'buddyx'      => 'BuddyX',
			'buddyx-pro'  => 'BuddyX Pro',
		);
		$own       = $dedicated[ get_template() ] ?? '';
		$layouts   = \Wbcom_Blog_Index_Settings::layout_choices();
		$layout    = (string) get_option( 'wbcom_essential_blog_index_layout', '' );
		$templates = \Wbcom_Single_Post_Settings::templates();
		$template  = (string) get_option( 'wbcom_essential_single_post_template', '' );
		$blocks    = Wbcom_Essential_Settings::blocks();
		$int       = Wbcom_Essential_Settings::integrations();
		$ready     = array_filter( $blocks, static fn( $b ) => '' === $b['integration'] || ! empty( $int[ $b['integration'] ]['active'] ) );
		$waiting   = count( $blocks ) - count( $ready );
		$b_off     = count( array_intersect( array_keys( $ready ), Wbcom_Essential_Settings::disabled( 'blocks' ) ) );
		$active    = wp_list_pluck( array_filter( Wbcom_Essential_Settings::integrations(), static fn( $i ) => $i['active'] ), 'label' );

		self::card_open( __( 'Your setup', 'wbcom-essential' ), __( 'Each line opens the setting it describes.', 'wbcom-essential' ) );
		self::row(
			true,
			/* translators: %s: theme name. */
			sprintf( __( 'Theme: %s', 'wbcom-essential' ), $theme->get( 'Name' ) ),
			$own ? __( 'Built-in support: the blog page and posts use its layout, sidebar and colours.', 'wbcom-essential' ) : __( 'The blog page and posts show your theme\'s sidebar.', 'wbcom-essential' )
		);
		self::row(
			'' !== $layout,
			__( 'Blog page', 'wbcom-essential' ),
			'' !== $layout ? $layouts[ $layout ]['label'] ?? $layout : __( 'Your theme\'s own blog page. Pick a layout to use an Essential one.', 'wbcom-essential' ),
			self::url( 'blog' ),
			__( 'Change', 'wbcom-essential' )
		);
		self::row(
			'' !== $template,
			__( 'Single posts', 'wbcom-essential' ),
			'' !== $template ? $templates[ $template ]['label'] ?? $template : __( 'Your theme\'s own post template.', 'wbcom-essential' ),
			self::url( 'single' ),
			__( 'Change', 'wbcom-essential' )
		);
		self::row(
			true,
			__( 'Blocks', 'wbcom-essential' ),
			$waiting
				/* translators: 1: blocks switched on, 2: blocks that can be used now, 3: blocks that need another plugin. */
				? sprintf( __( '%1$d of %2$d switched on. Waiting for another plugin: %3$d.', 'wbcom-essential' ), count( $ready ) - $b_off, count( $ready ), $waiting )
				/* translators: 1: blocks switched on, 2: all blocks. */
				: sprintf( __( '%1$d of %2$d switched on', 'wbcom-essential' ), count( $ready ) - $b_off, count( $ready ) ),
			self::url( 'blocks' ),
			__( 'Manage', 'wbcom-essential' )
		);
		self::row(
			(bool) $active,
			__( 'Integrations', 'wbcom-essential' ),
			$active ? implode( ', ', $active ) : __( 'None of the supported plugins is active. Essential\'s general blocks work on their own.', 'wbcom-essential' ),
			self::url( 'integrations' ),
			__( 'View', 'wbcom-essential' )
		);
		echo '</div></section>';

		$others = class_exists( 'Wbcom_Shared_Loader' ) ? array_filter(
			(array) \Wbcom_Shared_Loader::get_instance()->get_registered_plugins(),
			static fn( $p ) => 'wbcom-essential' !== ( $p['slug'] ?? '' ) && ! empty( $p['settings_url'] )
		) : array();
		if ( $others ) {
			self::card_open( __( 'Your Wbcom plugins', 'wbcom-essential' ), __( 'Other Wbcom Designs plugins on this site.', 'wbcom-essential' ) );
			foreach ( $others as $plugin ) {
				/* translators: %s: version number. */
				self::row( true, (string) $plugin['name'], ! empty( $plugin['version'] ) ? sprintf( __( 'Version %s', 'wbcom-essential' ), $plugin['version'] ) : '', (string) $plugin['settings_url'], __( 'Settings', 'wbcom-essential' ) );
			}
			echo '</div></section>';
		}
	}

	/**
	 * Blocks.
	 */
	public static function screen_blocks() {
		self::library( 'blocks', Wbcom_Essential_Settings::blocks(), Wbcom_Essential_Settings::usage( 'blocks' ) );
	}

	/**
	 * Elementor widgets.
	 */
	public static function screen_widgets() {
		self::library( 'widgets', Wbcom_Essential_Settings::widgets(), Wbcom_Essential_Settings::usage( 'widgets' ) );
	}

	/**
	 * A searchable, filterable list of blocks or widgets with a switch each.
	 *
	 * @param string $kind  'blocks' or 'widgets'.
	 * @param array  $items Name => data.
	 * @param array  $usage Name => uses.
	 */
	private static function library( $kind, $items, $usage ) {
		$integrations = Wbcom_Essential_Settings::integrations();
		$off          = Wbcom_Essential_Settings::disabled( $kind );
		$option       = 'blocks' === $kind ? Wbcom_Essential_Settings::DISABLED_BLOCKS : Wbcom_Essential_Settings::DISABLED_WIDGETS;
		$counts       = array_count_values( wp_list_pluck( $items, 'integration' ) );
		$ready_of     = static fn( $item ) => '' === $item['integration'] || ! empty( $integrations[ $item['integration'] ]['active'] );
		// General first, then each plugin; items whose plugin is not active go last.
		uksort( $counts, static fn( $a, $b ) => ( '' !== $a ) <=> ( '' !== $b ) );
		uasort( $items, static fn( $a, $b ) => $ready_of( $b ) <=> $ready_of( $a ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';

		self::card_open(
			'blocks' === $kind ? __( 'Block library', 'wbcom-essential' ) : __( 'Widget library', 'wbcom-essential' ),
			'blocks' === $kind ? __( 'A block that is used on a page should stay on: switched off, it shows nothing there.', 'wbcom-essential' ) : __( 'A widget that is used on a page should stay on: switched off, Elementor cannot show it there.', 'wbcom-essential' )
		);
		echo '<input type="hidden" name="' . esc_attr( $option ) . '[form]" value="1">';
		echo '<div class="wbe-filters"><label class="screen-reader-text" for="wbe-lib-q">' . esc_html__( 'Search the list', 'wbcom-essential' ) . '</label><input type="search" id="wbe-lib-q" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr__( 'Search...', 'wbcom-essential' ) . '">';
		echo '<div class="wbe-chips" role="group" aria-label="' . esc_attr__( 'Filter by plugin', 'wbcom-essential' ) . '"><button type="button" class="wbe-chip" data-int="*" aria-pressed="true">' . esc_html__( 'All', 'wbcom-essential' ) . '</button>';
		foreach ( $counts as $int => $n ) {
			$label = '' === $int ? __( 'General', 'wbcom-essential' ) : $integrations[ $int ]['label'];
			echo '<button type="button" class="wbe-chip" data-int="' . esc_attr( $int ) . '" aria-pressed="false">' . esc_html( $label ) . ' <span>' . (int) $n . '</span></button>';
		}
		echo '</div><span class="wbe-count" aria-live="polite"></span></div><ul class="wbe-lib">';
		foreach ( $items as $name => $item ) {
			$int    = $item['integration'];
			$ready  = $ready_of( $item );
			$on     = ! in_array( $name, $off, true );
			$uses   = (int) ( $usage[ $name ] ?? 0 );
			$id     = 'wbe-sw-' . sanitize_html_class( str_replace( '/', '-', $name ) );
			$detail = $ready
				/* translators: %d: number of pages. */
				? ( $uses ? sprintf( _n( 'Used on %d page', 'Used on %d pages', $uses, 'wbcom-essential' ), $uses ) : __( 'Not used yet', 'wbcom-essential' ) )
				/* translators: %s: plugin name. */
				: sprintf( __( 'Needs %s', 'wbcom-essential' ), $integrations[ $int ]['label'] );
			printf(
				'<li class="wbe-item" data-int="%1$s" data-title="%2$s"%3$s><span class="wbe-chip-icon">%4$s</span><label class="wbe-item__text" for="%5$s"><strong>%6$s</strong><span>%7$s</span>%8$s</label>',
				esc_attr( $int ),
				esc_attr( strtolower( $item['title'] ) ),
				$uses ? ' data-used="1"' : '',
				'' === $int ? self::icon( 'blocks' === $kind ? 'grid' : 'box' ) : self::icon( Wbcom_Essential_Settings::integrations()[ $int ]['icon'] ), // phpcs:ignore WordPress.Security.EscapeOutput -- Static SVG.
				esc_attr( $id ),
				esc_html( $item['title'] ),
				esc_html( $detail ),
				$uses ? '<em class="wbe-item__warn">' . esc_html__( 'Switched off, the pages using it lose it.', 'wbcom-essential' ) . '</em>' : ''
			);
			if ( $ready ) {
				printf( '<input class="wbe-switch" type="checkbox" role="switch" id="%1$s" name="%2$s[on][]" value="%3$s"%4$s>', esc_attr( $id ), esc_attr( $option ), esc_attr( $name ), checked( $on, true, false ) );
			} else {
				if ( $on ) {
					printf( '<input type="hidden" name="%1$s[on][]" value="%2$s">', esc_attr( $option ), esc_attr( $name ) );
				}
				printf( '<input class="wbe-switch" type="checkbox" role="switch" id="%1$s" disabled%2$s>', esc_attr( $id ), checked( $on, true, false ) );
			}
			echo '</li>';
		}
		echo '</ul><p class="wbe-empty" hidden>' . esc_html__( 'Nothing matches that search.', 'wbcom-essential' ) . '</p></div></section>';
	}

	/**
	 * Integrations.
	 */
	public static function screen_integrations() {
		$blocks  = array_count_values( wp_list_pluck( Wbcom_Essential_Settings::blocks(), 'integration' ) );
		$widgets = array();
		foreach ( Wbcom_Essential_Settings::integrations() as $id => $int ) {
			$widgets[ $id ] = count( $int['widgets'] );
		}
		self::card_open( __( 'Supported plugins', 'wbcom-essential' ), __( 'Essential adds blocks and widgets for these plugins while they are active.', 'wbcom-essential' ) );
		echo '<ul class="wbe-ints">';
		foreach ( Wbcom_Essential_Settings::integrations() as $id => $int ) {
			$parts = array();
			if ( ! empty( $blocks[ $id ] ) ) {
				/* translators: %d: number of blocks. */
				$parts[] = sprintf( _n( '%d block', '%d blocks', $blocks[ $id ], 'wbcom-essential' ), $blocks[ $id ] );
			}
			if ( $widgets[ $id ] ) {
				/* translators: %d: number of widgets. */
				$parts[] = sprintf( _n( '%d Elementor widget', '%d Elementor widgets', $widgets[ $id ], 'wbcom-essential' ), $widgets[ $id ] );
			}
			echo '<li class="wbe-int"><div class="wbe-int__top"><span class="wbe-chip-icon">' . self::icon( $int['icon'] ) . '</span><strong>' . esc_html( $int['label'] ) . '</strong>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Static SVG.
			echo $int['active'] ? '<span class="wbe-badge is-on">' . esc_html__( 'Active', 'wbcom-essential' ) . '</span>' : '<span class="wbe-badge">' . esc_html__( 'Not active', 'wbcom-essential' ) . '</span>';
			echo '</div><p>' . esc_html( $int['desc'] ) . '</p>';
			if ( $parts ) {
				echo '<p class="wbe-int__meta">' . esc_html( implode( ', ', $parts ) ) . '</p>';
			}
			if ( $int['active'] && ! empty( $blocks[ $id ] ) ) {
				echo '<a class="wbe-btn wbe-btn--outline wbe-btn--sm" href="' . esc_url( self::url( 'blocks', array( 'int' => $id ) ) ) . '">' . esc_html__( 'See its blocks', 'wbcom-essential' ) . '</a>';
			} elseif ( ! $int['active'] && $int['url'] ) {
				echo '<a class="wbe-btn wbe-btn--outline wbe-btn--sm" href="' . esc_url( $int['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'About this plugin', 'wbcom-essential' ) . '</a>';
			}
			echo '</li>';
		}
		echo '</ul></div></section>';
	}

	/**
	 * Tools.
	 */
	public static function screen_tools() {
		$forms    = Wbcom_Essential_Settings::forms();
		$sections = Wbcom_Essential_Settings::sections();

		self::card_open( __( 'Move settings', 'wbcom-essential' ), __( 'Copy every Essential setting to another site, or start a section again.', 'wbcom-essential' ) );
		$post = esc_url( admin_url( 'admin-post.php' ) );
		echo '<form class="wbe-row" method="post" action="' . $post . '">' . self::icon( 'down' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped URL, static SVG.
		wp_nonce_field( 'wbcom_essential_export' );
		echo '<input type="hidden" name="action" value="wbcom_essential_export"><div class="wbe-row__text"><strong>' . esc_html__( 'Export', 'wbcom-essential' ) . '</strong><span>' . esc_html__( 'Downloads a JSON file with every section\'s settings.', 'wbcom-essential' ) . '</span></div><button class="wbe-btn wbe-btn--outline wbe-btn--sm" type="submit">' . esc_html__( 'Export', 'wbcom-essential' ) . '</button></form>';

		echo '<form class="wbe-row" method="post" enctype="multipart/form-data" action="' . $post . '">' . self::icon( 'up' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped URL, static SVG.
		wp_nonce_field( 'wbcom_essential_import' );
		echo '<input type="hidden" name="action" value="wbcom_essential_import"><div class="wbe-row__text"><label for="wbe-import"><strong>' . esc_html__( 'Import', 'wbcom-essential' ) . '</strong></label><span>' . esc_html__( 'A file exported from Essential. Each value is checked before it is saved.', 'wbcom-essential' ) . '</span><input type="file" id="wbe-import" name="wbe_import" accept=".json,application/json" required></div><button class="wbe-btn wbe-btn--outline wbe-btn--sm" type="submit">' . esc_html__( 'Import', 'wbcom-essential' ) . '</button></form>';

		echo '<form class="wbe-row" method="post" action="' . $post . '">' . self::icon( 'undo' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped URL, static SVG.
		wp_nonce_field( 'wbcom_essential_reset' );
		echo '<input type="hidden" name="action" value="wbcom_essential_reset"><div class="wbe-row__text"><label for="wbe-reset"><strong>' . esc_html__( 'Reset a section', 'wbcom-essential' ) . '</strong></label><span>' . esc_html__( 'Puts one section back to its defaults. This cannot be undone; export first to keep a copy.', 'wbcom-essential' ) . '</span><span class="wbe-inline"><select id="wbe-reset" name="wbe_section" required><option value="">' . esc_html__( 'Choose a section', 'wbcom-essential' ) . '</option>';
		foreach ( array_keys( $forms ) as $id ) {
			echo '<option value="' . esc_attr( $id ) . '">' . esc_html( $sections[ $id ]['label'] ) . '</option>';
		}
		echo '</select><label><input type="checkbox" name="wbe_confirm" value="1" required> ' . esc_html__( 'Yes, reset it', 'wbcom-essential' ) . '</label></span></div><button class="wbe-btn wbe-btn--outline wbe-btn--sm" type="submit">' . esc_html__( 'Reset', 'wbcom-essential' ) . '</button></form>';
		echo '</div></section>';

		self::card_open(
			__( 'System info', 'wbcom-essential' ),
			__( 'Paste this into a support ticket.', 'wbcom-essential' ),
			'<button type="button" class="wbe-btn wbe-btn--outline wbe-btn--sm" data-copy="wbe-sysinfo">' . self::icon( 'copy' ) . esc_html__( 'Copy', 'wbcom-essential' ) . '</button>'
		);
		echo '<pre class="wbe-sysinfo" id="wbe-sysinfo" tabindex="0">' . esc_html( self::system_info() ) . '</pre></div></section>';
	}

	/**
	 * Plain-text system report.
	 *
	 * @return string
	 */
	private static function system_info() {
		global $wpdb;
		$theme  = wp_get_theme();
		$parent = $theme->parent();
		$blocks = Wbcom_Essential_Settings::blocks();
		$active = wp_list_pluck( array_filter( Wbcom_Essential_Settings::integrations(), static fn( $i ) => $i['active'] ), 'label' );
		$layout = (string) get_option( 'wbcom_essential_blog_index_layout', '' );
		$post   = (string) get_option( 'wbcom_essential_single_post_template', '' );
		$lines  = array(
			'Wbcom Essential ' . WBCOM_ESSENTIAL_VERSION,
			'WordPress ' . get_bloginfo( 'version' ) . ( is_multisite() ? ' (multisite)' : '' ) . ', ' . get_locale(),
			'PHP ' . PHP_VERSION . ', ' . ( str_contains( $wpdb->db_server_info(), 'MariaDB' ) ? 'MariaDB ' : 'MySQL ' ) . $wpdb->db_version() . ', memory limit ' . WP_MEMORY_LIMIT,
			'Theme: ' . $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) . ( $parent ? ' (child of ' . $parent->get( 'Name' ) . ' ' . $parent->get( 'Version' ) . ')' : '' ),
			'Integrations active: ' . ( $active ? implode( ', ', $active ) : 'none' ),
			'Blocks on: ' . ( count( $blocks ) - count( array_intersect( array_keys( $blocks ), Wbcom_Essential_Settings::disabled( 'blocks' ) ) ) ) . ' of ' . count( $blocks ),
			'Blog layout: ' . ( '' !== $layout ? $layout : 'theme default' ) . ', post template: ' . ( '' !== $post ? $post : 'theme default' ),
		);
		if ( did_action( 'elementor/loaded' ) ) {
			$widgets = Wbcom_Essential_Settings::widgets();
			$lines[] = 'Elementor ' . ( defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '' ) . ', widgets on: ' . ( count( $widgets ) - count( array_intersect( array_keys( $widgets ), Wbcom_Essential_Settings::disabled( 'widgets' ) ) ) ) . ' of ' . count( $widgets );
		}
		return implode( "\n", $lines );
	}

	/**
	 * Help.
	 */
	public static function screen_help() {
		$offered = Wbcom_Essential_Collection_Offer::render_card();

		$guides = array(
			array( __( 'Getting started', 'wbcom-essential' ), __( 'Install, then set up the blog page and posts.', 'wbcom-essential' ), 'intro/getting-started/' ),
			array( __( 'Blocks', 'wbcom-essential' ), __( 'What each block does and its settings.', 'wbcom-essential' ), 'blocks/blocks-overview/' ),
			array( __( 'Elementor widgets', 'wbcom-essential' ), __( 'Every widget and where to find it.', 'wbcom-essential' ), 'widgets/widgets-overview/' ),
			array( __( 'Troubleshooting', 'wbcom-essential' ), __( 'A layout looks wrong, a block is missing, an update does not show.', 'wbcom-essential' ), 'troubleshooting/troubleshooting/' ),
		);
		self::card_open( __( 'Guides', 'wbcom-essential' ), __( 'Step-by-step help in the documentation.', 'wbcom-essential' ) );
		foreach ( $guides as $g ) {
			echo '<div class="wbe-row">' . self::icon( 'book' ) . '<div class="wbe-row__text"><strong>' . esc_html( $g[0] ) . '</strong><span>' . esc_html( $g[1] ) . '</span></div><a class="wbe-btn wbe-btn--outline wbe-btn--sm" href="' . esc_url( self::DOCS . $g[2] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open', 'wbcom-essential' ) . '</a></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Static SVG.
		}
		echo '</div></section>';

		self::card_open( __( 'Support', 'wbcom-essential' ), __( 'Open a ticket and paste the System info from Tools, so we can help faster.', 'wbcom-essential' ), '<a class="wbe-btn wbe-btn--outline wbe-btn--sm" href="https://wbcomdesigns.com/support/#submit-ticket-section" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Contact support', 'wbcom-essential' ) . '</a>', false );
		echo '</section>';

		if ( function_exists( 'wp_register_ability' ) ) {
			$abilities = add_query_arg(
				array(
					'category' => 'wbcom-essential',
					'_wpnonce' => wp_create_nonce( 'wp_rest' ),
				),
				rest_url( 'wp-abilities/v1/abilities' )
			);
			self::card_open( __( 'Developers and AI', 'wbcom-essential' ), __( 'For AI agents and tools that build pages with these blocks.', 'wbcom-essential' ), '<a class="wbe-btn wbe-btn--outline wbe-btn--sm" href="' . esc_url( self::DOCS . 'developer-guide/ai-abilities/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Docs', 'wbcom-essential' ) . '</a>' );
			echo '<div class="wbe-row">' . self::icon( 'link' ) . '<div class="wbe-row__text"><strong>' . esc_html__( 'Component catalog', 'wbcom-essential' ) . '</strong><span>JSON</span></div><a class="wbe-btn wbe-btn--outline wbe-btn--sm" href="' . esc_url( WBCOM_ESSENTIAL_URL . 'includes/ai/component-index.json' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open', 'wbcom-essential' ) . '</a></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Static SVG.
			echo '<div class="wbe-row">' . self::icon( 'link' ) . '<div class="wbe-row__text"><strong>' . esc_html__( 'Abilities endpoint', 'wbcom-essential' ) . '</strong><span>REST</span></div><a class="wbe-btn wbe-btn--outline wbe-btn--sm" href="' . esc_url( $abilities ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open', 'wbcom-essential' ) . '</a></div></div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Static SVG.
		}

		// One offer at a time: the services card shows only where the Collection card does not.
		if ( $offered ) {
			return;
		}
		self::card_open( __( 'Need a hand with your site?', 'wbcom-essential' ), __( 'Wbcom Designs builds, extends and looks after community and store sites.', 'wbcom-essential' ), '<a class="wbe-btn wbe-btn--ghost wbe-btn--sm" href="https://wbcomdesigns.com/start-a-project/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Wbcom services', 'wbcom-essential' ) . '</a>', false );
		echo '</section>';
	}
}
