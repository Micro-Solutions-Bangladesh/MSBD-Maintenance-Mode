<?php
/**
 * Helper class for MSBD Maintenance Mode.
 *
 * @package MSBD_Maintenance_Mode
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared helper methods.
 */
final class MSBDMM_Helper {

	/**
	 * Plugin option name.
	 *
	 * @var string
	 */
	const OPTION_NAME = 'msbdmm_settings';

	/**
	 * Internal flag used to distinguish intentionally saved empty subsite settings
	 * from unsaved subsites that should inherit network defaults.
	 *
	 * @var string
	 */
	const SETTINGS_SAVED_KEY = 'settings_saved';

	/**
	 * Get default plugin settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_settings() {
		return array(
			'logo_id'                  => 0,
			'logo_url'                 => '',
			'logo_custom_url'          => '',
			self::SETTINGS_SAVED_KEY   => 0,
		);
	}

	/**
	 * Sanitize a logo URL.
	 *
	 * Only HTTP and HTTPS URLs are accepted. Data URLs and JavaScript URLs are
	 * intentionally rejected because this field is rendered as an image source.
	 *
	 * @param mixed $url Raw URL.
	 * @return string
	 */
	public static function sanitize_logo_url( $url ) {
		if ( ! is_scalar( $url ) ) {
			return '';
		}

		return esc_url_raw( (string) $url, array( 'http', 'https' ) );
	}

	/**
	 * Sanitize and normalize a settings array.
	 *
	 * @param mixed $settings Raw settings.
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( $settings ) {
		$settings = is_array( $settings ) ? $settings : array();

		return array(
			'logo_id'                  => isset( $settings['logo_id'] ) ? absint( $settings['logo_id'] ) : 0,
			'logo_url'                 => isset( $settings['logo_url'] ) ? self::sanitize_logo_url( $settings['logo_url'] ) : '',
			'logo_custom_url'          => isset( $settings['logo_custom_url'] ) ? self::sanitize_logo_url( $settings['logo_custom_url'] ) : '',
			self::SETTINGS_SAVED_KEY   => 1,
		);
	}

	/**
	 * Normalize stored settings without forcing the saved flag to enabled.
	 *
	 * @param mixed $settings Stored settings.
	 * @return array<string, mixed>
	 */
	public static function normalize_stored_settings( $settings ) {
		$settings   = is_array( $settings ) ? $settings : array();
		$normalized = wp_parse_args( $settings, self::get_default_settings() );

		return array(
			'logo_id'                  => absint( $normalized['logo_id'] ),
			'logo_url'                 => self::sanitize_logo_url( $normalized['logo_url'] ),
			'logo_custom_url'          => self::sanitize_logo_url( $normalized['logo_custom_url'] ),
			self::SETTINGS_SAVED_KEY   => absint( $normalized[ self::SETTINGS_SAVED_KEY ] ),
		);
	}

