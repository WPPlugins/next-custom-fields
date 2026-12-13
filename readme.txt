=== Next Custom Fields ===
Contributors: wpallsolutions
Tags: custom fields, meta box, repeater, options page, custom post type
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add custom fields, field groups, custom post types and taxonomies to WordPress with a visual builder and a simple template API.

== Description ==

Next Custom Fields lets you build field groups in the WordPress admin, attach them to content with location rules, and show the values in your theme.

**Field types**

Text, textarea, number, range, email, URL, password, image, file, WYSIWYG editor, oEmbed, select, checkbox, radio, button group, true/false, link, post object, page link, relationship, taxonomy, user, Google Map, date / time / colour / icon pickers, message, accordion, tab and group.

**Included at no cost**

* Repeater: repeatable rows of sub fields.
* Flexible Content: page-builder sections made of layouts you define.
* Gallery: an ordered list of images from the Media Library.
* Clone: reuse existing fields without recreating them.
* Options Pages: global settings pages built from field groups.
* Blocks: block.json blocks whose content comes from fields and is rendered by a PHP template.

**Where fields can appear**

Posts, pages, custom post types, users, taxonomy terms, media, comments, widgets, menus, options pages and blocks.

**Also**

* Register custom post types and taxonomies from the admin.
* Starter templates (Team member, FAQ, Hero section, Event and more) and one-click location presets.
* A "Code" button on every field with a ready-to-paste template snippet.
* Local JSON and PHP field groups, import / export tools and REST API support.
* A modern admin theme with an optional dark variant.

**For developers**

Read values with `nextcf_get_field()`, `nextcf_the_field()`, `nextcf_have_rows()` and `nextcf_get_sub_field()`. All functions use the `nextcf_` prefix and all hooks the `nextcf/` prefix. The full reference, including storage formats and code examples for every module, is in `docs/developers.md` in the plugin folder.

**Credits**

Next Custom Fields is based on Advanced Custom Fields 6.7.0 by WP Engine, licensed under the GPLv2 or later. "Advanced Custom Fields" is a trademark of WP Engine. This plugin is not affiliated with or endorsed by WP Engine.

== Installation ==

1. In the WordPress admin, go to Plugins > Add New, search for "Next Custom Fields", then install and activate it. You can also upload the plugin folder to `/wp-content/plugins/` and activate it on the Plugins screen.
2. Open "Next Custom Fields" in the admin menu and create a field group, or start from a template.
3. Choose where the group appears with the location rules, add your fields and publish.
4. Show the values in your theme, for example `<?php echo esc_html( nextcf_get_field( 'subtitle' ) ); ?>`.

== Frequently Asked Questions ==

= Can it run together with Advanced Custom Fields? =

No. If Advanced Custom Fields (free or PRO) is active, Next Custom Fields does not start and shows a notice. Deactivate one of the two plugins. Next Custom Fields never deactivates another plugin.

= Do I need to change my theme code? =

Theme code written for Advanced Custom Fields uses the original function names (such as `get_field()`). Change them to the `nextcf_` names, for example `nextcf_get_field()` and `nextcf_have_rows()`. Field values are stored in the same format.

= Are the Repeater, Flexible Content and other modules paid? =

No. Every module is included and free. You can switch a module off with the `nextcf/module_enabled` filter.

= Can I change the admin colours? =

Yes. Use the `nextcf/theme/tokens` filter to change the colours, and `add_filter( 'nextcf/theme/dark', '__return_true' );` for the dark variant. See `docs/developers.md`.

= Where is the source of the minified JavaScript and CSS? =

A readable, non-minified copy of every file in `assets/build/` is included next to the minified one. Define `SCRIPT_DEBUG` as `true` to load the readable copies. `docs/developers.md` explains where they come from.

== External services ==

This plugin does not send data to any server of its own and does not track usage.

**Google Maps.** The Google Map field uses the Google Maps JavaScript API from Google (maps.googleapis.com) to show the map and to search for addresses. The script loads only on screens that show a Google Map field for editing (in the admin, or in a front-end form made with `nextcf_form()`), using the Google Maps API key the site administrator sets with the `nextcf/settings/google_api_key` filter. Return false from the `nextcf/settings/enqueue_google_maps` filter to stop the plugin loading it. When it loads, the visitor's browser sends Google its IP address, the address searches typed into the field, and the map positions requested. Google's terms: https://cloud.google.com/maps-platform/terms. Google's privacy policy: https://policies.google.com/privacy.

**oEmbed.** The oEmbed field uses the WordPress oEmbed feature. When an editor enters a URL (for example a YouTube video), WordPress requests the embed code from that URL's provider. The URL is sent only to the provider that hosts it, under that provider's terms and privacy policy.

== Changelog ==

= 1.0.3 =
* Security: basic (non media-modal) file and image uploads are accepted only for file and image fields of the form being saved, and only with that field's own uploader nonce and for users who can upload files (`upload_files`, as in the media modal). Files sent for any other field are ignored.
* Security: saves with values passed in (widgets, menu items, the Customizer) never take files from the request.
* Security: menu settings saves only accept fields of the field groups shown for that menu.

= 1.0.2 =
* Security: front-end forms (`nextcf_form()`) save only the fields they show. The post title and content are saved only when the form enables them.
* Security: menu item values are saved only for items of the menu being saved that the user can edit.
* Security: post, user (including registration), comment, term, attachment and widget saves only accept fields of the field groups shown on that screen.
* Security: imports, field group saves and bulk actions never update posts of another post type, and fields can only be saved, moved or deleted within their own field group.
* Security: post search fields list drafts, pending and scheduled posts only to users who can edit them, and only public post types (or ones the user can edit). Titles of posts the user cannot read are hidden.
* Security: user search by email needs the list_users capability; the oEmbed search uses only known providers for users who cannot edit posts; the Customizer always saves to the widget being edited; revision preview values need edit permission.
* Nonce checks run before, and separately from, capability checks. Validation filters receive sanitized data. The collapsed row state no longer reads a cookie.
* Local JSON is now saved in `wp-content/uploads/next-custom-fields-json` (create the folder to enable it). JSON in the theme folder is still loaded.

= 1.0.1 =
* Security: field values are filtered with the post HTML allowlist when saved, for every user. Template output (`nextcf_the_field()`, `nextcf_the_sub_field()`, the `[nextcf]` shortcode) is always escaped, and oEmbed HTML is filtered.
* Security: every AJAX, REST and form request checks a nonce and the matching capability, and its input is sanitized. The user search needs a logged-in user who can edit posts or list users. Logged-out visitors only get published content from the post search fields.
* Option values are stored with the `nextcf_` prefix, for example `nextcf_options_{field}`.
* Removed the outdated Select2 3 library; Select2 4.0.13 is bundled.
* Site-defined labels are no longer passed to gettext; use the `nextcf/translate_string` filter.

= 1.0.0 =
* Initial release, based on Advanced Custom Fields 6.7.0.
* Repeater, Gallery, Flexible Content, Clone, Options Pages and Blocks modules, all included.
* New admin interface: indigo theme with an optional dark variant, starter templates, one-click location presets and template code for every field.
* `nextcf_` functions, `nextcf/` hooks, `NEXTCF_` constants and the `NextCF\` namespace.
* No upgrade prompts, no links to the original vendor and no tracking.

== Upgrade Notice ==

= 1.0.3 =
Security hardening for basic file and image uploads.

= 1.0.2 =
Security hardening for front-end forms and menu items. Local JSON is now saved in the uploads folder.

= 1.0.1 =
Security hardening: filtered field HTML, escaped template output, nonce and capability checks on every request.

= 1.0.0 =
First release.
