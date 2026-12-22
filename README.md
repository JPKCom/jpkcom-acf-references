# JPKCom ACF References

**Plugin Name:** JPKCom ACF References  
**Plugin URI:** https://github.com/JPKCom/jpkcom-acf-references  
**Description:** Reference gallery with filter function plugin for ACF  
**Version:** 1.2.5  
**Author:** Jean Pierre Kolb <jpk@jpkc.com>  
**Author URI:** https://www.jpkc.com/  
**Contributors:** JPKCom  
**Tags:** ACF, Fields, CPT, CTT, Taxonomy, Images  
**Requires Plugins:** advanced-custom-fields-pro, acf-quickedit-fields  
**Requires at least:** 7.0  
**Tested up to:** 7.2  
**Requires PHP:** 8.3  
**Network:** true  
**Stable tag:** 1.2.5  
**License:** GPL-2.0-or-later  
**License URI:** https://www.gnu.org/licenses/gpl-2.0.html  
**Text Domain:** jpkcom-acf-references  
**Domain Path:** /languages  
**Update URI:** https://github.com/JPKCom/jpkcom-acf-references

A plugin to provide a reference gallery with filter function tool for ACF Pro.


## Description

**JPKCom ACF References** is a reference gallery system with filter functions built on Advanced Custom Fields Pro. This plugin provides a complete solution for creating, managing, and displaying reference projects on your WordPress website with powerful features for portfolios, case studies, and project showcases.

### Key Features

- **Three Custom Post Types**: References, Locations, and Customers with hierarchical organization
- **Image Galleries**: Full support for image galleries with lightbox modal and thumbnail grid display
- **Interactive Filtering**: JavaScript-based client-side filtering with animated transitions respecting `prefers-reduced-motion`
- **Multiple Layouts**: Choose between list, card grid, or image overlay layouts for references
- **Admin Tools**: Built-in shortcode generator and settings page for archive redirect configuration
- **Advanced Querying**: Filter references by type, location, customer, and custom filter taxonomies
- **Multilingual Ready**: Full WPML support with translation-aware field configuration (German translations included)
- **Template Override System**: Customize any template via child theme, parent theme, or mu-plugins
- **Developer-Friendly**: Helper functions, filters, and shortcodes for easy customization
- **Bootstrap 5 Ready**: Pre-styled templates with modern responsive markup
- **Automatic Updates**: Secure GitHub-based plugin updates with SHA256 checksum verification
- **Accessibility First**: ARIA labels, keyboard navigation, and screen reader support throughout

### Requirements

The following plugins are **required** for this plugin to work:

