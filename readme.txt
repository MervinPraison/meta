=== Meta Content ===
Contributors: mervinpraison
Donate link: https://mer.vin
Tags: meta, content, shortcode, custom-fields, metabox
Requires at least: 5.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A meta box which helps us to add content or scripts to any part of the website, on each individual post/page. Easy to Implement with Shortcode.

== Description ==

A meta box appears on the admin area of all posts and pages, where you can add the required content.

Paste the code or the shortcode on any part of the website.

The content you typed in the meta box appears in that area of the WordPress template where you pasted the code.

* Very Easy to implement.
* Simple Shortcode Available
* Easy code Implementation inside loop and outside loop.

[Meta Content Documentation](https://mer.vin/meta) By [Mervin](https://mer.vin/) Praison

== Installation ==

= Step 1 =

1. Download the zip file
2. Extract the contents
3. Upload the folder `meta` to your WP plugin folder `/wp-content/plugins/` directory
4. Go to Plugins > Plugins, and activate the plugin

= Step 2 =

* Use this shortcode `[metacontent]` on your page/post content.
* Code and detailed installation procedure can be seen on the [Meta Content Documentation](https://mer.vin/meta) page.

== Frequently Asked Questions ==

= What is its Shortcode? =
`[metacontent]`

== Screenshots ==

1. Meta box area

== Changelog ==

= 1.1.1 =
* Compatibility: Tested up to WordPress 7.2 and PHP 7.4–8.5
* Fixed: Migrated PHP 4 constructor to `__construct()`, declared `$data` property for PHP 8.2+ dynamic property compatibility, and fixed static `register_uninstall_hook()` callback
* Security: Added direct-access `ABSPATH` guard, sanitized nonce verification with `wp_unslash()`, added autosave/revision guards, and replaced direct `$wpdb` query with `get_post_type()`
* Improved: Migrated text domain to `meta` (preserving `_meta-content-types` post meta key intact) and added `META_CONTENT_VERSION` constant
* Packaging: Added `.distignore` and consolidated duplicate changelog sections in `readme.txt`

= 1.1 =
* Security: Fixed SQL injection vulnerability with `wpdb->prepare()`
* Security: Added nonce verification for form submissions
* Security: Added proper input sanitization with `wp_kses_post()`
* Security: Added output escaping with `esc_textarea()`
* Security: Sanitized `$_GET` and `$_REQUEST` variables
* Improved: Added version number to enqueued scripts
* Improved: WordPress 6.8 compatibility
* Fixed: Removed deprecated `PLUGINDIR` constant
* Fixed: Updated license to GPLv2 or later
* Fixed: Plugin name changed to 'Meta Content' for clarity

= 1.0 =
* Shortcode was created
* Code inside loop of the template
* Code outside loop of the template

== Upgrade Notice ==

= 1.1.1 =
WordPress 7.2 and PHP 8.5 compatibility, PHP 8 constructor fix, security hardening, and packaging fixes.

= 1.1 =
CRITICAL SECURITY UPDATE: Fixes SQL injection and XSS vulnerabilities. Please update immediately.

= 1.0 =
Created the shortcode and the php code
