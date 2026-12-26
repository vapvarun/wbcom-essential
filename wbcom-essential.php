<?php
/**
 * Wbcom essential includes plugin files.
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the admin area.
 *
 * @link       https://wbcomdesigns.com/plugins
 * @since      1.0.0
 *
 * @package    Wbcom_Essential
 */

namespace WBCOM_ESSENTIAL;

// Abort if this file is called directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WBCOM_ESSENTIAL\WBCOMESSENTIAL' ) ) {
	/**
	 * Wbcom essential includes plugin files.
	 *
	 * A class definition that includes attributes and functions used across both the
	 * public-facing side of the site and the admin area.
	 *
	 * @link       https://wbcomdesigns.com/plugins
	 * @since      1.0.0
	 *
	 * @package    Wbcom_Essential
	 */
	final class WBCOMESSENTIAL {

		/**
		 * Plugin instance.
		 *
		 * @since 1.0.0
		 * @access public
		 *
		 * @var Plugin
		 */
		public static $instance;

		/**
		 * Disables class cloning and throws an error on object clone.
		 *
		 * The whole idea of the singleton design pattern is that there is a single
		 * object. Therefore, we don't want the object to be cloned.
		 *
		 * @access public
		 * @since 1.0.0
		 */
		public function __clone() {
			// Cloning instances of the class is forbidden.
			_doing_it_wrong( __FUNCTION__, esc_html__( 'Security error: Direct cloning of this class is not allowed.', 'wbcom-essential' ), esc_attr( WBCOM_ESSENTIAL_VERSION ) );
		}

		/**
		 * Disables unserializing of the class.
		 *
		 * @access public
		 * @since 1.0.0
		 */
		public function __wakeup() {
			// Unserializing instances of the class is forbidden.
			_doing_it_wrong( __FUNCTION__, esc_html__( 'Security error: Unserializing of this class is not allowed.', 'wbcom-essential' ), esc_attr( WBCOM_ESSENTIAL_VERSION ) );
		}

		/**
		 * Ensures only one plugin class instance is loaded or can be loaded.
		 *
		 * @return Plugin An instance of the class.
		 * @since 1.0.0
		 * @access public
		 * @static
		 */
		public static function get_instance() {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}

			return self::$instance;
		}


		/**
		 * Constructor.
		 *
		 * @since 1.0.0
		 * @access private
		 */
		private function __construct() {
			add_action( 'plugins_loaded', array( $this, 'plugins_loaded' ), 5 );
			add_action( 'init', array( $this, 'wbcom_essential_elementor_add_image_sizes' ) );
			// Core only auto-loads from wp-content/languages/plugins; the bundled
			// languages/ folder needs load_plugin_textdomain(). Priority 0 so it runs
			// before anything else on init that translates strings.
			add_action( 'init', array( $this, 'load_textdomain' ), 0 );
			add_filter( 'plugin_row_meta', array( $this, 'plugin_row_meta' ), 10, 2 );
		}

		/**
		 * Add a Docs link to the plugin row on the Plugins screen.
		 *
		 * @param array  $links Plugin row meta links.
		 * @param string $file  Plugin basename.
		 * @return array
		 */
		public function plugin_row_meta( $links, $file ) {
			if ( WBCOM_ESSENTIAL_PLUGIN_BASE === $file ) {
				$links[] = '<a href="' . esc_url( 'https://docs.wbcomdesigns.com/wordpress-family/wbcom-essential/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Docs', 'wbcom-essential' ) . '</a>';
			}
			return $links;
		}

		/**
		 * Runs on plugins_loaded hook
		 */
		public function plugins_loaded() {
			$this->includes();
			$this->init_wbcom_wrapper();
		}


		/**
		 * Load plugin textdomain
		 */
		public function load_textdomain() {
			// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Custom language path required for this plugin structure.
			load_plugin_textdomain(
				'wbcom-essential',
				false,
				dirname( plugin_basename( WBCOM_ESSENTIAL_FILE ) ) . '/languages/'
			);
		}

		/**
		 * Include plugin files
		 */
		public function includes() {
			// Version-gated migrations (activation hooks do not fire on update).
			require_once WBCOM_ESSENTIAL_PATH . '/includes/upgrades.php';

			require_once WBCOM_ESSENTIAL_PATH . '/admin/class-wbcom-essential-collection-offer.php';
			require_once WBCOM_ESSENTIAL_PATH . '/admin/class-wbcom-essential-widget-showcase.php';
			new \WBCOM_ESSENTIAL\Wbcom_Essential_Widget_Showcase();

			// Gutenberg V2 blocks — registered via BlockRegistrar from build/blocks/.
			require_once WBCOM_ESSENTIAL_PATH . '/plugins/gutenberg/gutenberg.php';

			// EDD block server-side functions (REST API endpoints + tab renderers).
			require_once WBCOM_ESSENTIAL_PATH . '/includes/edd-product-catalog-rest.php';
			require_once WBCOM_ESSENTIAL_PATH . '/includes/edd-account-dashboard-functions.php';
			require_once WBCOM_ESSENTIAL_PATH . '/includes/edd-account-marketing-functions.php';

			// Abilities API (WordPress 6.9+): the component catalog, and the pages, posts and blocks an agent builds with it.
			require_once WBCOM_ESSENTIAL_PATH . '/includes/abilities.php';
			require_once WBCOM_ESSENTIAL_PATH . '/includes/abilities-content.php';

			// Single post template settings and template loader.
			require_once WBCOM_ESSENTIAL_PATH . '/includes/single-post/class-wbcom-single-post-settings.php';
			require_once WBCOM_ESSENTIAL_PATH . '/includes/single-post/class-wbcom-single-post-templates.php';
			new \Wbcom_Single_Post_Settings();
			new \Wbcom_Single_Post_Templates();

			// Blog index layout settings and template loader.
			require_once WBCOM_ESSENTIAL_PATH . '/includes/blog-index/class-wbcom-blog-index-settings.php';
			require_once WBCOM_ESSENTIAL_PATH . '/includes/blog-index/class-wbcom-blog-index-templates.php';
			new \Wbcom_Blog_Index_Settings();
			new \Wbcom_Blog_Index_Templates();
		}

		/**
		 * Register custom image sizes for Elementor widgets
		 *
		 * @since 1.0.0
		 * @access public
		 *
		 * @return void
		 */
		public function wbcom_essential_elementor_add_image_sizes() {
			add_image_size( 'wbcom-essential-elementor-masonry', 500 );
			add_image_size( 'wbcom-essential-elementor-normal', 800, 800, true );
			add_image_size( 'wbcom-essential-elementor-type1', 800, 500, true );
		}

		/**
		 * Initialize Advanced Wbcom Shared Admin System
		 */
		public function init_wbcom_wrapper() {
			// Register with the shared system EARLY - before admin_menu hook fires.
			// Registered on init (not plugins_loaded) so the menu title and description
			// below can be translated without triggering a too-early textdomain notice.
			add_action( 'init', array( $this, 'register_with_shared_system' ), 5 );

			// Fallback to old integration system if advanced doesn't work.
			add_action( 'init', array( $this, 'init_fallback_integration' ) );
		}

		/**
		 * Initialize fallback integration after init
		 */
		public function init_fallback_integration() {
			// Only use fallback if the shared loader registration didn't work.
			if ( ! class_exists( 'Wbcom_Shared_Loader' ) && function_exists( 'wbcom_integrate_plugin' ) ) {
				wbcom_integrate_plugin(
					WBCOM_ESSENTIAL_FILE,
					array(
						'menu_title'   => __( 'Essential', 'wbcom-essential' ),
						'slug'         => 'essential',
						'priority'     => 5,
						'icon'         => 'dashicons-screenoptions',
						'callback'     => array( 'WBCOM_ESSENTIAL\Wbcom_Essential_Widget_Showcase', 'render_admin_page' ),
						'settings_url' => admin_url( 'admin.php?page=wbcom-essential' ),
						'docs_url'     => 'https://docs.wbcomdesigns.com/wordpress-family/wbcom-essential/',
					)
				);
			}
		}

		/**
		 * Register with the shared system
		 */
		public function register_with_shared_system() {
			// Try to load the shared loader if not already loaded.
			if ( ! class_exists( 'Wbcom_Shared_Loader' ) ) {
				$shared_loader_file = WBCOM_ESSENTIAL_PATH . '/includes/shared-admin/class-wbcom-shared-loader.php';
				if ( file_exists( $shared_loader_file ) ) {
					require_once $shared_loader_file;
				}
			}

			if ( ! class_exists( 'Wbcom_Shared_Loader' ) ) {
				return;
			}

			// Use the advanced quick registration system.
			\Wbcom_Shared_Loader::quick_register(
				WBCOM_ESSENTIAL_FILE,
				array(
					'menu_title'   => __( 'Essential', 'wbcom-essential' ),
					'slug'         => 'wbcom-essential',
					'priority'     => 5,
					'icon'         => 'dashicons-screenoptions',
					'description'  => __( 'Blocks, Elementor widgets and blog layouts, with support for BuddyPress, bbPress, WooCommerce and Easy Digital Downloads.', 'wbcom-essential' ),
					'settings_url' => admin_url( 'admin.php?page=wbcom-essential' ),
					'docs_url'     => 'https://docs.wbcomdesigns.com/wordpress-family/wbcom-essential/',
					'status'       => 'active',
					'version'      => WBCOM_ESSENTIAL_VERSION,
					'callback'     => array( 'WBCOM_ESSENTIAL\Wbcom_Essential_Widget_Showcase', 'render_admin_page' ),
				)
			);
		}
	}
}
