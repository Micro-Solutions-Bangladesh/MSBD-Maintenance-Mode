# MSBD Maintenance Mode

MSBD Maintenance Mode is a lightweight WordPress plugin that displays a maintenance page to visitors and lower-role logged-in users while allowing administrators and network administrators to browse the real website normally.

## Features

- Shows a plugin fallback template from `tpl/main.php` on the frontend.
- Allows site administrators to bypass maintenance mode.
- Allows network administrators and super admins to bypass maintenance mode on multisite.
- Shows the maintenance template to visitors and lower-role logged-in users.
- Adds a top-level **MSBD Maintenance** admin menu for single-site dashboards.
- Adds a top-level **MSBD Maintenance** menu in Network Admin for multisite defaults.
- Allows each multisite subsite admin to save subsite-specific settings.
- Supports Media Library logo selection.
- Supports a direct internal or external HTTP/HTTPS Logo URL.
- Provides settings for the maintenance badge, title, and supporting message.
- Allows only `<strong>`, `<i>`, `<em>`, and `<br>` formatting in the supporting message.
- Adds plugin action links to open the settings page quickly.
- Allows themes to override the public template and stylesheet with `msbd-maintenance-mode/main.php` and `msbd-maintenance-mode/style.css`.
- Excludes admin, login, AJAX, cron, REST API, WP-CLI, and Customizer preview requests.
- Uses nonce verification, capability checks, sanitization, and output escaping.
- Includes internationalization support with the `msbd-maintenance-mode` text domain and `/languages` domain path.

## Plugin Details

| Item | Value |
| --- | --- |
| Plugin Name | MSBD Maintenance Mode |
| Plugin Slug | `msbd-maintenance-mode` |
| Function Prefix | `msbdmm_` |
| Class Prefix | `MSBDMM_` |
| Text Domain | `msbd-maintenance-mode` |
| Domain Path | `/languages` |
| Requires PHP | 7.4+ |
| Requires WordPress | 5.8+ |
| Tested up to | 7.0 |
| License | GPLv2 or later |

## Repository Structure

```txt
msbd-maintenance-mode/
├── assets/
│   ├── css/
│   │   ├── admin.css
│   │   └── maintenance.css
│   └── js/
│       └── admin.js
├── msbd-maintenance-mode.php
├── includes/
│   ├── class-admin.php
│   └── class-helper.php
├── languages/
│   ├── index.php
│   └── msbd-maintenance-mode.pot
├── tpl/
│   └── main.php
├── LICENSE
├── readme.txt
└── README.md
```

## Installation

1. Download or clone this repository.
2. Copy the `msbd-maintenance-mode` folder into your WordPress `wp-content/plugins/` directory.
3. Activate **MSBD Maintenance Mode** from the WordPress Plugins screen.
4. Configure the maintenance badge, title, message, and optional logo:
   - Single site: **MSBD Maintenance** top-level admin menu
   - Multisite network defaults: **Network Admin > MSBD Maintenance** top-level menu
   - Multisite subsite settings: **Subsite Dashboard > MSBD Maintenance** top-level menu

## Multisite Behavior

On multisite, the plugin supports two settings layers:

1. **Network settings**: saved with `get_site_option()` / `update_site_option()` and used as defaults.
2. **Subsite settings**: saved with `get_option()` / `update_option()` and applied only to the current subsite.

After a subsite saves its own settings, those settings override the network defaults for that subsite.

## Maintenance Content

The settings page provides three editable content fields:

1. Badge text
2. Main title
3. Supporting message

Badge text and main title are required. Empty or whitespace-only values are replaced with their translated defaults. The supporting message may be left empty to hide it and accepts only `<strong>`, `<i>`, `<em>`, and `<br>` tags; all attributes and other HTML elements are removed during sanitization.

## Logo Priority

The maintenance template resolves logos in this order:

1. Direct Logo URL field
2. Media Library logo attachment
3. Stored Media Library logo URL fallback
4. No logo

The direct Logo URL field accepts HTTP/HTTPS URLs only.

## Template Customization

Theme developers can override the public maintenance page without editing plugin files. Add either or both files to the active theme or child theme:

```txt
msbd-maintenance-mode/main.php
msbd-maintenance-mode/style.css
```

Template lookup priority:

1. Child theme: `msbd-maintenance-mode/main.php`
2. Parent theme: `msbd-maintenance-mode/main.php`
3. Plugin fallback: `tpl/main.php`

Stylesheet lookup priority:

1. Child theme: `msbd-maintenance-mode/style.css`
2. Parent theme: `msbd-maintenance-mode/style.css`
3. Plugin fallback: `assets/css/maintenance.css`

The selected stylesheet is loaded through `wp_enqueue_style()`. The default plugin template sends a `503 Service Unavailable` response, no-cache headers, and a `noindex, nofollow` robots meta tag.

## Access Logic

The real website is visible only when the current user can bypass maintenance mode:

- `current_user_can( 'manage_options' )`
- Or, on multisite, `current_user_can( 'manage_network_options' )`
- Or, on multisite, `is_super_admin()`

All other visitors and logged-in users see the maintenance template.

## Excluded Requests

The plugin does not replace templates for:

- WordPress admin area
- `wp-login.php`
- `wp-register.php`
- AJAX requests
- Cron requests
- REST API requests
- WP-CLI requests
- Customizer preview requests

## Security Notes

- Settings pages use capability checks.
- Site settings use the WordPress Settings API.
- Network settings use `check_admin_referer()` and `manage_network_options` checks.
- Logo and maintenance-content settings are sanitized before storage.
- The supporting message is restricted to `<strong>`, `<i>`, `<em>`, and `<br>` tags without attributes.
- Logo URLs are restricted to HTTP and HTTPS protocols.
- Admin and template output are escaped with WordPress escaping functions.
- Theme template and stylesheet overrides are used only when their resolved files are readable.

## Internationalization

- Text domain: `msbd-maintenance-mode`
- Domain path: `/languages`
- Translation template: `languages/msbd-maintenance-mode.pot`

## Privacy

The plugin does not collect, store, or transmit personal data. It does not connect to external services.

If an administrator enters an external logo URL, visitors' browsers may request that image from the external URL provider.

## Development Notes

- Keep function names prefixed with `msbdmm_`.
- Keep class names prefixed with `MSBDMM_`.
- Escape output with WordPress escaping functions.
- Sanitize all settings before saving.
- Use capabilities instead of role names for access checks.
- Override the public template from the theme when design changes should survive plugin updates.
- Do not update the plugin version unless intentionally preparing a release.

## License

GPLv2 or later.
