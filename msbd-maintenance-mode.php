<?php
/**
 * Plugin Name: MSBD Maintenance Mode
 * Plugin URI: https://github.com/Micro-Solutions-Bangladesh/MSBD-Maintenance-Mode
 * Description: Displays a configurable maintenance template to visitors and non-admin logged-in users while allowing administrators and network administrators to browse normally.
 * Version: 1.0.3
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: Micro Solutions BD
 * Author URI: https://microsolutionsbd.com/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: msbd-maintenance-mode
 * Domain Path: /languages
 *
 * @package MSBD_Maintenance_Mode
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'MSBDMM_VERSION' ) ) {
	define( 'MSBDMM_VERSION', '1.0.3' );
}

if ( ! defined( 'MSBDMM_FILE' ) ) {
	define( 'MSBDMM_FILE', __FILE__ );
}

if ( ! defined( 'MSBDMM_PATH' ) ) {
	define( 'MSBDMM_PATH', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'MSBDMM_URL' ) ) {
	define( 'MSBDMM_URL', plugin_dir_url( __FILE__ ) );
}

if ( ! defined( 'MSBDMM_BASENAME' ) ) {
	define( 'MSBDMM_BASENAME', plugin_basename( __FILE__ ) );
}

require_once MSBDMM_PATH . 'includes/class-helper.php';
require_once MSBDMM_PATH . 'includes/class-admin.php';

/**
 * Main plugin bootstrap class.
 */
final class MSBDMM_Plugin {

	/**
	 * Plugin instance.
	 *
	 * @var MSBDMM_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get plugin instance.
	 *
	 * @return MSBDMM_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_maintenance_assets' ), PHP_INT_MAX );
		add_filter( 'template_include', array( $this, 'maybe_load_maintenance_template' ), PHP_INT_MAX );

		new MSBDMM_Admin();
	}

	/**
	 * Prevent cloning the singleton instance.
	 *
	 * @return void
	 */
	private function __clone() {}

	/**
	 * Prevent unserializing the singleton instance.
	 *
	 * @return void
	 */
	public function __wakeup() {
		_doing_it_wrong( __METHOD__, esc_html__( 'Unserializing instances of this class is not allowed.', 'msbd-maintenance-mode' ), esc_html( MSBDMM_VERSION ) );
	}

	/**
	 * Enqueue the maintenance template stylesheet.
	 *
	 * A child or parent theme can override the plugin stylesheet by providing
	 * msbd-maintenance-mode/style.css. The plugin stylesheet is used as fallback.
	 * The late priority ensures the selected maintenance stylesheet is enqueued
	 * after typical theme styles.
	 *
	 * @return void
	 */
	public function enqueue_maintenance_assets() {
		if ( ! MSBDMM_Helper::should_show_maintenance_template() ) {
			return;
		}

		$stylesheet = MSBDMM_Helper::get_maintenance_stylesheet_data();

		if (
			empty( $stylesheet['path'] )
			|| empty( $stylesheet['url'] )
			|| ! is_readable( $stylesheet['path'] )
		) {
			return;
		}

		$stylesheet_version = filemtime( $stylesheet['path'] );

		wp_enqueue_style(
			'msbdmm-maintenance',
			$stylesheet['url'],
			array(),
			false !== $stylesheet_version ? (string) $stylesheet_version : MSBDMM_VERSION
		);
	}

	/**
	 * Replace the current front-end template with the maintenance template when needed.
	 *
	 * @param string $template Current WordPress template path.
	 * @return string
	 */
	public function maybe_load_maintenance_template( $template ) {
		if ( ! MSBDMM_Helper::should_show_maintenance_template() ) {
			return $template;
		}

		$maintenance_template = MSBDMM_Helper::get_maintenance_template_path();

		if ( $maintenance_template && is_readable( $maintenance_template ) ) {
			return $maintenance_template;
		}

		return $template;
	}
}

/**
 * Return the main plugin instance.
 *
 * @return MSBDMM_Plugin
 */
function msbdmm() {
	return MSBDMM_Plugin::instance();
}

msbdmm();
