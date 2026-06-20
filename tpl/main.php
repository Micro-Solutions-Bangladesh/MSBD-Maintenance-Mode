<?php
/**
 * Default maintenance template.
 *
 * This file is intentionally simple. Theme developers can override it with msbd-maintenance-mode/main.php in the active theme or child theme.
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

$msbdmm_site_name = get_bloginfo( 'name' );
$msbdmm_logo_url  = MSBDMM_Helper::get_logo_url( 'medium' );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<title><?php echo esc_html( $msbdmm_site_name ); ?> - <?php esc_html_e( 'Maintenance Mode', 'msbd-maintenance-mode' ); ?></title>
	<?php wp_head(); ?>
	<style>
		body {
			height: 100vh;
			font-size: 1rem;
			display: flex;
			flex-direction: column;
			justify-content: center;
			align-items: center;
		}
		.msbdmm-page {
			align-items: center;
			background: #f6f7fb;
			box-sizing: border-box;
			color: #172033;
			display: flex;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
			justify-content: center;
			margin: 0;
			min-height: 100vh;
			padding: 24px;
		}
		.msbdmm-card {
			background: #ffffff;
			border: 1px solid #e4e7ef;
			border-radius: 18px;
			box-shadow: 0 20px 60px rgba(23, 32, 51, 0.08);
			max-width: 680px;
			padding: 44px;
			text-align: center;
			width: 100%;
		}
		.msbdmm-logo {
			display: block;
			margin: 0 auto 24px;
			max-height: 110px;
			max-width: 240px;
			width: auto;
		}
		.msbdmm-badge {
			background: #eef4ff;
			border-radius: 999px;
			color: #1e5abf;
			display: inline-block;
			font-size: 13px;
			font-weight: 700;
			letter-spacing: 0.08em;
			margin-bottom: 18px;
			padding: 8px 14px;
			text-transform: uppercase;
		}
		.msbdmm-title {
			font-size: clamp(32px, 6vw, 52px);
			line-height: 1.08;
			margin: 0 0 18px;
		}
		.msbdmm-message {
			color: #526071;
			font-size: 18px;
			line-height: 1.7;
			margin: 0;
		}
		.msbdmm-footer {
			color: #8a94a6;
			font-size: 14px;
			margin-top: 28px;
		}
	</style>
</head>
<body <?php body_class( 'msbdmm-page' ); ?>>
	<?php wp_body_open(); ?>
	<main class="msbdmm-card" role="main">
		<?php if ( $msbdmm_logo_url ) : ?>
			<img class="msbdmm-logo" src="<?php echo esc_url( $msbdmm_logo_url ); ?>" alt="<?php echo esc_attr( $msbdmm_site_name ); ?>" />
		<?php endif; ?>
		<span class="msbdmm-badge"><?php esc_html_e( 'Maintenance Mode', 'msbd-maintenance-mode' ); ?></span>
		<h1 class="msbdmm-title"><?php esc_html_e( 'We are working on something better.', 'msbd-maintenance-mode' ); ?></h1>
		<p class="msbdmm-message">
			<?php esc_html_e( 'This website is temporarily unavailable while we make improvements. Please check back soon.', 'msbd-maintenance-mode' ); ?>
		</p>
		<div class="msbdmm-footer">
			<?php echo esc_html( $msbdmm_site_name ); ?>
		</div>
	</main>
	<?php wp_footer(); ?>
</body>
</html>
