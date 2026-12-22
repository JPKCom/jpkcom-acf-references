<?php
/**
 * Template loader with override hierarchy
 *
 * Handles template loading for single and archive views with support for:
 * - Theme overrides (child/parent)
 * - MU plugin overrides
 * - Debug templates (when WP_DEBUG is enabled)
 * - Template partials loading
 *
 * @package   JPKCom_ACF_References
 * @since     1.0.0
 */

declare(strict_types=1);

if ( ! defined( constant_name: 'ABSPATH' ) ) {
    exit;
}

/**
 * Locate template file with override support
 *
 * Searches for template files in this priority order:
 * 1. Child Theme: /wp-content/themes/your-child-theme/jpkcom-acf-references/
 * 2. Parent Theme: /wp-content/themes/your-theme/jpkcom-acf-references/
 * 3. MU plugin override: /wp-content/mu-plugins/jpkcom-acf-references-overrides/templates/
 * 4. Plugin itself, only if WP_DEBUG: /wp-content/plugins/jpkcom-acf-references/debug-templates/
 * 5. Plugin itself: /wp-content/plugins/jpkcom-acf-references/templates/
 *
 * @since 1.0.0
 *
 * @param string $template_name Template filename (e.g., 'single-reference.php' or 'partials/reference/customer.php').
 * @return string|false Full path to template file if found, false otherwise.
 */
function jpkcom_acf_references_locate_template( string $template_name ): string|false {

    $search_paths = [
        trailingslashit( get_stylesheet_directory() ) . 'jpkcom-acf-references/' . $template_name,
        trailingslashit( get_template_directory() ) . 'jpkcom-acf-references/' . $template_name,
        trailingslashit( WPMU_PLUGIN_DIR ) . 'jpkcom-acf-references-overrides/templates/' . $template_name,
    ];

    /**
     * Filter template search paths
     *
     * Allows developers to add custom template locations.
     *
     * @since 1.0.0
     *
     * @param string[] $search_paths  Array of paths to search.
     * @param string   $template_name Template filename being searched.
     */
    $search_paths = apply_filters( 'jpkcom_acf_references_template_paths', $search_paths, $template_name );

    // Search in Child/Parent-Theme or MU-Plugin
    foreach ( $search_paths as $path ) {

        if ( file_exists( filename: $path ) ) {

            return $path;

        }

    }

    // Fallback: Plugin path. debug-templates/ holds only the single and archive
    // templates, so everything else comes from templates/ with WP_DEBUG too.
    $folders = ( defined( constant_name: 'WP_DEBUG' ) && WP_DEBUG ) ? [ 'debug-templates/', 'templates/' ] : [ 'templates/' ];

    foreach ( $folders as $folder ) {

        $plugin_template = trailingslashit( JPKCOM_ACFREFERENCES_PLUGIN_PATH ) . $folder . $template_name;

        if ( file_exists( filename: $plugin_template ) ) {

            return $plugin_template;

        }

    }

    return false;

}


/**
 * Template loader for singular and archive templates
 *
 * Intercepts WordPress template_include filter and loads custom templates
 * for reference, reference_customer, and reference_location post types (single and archive views).
 * The embed view (/embed/) stays with WordPress, which has its own template for it.
 * So does everything while ACF is not active: the plugin's templates need its fields.
 *
 * @since 1.0.0
 *
 * @param string $template Default template path from WordPress.
 * @return string Template path to use (plugin template or default).
 */
function jpkcom_acf_references_template_include( string $template ): string {

    if ( is_embed() || ! function_exists( function: 'get_field' ) ) {

        return $template;

    }

    // Handle single templates for custom post types
    if ( is_singular( [ 'reference', 'reference_customer', 'reference_location' ] ) ) {

        $post_type = get_post_type();

        if ( $post_type ) {

            $single_template = jpkcom_acf_references_locate_template( template_name: "single-{$post_type}.php" );

            if ( $single_template ) {

                $template = $single_template;

            }

        }

    }

    // Handle archive templates
    $archive_post_types = [ 'reference', 'reference_customer', 'reference_location' ];

    foreach ( $archive_post_types as $type ) {

        if ( is_post_type_archive( $type ) ) {

            $archive_template = jpkcom_acf_references_locate_template( template_name: "archive-{$type}.php" );

            if ( $archive_template ) {

                $template = $archive_template;

            }

        }

    }

    /**
     * Filter final template path before returning
     *
     * Last-chance filter to modify or override the template. Runs on every page
     * except embeds.
     *
     * @since 1.0.0
     * @since 1.3.0 Also runs for the plugin's own single and archive templates.
     *
     * @param string $template Template path to be used.
     */
    $template = apply_filters( 'jpkcom_acf_references_final_template', $template );

    return $template;

}
add_filter( 'template_include', 'jpkcom_acf_references_template_include', 20 );


if ( ! function_exists( function: 'jpkcom_acf_references_get_template_part' ) ) {
    /**
     * Load partial templates with full override support
     *
     * Similar to WordPress get_template_part() but uses the plugin's
     * template hierarchy system. Useful for loading reusable template partials.
     *
     * Example usage:
     *   jpkcom_acf_references_get_template_part('partials/reference/customer');
     *   jpkcom_acf_references_get_template_part('partials/reference/customer', 'detailed');
     *   jpkcom_acf_references_get_template_part('partials/reference/modal', '', ['data' => $data]);
     *
     * @since 1.0.0
     *
     * @param string $slug Template slug (e.g., 'partials/reference/customer').
     * @param string $name Optional. Template name/variation (e.g., 'alternative'). Default empty.
     * @param array $args Optional. Array of variables to pass to the template. Default empty.
     * @return void
     */
    function jpkcom_acf_references_get_template_part( string $slug, string $name = '', array $args = [] ): void {

        if ( ! function_exists( function: 'get_field' ) ) {

            return;

        }

        // A reference behind a password: its partials would only print empty labels.
        // The password form comes from the single template, see password-protection.php.
        if ( str_starts_with( haystack: $slug, needle: 'partials/reference/' ) && post_password_required() ) {

            return;

        }

        $template_name = $slug . ( $name ? '-' . $name : '' ) . '.php';
        $template_path = jpkcom_acf_references_locate_template( template_name: $template_name );

        if ( $template_path && file_exists( filename: $template_path ) ) {

            // Make $args available to the template
            if ( ! empty( $args ) ) {
                extract( $args, EXTR_SKIP );
            }

            include $template_path;

        } elseif ( defined( constant_name: 'WP_DEBUG' ) && WP_DEBUG ) {

            error_log( message: "[jpkcom_acf_references] Template not found: {$template_name}" );

        }

    }

}
