=== MNVRZ Content Types & WhatsApp Button ===
Contributors: hurairah922
Tags: custom post type, cpt, whatsapp, elementor, floating button
Requires at least: 6.4
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manage Elementor-friendly custom post types, taxonomies, and a configurable WhatsApp floating button from one WordPress.org-ready plugin.

== Description ==

MNVRZ Content Types & WhatsApp Button helps site owners manage content structure and a WhatsApp call-to-action without adding custom database tables or a heavy app-like admin experience.

Developed by [Maneuvrez](https://www.maneuvrez.com/), with contributions from [Abu Hurarrah](https://profiles.wordpress.org/hurairah922/). You can also find the contributor at [abuhurarrah.com](https://abuhurarrah.com/).

Features include:

* Optional starter Projects and Services custom post types.
* Optional starter Project and Service taxonomies, including category-style and tag-style options.
* Admin-managed custom post types with safe validation for keys, icons, and rewrite slugs.
* Admin-managed taxonomies with presets, CPT assignment controls, and REST-friendly defaults.
* Elementor-friendly CPT registration with REST support and common editor features enabled.
* A configurable floating WhatsApp button with design, position, and visibility rules.
* An optional, configurable URL prefix for standard WordPress posts only; pages and custom post types keep their own URL bases.
* Tools to flush rewrite rules, reset plugin-owned settings, and export or import plugin settings safely.

== Installation ==

1. Upload the `mnvrz-content-types-whatsapp` folder to `/wp-content/plugins/`.
2. Activate the plugin through the Plugins screen in WordPress.
3. Open `MNVRZ CPT & WhatsApp` in the WordPress admin menu.
4. Configure standard post URLs under Settings > Permalinks, configure the WhatsApp button, then optionally import the starter content types and taxonomies.

== Frequently Asked Questions ==

= Will this delete my posts or terms if I disable or remove a definition? =

No. The plugin only manages definitions stored in plugin options. It does not delete posts, media, or taxonomy terms during normal settings changes.

= Is it compatible with Elementor? =

Yes. The registered post types use `show_ui`, `show_in_menu`, and `show_in_rest`, and the default support list includes the editor, featured image, excerpt, custom fields, revisions, and page attributes.

= Can I move these settings between sites? =

Yes. Use the Settings / Tools tab to export the content types, taxonomies, and WhatsApp settings as JSON, then review and import them on another site.

= When are rewrite rules flushed? =

The plugin flushes rewrite rules only on activation, deactivation, when content type or taxonomy settings change, and when you use the manual flush tool. It never flushes rules on every request.

== Screenshots ==

1. CPT management screen with default and custom post type cards.
2. Taxonomy manager table and editor with presets.
3. WhatsApp settings tab with live preview and color controls.
4. Settings / Tools tab with rewrite, reset, export, and import actions.

== Changelog ==

= 1.2.0 =

* Updated public plugin author branding to Maneuvrez and linked contributor credit to Abu Hurarrah's WordPress.org profile and website.
* Added WooCommerce-style post URL choices under Settings > Permalinks, including default, `/blog/`, and custom bases.
* Applied post base choices through WordPress's native permalink structure so saved and generated routes stay synchronized.
* Prevented custom post types and taxonomies from inheriting the standard post URL prefix.
* Ensured disabled post bases no longer continue serving posts through stale rewrite or canonical-guessing behavior.
* Removed obsolete default-definition state and updated starter-content documentation.

= 1.1.0 =

* Added taxonomy management for Projects, Services, and custom plugin CPTs.
* Added taxonomy presets, JSON import/export, beginner-friendly CPT controls, and Dashicon picker support.
* Added WordPress color picker integration and improved WhatsApp live preview controls.

= 1.0.0 =

* Initial release.
