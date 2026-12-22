<?php
/**
 * Wbcom Essential Admin Page
 *
 * @package WBCOM_Essential
 */

namespace WBCOM_ESSENTIAL;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin page class
 */
class Wbcom_Essential_Widget_Showcase {

	/**
	 * Initialize the class
	 */
	public function __construct() {
		if ( ! $this->should_use_wrapper() ) {
			add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		}
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_styles' ) );
	}

	/**
	 * Check if we should use the Wbcom wrapper
	 */
	private function should_use_wrapper() {
		if ( class_exists( 'Wbcom_Shared_Loader' ) ) {
			return true;
		}

		$shared_loader_file = WBCOM_ESSENTIAL_PATH . '/includes/shared-admin/class-wbcom-shared-loader.php';
		if ( file_exists( $shared_loader_file ) ) {
			require_once $shared_loader_file;
			if ( class_exists( 'Wbcom_Shared_Loader' ) ) {
				return true;
			}
		}

		if ( function_exists( 'wbcom_integrate_plugin' ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Static method to render admin page (for wrapper callback)
	 */
	public static function render_admin_page() {
		$instance = new self();
		$instance->render_page();
	}

	/**
	 * Add admin menu
	 */
	public function add_admin_menu() {
		add_menu_page(
			esc_html__( 'Wbcom Designs', 'wbcom-essential' ),
			esc_html__( 'Wbcom Designs', 'wbcom-essential' ),
			'manage_options',
			'wbcom-designs',
			array( $this, 'render_page' ),
			$this->get_menu_icon(),
			58.5
		);

		add_submenu_page(
			'wbcom-designs',
			esc_html__( 'Essential', 'wbcom-essential' ),
			esc_html__( 'Essential', 'wbcom-essential' ),
			'manage_options',
			'wbcom-essential',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Get menu icon
	 */
	private function get_menu_icon() {
		$svg = '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
			<path d="M10 2L13.09 8.26L20 9L14 12L15 20L10 17L5 20L6 12L0 9L6.91 8.26L10 2Z" fill="#a7aaad"/>
		</svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg );
	}

	/**
	 * Enqueue admin styles.
	 *
	 * @param string $hook The current admin page hook suffix.
	 */
	public function enqueue_admin_styles( $hook ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		if ( 'wbcom-essential' !== $current_page ) {
			return;
		}

		wp_enqueue_style(
			'wbcom-essential-admin',
			plugin_dir_url( __FILE__ ) . 'css/admin.css',
			array(),
			WBCOM_ESSENTIAL_VERSION
		);
	}

	/**
	 * The page's sidebar sections: slug => label.
	 *
	 * @return array<string,string>
	 */
	private function get_tabs() {
		return array(
			'overview' => __( 'Overview', 'wbcom-essential' ),
			'single'   => __( 'Single posts', 'wbcom-essential' ),
			'blog'     => __( 'Blog page', 'wbcom-essential' ),
		);
	}

	/**
	 * Get the current section. The old combined "settings" tab opens the Blog page.
	 *
	 * @return string
	 */
	private function get_current_tab() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview';
		if ( 'settings' === $tab ) {
			return 'blog';
		}
		return isset( $this->get_tabs()[ $tab ] ) ? $tab : 'overview';
	}

	/**
	 * Render the admin page.
	 */
	public function render_page() {
		$current_tab = $this->get_current_tab();
		$base_url    = admin_url( 'admin.php?page=wbcom-essential' );
		$has_form    = 'overview' !== $current_tab;
		?>
		<div class="wrap wbe-page">
			<?php if ( $has_form ) : ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'single' === $current_tab ? 'wbcom_essential_single' : 'wbcom_essential_blog' ); ?>
			<?php endif; ?>
			<header class="wbe-header">
				<div class="wbe-header__title">
					<h1><?php esc_html_e( 'Wbcom Essential', 'wbcom-essential' ); ?> <span class="wbe-version"><?php echo esc_html( WBCOM_ESSENTIAL_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Blocks, widgets and blog layouts for any theme', 'wbcom-essential' ); ?></p>
				</div>
				<div class="wbe-header__actions">
					<a class="button" href="https://docs.wbcomdesigns.com/wordpress-family/wbcom-essential/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Documentation', 'wbcom-essential' ); ?></a>
					<?php
					if ( $has_form ) {
						submit_button( __( 'Save changes', 'wbcom-essential' ), 'primary', 'submit', false );
					}
					?>
				</div>
			</header>
			<hr class="wp-header-end" />
			<?php settings_errors(); ?>
			<div class="wbe-layout">
				<nav class="wbe-nav" aria-label="<?php esc_attr_e( 'Essential settings', 'wbcom-essential' ); ?>">
					<ul>
						<?php foreach ( $this->get_tabs() as $slug => $label ) : ?>
							<li><a href="<?php echo esc_url( 'overview' === $slug ? $base_url : add_query_arg( 'tab', $slug, $base_url ) ); ?>"<?php echo $slug === $current_tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
				<div class="wbe-main">
					<?php
					if ( 'single' === $current_tab ) {
						\Wbcom_Single_Post_Settings::render_card();
					} elseif ( 'blog' === $current_tab ) {
						\Wbcom_Blog_Index_Settings::render_cards();
					} else {
						$this->render_overview_tab();
					}
					?>
				</div>
			</div>
			<?php if ( $has_form ) : ?>
			</form>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render the Overview section.
	 */
	private function render_overview_tab() {
		$counts = array(
			array( $this->count_blocks(), __( 'Blocks', 'wbcom-essential' ) ),
		);
		if ( did_action( 'elementor/loaded' ) ) {
			$counts[] = array( $this->count_widgets(), __( 'Elementor widgets', 'wbcom-essential' ) );
		}
		$counts[] = array( count( \Wbcom_Blog_Index_Settings::layout_choices() ) - 1, __( 'Blog layouts', 'wbcom-essential' ) );

		$requires = get_file_data(
			WBCOM_ESSENTIAL_PATH . 'readme.txt',
			array(
				'wp'  => 'Requires at least',
				'php' => 'Requires PHP',
			)
		);
		$optional = array(
			array( did_action( 'elementor/loaded' ), __( 'Elementor', 'wbcom-essential' ), __( 'for the widgets', 'wbcom-essential' ) ),
			array( function_exists( 'buddypress' ), __( 'BuddyPress', 'wbcom-essential' ), __( 'for the community blocks', 'wbcom-essential' ) ),
		);
		?>
		<section class="wbe-card" aria-labelledby="wbe-card-included">
			<div class="wbe-card__head">
				<div>
					<h2 class="wbe-card__title" id="wbe-card-included"><?php esc_html_e( "What's included", 'wbcom-essential' ); ?></h2>
					<p class="wbe-card__desc"><?php esc_html_e( 'Counted from what is active on this site.', 'wbcom-essential' ); ?></p>
				</div>
			</div>
			<div class="wbe-card__body">
				<ul class="wbe-stats">
					<?php foreach ( $counts as $count ) : ?>
						<li><span class="wbe-stats__number"><?php echo esc_html( number_format_i18n( $count[0] ) ); ?></span> <?php echo esc_html( $count[1] ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>

		<section class="wbe-card" aria-labelledby="wbe-card-requirements">
			<div class="wbe-card__head">
				<div><h2 class="wbe-card__title" id="wbe-card-requirements"><?php esc_html_e( 'Requirements', 'wbcom-essential' ); ?></h2></div>
			</div>
			<div class="wbe-card__body">
				<ul class="wbe-list">
					<li>
						<?php
						/* translators: 1: WordPress version, 2: PHP version. */
						echo esc_html( sprintf( __( 'WordPress %1$s or newer and PHP %2$s or newer', 'wbcom-essential' ), $requires['wp'], $requires['php'] ) );
						?>
					</li>
					<?php foreach ( $optional as $plugin ) : ?>
						<li>
							<?php
							echo esc_html(
								sprintf(
									/* translators: 1: plugin name, 2: what it is needed for, 3: active or not active. */
									__( '%1$s (optional, %2$s): %3$s', 'wbcom-essential' ),
									$plugin[1],
									$plugin[2],
									$plugin[0] ? __( 'active', 'wbcom-essential' ) : __( 'not active', 'wbcom-essential' )
								)
							);
							?>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>

		<?php if ( function_exists( 'wp_register_ability' ) ) : ?>
		<section class="wbe-card" aria-labelledby="wbe-card-ai">
			<div class="wbe-card__head">
				<div>
					<h2 class="wbe-card__title" id="wbe-card-ai"><?php esc_html_e( 'Developers and AI', 'wbcom-essential' ); ?></h2>
					<p class="wbe-card__desc"><?php esc_html_e( 'For AI agents and tools that build pages with these blocks.', 'wbcom-essential' ); ?></p>
				</div>
				<a class="button wbe-docs" href="https://docs.wbcomdesigns.com/wordpress-family/wbcom-essential/developer-guide/ai-abilities/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Docs', 'wbcom-essential' ); ?></a>
			</div>
			<div class="wbe-card__body">
				<ul class="wbe-list">
					<li><a href="<?php echo esc_url( WBCOM_ESSENTIAL_URL . 'includes/ai/component-index.json' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Component catalog (JSON)', 'wbcom-essential' ); ?></a></li>
					<?php
					$abilities_url = add_query_arg(
						array(
							'category' => 'wbcom-essential',
							'_wpnonce' => wp_create_nonce( 'wp_rest' ),
						),
						rest_url( 'wp-abilities/v1/abilities' )
					);
					?>
					<li><a href="<?php echo esc_url( $abilities_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Abilities endpoint', 'wbcom-essential' ); ?></a></li>
				</ul>
			</div>
		</section>
		<?php endif; ?>
		<?php
	}

	/**
	 * Count the Essential blocks registered on this site.
	 *
	 * @return int
	 */
	private function count_blocks() {
		$names = array_keys( \WP_Block_Type_Registry::get_instance()->get_all_registered() );
		return count( preg_grep( '#^wbcom-essential/#', $names ) );
	}

	/**
	 * Count the shipped Elementor widgets.
	 *
	 * @return int
	 */
	private function count_widgets() {
		$widgets = 0;
		foreach ( array( 'General', 'Buddypress', 'WooCommerce' ) as $group ) {
			$widgets += count( (array) glob( WBCOM_ESSENTIAL_PATH . 'plugins/elementor/widgets/' . $group . '/*.php' ) );
		}
		return $widgets;
	}
}
