# Next Custom Fields: developer guide

Reference for theme and plugin developers. The plugin's readme.txt covers installation and the basics.

## Branding

* `nextcf/branding/name` – full product name (default "Next Custom Fields").
* `nextcf/branding/short_name` – admin menu / short name (default "Next Custom Fields").
* `nextcf/branding/menu_icon` – admin menu icon: a dashicons class, image URL or SVG data URI.
* `nextcf/external_url` – documentation links. The plugin adds no tracking parameters and
  shows no links to the original vendor's website; return your own URL to show a link instead:

    add_filter( 'nextcf/external_url', function ( $replacement, $original ) {
        $path = wp_parse_url( $original, PHP_URL_PATH ); // e.g. /resources/repeater/
        return 'https://docs.example.com' . $path;
    }, 10, 2 );

The plugin makes no requests to external services of its own. The Google Map field loads the
Google Maps script with the site's own API key, and the oEmbed field uses WordPress' embed lookup.

## Admin interface

The plugin screens use their own theme (indigo accent, card layout, coloured field-type chips).
It loads after the original stylesheets and only applies to the plugin's screens (body class
`ncf-ui`) and to field inputs on edit screens (body class `ncf-inputs`); other admin pages are untouched.

* Starter templates: "Start from a template" (field groups list, empty state, "+ New" menu) creates a
  ready-made field group: Team member, FAQ, Hero section, Page builder sections, Product details,
  SEO meta, Event, Testimonials, Contact info. Add your own with the `nextcf/templates` filter
  (each template: id, title, description, icon, location post type, fields with sub_fields / layouts).
* Quick location: one-click chips above the location rules (Posts, Pages, each custom post type,
  Users, Taxonomy terms, each options page). A chip sets the last rule to "is equal to" its choice.
  Filter: `nextcf/location_presets`.
* Code: every field row has a "</> Code" action with a ready-to-paste template snippet for that field
  type (repeater loops, flexible content layouts, image/link/relationship output...).

Theme colours are CSS custom properties; change them without editing CSS:

    add_filter( 'nextcf/theme/tokens', function ( $tokens ) {
        $tokens['accent']     = '#0f766e'; // Buttons, links, active states.
        $tokens['accent-600'] = '#0d5f59'; // Hover.
        $tokens['accent-50']  = '#ecfdf9'; // Tints.
        return $tokens;
    } );

Dark variant: `add_filter( 'nextcf/theme/dark', '__return_true' );`

The colour layers in `assets/theme/colors-*.css` are generated from the minified stylesheets with
`php tools/build-theme-colors.php` (run it again if those stylesheets change). The tools folder is part
of the development repository and is not included in the wordpress.org release.

## Source code of the minified files

`assets/build/js/*.min.js` and `assets/build/css/*.min.css` come from the build of Advanced Custom Fields 6.7.0
(GPLv2 or later), with its function, hook, class and handle names renamed to the `nextcf` prefix. A readable, non-minified copy of each
file sits next to it (`nextcf.js`, `next-custom-fields-input.css`, ...). The plugin loads the readable copies
when `SCRIPT_DEBUG` is `true`. All other JavaScript and CSS (`assets/premium/`, `assets/theme/`) is plain,
unminified source.

## Developer API

