=== WP-Start Builder ===
Contributors: wpstart
Tags: page builder, website builder, drag and drop, theme builder, landing page
Requires at least: 6.8
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Free, open-source visual website builder: live drag-and-drop editor, theme builder, popups, forms and dynamic data.

== Description ==

WP-Start Builder is a free and open-source visual website builder for WordPress. There is no Pro version, no locked widgets, no account and no license server.

**Status: pre-release (0.1.0).** Use it on a staging site.

Features:

* Live drag-and-drop editor with a server-rendered canvas, rich-text editing and a code editor for Custom HTML.
* 35 widgets: layout, text, media, gallery with lightbox, accordion, tabs, counter, progress bar, testimonial, pricing table, icon list, social icons, video, map, shortcode and more.
* Theme builder: headers, footers, single, archive, search and 404 templates with display conditions.
* Popups with triggers (load, exit intent, scroll, click, inactivity), conditions and frequency capping.
* Dynamic data (post fields, custom fields, ACF, site data) and a Query Loop builder.
* Responsive controls with configurable breakpoints, global colors and fonts as CSS variables.
* Form builder with database storage, email notifications, honeypot, rate limiting, webhooks and auto-reply.
* Revisions, import/export, reusable global blocks and a content-only mode for clients.

WP-Start Builder is based on [Open Builder](https://github.com/shaksphere/open-builder) by shaksphere and contributors (GPL-2.0-or-later). See CREDITS.md in the plugin folder.

Source code, build tools and issue tracker: [github.com/wp-start/wp-start-builder](https://github.com/wp-start/wp-start-builder)

== Your data ==

* Deactivating the plugin never deletes anything.
* Deleting the plugin keeps your designs, templates and form submissions unless you enabled "Remove all data" under WP-Start Builder > Settings.
* Sites that used Open Builder are migrated automatically (non-destructive copy) once Open Builder is deactivated.

== External services ==

WP-Start Builder does not contact any server by itself and contains no telemetry. Some widgets embed third-party content only when you add them to a page:

* **Video widget (YouTube):** loads the player from youtube-nocookie.com / youtube.com when a visitor plays the video. [Terms](https://www.youtube.com/t/terms), [Privacy](https://policies.google.com/privacy).
* **Video widget (Vimeo):** loads the player from player.vimeo.com. [Terms](https://vimeo.com/terms), [Privacy](https://vimeo.com/privacy).
* **Google Map widget:** embeds a map from maps.google.com. [Terms](https://policies.google.com/terms), [Privacy](https://policies.google.com/privacy).
* **Form webhooks:** when you configure a webhook URL on a form, submitted field values are sent to that URL (only public http/https addresses are allowed).

== Installation ==

1. Upload the `wp-start-builder` folder to `/wp-content/plugins/`, or install the ZIP via Plugins > Add New > Upload.
2. Activate the plugin.
3. Edit any page and choose "Edit with WP-Start Builder".

== Frequently Asked Questions ==

= Is everything really free? =

Yes. All features are GPL licensed and free. There are no paid add-ons.

= Where is page data stored? =

As a sanitized JSON tree in post meta (`_wpstart_builder_tree`). A portable block-markup copy in the post content is under development.

== Changelog ==

= 0.1.0 =
* First WP-Start Builder build, forked from Open Builder 1.22.1.
* New identity: slug, text domain, namespace, prefixes, REST namespace `wp-start-builder/v1`.
* Automatic, non-destructive migration of Open Builder data.
* Security: SSRF-safe form webhooks, Custom HTML trust based on the saving user, filtered dynamic HTML values, fresh form tokens for cached pages, form rate limiting.
* Uninstall keeps your data unless you opt in to removal.
* Uses the CodeMirror build shipped with WordPress instead of a bundled copy.

The Open Builder changelog (up to 1.22.1) is preserved in `changelog-upstream.md`.
