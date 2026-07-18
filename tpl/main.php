<?php
/**
 * Default maintenance template.
 *
 * This file is intentionally simple. Theme developers can override it with
 * msbd-maintenance-mode/main.php and override its stylesheet with
 * msbd-maintenance-mode/style.css in the active theme or child theme.
 *
 * @package MSBD_Maintenance_Mode
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! headers_sent() ) {
	status_header( 503 );
	nocache_headers();
	header( 'Retry-After: 3600' );
}

$msbdmm_site_name      = get_bloginfo( 'name' );
$msbdmm_settings       = MSBDMM_Helper::get_settings();
$msbdmm_logo_url       = MSBDMM_Helper::resolve_logo_url( $msbdmm_settings, 'medium' );
$msbdmm_badge_text     = $msbdmm_settings['badge_text'];
$msbdmm_title_text     = $msbdmm_settings['title_text'];
$msbdmm_message_text   = $msbdmm_settings['message_text'];
$msbdmm_document_title = $msbdmm_site_name . ' - ' . $msbdmm_badge_text;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<title><?php echo esc_html( $msbdmm_document_title ); ?></title>
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'msbdmm-page' ); ?>>
	<?php wp_body_open(); ?>
	<main class="msbdmm-card" role="main">
		<?php if ( $msbdmm_logo_url ) : ?>
			<img class="msbdmm-logo" src="<?php echo esc_url( $msbdmm_logo_url ); ?>" alt="<?php echo esc_attr( $msbdmm_site_name ); ?>" />
		<?php endif; ?>
		<span class="msbdmm-badge"><?php echo esc_html( $msbdmm_badge_text ); ?></span>
		<h1 class="msbdmm-title"><?php echo esc_html( $msbdmm_title_text ); ?></h1>
		<?php if ( $msbdmm_message_text ) : ?>
			<p class="msbdmm-message">
				<?php echo wp_kses( $msbdmm_message_text, MSBDMM_Helper::get_message_allowed_html() ); ?>
			</p>
		<?php endif; ?>
		<div class="msbdmm-footer">
			<?php echo esc_html( $msbdmm_site_name ); ?>
		</div>
	</main>
	<?php wp_footer(); ?>
</body>
</html>