Every function, hook and constant of the plugin is prefixed: functions `nextcf_`, hooks `nextcf/`,
constants `NEXTCF_`, classes `NextCF_` and the `NextCF\` namespace (slugs and handles: next-custom-fields).
Internal post types: next-fields-group, next-fields-field, next-fields-cpt, next-fields-taxonomy,
next-fields-opt-page (WordPress limits post type names to 20 characters).

The template functions were called `next_fields_*()` before 1.0.0 (e.g. `next_fields_get_field()`). Those
names still work as deprecated aliases, as does the `[next_fields]` shortcode; replace `next_fields_` with
`nextcf_` in your theme.

* Template functions (values): `nextcf_get_field()`, `nextcf_the_field()`, `nextcf_get_field_object()`,
  `nextcf_get_fields()`, `nextcf_get_field_objects()`, `nextcf_have_rows()`, `nextcf_the_row()`, `nextcf_get_row()`,
  `nextcf_get_row_index()`, `nextcf_get_row_layout()`, `nextcf_reset_rows()`, `nextcf_get_sub_field()`,
  `nextcf_the_sub_field()`, `nextcf_get_sub_field_object()`, `nextcf_update_field()`, `nextcf_update_sub_field()`,
  `nextcf_delete_field()`, `nextcf_delete_sub_field()`, `nextcf_add_row()`, `nextcf_update_row()`, `nextcf_delete_row()`, ...
* Field definitions (settings): `nextcf_get_field_definition( $key )`, `nextcf_get_field_definitions( $group )`,
  `nextcf_get_sub_field_definition()`, `nextcf_update_field_definition()`, `nextcf_delete_field_definition()`,
  `nextcf_render_field_input()`.
* Field groups and extensions: `nextcf_add_local_field_group()`, `nextcf_add_local_field()`, `nextcf_get_field_group()`,
  `nextcf_get_field_groups()`, `nextcf_form()`, `nextcf_form_head()`, `nextcf_get_setting()`, `nextcf_update_setting()`,
  `nextcf_register_field_type()`, `nextcf_register_location_type()`. `nextcf()` returns the main instance.
* Hooks: `nextcf/...`, e.g. `add_filter( 'nextcf/load_value/name=price', ... )` or `add_action( 'nextcf/init', ... )`.
* Classes: extend `nextcf_field` for a custom field type and `NextCF_Location` for a location rule.
* Shortcode: `[nextcf field="price"]`. REST: the `nextcf` field. Block bindings source: `next-custom-fields/field`.
* JavaScript: `window.nextcf`. Script and style handles: `nextcf`, `next-custom-fields-input`, `next-custom-fields-group`, `next-custom-fields-global`.
  The bundled Select2 library keeps the shared `select2` handle so that only one copy loads when another
  plugin also uses it.

The export tool and "Generate PHP" output `nextcf_add_local_field_group()` inside a `nextcf/include_fields` action.

Local JSON is saved to `wp-content/uploads/next-custom-fields-json/` (create the folder to enable it; the plugin
adds an empty `index.php` to it). Change the folder with the `nextcf/settings/save_json` filter. JSON files in
`{theme}/next-custom-fields-json/` are still loaded (read only), so a theme can ship field groups.

Text domain: `next-custom-fields` (translations in `/lang`). Admin pages: Tools is `page=next-custom-fields-tools`.

## Repeater field

Repeatable rows of sub fields (any field type, including another Repeater).

Settings: sub fields; minimum / maximum rows; default rows (shown when nothing is saved yet);
layout (Table, Block, Row); button label; row label shown when a row is collapsed
(`{index}` = row number, `{field:sub_field_name}` = a sub field value); empty-state message.

Editing: add, insert above, duplicate, remove (with confirmation), collapse/expand and drag to reorder.
Minimum/maximum limits are shown and enforced in the browser and again when saving.

Storage (post meta, term meta, user meta or options, like every other field):
`{name}` = number of rows, `{name}_{row}_{sub_field}` = each value, e.g. `team_0_member_name`.
Nested repeaters continue the pattern: `team_0_links_1_url`. Rows removed in the editor have
their values deleted, so no orphaned meta is left behind.

Templates:

    <?php if ( nextcf_have_rows( 'team' ) ) : ?>
        <?php while ( nextcf_have_rows( 'team' ) ) : nextcf_the_row(); ?>
            <h3><?php echo esc_html( nextcf_get_sub_field( 'member_name' ) ); ?></h3>
            <?php while ( nextcf_have_rows( 'links' ) ) : nextcf_the_row(); ?>
                <a href="<?php echo esc_url( nextcf_get_sub_field( 'url' ) ); ?>">Link</a>
            <?php endwhile; ?>
        <?php endwhile; ?>
    <?php endif; ?>

Or get every row at once: `nextcf_get_field( 'team' )` returns a list of rows keyed by sub field name
(false when empty). Save from PHP with `nextcf_update_field( 'field_team_key', $rows, $post_id )`;
rows may be keyed by sub field name or key, and the rows passed replace all stored rows. To change part
of one row, use `nextcf_update_row( 'team', 2, array( 'member_name' => 'New' ), $post_id )`: sub fields
left out keep their stored values.

## Gallery field

An ordered list of images chosen from the WordPress Media Library.

Settings: return format (Image Array, Image URL, Image ID); library (all / uploaded to this post);
minimum / maximum images; allowed file types (e.g. "jpg, png, webp"); preview size; insert new
images at the end or the beginning.

Editing: "Add Images" opens the native Media Library (select several at once or upload new ones;
only images can be chosen). Drag thumbnails to reorder, remove with confirmation, and click a
thumbnail to edit its title, alt text, caption and description in a side panel. Those details are
saved to the image itself through WordPress (the same permission checks as the Media Library),
not to the post.

Storage: only the ordered attachment IDs, e.g. `photos` = `["12","7","31"]`. On save, anything that
is not an existing image attachment (or not an allowed file type) is dropped; duplicates are removed.

Templates (Image Array format):

    <?php $images = nextcf_get_field( 'photos' ); ?>
    <?php if ( $images ) : ?>
        <?php foreach ( $images as $image ) : ?>
            <img src="<?php echo esc_url( $image['sizes']['medium'] ); ?>"
                 width="<?php echo (int) $image['sizes']['medium-width']; ?>"
                 height="<?php echo (int) $image['sizes']['medium-height']; ?>"
                 alt="<?php echo esc_attr( $image['alt'] ); ?>" />
        <?php endforeach; ?>
    <?php endif; ?>

Each image array includes ID, url, alt, title, caption, description, width, height, mime_type and
`sizes` (URL plus `{size}-width` / `{size}-height` for every registered size). With the Image ID
format, use `wp_get_attachment_image( $id, 'large' )`. Deleted images are skipped automatically.
Save from PHP with `nextcf_update_field( 'field_photos_key', array( 12, 7, 31 ), $post_id )`.

## Flexible Content field

A page-builder field: you define layouts (e.g. Hero, Two Columns, Call to Action, Quote, Video,
Advertisement), each with its own sub fields; editors build the page from sections of those layouts.

Field group screen: "Layouts" lists each layout with its label, machine name (filled from the label),
description, display style (Block, Table, Row), min / max uses, and its own "Add Field" list (any field
type, including Repeater, Gallery or another Flexible Content). Layouts can be added, deleted and dragged
into order. Field settings also offer minimum / maximum sections, button label and empty message.

Edit screen: "Add Layout" opens a menu of layouts (with descriptions); each section can insert another
section above it, be duplicated, collapsed, removed (with confirmation) and dragged into order.
Overall and per-layout limits are enforced in the browser and again when saving.

Storage: `{name}` = ordered list of layout names, e.g. `sections` = `["hero","cta"]`;
values as `{name}_{row}_{sub_field}`, e.g. `sections_1_title`. When a position's layout changes, the
previous layout's values at that position are deleted, so layouts never mix data. Sections of a layout
that was deleted from the field are skipped.

Templates:

    <?php while ( nextcf_have_rows( 'sections' ) ) : nextcf_the_row(); ?>
        <?php if ( 'hero' === nextcf_get_row_layout() ) : ?>
            <section class="hero"><h1><?php echo esc_html( nextcf_get_sub_field( 'title' ) ); ?></h1></section>
        <?php elseif ( 'two_columns' === nextcf_get_row_layout() ) : ?>
            <div class="cols">
                <div><?php echo wp_kses_post( nextcf_get_sub_field( 'left' ) ); ?></div>
                <div><?php echo wp_kses_post( nextcf_get_sub_field( 'right' ) ); ?></div>
            </div>
        <?php elseif ( 'cta' === nextcf_get_row_layout() ) : ?>
            <?php get_template_part( 'template-parts/sections/cta' ); ?>
        <?php endif; ?>
    <?php endwhile; ?>

Sub field names may repeat across layouts (e.g. every layout has "title"); nextcf_get_sub_field() always reads
the current section's layout. `nextcf_get_field( 'sections' )` returns every section as an array with
`nextcf_fc_layout` plus its values. Save from PHP with
`nextcf_update_field( 'field_sections_key', array( array( 'nextcf_fc_layout' => 'hero', 'title' => 'Hi' ) ), $post_id )`.

Defining layouts in code: pass `layouts` (each with `name`, `label` and `sub_fields`) in
nextcf_add_local_field_group(); `key` is optional (a stable `layout_…` key is derived from the name).

## Clone field

Reuses existing fields without recreating them. In the field settings, pick one or more fields and/or
"All fields of <group>" from any field group. Only the references are saved; the cloned fields are read
from their source every time, so editing the original (label, choices, instructions...) updates every
clone automatically.

Display:
- Seamless: the cloned fields appear as if they were part of this group (no extra box or label).
- Group: the cloned fields sit in a labelled box (Block, Table or Row layout).
Options: "Prefix Field Labels" (e.g. "Author" + "Name" = "Author Name") and "Prefix Field Names".

Where values are stored (they always belong to the clone, never to the original field):
- Seamless, no name prefix: under the original names, e.g. `author_name`.
- Group display or "Prefix Field Names" on: `{clone_name}_{original_name}`, e.g. `box_author_name`.
  Use this when the same fields are cloned more than once on a post.
- Safety: in seamless mode, a name already used by another field in the same group is stored with the
  prefix automatically (a notice in the field settings lists such names), so nothing is overwritten.
Inside a Repeater or Flexible Content row the same rules apply per row (e.g. `team_2_author_name`).

Templates:

    // Seamless clone: read the cloned fields directly...
    echo esc_html( nextcf_get_field( 'author_name' ) );
    // ...or all of them at once from the clone:
    $author = nextcf_get_field( 'author' ); // array( 'author_name' => ..., 'author_bio' => ... )

    // Group clone:
    while ( nextcf_have_rows( 'box' ) ) : nextcf_the_row();
        echo esc_html( nextcf_get_sub_field( 'author_name' ) );
    endwhile;

Safeguards: circular references (a clone that ends up including itself, directly or through other
clones) are detected and the looping source is skipped; clones nested more than 5 levels deep are cut
off; sources that were deleted are skipped. Each case is shown as a warning in the field settings.
Resolved definitions are cached per request and the cache is cleared whenever a field or field group is
saved, deleted, trashed or restored.

## Options Pages

Global settings pages (header logo, footer text, social links...) built from field groups.

Creating a page: Next Custom Fields > Options Pages > Add Options Page. Settings: title, menu title, menu slug,
parent menu (top-level, or under Dashboard / Posts / Media / Pages / Appearance / Plugins / Users /
Tools / Settings / another options page), required capability (default manage_options), menu icon
(Dashicons class or image URL), menu position, storage ID, autoload and a description. Publish = the
page is active; draft or trash = hidden. The "Field Groups" box lists the groups shown on the page.

Adding fields: create a field group with the location rule "Options Page is <your page>". Any field
type works, including Repeater, Gallery, Flexible Content and Clone.

The page looks like a normal WordPress edit screen (meta boxes and a Save box). Saving checks the
user's capability and a security nonce, validates the fields, and filters HTML with the post content
allowlist for every user (scripts are never stored).

Storage: values go to wp_options, prefixed with the page's storage ID. By default the ID is derived from
the slug and namespaced, e.g. page "site-settings" -> storage ID `nextcf_site_settings` -> option
`nextcf_site_settings_footer_text`. Pages therefore never overwrite each other. Enter "options" to share
values between pages, or any other ID (unsafe shapes such as `post_12` or `block_x` are adjusted).
Every option name starts with `nextcf_`: an ID without that prefix gets it, so the "options" storage
saves the field "footer_text" as the option `nextcf_options_footer_text` (and its field key reference as
`_nextcf_options_footer_text`). Read values with `nextcf_get_field( 'footer_text', 'options' )` as usual.
Values are not autoloaded unless "Autoload" is ticked (keep it off for large data).

Reading values anywhere (templates, plugins, REST callbacks...):

    echo esc_html( nextcf_get_field( 'footer_text', 'nextcf_site_settings' ) );
    while ( nextcf_have_rows( 'social_links', 'nextcf_site_settings' ) ) : nextcf_the_row(); ... endwhile;

Adding pages from code (e.g. in a theme):

    add_filter( 'nextcf/options_pages', function ( $pages ) {
        $pages[] = array(
            'page_title' => 'Site Settings',          // required
            'slug'       => 'site-settings',          // optional, derived from the title
            'parent'     => '',                       // '' = top-level, 'themes.php', or another page slug
            'capability' => 'manage_options',
            'icon'       => 'dashicons-admin-site',
            'position'   => 61,
            'post_id'    => '',                       // storage ID, '' = nextcf_{slug}
            'autoload'   => false,
        );
        return $pages;
    } );

`nextcf/options_page/saved` fires after a page is saved (receives the page definition).

## Gutenberg Blocks

Custom blocks whose content comes from fields and whose HTML is rendered by a PHP template.
No React code and no build step: blocks are standard block.json blocks.

1. Create a folder per block in your theme: `{theme}/blocks/{block}/` (child theme first, then parent
   theme; more folders via the `nextcf/block_paths` filter). It needs:
   - block.json - standard WordPress block metadata plus a "nextcf" key:

         {
           "apiVersion": 3,
           "name": "acme/latest-news",
           "title": "Latest News",
           "category": "acme-news",
           "icon": "list-view",
           "description": "The newest stories.",
           "supports": { "align": [ "wide", "full" ] },
           "style": "file:./style.css",
           "attributes": { },
           "nextcf": { "renderTemplate": "render.php", "categoryTitle": "Acme News" }
         }

     Name, title, icon, description, keywords, supports (alignment...), attributes, styles, scripts and
     "example" all work as usual. A category that WordPress does not have is created (title from
     "categoryTitle"). "render": "file:./render.php" can be used instead of "renderTemplate".
     Add "wrap": false inside "nextcf" to output the template without the wrapper element.
   - render.php - the template (must be inside the block folder).
2. Create a field group with the location rule "Block is <title>" (or define it in code). Any field
   type works, including Repeater, Gallery, Flexible Content and Clone.

In the editor the block's fields appear in the sidebar ("Fields" panel) and the canvas shows a live
preview rendered by the same template. Values are checked as you type; while a block has invalid
fields (e.g. a required field is empty) saving the post is blocked and the fields are highlighted.
Values are stored in the block itself (its `data` attribute in the post content), so copying,
reusing (synced patterns) and revisions keep them.

Template variables:

    nextcf_get_field( 'name' )  // reads this block's values (no post ID needed), nextcf_have_rows() etc. work too
    $fields              // all values of the block as an array
    $block               // name, title, attributes, align, className, data, is_preview, post_id
    $is_preview          // true inside the editor preview
    $post_id             // the post containing the block
    $content, $wp_block  // inner content and the WP_Block instance

By default the output is wrapped in an element carrying the block's classes (alignment, custom class,
wp-block-{name}). Escape output in templates as usual (esc_html, esc_url, wp_kses_post).

Security: the editor endpoints require the edit_posts capability (and permission to edit the post
being edited); only fields assigned to the block are accepted; HTML is filtered for every user;
template paths outside the block folder are refused.

Typical publisher blocks built this way: breaking news banner, latest / trending story lists, video
story, advertisement placement. Each is a block.json + render.php folder plus a field group.

Modules can be switched off with the `nextcf/module_enabled` filter, e.g.
`add_filter( 'nextcf/module_enabled', fn( $on, $slug ) => 'repeater' === $slug ? false : $on, 10, 2 );`

## Security and HTML

* Field values are filtered with the post content HTML allowlist (`wp_kses_post`) when they are saved,
  for every user, including administrators with the `unfiltered_html` capability. Scripts, event handler
  attributes and other HTML outside that list are never stored. `nextcf_allow_unfiltered_html()` always
  returns false.
* `nextcf_the_field()`, `nextcf_the_sub_field()` and the `[nextcf]` shortcode always escape their output
  with the same allowlist plus the iframes that oEmbed providers return. There is no filter to switch
  this off. `nextcf_get_field()` returns the stored (already filtered) value, so escape it in templates as
  usual.
* oEmbed field HTML is filtered the same way: provider iframes are kept, provider scripts are removed.
* Labels of field groups saved in the database or in local JSON are not passed to a gettext function.
  The PHP export writes literal `__( 'Label', 'textdomain' )` calls when the `l10n_textdomain` setting is
  set; other labels can be translated with the `nextcf/translate_string` filter
  (`function ( $string, $textdomain )`).
* The user search behind the User field is only available to logged-in users who can edit posts or list
  users.

