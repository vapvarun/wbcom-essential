<?php
/**
 * Settings registry for the Essential panel (Wbcom Designs > Essential).
 *
 * One place declares what the panel shows:
 *  - integrations(): the third-party plugins Essential supports, with the blocks and widgets each one unlocks.
 *  - sections():     the panel's sections. A section either renders its own cards (render) or lists fields,
 *                    and every field is registered, sanitised, shown in REST and found by the header search
 *                    from that one declaration.
 * Add-ons extend both through the wbcom_essential_integrations and wbcom_essential_settings_sections filters.
 *
 * @package WBCOM_Essential
 */

namespace WBCOM_ESSENTIAL;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings registry.
 */
class Wbcom_Essential_Settings {

	const DISABLED_BLOCKS  = 'wbcom_essential_disabled_blocks';
	const DISABLED_WIDGETS = 'wbcom_essential_disabled_widgets';

	/**
	 * True while the panel lists every widget, so the disabled filter steps aside.
	 *
	 * @var bool
	 */
	private static $listing = false;

	/**
	 * Per-request caches.
	 *
	 * @var array
	 */
	private static $cache = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_settings' ), 20 );
		add_filter( 'wbcom_essential/get_elements', array( __CLASS__, 'drop_disabled_widgets' ), 99 );
		add_action( 'admin_post_wbcom_essential_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_wbcom_essential_import', array( __CLASS__, 'import' ) );
		add_action( 'admin_post_wbcom_essential_reset', array( __CLASS__, 'reset' ) );
	}

	/**
	 * Third-party plugins Essential supports.
	 *
	 * Each entry: label, active (bool), desc, url (where to get the plugin), block_categories (block.json
	 * categories it unlocks) and widgets (Elementor widget names it unlocks).
	 *
	 * @return array<string,array>
	 */
	public static function integrations() {
		if ( isset( self::$cache['integrations'] ) ) {
			return self::$cache['integrations'];
		}
		$list = array(
			'elementor'   => array(
				'label'  => 'Elementor',
				'icon'   => 'box',
				'active' => (bool) did_action( 'elementor/loaded' ),
				'desc'   => __( 'Adds the Essential widgets to the Elementor editor.', 'wbcom-essential' ),
				'url'    => 'https://wordpress.org/plugins/elementor/',
			),
			'buddypress'  => array(
				'label'            => 'BuddyPress',
				'icon'             => 'users',
				'active'           => function_exists( 'buddypress' ),
				'desc'             => __( 'Members, groups and activity blocks and widgets.', 'wbcom-essential' ),
				'url'              => 'https://wordpress.org/plugins/buddypress/',
				'block_categories' => array( 'essential-buddypress' ),
				'widgets'          => array( 'wbcom-header-bar', 'wbcom-profile-completion', 'wbcom-members-lists', 'wbcom-members-grid', 'wbcom-members-carousel', 'wbcom-groups-lists', 'wbcom-groups-grid', 'wbcom-group-carousel', 'wbcom-dashboard-intro' ),
			),
			'bbpress'     => array(
				'label'            => 'bbPress',
				'icon'             => 'chat',
				'active'           => class_exists( 'bbPress' ),
				'desc'             => __( 'Forum lists and recent forum activity.', 'wbcom-essential' ),
				'url'              => 'https://wordpress.org/plugins/bbpress/',
				'block_categories' => array( 'essential-forums' ),
				'widgets'          => array( 'wbcom-forums', 'wbcom-forums-activity' ),
			),
			'woocommerce' => array(
				'label'            => 'WooCommerce',
				'icon'             => 'cart',
				'active'           => class_exists( 'WooCommerce' ),
				'desc'             => __( 'Product grids, carousels and reviews.', 'wbcom-essential' ),
				'url'              => 'https://wordpress.org/plugins/woocommerce/',
				'block_categories' => array( 'essential-woocommerce' ),
				'widgets'          => array( 'wbcom-universal-product', 'wbcom-product-tab', 'wbcom-add-banner', 'wbcom-wc-testimonial', 'wbcom-customer-review' ),
			),
			'edd'         => array(
				'label'            => 'Easy Digital Downloads',
				'icon'             => 'cart',
				'active'           => class_exists( 'Easy_Digital_Downloads' ),
				'desc'             => __( 'Product catalog, checkout extras and the customer account page.', 'wbcom-essential' ),
				'url'              => 'https://wordpress.org/plugins/easy-digital-downloads/',
				'block_categories' => array( 'essential-edd' ),
			),
		);

		/**
		 * Filters the third-party plugins the Essential panel knows about.
		 *
		 * @since 4.8.0
		 * @param array $list Integration id => args (label, icon, active, desc, url, block_categories, widgets).
		 */
		$list = (array) apply_filters( 'wbcom_essential_integrations', $list );
		foreach ( $list as $id => $args ) {
			$list[ $id ] = wp_parse_args(
				(array) $args,
				array(
					'label'            => $id,
					'icon'             => 'plug',
					'active'           => false,
					'desc'             => '',
					'url'              => '',
					'block_categories' => array(),
					'widgets'          => array(),
				)
			);
		}
		self::$cache['integrations'] = $list;
		return $list;
	}

	/**
	 * The integration a block category or widget name belongs to, or '' for a general one.
	 *
	 * @param string $kind 'block' (value is a block category) or 'widget' (value is a widget name).
	 * @param string $value Category or widget name.
	 * @return string
	 */
	public static function integration_for( $kind, $value ) {
		foreach ( self::integrations() as $id => $args ) {
			if ( in_array( $value, 'block' === $kind ? $args['block_categories'] : $args['widgets'], true ) ) {
				return $id;
			}
		}
		return '';
	}

	/**
	 * Panel sections, in menu order.
	 *
	 * Keys: label, icon (Lucide name in Wbcom_Essential_Widget_Showcase::icon()), desc, group (build, content,
	 * integrations, support), requires (integration id), render (callable printing cards), form (settings
	 * group the section saves; fields imply wbcom_essential_{id}), keywords (extra search terms) and
	 * fields (id => field args, see field_defaults()).
	 *
	 * @return array<string,array>
	 */
	public static function sections() {
		if ( isset( self::$cache['sections'] ) ) {
			return self::$cache['sections'];
		}
		$panel    = __NAMESPACE__ . '\Wbcom_Essential_Widget_Showcase';
		$sections = array(
			'overview'     => array(
				'label'  => __( 'Home', 'wbcom-essential' ),
				'icon'   => 'home',
				'desc'   => __( 'What Essential is doing on this site.', 'wbcom-essential' ),
				'group'  => 'site',
				'render' => array( $panel, 'screen_home' ),
			),
			'blocks'       => array(
				'label'    => __( 'Blocks', 'wbcom-essential' ),
				'icon'     => 'grid',
				'desc'     => __( 'Switch off blocks this site does not use. Blocks that are off are not loaded or offered in the editor.', 'wbcom-essential' ),
				'group'    => 'build',
				'render'   => array( $panel, 'screen_blocks' ),
				'form'     => 'wbcom_essential_blocks',
				'keywords' => array( __( 'Turn off blocks', 'wbcom-essential' ), __( 'Block usage', 'wbcom-essential' ) ),
			),
			'widgets'      => array(
				'label'    => __( 'Elementor widgets', 'wbcom-essential' ),
				'icon'     => 'box',
				'desc'     => __( 'Switch off widgets this site does not use. Widgets that are off are not loaded or offered in Elementor.', 'wbcom-essential' ),
				'group'    => 'build',
				'requires' => 'elementor',
				'render'   => array( $panel, 'screen_widgets' ),
				'form'     => 'wbcom_essential_widgets',
			),
			'integrations' => array(
				'label'    => __( 'Integrations', 'wbcom-essential' ),
				'icon'     => 'plug',
				'desc'     => __( 'The plugins Essential works with, and what each one adds.', 'wbcom-essential' ),
				'group'    => 'build',
				'render'   => array( $panel, 'screen_integrations' ),
				'keywords' => wp_list_pluck( self::integrations(), 'label' ),
			),
			'blog'         => array(
				'label'    => __( 'Blog page', 'wbcom-essential' ),
				'icon'     => 'news',
				'desc'     => __( 'How the posts page and post archives look.', 'wbcom-essential' ),
				'group'    => 'content',
				'render'   => array( '\Wbcom_Blog_Index_Settings', 'render_cards' ),
				'form'     => 'wbcom_essential_blog',
				'keywords' => array( __( 'Layout', 'wbcom-essential' ), __( 'Posts per page', 'wbcom-essential' ), __( 'Post details', 'wbcom-essential' ), __( 'Magazine', 'wbcom-essential' ), __( 'Newspaper', 'wbcom-essential' ), __( 'Grid', 'wbcom-essential' ), __( 'List', 'wbcom-essential' ) ),
			),
			'single'       => array(
				'label'    => __( 'Single posts', 'wbcom-essential' ),
				'icon'     => 'file',
				'desc'     => __( 'The template every post opens in.', 'wbcom-essential' ),
				'group'    => 'content',
				'render'   => array( '\Wbcom_Single_Post_Settings', 'render_card' ),
				'form'     => 'wbcom_essential_single',
				'keywords' => array( __( 'Post template', 'wbcom-essential' ), __( 'Classic', 'wbcom-essential' ), __( 'Minimal', 'wbcom-essential' ), __( 'Modern', 'wbcom-essential' ) ),
			),
			'tools'        => array(
				'label'    => __( 'Tools', 'wbcom-essential' ),
				'icon'     => 'tool',
				'desc'     => __( 'Move settings between sites, reset a section, and copy system info for support.', 'wbcom-essential' ),
				'group'    => 'support',
				'render'   => array( $panel, 'screen_tools' ),
				'keywords' => array( __( 'Export', 'wbcom-essential' ), __( 'Import', 'wbcom-essential' ), __( 'Reset', 'wbcom-essential' ), __( 'System info', 'wbcom-essential' ) ),
			),
			'help'         => array(
				'label'    => __( 'Help', 'wbcom-essential' ),
				'icon'     => 'help',
				'desc'     => __( 'Guides, support and developer resources.', 'wbcom-essential' ),
				'group'    => 'support',
				'render'   => array( $panel, 'screen_help' ),
				'keywords' => array( __( 'Documentation', 'wbcom-essential' ), _x( 'Support', 'admin menu heading', 'wbcom-essential' ) ),
			),
		);

		/**
		 * Filters the Essential panel sections.
		 *
		 * Add a section with 'fields' and the panel draws it, saves it, cleans each value and lists it in
		 * REST and the header search. Give it 'requires' => an integration id to show it only while that
		 * plugin is active, and 'group' => 'integrations' to list it under Integrations.
		 *
		 * @since 4.8.0
		 * @param array $sections Section id => args.
		 */
		$sections = (array) apply_filters( 'wbcom_essential_settings_sections', $sections );

		$integrations = self::integrations();
		foreach ( $sections as $id => $args ) {
			$args = wp_parse_args(
				(array) $args,
				array(
					'label'    => $id,
					'icon'     => 'grid',
					'desc'     => '',
					'group'    => 'integrations',
					'requires' => '',
					'render'   => null,
					'form'     => '',
					'keywords' => array(),
					'fields'   => array(),
				)
			);
			if ( $args['fields'] && ! $args['form'] ) {
				$args['form'] = 'wbcom_essential_' . $id;
			}
			foreach ( $args['fields'] as $key => $field ) {
				$args['fields'][ $key ] = self::field_defaults( $id, $key, (array) $field );
			}
			$args['available'] = ! $args['requires'] || ! empty( $integrations[ $args['requires'] ]['active'] );
			$sections[ $id ]   = $args;
		}
		self::$cache['sections'] = $sections;
		return $sections;
	}

	/**
	 * Fill in a field's defaults.
	 *
	 * Types: toggle, select (choices), number (min, max), text, color.
	 *
	 * @param string $section Section id.
	 * @param string $key     Field id.
	 * @param array  $field   Field args.
	 * @return array
	 */
	private static function field_defaults( $section, $key, $field ) {
		$field = wp_parse_args(
			$field,
			array(
				'option'  => 'wbcom_essential_' . $section . '_' . $key,
				'type'    => 'text',
				'label'   => $key,
				'help'    => '',
				'default' => '',
				'choices' => array(),
				'min'     => 0,
				'max'     => 1000,
			)
		);
		if ( 'toggle' === $field['type'] ) {
			$field['default'] = (bool) $field['default'];
		}
		return $field;
	}

	/**
	 * Register the switch lists and every declared field with the Settings API (and REST).
	 */
	public static function register_settings() {
		register_setting(
			'wbcom_essential_blocks',
			self::DISABLED_BLOCKS,
			array(
				'type'              => 'array',
				'default'           => array(),
				'sanitize_callback' => array( __CLASS__, 'sanitize_disabled_blocks' ),
				'show_in_rest'      => array( 'schema' => array( 'items' => array( 'type' => 'string' ) ) ),
			)
		);
		register_setting(
			'wbcom_essential_widgets',
			self::DISABLED_WIDGETS,
			array(
				'type'              => 'array',
				'default'           => array(),
				'sanitize_callback' => array( __CLASS__, 'sanitize_disabled_widgets' ),
				'show_in_rest'      => array( 'schema' => array( 'items' => array( 'type' => 'string' ) ) ),
			)
		);

		$types = array(
			'toggle' => 'boolean',
			'number' => 'integer',
		);
		foreach ( self::sections() as $section ) {
			foreach ( $section['fields'] as $field ) {
				register_setting(
					$section['form'],
					$field['option'],
					array(
						'type'              => $types[ $field['type'] ] ?? 'string',
						'default'           => $field['default'],
						'show_in_rest'      => true,
						'sanitize_callback' => static function ( $value ) use ( $field ) {
							return self::sanitize_field( $field, $value );
						},
					)
				);
			}
		}
	}

	/**
	 * Clean a field value by its type.
	 *
	 * @param array $field Field args.
	 * @param mixed $value Raw value.
	 * @return mixed
	 */
	public static function sanitize_field( $field, $value ) {
		switch ( $field['type'] ) {
			case 'toggle':
				return rest_sanitize_boolean( $value );
			case 'number':
				return max( (int) $field['min'], min( (int) $field['max'], (int) $value ) );
			case 'select':
				$value = is_scalar( $value ) ? (string) $value : '';
				return isset( $field['choices'][ $value ] ) ? $value : $field['default'];
			case 'color':
				return sanitize_hex_color( is_string( $value ) ? $value : '' ) ?? $field['default'];
			default:
				return sanitize_text_field( is_scalar( $value ) ? (string) $value : '' );
		}
	}

	/**
	 * A field's saved value.
	 *
	 * @param string $section Section id.
	 * @param string $key     Field id.
	 * @return mixed Null for an unknown field.
	 */
	public static function get( $section, $key ) {
		$field = self::sections()[ $section ]['fields'][ $key ] ?? null;
		return $field ? get_option( $field['option'], $field['default'] ) : null;
	}

	/**
	 * Every Essential block shipped in build/blocks, registered or switched off.
	 *
	 * @return array<string,array{title:string,desc:string,category:string,integration:string}> Name => data.
	 */
	public static function blocks() {
		if ( isset( self::$cache['blocks'] ) ) {
			return self::$cache['blocks'];
		}
		$registry = \WP_Block_Type_Registry::get_instance();
		$blocks   = array();
		foreach ( (array) glob( WBCOM_ESSENTIAL_PATH . 'build/blocks/*/block.json' ) as $file ) {
			$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local block.json.
			if ( empty( $data['name'] ) ) {
				continue;
			}
			$type                    = $registry->get_registered( $data['name'] );
			$category                = (string) ( $data['category'] ?? '' );
			$blocks[ $data['name'] ] = array(
				'title'       => $type ? $type->title : (string) ( $data['title'] ?? $data['name'] ),
				'desc'        => $type ? $type->description : (string) ( $data['description'] ?? '' ),
				'category'    => $category,
				'integration' => self::integration_for( 'block', $category ),
			);
		}
		uasort( $blocks, static fn( $a, $b ) => strcasecmp( $a['title'], $b['title'] ) );
		self::$cache['blocks'] = $blocks;
		return $blocks;
	}

	/**
	 * Every Elementor widget Essential offers on this site, before the switches apply.
	 *
	 * @return array<string,array{title:string,integration:string}> Name => data. Empty without Elementor.
	 */
	public static function widgets() {
		if ( isset( self::$cache['widgets'] ) ) {
			return self::$cache['widgets'];
		}
		$widgets = array();
		if ( class_exists( '\WBCOM_ESSENTIAL\ELEMENTOR\Plugin' ) ) {
			self::$listing = true;
			$elements      = \WBCOM_ESSENTIAL\ELEMENTOR\Plugin::get_instance()->get_elements();
			self::$listing = false;
			foreach ( $elements as $key => $element ) {
				$class = ( $element['class_base_namespace'] ?? '' ) . $element['class'];
				$file  = ( $element['template_base_path'] ?? '' ) . $key . '.php';
				if ( class_exists( '\Elementor\Widget_Base' ) && is_readable( $file ) ) {
					require_once $file;
				}
				if ( is_subclass_of( $class, '\Elementor\Widget_Base' ) ) {
					$title = wp_strip_all_tags( ( new $class() )->get_title() ); // The name Elementor shows, in the site's language.
				} else {
					$base  = substr( strrchr( '\\' . $element['class'], '\\' ), 1 );
					$title = ucfirst( strtolower( trim( (string) preg_replace( '/(?<!^)[A-Z]/', ' $0', $base ) ) ) );
				}
				$widgets[ $element['name'] ] = array(
					'title'       => $title,
					'integration' => self::integration_for( 'widget', $element['name'] ),
				);
			}
			uasort( $widgets, static fn( $a, $b ) => strcasecmp( $a['title'], $b['title'] ) );
		}
		self::$cache['widgets'] = $widgets;
		return $widgets;
	}

	/**
	 * Names switched off on this site.
	 *
	 * @param string $kind 'blocks' or 'widgets'.
	 * @return string[]
	 */
	public static function disabled( $kind ) {
		return array_map( 'strval', (array) get_option( 'blocks' === $kind ? self::DISABLED_BLOCKS : self::DISABLED_WIDGETS, array() ) );
	}

	/**
	 * Keep switched-off widgets out of Elementor.
	 *
	 * @param array $elements Widget list.
	 * @return array
	 */
	public static function drop_disabled_widgets( $elements ) {
		if ( self::$listing ) {
			return $elements;
		}
		$off = self::disabled( 'widgets' );
		return $off ? array_filter( (array) $elements, static fn( $el ) => ! in_array( $el['name'] ?? '', $off, true ) ) : $elements;
	}

	/**
	 * Clean the blocks switch list.
	 *
	 * @param mixed $value Value.
	 * @return string[]
	 */
	public static function sanitize_disabled_blocks( $value ) {
		return self::sanitize_disabled( $value, array_keys( self::blocks() ) );
	}

	/**
	 * Clean the widgets switch list. Widgets not listed on this site (their plugin is off) keep their state.
	 *
	 * @param mixed $value Value.
	 * @return string[]
	 */
	public static function sanitize_disabled_widgets( $value ) {
		$known = array_keys( self::widgets() );
		$kept  = array_diff( self::disabled( 'widgets' ), $known );
		return array_values( array_unique( array_merge( $kept, self::sanitize_disabled( $value, $known ) ) ) );
	}

	/**
	 * The panel form posts the names left on ({form:1, on:[...]}); REST and import send the names off.
	 *
	 * @param mixed    $value Value.
	 * @param string[] $known Names that exist.
	 * @return string[]
	 */
	private static function sanitize_disabled( $value, $known ) {
		$value = (array) $value;
		if ( isset( $value['form'] ) ) {
			return array_values( array_diff( $known, array_map( 'strval', (array) ( $value['on'] ?? array() ) ) ) );
		}
		return array_values( array_intersect( $known, array_map( 'strval', $value ) ) );
	}

	/**
	 * How many posts use each block, or Elementor pages each widget, in one pass.
	 *
	 * Ponytail: a LIKE scan when the Blocks or Widgets screen opens, about 100 ms at 10k posts; cache
	 * it if a site with far more ever finds the screen slow.
	 *
	 * @param string $kind 'blocks' or 'widgets'.
	 * @return array<string,int> Name => posts.
	 */
	public static function usage( $kind ) {
		global $wpdb;
		$blocks = 'blocks' === $kind;
		$names  = array_keys( $blocks ? self::blocks() : self::widgets() );
		if ( ! $names ) {
			return array();
		}
		$cols = array();
		foreach ( $names as $i => $name ) {
			$needle = $blocks ? '<!-- wp:' . $name . ' ' : '"widgetType":"' . $name . '"';
			$cols[] = $wpdb->prepare( "SUM({$kind}.c LIKE %s) AS n{$i}", '%' . $wpdb->esc_like( $needle ) . '%' ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $kind is fixed, $i an int.
		}
		$from = $blocks
			? "(SELECT post_content AS c FROM {$wpdb->posts} WHERE post_type NOT IN ('revision','customize_changeset') AND post_status IN ('publish','draft','private','future','pending') AND post_content LIKE '%<!-- wp:wbcom-essential/%') blocks"
			: "(SELECT meta_value AS c FROM {$wpdb->postmeta} WHERE meta_key = '_elementor_data' AND meta_value LIKE '%\"widgetType\":\"wbcom-%') widgets";
		$row  = $wpdb->get_row( 'SELECT ' . implode( ', ', $cols ) . ' FROM ' . $from, ARRAY_N ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- Columns prepared above, the rest is fixed.
		return array_combine( $names, array_map( 'intval', (array) $row + array_fill( 0, count( $names ), 0 ) ) );
	}

	/**
	 * Settings groups the panel owns, by section id.
	 *
	 * @return array<string,string> Section id => settings group.
	 */
	public static function forms() {
		return array_filter( wp_list_pluck( self::sections(), 'form' ) );
	}

	/**
	 * Option names saved by the given settings groups.
	 *
	 * @param string[] $groups Settings groups.
	 * @return string[]
	 */
	public static function options_in( $groups ) {
		return array_keys( array_filter( get_registered_settings(), static fn( $args ) => in_array( $args['group'] ?? '', $groups, true ) ) );
	}

	/**
	 * Check the request for the Tools actions.
	 *
	 * @param string $action Nonce action.
	 */
	private static function guard( $action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'wbcom-essential' ), 403 );
		}
		check_admin_referer( $action );
	}

	/**
	 * Back to Tools with a notice code.
	 *
	 * @param string $code   Notice code.
	 * @param int    $number Count shown in the notice.
	 */
	private static function back( $code, $number = 0 ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'       => 'wbcom-essential',
					'tab'        => 'tools',
					'wbe-notice' => $code,
					'wbe-n'      => $number,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Download every Essential setting as JSON.
	 */
	public static function export() {
		self::guard( 'wbcom_essential_export' );
		$data = array();
		foreach ( self::options_in( array_values( self::forms() ) ) as $name ) {
			$data[ $name ] = get_option( $name );
		}
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=wbcom-essential-settings-' . gmdate( 'Y-m-d' ) . '.json' );
		echo wp_json_encode(
			array(
				'plugin'   => 'wbcom-essential',
				'version'  => WBCOM_ESSENTIAL_VERSION,
				'settings' => $data,
			),
			JSON_PRETTY_PRINT
		);
		exit;
	}

	/**
	 * Apply a settings file. Only Essential's own options are read, and each runs through its sanitiser.
	 */
	public static function import() {
		self::guard( 'wbcom_essential_import' ); // Nonce and capability.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- guard() checked the nonce; the file is checked below, then read as JSON only.
		$file = $_FILES['wbe_import'] ?? null;
		if ( ! $file || ! empty( $file['error'] ) || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) || $file['size'] > MB_IN_BYTES ) {
			self::back( 'import-bad' );
		}
		$json = json_decode( (string) file_get_contents( $file['tmp_name'] ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Uploaded temp file.
		if ( ! is_array( $json ) || ( $json['plugin'] ?? '' ) !== 'wbcom-essential' || ! is_array( $json['settings'] ?? null ) ) {
			self::back( 'import-bad' );
		}
		$count = 0;
		foreach ( array_intersect_key( $json['settings'], array_flip( self::options_in( array_values( self::forms() ) ) ) ) as $name => $value ) {
			update_option( $name, $value );
			++$count;
		}
		self::back( 'imported', $count );
	}

	/**
	 * Put one section back to its defaults.
	 */
	public static function reset() {
		self::guard( 'wbcom_essential_reset' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- guard() checked the nonce.
		$section = isset( $_POST['wbe_section'] ) ? sanitize_key( wp_unslash( $_POST['wbe_section'] ) ) : '';
		$forms   = self::forms();
		$confirm = ! empty( $_POST['wbe_confirm'] );
		// phpcs:enable
		if ( empty( $forms[ $section ] ) || ! $confirm ) {
			self::back( 'reset-none' );
		}
		$names = self::options_in( array( $forms[ $section ] ) );
		array_map( 'delete_option', $names );
		self::back( 'reset', count( $names ) );
	}
}
