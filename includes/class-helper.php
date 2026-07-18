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
			'badge_text'                => __( 'Maintenance Mode', 'msbd-maintenance-mode' ),
			'title_text'                => __( 'We are working on something better.', 'msbd-maintenance-mode' ),
			'message_text'              => __( 'This website is temporarily unavailable while we make improvements. Please check back soon.', 'msbd-maintenance-mode' ),
			self::SETTINGS_SAVED_KEY   => 0,
		);
	}

	/**
	 * Get the HTML elements allowed in the maintenance message.
	 *
	 * Attributes are intentionally disallowed.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function get_message_allowed_html() {
		return array(
			'strong' => array(),
			'i'      => array(),
			'em'     => array(),
			'br'     => array(),
		);
	}

	/**
	 * Sanitize a plain-text maintenance content field.
	 *
	 * @param mixed $value Raw field value.
	 * @return string
	 */
	public static function sanitize_content_text( $value ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		return sanitize_text_field( (string) $value );
	}

	/**
	 * Sanitize a required plain-text content field.
	 *
	 * Empty values fall back to the supplied default so required maintenance
	 * content cannot be hidden through an empty or whitespace-only submission.
	 *
	 * @param mixed  $value   Raw field value.
	 * @param string $default Default field value.
	 * @return string
	 */
	public static function sanitize_required_content_text( $value, $default ) {
		$sanitized_value = self::sanitize_content_text( $value );

		if ( '' !== $sanitized_value ) {
			return $sanitized_value;
		}

		return self::sanitize_content_text( $default );
	}

	/**
	 * Sanitize the maintenance message while preserving approved formatting.
	 *
	 * @param mixed $value Raw message value.
	 * @return string
	 */
	public static function sanitize_message_text( $value ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		return trim( wp_kses( (string) $value, self::get_message_allowed_html() ) );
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

		$defaults = self::get_default_settings();

		return array(
			'logo_id'                  => isset( $settings['logo_id'] ) ? absint( $settings['logo_id'] ) : 0,
			'logo_url'                 => isset( $settings['logo_url'] ) ? self::sanitize_logo_url( $settings['logo_url'] ) : '',
			'logo_custom_url'          => isset( $settings['logo_custom_url'] ) ? self::sanitize_logo_url( $settings['logo_custom_url'] ) : '',
			'badge_text'                => self::sanitize_required_content_text(
				array_key_exists( 'badge_text', $settings ) ? $settings['badge_text'] : '',
				$defaults['badge_text']
			),
			'title_text'                => self::sanitize_required_content_text(
				array_key_exists( 'title_text', $settings ) ? $settings['title_text'] : '',
				$defaults['title_text']
			),
			'message_text'              => array_key_exists( 'message_text', $settings ) ? self::sanitize_message_text( $settings['message_text'] ) : $defaults['message_text'],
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
		$defaults   = self::get_default_settings();
		$normalized = wp_parse_args( $settings, $defaults );

		return array(
			'logo_id'                  => absint( $normalized['logo_id'] ),
			'logo_url'                 => self::sanitize_logo_url( $normalized['logo_url'] ),
			'logo_custom_url'          => self::sanitize_logo_url( $normalized['logo_custom_url'] ),
			'badge_text'                => self::sanitize_required_content_text( $normalized['badge_text'], $defaults['badge_text'] ),
			'title_text'                => self::sanitize_required_content_text( $normalized['title_text'], $defaults['title_text'] ),
			'message_text'              => self::sanitize_message_text( $normalized['message_text'] ),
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

		$known_keys = array( 'logo_id', 'logo_url', 'logo_custom_url', 'badge_text', 'title_text', 'message_text' );

		foreach ( $known_keys as $key ) {
			if ( ! array_key_exists( $key, $settings ) ) {
				continue;
			}

			$value = is_scalar( $settings[ $key ] ) ? (string) $settings[ $key ] : '';

			if ( 'logo_id' === $key && 0 !== absint( $value ) ) {
				return true;
			}

			if ( in_array( $key, array( 'logo_url', 'logo_custom_url' ), true ) && '' !== self::sanitize_logo_url( $value ) ) {
				return true;
			}

			if ( in_array( $key, array( 'badge_text', 'title_text' ), true ) && '' !== self::sanitize_content_text( $value ) ) {
				return true;
			}

			if ( 'message_text' === $key && '' !== self::sanitize_message_text( $value ) ) {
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
	 * Get the theme override stylesheet data, when available.
	 *
	 * Theme developers can override the plugin stylesheet by adding this file:
	 *
	 * msbd-maintenance-mode/style.css
	 *
	 * WordPress checks the child theme first, then the parent theme.
	 *
	 * @return array{path: string, url: string}|array{}
	 */
	public static function get_theme_stylesheet_data() {
		$relative_path   = 'msbd-maintenance-mode/style.css';
		$stylesheet_path = get_theme_file_path( $relative_path );

		if ( ! is_string( $stylesheet_path ) || ! is_readable( $stylesheet_path ) ) {
			return array();
		}

		return array(
			'path' => $stylesheet_path,
			'url'  => get_theme_file_uri( $relative_path ),
		);
	}

	/**
	 * Get the plugin fallback stylesheet data.
	 *
	 * @return array{path: string, url: string}
	 */
	public static function get_plugin_stylesheet_data() {
		return array(
			'path' => trailingslashit( MSBDMM_PATH ) . 'assets/css/maintenance.css',
			'url'  => trailingslashit( MSBDMM_URL ) . 'assets/css/maintenance.css',
		);
	}

	/**
	 * Get the maintenance stylesheet data.
	 *
	 * Stylesheet override priority:
	 * 1. Child theme: msbd-maintenance-mode/style.css
	 * 2. Parent theme: msbd-maintenance-mode/style.css
	 * 3. Plugin: assets/css/maintenance.css
	 *
	 * @return array{path: string, url: string}
	 */
	public static function get_maintenance_stylesheet_data() {
		$theme_stylesheet = self::get_theme_stylesheet_data();

		if ( $theme_stylesheet ) {
			return $theme_stylesheet;
		}

		return self::get_plugin_stylesheet_data();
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
