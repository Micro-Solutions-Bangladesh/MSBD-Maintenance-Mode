=== MSBD Maintenance Mode ===
Contributors: shahalom, microsolutions
Tags: maintenance mode, under construction, coming soon, multisite, admin only
Requires at least: 5.8
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display a clean maintenance page to visitors and non-admin users while administrators and network administrators continue browsing normally.

== Description ==

MSBD Maintenance Mode is a lightweight maintenance mode plugin for WordPress. When active, the plugin replaces the public frontend template with a simple maintenance page for logged-out visitors and lower-role logged-in users.

Administrators can continue browsing the real website normally while maintenance mode is active.

= Main features =

* Shows a maintenance page to visitors and non-admin logged-in users.
* Allows site administrators to bypass maintenance mode with the `manage_options` capability.
* Allows network administrators and super admins to bypass maintenance mode on WordPress multisite.
* Supports a Media Library logo.
* Supports a direct HTTP/HTTPS logo URL.
* Uses a clean template override path for theme developers.
* Excludes admin, login, AJAX, cron, REST API, WP-CLI, and Customizer preview requests.
* Includes WordPress nonce verification and capability checks for settings forms.
* Sanitizes saved settings and escapes template/admin output.
* Includes internationalization support with the `msbd-maintenance-mode` text domain and `/languages` domain path.

= Multisite support =

On WordPress multisite:

* Network Admin > MSBD Maintenance manages network-level default settings from a top-level network admin menu.
* Each subsite admin can use the top-level MSBD Maintenance menu to manage that subsite's own settings.
* Subsite settings override network defaults after they are saved.

= Request exclusions =

The plugin does not replace these request types:

* WordPress admin area
* Login and registration pages
* AJAX requests
* Cron requests
* REST API requests
* WP-CLI requests
* Customizer preview requests

= Template customization =

Theme developers can override the public maintenance page without editing the plugin by adding this file to the active theme or child theme:

`msbd-maintenance-mode/main.php`

Template lookup priority is:

1. Child theme: `msbd-maintenance-mode/main.php`
2. Parent theme: `msbd-maintenance-mode/main.php`
3. Plugin fallback: `wp-content/plugins/msbd-maintenance-mode/tpl/main.php`

The default plugin template sends a `503 Service Unavailable` response, adds no-cache headers, and outputs a noindex meta tag.

= Privacy =

The plugin does not collect, store, or transmit personal data. It does not connect to external services.

If an administrator enters an external logo URL, visitors' browsers may request that image from the external URL provider.

== Installation ==

1. Upload the `msbd-maintenance-mode` folder to `/wp-content/plugins/`.
2. Activate **MSBD Maintenance Mode** from the Plugins screen.
3. For single-site WordPress, go to the top-level MSBD Maintenance admin menu.
4. For multisite network defaults, go to Network Admin > MSBD Maintenance.
5. For multisite subsite settings, go to the subsite dashboard, then the top-level MSBD Maintenance menu.
6. Select a Media Library logo or paste a direct HTTP/HTTPS logo URL if you want to display a logo.
7. Visit the frontend as a logged-out visitor or lower-role user to view the maintenance template.

== Frequently Asked Questions ==

= Does the plugin have an enable/disable switch? =

No. Activating the plugin enables maintenance mode. Deactivating the plugin disables maintenance mode.

= Who can browse the real website while maintenance mode is active? =

Site administrators can browse normally. On multisite, network administrators and super admins can also browse normally.

= Can lower-role logged-in users browse the real website? =

No. Logged-in users below administrator level see the maintenance template.

= Can each multisite subsite use its own logo? =

Yes. A subsite admin can save subsite-specific settings from the top-level MSBD Maintenance menu. Once saved, those settings override the network defaults for that subsite.

= Which logo is displayed if both Media Library logo and Logo URL are set? =

The direct Logo URL is displayed first. If the Logo URL field is empty, the Media Library logo is used.

= Can I use an external image URL for the logo? =

Yes. The Logo URL field accepts internal or external HTTP/HTTPS image URLs.

= Does the plugin block wp-admin or wp-login.php? =

No. Admin, login, AJAX, cron, REST API, WP-CLI, and Customizer preview requests are excluded.

= Can I customize the maintenance page design? =

Yes. Add `msbd-maintenance-mode/main.php` to your active theme or child theme. The theme template overrides the plugin's default `tpl/main.php` file.

= Does the plugin use external services? =

No. The plugin does not connect to external services. If you paste an external logo URL, the visitor's browser will request that image from the external URL.

== Screenshots ==

1. Default maintenance mode template.
2. Settings page with Media Library logo selector and direct logo URL field.
3. Multisite subsite settings page.

== Changelog ==

= 1.0.0 =
* Initial release.
* Added maintenance template replacement for visitors and lower-role users.
* Added administrator and network administrator bypass logic.
* Added single-site top-level settings page.
* Added multisite network top-level settings page.
* Added multisite subsite settings support.
* Added Media Library logo selector.
* Added direct HTTP/HTTPS Logo URL field.
* Added plugin action settings link.
* Added theme template override support through `msbd-maintenance-mode/main.php`.
* Added internationalization support and language template file.
* Added nonce verification, capability checks, sanitization, and escaping for repository readiness.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
