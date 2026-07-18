<?php
/**
 * Admin class for MSBD Maintenance Mode.
 *
 * @package MSBD_Maintenance_Mode
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin-related hooks and settings screens.
 */
final class MSBDMM_Admin {

	/**
	 * Settings page slug.
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'msbd-maintenance-mode';

	/**
	 * Settings group name.
	 *
	 * @var string
	 */
	const SETTINGS_GROUP = 'msbdmm_settings_group';

	/**
	 * Transient prefix used for network admin save notices.
	 *
	 * @var string
	 */
	const SAVE_NOTICE_TRANSIENT_PREFIX = 'msbdmm_settings_saved_';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'plugin_action_links_' . MSBDMM_BASENAME, array( $this, 'add_plugin_action_links' ) );
		add_filter( 'network_admin_plugin_action_links_' . MSBDMM_BASENAME, array( $this, 'add_plugin_action_links' ) );

		add_action( 'admin_init', array( $this, 'register_site_settings' ) );
		add_action( 'admin_menu', array( $this, 'register_site_settings_page' ) );
		add_action( 'network_admin_menu', array( $this, 'register_network_settings_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'network_admin_edit_msbdmm_save_settings', array( $this, 'save_network_settings' ) );
		add_action( 'admin_notices', array( $this, 'template_missing_notice' ) );
		add_action( 'network_admin_notices', array( $this, 'template_missing_notice' ) );
	}

	/**
	 * Register single-site or subsite settings page.
	 *
	 * @return void
	 */
	public function register_site_settings_page() {
		add_menu_page(
			esc_html__( 'MSBD Maintenance Mode', 'msbd-maintenance-mode' ),
			esc_html__( 'MSBD Maintenance', 'msbd-maintenance-mode' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_settings_page' ),
			'dashicons-warning',
			80
		);
	}

	/**
	 * Register multisite network settings page.
	 *
	 * @return void
	 */
	public function register_network_settings_page() {
		if ( ! is_multisite() ) {
			return;
		}

		add_menu_page(
			esc_html__( 'MSBD Maintenance Mode', 'msbd-maintenance-mode' ),
			esc_html__( 'MSBD Maintenance', 'msbd-maintenance-mode' ),
			'manage_network_options',
			self::PAGE_SLUG,
			array( $this, 'render_settings_page' ),
			'dashicons-warning',
			80
		);
	}

	/**
	 * Register subsite/single-site settings.
	 *
	 * Network settings are saved manually because WordPress network admin settings
	 * use network_admin_edit_* handlers instead of options.php.
	 *
	 * @return void
	 */
	public function register_site_settings() {
		register_setting(
			self::SETTINGS_GROUP,
			MSBDMM_Helper::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'MSBDMM_Helper', 'sanitize_settings' ),
				'default'           => MSBDMM_Helper::get_default_settings(),
			)
		);
	}

	/**
	 * Check whether the current admin page is this plugin's settings page.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return bool
	 */
	private function is_settings_page( $hook_suffix ) {
		$screen_ids = array(
			'toplevel_page_' . self::PAGE_SLUG,
			'toplevel_page_' . self::PAGE_SLUG . '-network',
		);

		if ( in_array( $hook_suffix, $screen_ids, true ) ) {
			return true;
		}

		if ( function_exists( 'get_current_screen' ) ) {
			$screen = get_current_screen();

			if ( $screen && in_array( $screen->id, $screen_ids, true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Enqueue admin assets for the settings page.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_admin_assets( $hook_suffix ) {
		if ( ! $this->is_settings_page( $hook_suffix ) ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style(
			'msbdmm-admin',
			MSBDMM_URL . 'assets/css/admin.css',
			array(),
			MSBDMM_VERSION
		);

		wp_enqueue_script(
			'msbdmm-admin',
			MSBDMM_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			MSBDMM_VERSION,
			true
		);

		wp_localize_script(
			'msbdmm-admin',
			'msbdmmAdmin',
			array(
				'selectLogoTitle' => __( 'Select Logo', 'msbd-maintenance-mode' ),
				'useLogoText'     => __( 'Use this logo', 'msbd-maintenance-mode' ),
				'noLogoText'      => __( 'No logo selected.', 'msbd-maintenance-mode' ),
			)
		);
	}

	/**
	 * Save network settings.
	 *
	 * @return void
	 */
	public function save_network_settings() {
		if ( ! current_user_can( 'manage_network_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage these settings.', 'msbd-maintenance-mode' ) );
		}

		check_admin_referer( 'msbdmm_network_settings' );

		$settings    = array();
		$option_name = MSBDMM_Helper::OPTION_NAME;

		if ( isset( $_POST[ $option_name ] ) && is_array( $_POST[ $option_name ] ) ) {
			$settings = MSBDMM_Helper::sanitize_settings( wp_unslash( $_POST[ $option_name ] ) );
		}

		MSBDMM_Helper::update_network_settings( $settings );

		set_site_transient(
			self::SAVE_NOTICE_TRANSIENT_PREFIX . get_current_user_id(),
			1,
			MINUTE_IN_SECONDS
		);

		wp_safe_redirect( add_query_arg( 'page', self::PAGE_SLUG, network_admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Get settings URL for the current admin context.
	 *
	 * @return string
	 */
	private function get_settings_url() {
		if ( is_network_admin() ) {
			return add_query_arg( 'page', self::PAGE_SLUG, network_admin_url( 'admin.php' ) );
		}

		return add_query_arg( 'page', self::PAGE_SLUG, admin_url( 'admin.php' ) );
	}

	/**
	 * Add action links in the plugins screen.
	 *
	 * @param array<int|string, string> $links Plugin action links.
	 * @return array<int|string, string>
	 */
	public function add_plugin_action_links( $links ) {
		if ( is_network_admin() && ! current_user_can( 'manage_network_options' ) ) {
			return $links;
		}

		if ( ! is_network_admin() && ! current_user_can( 'manage_options' ) ) {
			return $links;
		}

		$custom_links = array(
			'settings' => sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( $this->get_settings_url() ),
				esc_html__( 'Settings', 'msbd-maintenance-mode' )
			),
			'preview'  => sprintf(
				'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
				esc_url( home_url( '/' ) ),
				esc_html__( 'Preview Site', 'msbd-maintenance-mode' )
			),
		);

		return array_merge( $custom_links, $links );
	}

	/**
	 * Render settings notices.
	 *
	 * @param bool $is_network_page Whether the settings page is in Network Admin.
	 * @return void
	 */
	private function render_settings_notices( $is_network_page ) {
		if ( ! $is_network_page ) {
			settings_errors();
			return;
		}

		$transient_key = self::SAVE_NOTICE_TRANSIENT_PREFIX . get_current_user_id();

		if ( ! get_site_transient( $transient_key ) ) {
			return;
		}

		delete_site_transient( $transient_key );
		?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Settings saved.', 'msbd-maintenance-mode' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Render settings page.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		$is_network_page = is_multisite() && is_network_admin();
		$capability      = $is_network_page ? 'manage_network_options' : 'manage_options';

		if ( ! current_user_can( $capability ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'msbd-maintenance-mode' ) );
		}

		$settings         = $is_network_page ? MSBDMM_Helper::get_network_settings() : MSBDMM_Helper::get_settings();
		$logo_id          = absint( $settings['logo_id'] );
		$media_logo_url   = esc_url( $settings['logo_url'] );
		$custom_logo_url  = esc_url( $settings['logo_custom_url'] );
		$display_logo_url = esc_url( MSBDMM_Helper::resolve_logo_url( $settings, 'medium' ) );
		$badge_text       = $settings['badge_text'];
		$title_text       = $settings['title_text'];
		$message_text     = $settings['message_text'];
		$action_url       = $is_network_page ? network_admin_url( 'edit.php?action=msbdmm_save_settings' ) : admin_url( 'options.php' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'MSBD Maintenance Mode', 'msbd-maintenance-mode' ); ?></h1>

			<?php $this->render_settings_notices( $is_network_page ); ?>

			<?php if ( $is_network_page ) : ?>
				<p><?php esc_html_e( 'These are network-level default settings. Subsite administrators can override them from their own subsite settings page.', 'msbd-maintenance-mode' ); ?></p>
			<?php elseif ( is_multisite() ) : ?>
				<p><?php esc_html_e( 'These settings apply only to this subsite. After this subsite saves its own settings, they override the network defaults.', 'msbd-maintenance-mode' ); ?></p>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( $action_url ); ?>">
				<?php
				if ( $is_network_page ) {
					wp_nonce_field( 'msbdmm_network_settings' );
				} else {
					settings_fields( self::SETTINGS_GROUP );
				}
				?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="msbdmm-badge-text"><?php esc_html_e( 'Badge Text', 'msbd-maintenance-mode' ); ?></label>
						</th>
						<td>
							<input
								type="text"
								id="msbdmm-badge-text"
								class="regular-text"
								name="<?php echo esc_attr( MSBDMM_Helper::OPTION_NAME ); ?>[badge_text]"
								value="<?php echo esc_attr( $badge_text ); ?>"
								maxlength="100"
								required
							/>
							<p class="description">
								<?php esc_html_e( 'Required. If an empty value is submitted, the default badge text is restored.', 'msbd-maintenance-mode' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="msbdmm-title-text"><?php esc_html_e( 'Title', 'msbd-maintenance-mode' ); ?></label>
						</th>
						<td>
							<input
								type="text"
								id="msbdmm-title-text"
								class="large-text"
								name="<?php echo esc_attr( MSBDMM_Helper::OPTION_NAME ); ?>[title_text]"
								value="<?php echo esc_attr( $title_text ); ?>"
								maxlength="200"
								required
							/>
							<p class="description">
								<?php esc_html_e( 'Required. If an empty value is submitted, the default title is restored.', 'msbd-maintenance-mode' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="msbdmm-message-text"><?php esc_html_e( 'Message', 'msbd-maintenance-mode' ); ?></label>
						</th>
						<td>
							<textarea
								id="msbdmm-message-text"
								class="large-text"
								name="<?php echo esc_attr( MSBDMM_Helper::OPTION_NAME ); ?>[message_text]"
								rows="4"
							><?php echo esc_textarea( $message_text ); ?></textarea>
							<p class="description">
								<?php esc_html_e( 'The supporting maintenance message. Allowed HTML tags:', 'msbd-maintenance-mode' ); ?>
								<code>&lt;strong&gt;</code>, <code>&lt;i&gt;</code>, <code>&lt;em&gt;</code>, <code>&lt;br&gt;</code>.
								<?php esc_html_e( 'Leave empty to hide it.', 'msbd-maintenance-mode' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="msbdmm-logo-id"><?php esc_html_e( 'Maintenance Logo', 'msbd-maintenance-mode' ); ?></label>
						</th>
						<td>
							<input
								type="hidden"
								id="msbdmm-logo-id"
								class="msbdmm-logo-id"
								name="<?php echo esc_attr( MSBDMM_Helper::OPTION_NAME ); ?>[logo_id]"
								value="<?php echo esc_attr( $logo_id ); ?>"
							/>
							<input
								type="hidden"
								class="msbdmm-logo-url"
								name="<?php echo esc_attr( MSBDMM_Helper::OPTION_NAME ); ?>[logo_url]"
								value="<?php echo esc_url( $media_logo_url ); ?>"
							/>

							<div class="msbdmm-logo-preview">
								<?php if ( $display_logo_url ) : ?>
									<img class="msbdmm-logo-preview-image" src="<?php echo esc_url( $display_logo_url ); ?>" alt="" />
								<?php else : ?>
									<p class="description"><?php esc_html_e( 'No logo selected.', 'msbd-maintenance-mode' ); ?></p>
								<?php endif; ?>
							</div>

							<button type="button" class="button msbdmm-select-logo">
								<?php esc_html_e( 'Select Logo', 'msbd-maintenance-mode' ); ?>
							</button>

							<button type="button" class="button msbdmm-remove-logo"<?php if ( ! $media_logo_url ) : ?> hidden<?php endif; ?>>
								<?php esc_html_e( 'Remove Media Logo', 'msbd-maintenance-mode' ); ?>
							</button>

							<p class="description">
								<?php esc_html_e( 'Select a logo from the Media Library. The direct logo URL below will override this media logo when filled.', 'msbd-maintenance-mode' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="msbdmm-custom-logo-url"><?php esc_html_e( 'Logo URL', 'msbd-maintenance-mode' ); ?></label>
						</th>
						<td>
							<input
								type="url"
								id="msbdmm-custom-logo-url"
								class="regular-text msbdmm-custom-logo-url"
								name="<?php echo esc_attr( MSBDMM_Helper::OPTION_NAME ); ?>[logo_custom_url]"
								value="<?php echo esc_url( $custom_logo_url ); ?>"
								placeholder="<?php echo esc_attr( 'https://example.com/logo.png' ); ?>"
							/>
							<p class="description">
								<?php esc_html_e( 'Optional. Paste an internal or external HTTPS/HTTP image URL. When this field is filled, it will be used instead of the selected Media Library logo.', 'msbd-maintenance-mode' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Show an admin notice if the maintenance template is missing.
	 *
	 * @return void
	 */
	public function template_missing_notice() {
		if ( is_network_admin() ) {
			if ( ! current_user_can( 'manage_network_options' ) ) {
				return;
			}
		} elseif ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( is_readable( MSBDMM_Helper::get_maintenance_template_path() ) ) {
			return;
		}

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'MSBD Maintenance Mode template file is missing. Please add tpl/main.php inside the plugin folder or msbd-maintenance-mode/main.php inside the active theme.', 'msbd-maintenance-mode' )
		);
	}
}