- [Advanced Custom Fields Pro](https://www.advancedcustomfields.com/) 6.8.11 or newer; on WordPress 7.2 and newer 6.8.13.1 or newer. With an older version the plugin keeps working and shows a notice on the Plugins and Updates screens: before 6.8.11 authors could link their own entry to an entry they are not allowed to edit, and before 6.8.13.1 WordPress 7.2 permanently damages the links in text fields when an entry is saved
- [ACF Quick Edit Fields](https://wordpress.org/plugins/acf-quickedit-fields/) (for inline editing)

**Optional:**
- [WPML](https://wpml.org/) for multilingual reference projects

### What's Included

- **Custom Fields** (`includes/acf-field_groups.php`) - Programmatically registered ACF field groups for references, locations, and customers
- **Custom Post Types** (`includes/acf-post_types.php`) - Reference, Location, and Customer post types with proper admin organization
- **Custom Taxonomies** (`includes/acf-taxonomies.php`) - Three taxonomies: reference-type, reference-filter-1, reference-filter-2
- **Template System** (`templates/`, `debug-templates/`) - Complete set of single and archive templates with override support
- **Shortcode Templates** (`templates/shortcodes/`) - List, types, and filter display templates with layout partials (list-items.php, list-cards.php, list-images.php)
- **Shortcodes** (`includes/shortcodes.php`) - Display filtered reference lists with interactive filtering, taxonomy displays
- **Helper Functions** (`includes/helpers.php`) - Utility functions for rendering fields and formatting dates
- **Admin Pages** (`includes/admin-pages.php`) - Shortcode generator and settings page for archive redirect
- **JavaScript Filtering** (`assets/js/reference-list-filter.js`) - Client-side filtering with animated transitions (vanilla JS, no jQuery)
- **Image Gallery Modal** (`assets/js/gallery-modal.js`) - Lightbox with keyboard navigation and accessibility support
- **CSS Animations** (`assets/css/reference-styles.css`) - Smooth fade-in/fade-out effects with `prefers-reduced-motion` support
- **Translation Files** (`languages/`) - German translations included (de_DE, de_DE_formal) with .l10n.php format
- **Automatic Updates** (`includes/class-plugin-updater.php`) - GitHub-based update system with SHA256 checksum verification

### Documentation

**API Documentation:** Complete PHPDoc-generated API documentation is available at:
[https://jpkcom.github.io/jpkcom-acf-references/docs/](https://jpkcom.github.io/jpkcom-acf-references/docs/)

The documentation includes detailed information about all functions, classes, hooks, and filters available in the plugin.

### Get Template Parts

```php
// Your theme's copy, the mu-plugin override or the plugin's own file.
jpkcom_acf_references_get_template_part( 'partials/reference/reference_customer' );
```

### Shortcodes

All shortcode attributes are optional.

#### Reference list with interactive filter functions:
```
[jpkcom_acf_references_list type="1,5" customer="6,8" location="1,3,7,11" limit="10" sort="DSC" style="background:transparent;" class="mb-5" title="References Headline"]
```

**Advanced filtering with interactive dropdowns:**
```
[jpkcom_acf_references_list show_filters="true" show_filter="0,1,2" reset_button="true" filter_title_0="Project Type" filter_title_1="Category" filter_title_2="Technology" layout="cards" limit="20"]
```

**Attributes:**
- `type`, `filter_1`, `filter_2` - CSV of taxonomy term IDs for filtering
- `customer`, `location` - CSV of post IDs for filtering
- `limit` - Number of posts to display (default: all)
- `sort` - "ASC" or "DSC" (default: "DSC")
- `show_filters` - Enable interactive filter dropdowns (true/false)
- `show_filter` - CSV of filter indexes to display: 0=type, 1=filter_1, 2=filter_2 (e.g., "0,1")
- `reset_button` - Show "Reset all filters" button (true/false)
- `filter_title_0`, `filter_title_1`, `filter_title_2` - Custom labels for the filter dropdowns of this list. Without them: "Reference Type" and the filter names from **References → Options**
- `layout` - Display layout: "list" (default), "cards", or "images" (overlay cards)
- `style`, `class`, `title` - Styling and heading options

#### List of reference types displayed as `<details>` tags:
```
[jpkcom_acf_references_types id="3,7,21" style="background:transparent;" class="mb-5" title="Types Headline"]
```

#### Custom filter taxonomies:
```
[jpkcom_acf_references_filter_1 id="1,5" class="mb-3" title="Filter 1 Headline"]
[jpkcom_acf_references_filter_2 id="2,8" class="mb-3" title="Filter 2 Headline"]
```

### Helper functions

#### Renders all ACF fields of a post with Bootstrap 5 markup.

`@param string $post_type` Optional post type for field group query. If empty, 'current_post_type' is used.

```php
jpkcom_render_acf_fields();
```

Prints nothing while the post is password-protected and the visitor has not entered the password.

### Expired references (since 1.3.0)

After its expiry date a reference is hidden from visitors. The date itself is the last day it is shown, in the time zone of
your website.

- **Its page** redirects to the archive, also when the reference has an external address. Users who can edit it still see
  the page; if it has an external address, only administrators do, and editors are sent to that address.
- **It is left out of** the archive, the lists, the search of your website, the previous/next links on reference pages and
  the sitemaps of WordPress, Rank Math and Yoast SEO. Rank Math stores its sitemap; the plugin has the part with the
  references renewed once a day.
- **WordPress' REST API** (`/wp-json/wp/v2/references`) still returns it, because the editor and other tools work with it
  there. To take the text off the internet completely, set the reference to draft or private.

### Unpublished customers, locations and references (since 1.3.0)

A reference shows only those of its customers and locations that are **published**. Drafts, private, pending, scheduled
and trashed entries are left out on the website: on the reference page, in the archive and in the shortcodes, also in
your theme's own copies of the templates. The same applies to the list of references of a customer or location. The link
itself stays stored and is still shown in the editor; as soon as the entry is published, it appears again.

- Editors and previews see the same as visitors. To check a reference with a new customer, publish the customer first.
- In your own code this applies to `get_field()` for the fields `reference_customer`, `reference_location`,
  `reference_customer_references` and `reference_location_references`: the list contains published posts only and can be
  empty. Read the stored IDs with `get_field( 'reference_customer', $post_id, false )`.

### Password-protected references, customers and locations (since 1.3.0)

Set a password in the WordPress editor and the plugin hides the fields and the featured image of that reference,
customer or location until the visitor has entered it.

- **Reference page:** title, date and the password form. No redirect to an external address. An expired reference still
  redirects to the archive.
- **`/references/` archive and `[jpkcom_acf_references_list]` in all layouts:** title and date only. A visitor who uses
  the filter buttons does not find a protected reference, because its types are hidden too.
- **Protected customer or location on an open reference:** its name stays visible with WordPress' "Protected:" prefix.
- **One password for what belongs together:** WordPress remembers only the last password a visitor entered. Give a
  reference and its customers and locations the same password.
- **Still visible:** title, address (URL) and date, the types and filters in WordPress' REST API
  (`/wp-json/wp/v2/references`), and uploaded files, including the featured image and the gallery: their address opens
  them without a password, and WordPress' REST API lists them for everybody (`/wp-json/wp/v2/media`). A list limited
  by `type`, `filter_1`, `filter_2`, `customer` or `location` also contains the protected references that match, so it
  reveals that value.
- **No password needed:** in the admin area, in AJAX, REST and XML-RPC requests for users who can edit the entry (on the
  website they need it too), and for WP-CLI and cron.
- **In your own templates:** `get_field()` returns an empty value of the field's type. Values you read unformatted
  (`get_field( $name, $id, false )`, `get_post_meta()`) and terms (`get_the_terms()`) are not covered: check
  `post_password_required()` yourself. A single template without `the_content()` gets the password form at the end of the
  page, if the theme calls `wp_footer()`; to place it yourself, use `echo get_the_password_form();`.

To leave protected references out of the lists altogether:

```php
add_filter( 'jpkcom_acf_references_list_query_args', function( $args ) {
    $args['has_password'] = false;
    return $args;
} );
```

### Notes on ACF Pro for developers

- **The lists of references on a customer or location** (`reference_customer_references`, `reference_location_references`)
  can be incomplete. ACF fills them when a reference is saved, since 6.8.11 only if the user may edit that customer or
  location. The link stored in the reference is always complete: to find the references of a customer, query the field
  `reference_customer`, as the `customer` attribute of the shortcode does.
- **ACF's own abilities** (ACF Pro 6.8.13.1) are limited to administrators and return no contents of this plugin. Do not
  import the file in `.ht.acf-json/` into ACF on a live website: it registers the post types a second time, and ACF then
  offers abilities to create, change and delete references.

## FAQ

### Why do I need Advanced Custom Fields Pro?

This plugin relies on ACF Pro's powerful field group system to provide flexible reference data management. ACF Pro offers advanced field types (repeaters, flexible content, groups, galleries) that are essential for complex reference projects with image galleries, multiple locations, and rich content layouts.

### How do I create my first reference?

1. After activation, go to **References → Add New** in your WordPress admin
2. Enter the reference title and description
3. Fill in the ACF fields: reference type, location, customer, gallery, etc.
4. Add reference types using the taxonomy on the right
5. Upload images to the gallery
6. Publish the reference

The reference will automatically appear in your reference archive.

### How do I display references on my website?

**Option 1: Use the shortcode (Simple)**
```
[jpkcom_acf_references_list limit="10" sort="DSC"]
```

**Option 2: Use the shortcode with interactive filters**
```
[jpkcom_acf_references_list show_filters="true" show_filter="0,1" reset_button="true" layout="cards"]
```
This displays a filterable list with dropdown controls that filter references instantly without page reload.

**Option 3: Navigate to the archive**
Visit `/references/` on your site to see all published references.

**Option 4: Create a custom template**
Use `WP_Query` with `post_type => 'reference'` to build custom reference displays.

### Is this plugin compatible with WPML?

Yes! The plugin includes full WPML support via `wpml-config.xml`. References, locations, customers, and taxonomies can all be translated. Fields are configured with appropriate translation strategies (translate, copy, or copy-once) for optimal multilingual workflow.

### How do I customize the reference templates?

You have three options:

**Option 1: Child Theme Override** (Recommended)
Copy templates from `plugins/jpkcom-acf-references/templates/` to `your-child-theme/jpkcom-acf-references/` and customize them.

**Option 2: Parent Theme Override**
Copy templates to `your-theme/jpkcom-acf-references/` (works if no child theme is active).

**Option 3: MU-Plugin Override**
Copy templates to `mu-plugins/jpkcom-acf-references-overrides/templates/` for site-wide customization.

### How to overwrite functional libraries?

```php
/**
 * Add new path for overwrites of functional libraries
 */
add_filter( 'jpkcom_acfreferences_file_paths', function( $paths, $filename ) {
    array_unshift( $paths, WP_CONTENT_DIR . '/custom-overrides/' . $filename );
    return $paths;
}, 10, 2 );
```

### How to overwrite template paths programmatically?

```php
/**
 * Add a new path, for example from the child theme or custom directory
 */
add_filter( 'jpkcom_acf_references_template_paths', function( $paths, $template_name ) {
    array_unshift( $paths, WP_CONTENT_DIR . '/custom-templates/jpkcom-acf-references/' . $template_name );
    return $paths;
}, 10, 2 );
```

```php
/**
 * Last chance to dynamically overwrite template path
 */
add_filter( 'jpkcom_acf_references_final_template', function( $template ) {
    if ( is_singular( 'reference' ) ) {
        return WP_CONTENT_DIR . '/special/single-reference-custom.php';
    }
    return $template;
});
```

### How do plugin updates work?

The plugin uses a secure GitHub-based update system. When a new version is released:

1. WordPress checks `https://jpkcom.github.io/jpkcom-acf-references/plugin_jpkcom-acf-references.json` for updates
2. Update notifications appear in your WordPress admin (Plugins page and Updates page)
3. When you click "Update Now", WordPress downloads the plugin ZIP from GitHub
4. The download is verified using SHA256 checksum for security
5. If the checksum matches, the update proceeds automatically

You can also download releases manually from the [GitHub repository](https://github.com/JPKCom/jpkcom-acf-references/releases).

### Can I filter references by location or customer?

Yes! Use the shortcode attributes:

```
[jpkcom_acf_references_list location="1,3,7" customer="6,8" type="1,5"]
```

Location and customer values are post IDs. You can find them in the admin when editing locations or customers (look at the URL: `post=123`).

### What are reference types and custom filters?

The plugin provides three taxonomy systems for organizing references:

**Reference Type** (reference-type) - Main categorization:
- Project categories: "Web Development", "Design", "Consulting"
- Industries: "Healthcare", "Finance", "Education"
- Technologies: "WordPress", "React", "PHP"

**Filter 1 & Filter 2** (reference-filter-1, reference-filter-2) - Custom dimensions:
- Configure these for your specific needs (e.g., "Project Size", "Technology Stack", "Service Type")
- Give them a name under **References → Options → Filter Names** (since 1.3.0). It is the heading on the reference page and the label in the lists; without a name both show "Filter 1" and "Filter 2". With WPML the names can be translated under String Translation
- Both support hierarchical organization
- Can be displayed and filtered independently

Display them with shortcodes:
```
[jpkcom_acf_references_types]
[jpkcom_acf_references_filter_1]
[jpkcom_acf_references_filter_2]
```

### How does the interactive filtering work?

The interactive filter system provides instant client-side filtering without page reloads:

**Features:**
- Dropdown controls for each taxonomy (type, filter 1, filter 2)
- One term per filter; choosing another one replaces it
- "AND" logic between filters (show only if ALL filters match)
- "Reset all filters" button to clear selections
- "No results" message when no references match
- Works with all three layouts
- The chosen filters are kept in the address bar: they survive a reload, and the address can be shared (since 1.3.0). The address belongs to the attributes of the shortcode: after you change them, an old link shows the complete list. With several filterable lists on a page it keeps the list that was used last

**Example usage:**
```
[jpkcom_acf_references_list show_filters="true" show_filter="0,1,2" reset_button="true" filter_title_0="Type" filter_title_1="Category" filter_title_2="Tech" layout="cards"]
```

**How it works technically:**
- All references load on initial page load
- Each reference has `data-*` attributes with taxonomy term IDs
- JavaScript shows/hides items based on selected filters
- No AJAX calls needed - instant filtering
- Accessible with ARIA labels and keyboard navigation

### What's the difference between the three layouts?

The `layout` attribute controls how references are displayed:

**List Layout** (`layout="list"`, default):
- Compact view with title, date, type, customer and location
- Uses `templates/shortcodes/partials/list-items.php`
- Good for text-heavy reference lists
- No images and no short description
- Best for dense content with lots of references

**Cards Layout** (`layout="cards"`):
- Grid-based card display with larger images (16:9 format)
- Uses `templates/shortcodes/partials/list-cards.php`
- Better for visual portfolios
- Shows featured image, title, type, customer, and location
- Responsive grid (adjusts to screen size)
- Hover zoom effect on images (respects `prefers-reduced-motion`)

**Images Layout** (`layout="images"`):
- Full-bleed image overlay cards (4:3 format)
- Uses `templates/shortcodes/partials/list-images.php`
- Best for image-heavy portfolios and galleries
- Title and button overlaid on image
- No borders, no gaps between cards
- Dramatic hover zoom effect (respects `prefers-reduced-motion`)

All layouts support:
- Featured references (special CSS class)
- All filter controls with smooth animated transitions
- Custom styling via `class` and `style` attributes
- Accessibility features (ARIA labels, keyboard navigation)

### How do I use the shortcode generator?

Navigate to **References → Shortcodes** in your WordPress admin to access the interactive shortcode generator:

**Features:**
- Visual form with all available options
- Live shortcode preview
- One-click copy to clipboard
- Explanations for each attribute
- Example values for all fields

**Steps:**
1. Select your desired layout (list, cards, or images)
2. Set number of references to display
3. Choose sort order (ascending or descending)
4. Enable filters if needed and select which ones to show
5. Add pre-filtering by type, filter 1, filter 2, customer, or location (comma-separated IDs)
6. Click "Generate Shortcode" to see the result
7. Click "Copy to Clipboard" to copy the shortcode
8. Paste it into any page or post

### How do I disable the reference archive page?

If you don't want visitors to access `/references/`, you can redirect them:

1. Go to **References → Options** in WordPress admin
2. Check **"Disable Reference Archive"**
3. Optionally enter a custom redirect URL (defaults to homepage)
4. Click **"Save Changes"**

When enabled:
- Visitors accessing `/references/` are redirected (HTTP 307)
- Single reference pages remain accessible at `/reference/post-slug/`
- "Back to overview" and the breadcrumb on these pages link to your custom redirect URL. Without one they are left out (since 1.3.0)
- Useful if you only want references displayed via shortcodes

### How do image galleries work?

References can have image galleries with a professional lightbox modal:

**Features:**
- Thumbnail grid (200×200px square thumbnails)
- Lightbox modal on click (1400px width images)
- Previous/Next navigation buttons
- Keyboard navigation (arrow keys, Escape to close)
- Image counter (e.g., "Image 3 of 8")
- Responsive and accessible
- Gallery appears on single reference pages automatically

**To add a gallery:**
1. Edit a reference in WordPress admin
2. Scroll to the "Image Gallery" field (ACF Gallery field)
3. Click "Add to gallery" and select/upload images
4. Drag to reorder images
5. Save the reference

The gallery will automatically display on the single reference page with thumbnails and lightbox functionality.

### How do filter animations work?

The plugin includes smooth CSS animations when filtering references:

**Animation behavior:**
- **Fade-out**: Items slide up slightly and fade to transparent (0.3s)
- **Fade-in**: Items slide down and fade to visible (0.3s)
- **Respects accessibility**: Animations are disabled if user has `prefers-reduced-motion` enabled
- **No jQuery needed**: Pure CSS transitions with JavaScript state management

**For users with motion preferences:**
- `prefers-reduced-motion: no-preference` → Smooth animations
- `prefers-reduced-motion: reduce` → Instant show/hide (no animation)

This ensures the filtering is both visually engaging and accessible to all users.

## Installation

### Prerequisites

Before installing this plugin, ensure you have:
- WordPress 7.0 or higher
- PHP 8.3 or higher
- [Advanced Custom Fields Pro](https://www.advancedcustomfields.com/) 6.8.11 or higher (6.8.13.1 or higher on WordPress 7.2+) installed and activated
- [ACF Quick Edit Fields](https://wordpress.org/plugins/acf-quickedit-fields/) installed and activated

### Method 1: Upload via WordPress Admin (Recommended)

1. Download the latest release ZIP file from the [GitHub Releases page](https://github.com/JPKCom/jpkcom-acf-references/releases)
2. In your WordPress admin panel, navigate to **Plugins → Add New**
3. Click the **Upload Plugin** button at the top of the page
4. Click **Choose File** and select the downloaded `jpkcom-acf-references.zip` file
5. Click **Install Now** and wait for the upload to complete
6. Click **Activate Plugin** to enable the plugin immediately

### Method 2: Manual Installation via FTP/SFTP

1. Download the latest release ZIP file from the [GitHub Releases page](https://github.com/JPKCom/jpkcom-acf-references/releases)
2. Extract the ZIP file on your local computer
3. Using an FTP/SFTP client, upload the extracted `jpkcom-acf-references` folder to `/wp-content/plugins/`
4. In your WordPress admin panel, navigate to **Plugins**
5. Find "JPKCom ACF References" in the list and click **Activate**

### Method 3: GitHub Clone (For Developers)

```bash
cd /path/to/wordpress/wp-content/plugins/
git clone https://github.com/JPKCom/jpkcom-acf-references.git
```

Then activate the plugin in the WordPress admin panel.

### Post-Installation Steps

1. **Verify Dependencies**: Go to **Plugins** and ensure ACF Pro and ACF Quick Edit Fields are active
2. **Check Custom Post Types**: You should now see **References**, **Locations**, and **Customers** in your admin menu
3. **Explore Admin Pages**:
   - Visit **References → Shortcodes** to use the shortcode generator
   - Visit **References → Options** to configure archive redirect settings
4. **Create Test Content**:
   - Create a location: **Locations → Add New**
   - Create a customer: **Customers → Add New**
   - Create a reference: **References → Add New** (assign the location and customer, add images to gallery)
5. **View Frontend**: Visit `/references/` on your site to see the reference archive
6. **Test Shortcode**: Use the shortcode generator to create a filtered list and paste it into a test page
7. **Add to Navigation** (Optional): Add the reference archive to your site menu via **Appearance → Menus**

### Automatic Updates

Once installed, the plugin will automatically check for updates from GitHub. Update notifications will appear in:
- **Dashboard → Updates**
- **Plugins** page (update notice below plugin name)

Simply click **Update Now** to install the latest version securely with SHA256 checksum verification.

### Multisite Installation

This plugin is **network-compatible**. To install on a multisite network:

1. Follow Method 1 or 2 above
2. Go to **Network Admin → Plugins**
3. Click **Network Activate** to enable on all sites, or activate individually per site

Each site adds the addresses of the reference pages by itself on its next visit (since 1.3.0). If something else on the site
removes them again, the plugin tries once a day.

### Troubleshooting Installation

**Issue: Plugin fails to activate**
- Ensure PHP 8.3+ and WordPress 7.0+ requirements are met
- Check that ACF Pro is installed and activated first

**Issue: No References menu in admin**
- Verify the plugin is activated (not just installed)
- Check for PHP errors in **Tools → Site Health → Info → Server**

**Issue: Templates not displaying correctly**
- Ensure your theme supports Bootstrap 5 markup, or customize the templates
- Enable `WP_DEBUG` to load debug templates for troubleshooting

**Issue: Interactive filters not working**
- Verify that JavaScript is enabled in the browser
- Check browser console for JavaScript errors
- Ensure Bootstrap 5 JavaScript is loaded (required for dropdown functionality)
- Confirm that `show_filters="true"` attribute is set in the shortcode

**Issue: Filter dropdowns appear empty**
- Verify that taxonomy terms are assigned to references
- Check that references are published (not draft)
- Ensure the correct taxonomy slug is used
- Confirm `show_filter` attribute includes the correct filter indexes (0, 1, or 2)


## Changelog

### 1.3.0 (unreleased)
* Security: the password of a password-protected reference now protects its fields and its images. Until now WordPress asked for the password only in place of the content: short description, gallery, customer, location, year and the featured image were shown to everybody, on the reference page as well as in the archive and in the lists, and a reference with an external address sent visitors there. Without the password a visitor now sees the title and the password form, and in lists the title and the date only. This also works in themes that have their own copies of the templates. Protected customers and locations hide their details in the same way. The image files themselves are not protected: their address opens them without a password, as for every uploaded file. If your site has password-protected references, please update
* Changed: on the website editors and administrators need the password of a protected reference too, as for every other WordPress post. Nothing changes in the WordPress admin area
* Changed: customers and locations that are not published no longer appear on the website. Until now a customer or location that was a draft, private, pending or scheduled was still shown on every reference linked to it. **If a customer or location is missing after the update, it is not published: open it and publish it.** The link is not lost, and nothing changes in the editor
* Changed: the page of an entry in the embed format (`/embed/`, which other websites show as a preview) is WordPress' own small card again. Until now it contained the complete reference page
* Changed: the `jpkcom_acf_references_final_template` filter now also runs for the single and archive pages of this plugin, as the README always described. Until now it was skipped exactly there. **If your site contains code for this filter that never had an effect, check it before you update**
* Changed: an expired reference no longer appears in the sitemaps (WordPress, Rank Math, Yoast SEO), in the search of your website or in the previous/next links. Until now these led visitors to a page that only redirects to the archive. WordPress' REST API still returns it, because the editor needs it there
* Changed: an expired reference with an external address now leads to the archive, like every other expired reference. Until now it still sent visitors to the external address
* Changed: when the archive is disabled, "Back to overview" and the breadcrumb on reference pages lead to the redirect URL from the options. Without one the link is left out. Until now both led to the disabled archive
* Changed: a list of references inside a short description is no longer shown inside the cards of `layout="cards"`, which print that description. Such a list called itself without end and took the archive, the lists and the reference page down with a memory error
* Changed: a reference whose external address is an e-mail address or a phone number (`mailto:`, `tel:`) shows its page. Until now it sent visitors to an address on your website that does not exist
* Changed: for the abilities, password-protected references do not exist any more: they are left out of totals, counts, filters and search. Until now a logged-in user could find out through the search which words a protected reference contains. A customer or location that is not published or has a password is answered like an ID that does not exist. Relative external addresses are returned complete, and `archive_url` is empty when the archive is disabled
* Added: names for the two free filters under **References → Options → Filter Names**. They replace the headings "Filter 1" and "Filter 2" on the reference pages and the labels in the lists. Without a name nothing changes
* Fixed: the filters chosen in a list were lost on reload and in shared links, although the address contained them. Clearing the filters also removed everything after the `?` from the address, for example the language. If your theme has its own copy of `shortcodes/list.php`, take over the new ID (`$list_id`) from the plugin's file; until then the copy behaves as before
* Fixed: screen readers announced the filters in English on websites in other languages, and the filter menus had no name
* Fixed: without ACF Pro the reference pages, the archive and pages with the list shortcode stopped with an error. The pages now use your theme's template and the shortcode prints nothing
* Fixed: with `WP_DEBUG` switched on, parts of the pages were missing: templates of your theme that load the plugin's partials stayed empty there, and the shortcodes used a reduced layout or showed nothing
* Fixed: on a multisite network the reference pages of all sites but one answered 404 after the network activation, until somebody saved the permalinks on each site. Every site now repairs this itself, also sites that have been affected for a long time
* Fixed: with WPML, finishing a translation copied hidden data of other plugins from the original into the translation, for example its SEO title, and could damage it. Only the field keys of ACF are copied now. Data that was copied before stays as it is
* Fixed: `jpkcom_render_acf_fields()` stopped the page with an error for fields that return terms, posts or users. It now shows their names
* Removed: the function `acf_get_field_label()`, whose name belongs to ACF. The plugin never used it; use `jpkcom_get_acf_field_label()`
* Added: a notice on the Plugins and Updates screens when ACF Pro is older than 6.8.11, or older than 6.8.13.1 on WordPress 7.2. Older versions let authors link entries they are not allowed to edit, and on WordPress 7.2 they permanently damage links in text fields when an entry is saved. The plugin itself keeps working
* Docs: ACF Pro 6.8.11 and WordPress 7.0 are named as the minimum; the example for template parts with `get_template_part()` is gone, because that function never found the plugin's own files. The descriptions of the filters (one term per filter), of the list layout (no images, no description) and of the address of a reference (`/reference/…`) are corrected
* Fixed: every JPKCom plugin looked up the address of the update server on every page view. That normally takes milliseconds, but while the name service (DNS) of the server did not answer, each plugin delayed every page by up to ten seconds. The lookup now only happens when updates are actually requested (updater 1.5.2)
* Fixed: after a failed request to the update server, "View details" and a clicked update of a JPKCom plugin were refused for up to an hour with a message about a failed security verification, and `wp plugin update <plugin>` answered "already updated". All three now ask the server again, and say that the update information is not available if that is the reason; `wp plugin update <plugin>` then ends with an error (exit code 1) instead of success. The checksum check of every package is unchanged
* Added: "Check again" on the Updates screen now also asks for new versions of the JPKCom plugins. Until now a new release could take up to 30 hours to appear there

### 1.2.5
* Fixed: after activating the plugin the reference pages (single references, the archive, locations and customers) answered 404 until the permalinks were saved by hand: nothing rebuilt the rewrite rules once the post types were registered (measured on WordPress 7.2-RC6 with WP-CLI 2.12 and 3.0.1; not new in 7.2). The activation now has them rebuilt once on the next request, when every post type and taxonomy is registered, and the deactivation removes the plugin's post types and taxonomies before rebuilding, so their rules no longer stay behind. Requests that arrive in parallel right after the activation get the new rules too: they each rebuild them until the first request has written them, and a WordPress quirk that left such a request on the old rules (its option cache is not refreshed when another request has just written the same rules) is handled. Measured: 31 of 40 parallel first requests answered 404 without this, 0 of 40 with it
* Added: on WordPress 7.2 the abilities declare the capability they need (`read`, or what the `jpkcom_acf_references_ability_capability` filter returns) as `required_capabilities`. WordPress checks it before the permission check of each ability, which stays as it is, and the abilities list over REST with `has_required_capabilities=true` shows each user only the abilities they may run. Nothing changes on WordPress 7.0 and 7.1
* Fixed: a JPKCom plugin installed as a Git worktree or submodule, where `.git` is a file rather than a folder, is now recognised as a version-control checkout and is no longer offered the release package, which would have replaced the working tree. WordPress 7.2's own automatic updater checks the same way (updater 1.5.1)
* Changed: `Tested up to` raised to WordPress 7.2 (tested against 7.2-RC6), and tested with WP-CLI 3.0.1

### 1.2.4
* Added: updates for inactive JPKCom plugins. WordPress never runs the code of a deactivated plugin, so its own updater never ran and it was never offered an update. Every JPKCom plugin now ships updater 1.5.0; one copy answers for all installed JPKCom plugins, active or not, with the update row, the icon and "View details". The SHA-256 check applies to an inactive plugin exactly as to an active one. On multisite, at least one JPKCom plugin must be network-active or active on the main site
* Security: the stored list of plugin updates no longer contains JPKCom download URLs; they are added back only while a JPKCom updater is loaded, so a request without one cannot install an unverified package. The checksum check now also verifies a package another plugin supplied instead of accepting it, and recognises every GitHub address of a release file
* Changed: plugins installed as a Git (or other version-control) checkout or in a renamed folder are told about a new release but never updated automatically, because an update would delete the checkout or the renamed folder. Update information is fetched only for users who can update plugins, in WordPress's update cron and in WP-CLI, never for anonymous visitors

### 1.2.3
* Added: a plugin icon. The update manifest now points WordPress to the JPKCom logo, so the Updates screen (Dashboard → Updates) shows it next to this plugin instead of the generic pattern wordpress.org generates from the slug

### 1.2.2
* Security: the plugin header now carries `Update URI: https://github.com/JPKCom/jpkcom-acf-references`. Without it, WordPress also asks wordpress.org for updates under this plugin's slug, so a same-named plugin published there with a higher version would be offered as an update of this one. With the header, wordpress.org answers nothing for this plugin and updates come only from this repository
* Changed: the updater keeps its manifest cache, its failure marker and its fetch lock in site transients. On multisite the network now fetches the manifest once instead of once per site; on a single site nothing changes. The old per-site entries expire on their own within a day
* Changed: the release workflow downloads phpDocumentor from a fixed GitHub release and verifies its SHA-256 before running it, instead of executing whatever phpdoc.org serves that day. No effect on the shipped plugin

### 1.2.1

* Fixed: two 1.2.0 release notes described `includes/references-data.php` as the single home of the visibility rule — one of them saying the abilities apply the shortcode's rule "not a copy of it". That is not what shipped. `jpkcom_acf_references_build_reference_query_args()` is called from `includes/abilities.php` and from nowhere else, while `includes/shortcodes.php` still assembles the same clauses inline. The two agree, and that was verified by comparing the generated SQL and the returned post IDs — but agreeing is not sharing, and two implementations can drift apart the moment either is edited. The claim mattered because it was the reason to trust that the abilities cannot disagree with the site's own listing; that trust now rests on a measurement rather than on a shared function. Both notes have been corrected and marked, and the developer documentation now records that a change to the rule has to be made in both files until the shortcode is moved over. No behaviour is affected

### 1.2.0
* Added: three read-only WordPress Abilities — `jpkcom-acf-references/list-filters`, `jpkcom-acf-references/query-references` and `jpkcom-acf-references/get-reference` — so AI assistants, MCP clients and REST automation can read your references as structured data instead of scraping the page. They are on by default for logged-in users with the `read` capability and can be switched off entirely with `define( 'JPKCOM_ACFREFERENCES_ABILITIES', false )`
* Added: the abilities return only references your site's own listing shows, and they apply the same visibility rule the `[jpkcom_acf_references_list]` shortcode applies. The short description and the image gallery are returned **only** for a reference whose page a visitor could actually open: one that redirects to an external URL and one whose expiry date has passed both have no public detail page, so those fields are withheld and the reason is stated in the answer. **This entry as originally published added "not a copy of it" about the shared rule. That was wrong — there are two implementations; see 1.2.1**
* Added: `includes/references-data.php`, which holds the visibility rule and the projection of a reference into plain data for the abilities. The shortcode returns exactly what it returned previously — verified by comparing the generated SQL and the returned post IDs before and after the change. **This entry as originally published read as though the rule had moved out of the shortcode. It did not; see 1.2.1**
* Added: `jpkcom_acf_references_ability_meta` and `jpkcom_acf_references_ability_capability` filters, so a site can change which abilities are exposed and who may run them
* Changed: WordPress 7.0 is now the minimum. Up to 6.9 an unexpected error inside an ability callback ended the whole request with a blank page instead of a readable message. From 7.0 WordPress catches it itself
* Note: filtering by a value that does not exist on this site returns **no** references and names the value under `unknown`, rather than quietly returning everything. A filter that is partly recognisable still narrows by the part that was

### 1.1.3
* Changed: the update manifest generator now defaults a missing `Network:` header to false instead of true, matching WordPress' own default. No change for this plugin, which declares `Network: true` explicitly
* CI: the lint and guard workflow now also runs on pushes to `main`. It only covered pull requests, so a direct push with bypass rights skipped every check
* Changed: comments, workflow step names and CI output across the repository are now English throughout, and the developer notes in `CLAUDE.md` were translated and trimmed. No effect on the shipped plugin

### 1.1.2
* Changed: `Tested up to` raised to WordPress 7.1
* Changed: the bundled updater's runtime floor now matches the plugin's own minimum. It bailed out below WordPress 6.8 while the plugin header has required 6.9 for several releases, so the check could never fire on a supported installation
* Docs: the remaining "WordPress 6.8" requirement statements now say 6.9, matching the plugin header
* CI: the release manifest's fallback values for `requires` and `tested` now say 6.9 and 7.1. They only apply when the README metadata cannot be read, but a stale fallback would have published a minimum the plugin no longer supports

### 1.1.1
* Changed: the plugin banners (`assets/banner-1544x500.avif`, `assets/banner-772x250.avif`) are now a plain `#3c4955` surface with no lettering

### 1.1.0
* Changed: the three taxonomy filters of the list shortcode use `tax_query` instead of `meta_query` with `LIKE` over the serialised ACF values. A leading wildcard cannot use an index, so each clause scanned every meta row for that key; the term relations ACF already writes are indexed. Verified against real data: identical results in all 14 filter combinations tested
* Fixed: on a multilingual site (WPML) the filter returned nothing in every secondary language. A shortcode carries the default-language term ID, the old clause searched for it in translations whose meta holds the translated ID, and found nothing. Measured: 0 results before, 6 after
* Fixed: `tools/check-term-sync.php` could not run at all. A `declare(strict_types=1)` sat halfway down the file, and `wp eval-file` evaluates the contents — so the documented invocation ended in a fatal error every time
* Fixed: the same script reported every translated post as drifted, because it compared raw meta against `wp_get_object_terms()`, which WPML rewrites to the current language
* Changed: non-numeric values in `type`, `filter_1` and `filter_2` now produce no filter rather than one that matches nothing

### 1.0.9
* **Fixed:** reference expiry was compared against the UTC date. WordPress sets the PHP timezone to UTC, so `date( 'Y-m-d' )` returns the UTC day and expired references stayed visible for the length of the site's UTC offset after local midnight (1–2 hours for Europe/Berlin). All three comparison sites now use `current_time( 'Y-m-d' )`
* **Fixed:** the single-reference redirect checked `current_user_can( 'administrator' )`, passing a role name where a capability belongs. That works only because the role is a key in the capability array, bypassing `map_meta_cap` and missing differently named roles with the same rights. Now checks `manage_options`, consistent with the sibling handlers in the same file
* **Added:** `tools/check-term-sync.php` — a read-only checker that reports whether the serialised ACF meta values and the real taxonomy term assignments agree. Required groundwork before the shortcode filters can move from unindexed `meta_query` + `LIKE` to indexed `tax_query`
* **Added:** `tests/test-conventions.php` — regression guards so neither the UTC date form nor a role-as-capability check can return unnoticed. Run in CI on every pull request

### 1.0.8
* Security: update packages are now verified *before* installation — the verified file is handed to WordPress instead of being downloaded a second time, so the bytes that were checked are the bytes that get installed
* Security: a missing or unfetchable SHA-256 checksum now aborts the update instead of installing unverified code (previously it silently skipped verification)
* Security: pinned every GitHub Action to a full commit SHA and added Dependabot with a 7-day cooldown, so a moved tag can no longer change the release build
* Security: tightened which download the updater claims, so sibling plugins cannot match each other's package
* Fixed: `sprintf()` calls in the updater bound named arguments to a variadic parameter, which raises `ArgumentCountError` on PHP 8.3
* Fixed: the "View Details" modal could fail with a `TypeError` when the manifest omitted `requires_plugins`
* Performance: a failed manifest fetch is now cached for an hour instead of being retried on every admin request
* Added: CI workflow on every pull request (PHP lint, named-argument check, YAML validation, action-pinning guard)
* Housekeeping: removed an unused `messages.mo` from the release package

### 1.0.7
* Fixed a leftover duplicate logo call in the reference customer partial that passed the ACF field array where an attachment ID is expected, which could render an unrelated image before every customer logo

### 1.0.6
* Raised the minimum WordPress version to 6.9 and "Tested up to" to WordPress 7.0
* Switched license metadata to the SPDX identifier `GPL-2.0-or-later` with the HTTPS license URI

### 1.0.5
* Security: updater prefers an exact match against the manifest `download_url` over the slug heuristic, so a tampered manifest can no longer bypass the checksum gate
* Security: timing-safe checksum comparison (`hash_equals()`) with an `is_string()` guard against `hash_file()` failures
* Security: manifest fetch via `wp_safe_remote_get()` (SSRF defense-in-depth)
* Fixed PHP warning and missing contributor names in the plugin detail popup (`display_name` now provided)
* Fixed PHP warning/deprecation on `wp plugin list` by completing the `no_update` transient entry (`new_version`, `package`, `tested`, `requires_php`)

### 1.0.4
* Fixed pagination layout not wrapping on small screens or with long post titles
* Pagination items now use `flex-wrap` and consistent `page-link` styling
* Previous/next links are hidden when no adjacent post exists
* Improved output escaping across all templates: `__()` → `esc_html__()`, `get_the_title()` → `esc_html()`, `get_field()` → `esc_html()`, `get_the_date()` → `esc_attr()`, `get_post_type_archive_link()` → `esc_url()`

### 1.0.3
* Fixed updater checksum verification failing on manual ZIP uploads (local file paths mistaken for URLs)
* Fixed release ZIP missing top-level directory, causing WordPress to not recognize plugin updates

### 1.0.2
* Added check for "SitePress" class

### 1.0.1
* Fix for incorrect database content caused by WPML

### 1.0.0
* Initial Release