	/**
	 * Determine whether an option array represents saved plugin settings.
	 *
	 * Older versions did not store the saved flag, so known keys are accepted as
	 * evidence that settings exist.
	 *
	 * @param mixed $settings Stored settings.
	 * @return bool
	 */
	public static function has_saved_settings( $settings ) {
		if ( ! is_array( $settings ) ) {
			return false;
		}

		if ( ! empty( $settings[ self::SETTINGS_SAVED_KEY ] ) ) {
			return true;
		}

		$known_keys = array( 'logo_id', 'logo_url', 'logo_custom_url' );

		foreach ( $known_keys as $key ) {
			if ( ! array_key_exists( $key, $settings ) ) {
				continue;
			}

			$value = is_scalar( $settings[ $key ] ) ? (string) $settings[ $key ] : '';

			if ( 'logo_id' === $key && 0 !== absint( $value ) ) {
				return true;
			}

			if ( 'logo_id' !== $key && '' !== self::sanitize_logo_url( $value ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Get plugin settings for the current site.
	 *
	 * On multisite, current-site settings are used when they have been saved.
	 * Otherwise, network settings work as defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings() {
		if ( is_multisite() ) {
			$site_settings = get_option( self::OPTION_NAME, false );

			if ( self::has_saved_settings( $site_settings ) ) {
				return self::normalize_stored_settings( $site_settings );
			}

			return self::get_network_settings();
		}

		return self::normalize_stored_settings( get_option( self::OPTION_NAME, array() ) );
	}

	/**
	 * Get network-level plugin settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_network_settings() {
		$settings = is_multisite()
			? get_site_option( self::OPTION_NAME, array() )
			: get_option( self::OPTION_NAME, array() );

		return self::normalize_stored_settings( $settings );
	}

	/**
	 * Update network-level plugin settings.
	 *
	 * @param array<string, mixed> $settings Settings array.
	 * @return bool
	 */
	public static function update_network_settings( $settings ) {
		$settings = self::sanitize_settings( $settings );

		if ( is_multisite() ) {
			return update_site_option( self::OPTION_NAME, $settings );
		}

		return update_option( self::OPTION_NAME, $settings );
	}

	/**
	 * Get the selected logo attachment ID.
	 *
	 * @return int
	 */
	public static function get_logo_id() {
		$settings = self::get_settings();

		return absint( $settings['logo_id'] );
	}

	/**
	 * Resolve the display logo URL from a settings array.
	 *
	 * Direct logo URLs intentionally take priority over Media Library selections.
	 *
	 * @param array<string, mixed> $settings Settings array.
	 * @param string|int[]         $size     Image size.
	 * @return string
	 */
	public static function resolve_logo_url( $settings, $size = 'full' ) {
		$settings        = self::normalize_stored_settings( $settings );
		$custom_logo_url = self::sanitize_logo_url( $settings['logo_custom_url'] );

		if ( $custom_logo_url ) {
			return $custom_logo_url;
		}

		if ( ! empty( $settings['logo_id'] ) ) {
			$attachment_url = wp_get_attachment_image_url( absint( $settings['logo_id'] ), $size );

			if ( $attachment_url ) {
				return self::sanitize_logo_url( $attachment_url );
			}
		}

		return self::sanitize_logo_url( $settings['logo_url'] );
	}

	/**
	 * Get the selected logo URL.
	 *
	 * @param string|int[] $size Image size.
	 * @return string
	 */
	public static function get_logo_url( $size = 'full' ) {
		return self::resolve_logo_url( self::get_settings(), $size );
	}

	/**
	 * Get the theme override template path, when available.
	 *
	 * Theme developers can override the plugin template by adding this file:
	 *
	 * msbd-maintenance-mode/main.php
	 *
	 * WordPress will check the child theme first, then the parent theme.
	 *
	 * @return string
	 */
	public static function get_theme_template_path() {
		$theme_template = locate_template( 'msbd-maintenance-mode/main.php', false, false );

		return is_string( $theme_template ) && is_readable( $theme_template ) ? $theme_template : '';
	}

	/**
	 * Get the default plugin maintenance template path.
	 *
	 * @return string
	 */
	public static function get_plugin_template_path() {
		return trailingslashit( MSBDMM_PATH ) . 'tpl/main.php';
	}

	/**
	 * Get the maintenance template path.
	 *
	 * Theme template override priority:
	 * 1. Child theme: msbd-maintenance-mode/main.php
	 * 2. Parent theme: msbd-maintenance-mode/main.php
	 * 3. Plugin: tpl/main.php
	 *
	 * @return string
	 */
	public static function get_maintenance_template_path() {
		$theme_template = self::get_theme_template_path();

		if ( $theme_template ) {
			return $theme_template;
		}

		return self::get_plugin_template_path();
	}

	/**
	 * Determine whether the current user can bypass maintenance mode.
	 *
	 * @return bool
	 */
	public static function current_user_can_bypass() {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}

		return is_multisite() && ( current_user_can( 'manage_network_options' ) || is_super_admin() );
	}

	/**
	 * Determine whether maintenance mode should be skipped for the current request.
	 *
	 * @return bool
	 */
	public static function is_excluded_request() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return true;
		}

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return true;
		}

		if ( function_exists( 'wp_is_serving_rest_request' ) && wp_is_serving_rest_request() ) {
			return true;
		}

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return true;
		}

		if ( function_exists( 'is_customize_preview' ) && is_customize_preview() ) {
			return true;
		}

		global $pagenow;

		$excluded_pages = array(
			'wp-login.php',
			'wp-register.php',
			'wp-cron.php',
		);

		if ( in_array( (string) $pagenow, $excluded_pages, true ) ) {
			return true;
		}

		$request_uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$request_path = wp_parse_url( $request_uri, PHP_URL_PATH );
		$request_path = is_string( $request_path ) ? $request_path : '';

		if ( false !== strpos( $request_path, '/wp-json/' ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Determine whether the plugin template should be shown.
	 *
	 * @return bool
	 */
	public static function should_show_maintenance_template() {
		return ! self::is_excluded_request() && ! self::current_user_can_bypass();
	}
}
