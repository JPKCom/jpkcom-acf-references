<?php
/**
 * What visitors get to see of expired references, external addresses and the overview
 *
 * An expired reference is gone for visitors: its page redirects to the archive, and
 * the archive and the list shortcode leave it out. The sitemaps, the site search and
 * the previous/next links still named it. This file leaves it out there too and holds
 * the small rules that templates, redirects and abilities share.
 *
 * Loaded directly by the main file, not through jpkcom_acfreferences_locate_file():
 * modules and templates that a theme may replace one by one all call these functions.
 *
 * @package   JPKCom_ACF_References
 * @since     1.3.0
 */

declare(strict_types=1);

if ( ! defined( constant_name: 'ABSPATH' ) ) {
    exit;
}


/**
 * SQL condition that leaves out expired references
 *
 * The same answer as the redirect of the single page: only a readable date before
 * today counts. ACF stores '' for a date that was cleared, and MariaDB casts '' to
 * 0000-00-00, so it is excluded explicitly. NOT EXISTS instead of the meta_query of
 * the listing rule: that one also demands a reference_featured row, without which a
 * reference is not listed but its page works.
 *
 * @since 1.3.0
 *
 * @param string $posts Name or alias of the posts table in the query.
 * @return string Condition, starting with AND.
 */
function jpkcom_acf_references_not_expired_sql( string $posts ): string {

    global $wpdb;

    // Site timezone, not UTC - see shortcodes.php for the rationale.
    return $wpdb->prepare(
        " AND ( {$posts}.post_type <> 'reference' OR NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} AS jpkcom_expiry"
        . " WHERE jpkcom_expiry.post_id = {$posts}.ID AND jpkcom_expiry.meta_key = 'reference_expiry_date'"
        . " AND jpkcom_expiry.meta_value <> '' AND CAST( jpkcom_expiry.meta_value AS DATE ) < %s ) )",
        current_time( 'Y-m-d' )
    );

}


/**
 * Add the condition to every WP_Query that asks for it
 *
 * @since 1.3.0
 *
 * @param string   $where SQL conditions.
 * @param WP_Query $query The query.
 * @return string SQL conditions.
 */
function jpkcom_acf_references_expired_where( string $where, WP_Query $query ): string {

    global $wpdb;

    return $query->get( 'jpkcom_acf_references_skip_expired' ) ? $where . jpkcom_acf_references_not_expired_sql( posts: $wpdb->posts ) : $where;

}
add_filter( 'posts_where', 'jpkcom_acf_references_expired_where', 10, 2 );


/**
 * Leave expired references out of the site search
 *
 * Only the main query of the website. wp-admin and the REST API keep finding
 * them, because editors work with both. The archive has its own rule in archive.php.
 *
 * @since 1.3.0
 *
 * @param WP_Query $query The query.
 * @return void
 */
function jpkcom_acf_references_skip_expired_in_search( WP_Query $query ): void {

    if ( ! is_admin() && $query->is_main_query() && $query->is_search() ) {

        $query->set( 'jpkcom_acf_references_skip_expired', true );

    }

}
add_action( 'pre_get_posts', 'jpkcom_acf_references_skip_expired_in_search' );


/**
 * Leave expired references out of WordPress' own sitemap
 *
 * @since 1.3.0
 *
 * @param array  $args      WP_Query arguments.
 * @param string $post_type Post type of the sitemap.
 * @return array WP_Query arguments.
 */
function jpkcom_acf_references_skip_expired_in_sitemap( array $args, string $post_type ): array {

    if ( $post_type === 'reference' ) {

        $args['jpkcom_acf_references_skip_expired'] = true;

    }

    return $args;

}
add_filter( 'wp_sitemaps_posts_query_args', 'jpkcom_acf_references_skip_expired_in_sitemap', 10, 2 );


/**
 * Leave expired references out of the sitemaps of Rank Math
 *
 * @since 1.3.0
 *
 * @param mixed $where     SQL conditions.
 * @param mixed $post_type Post type of the sitemap.
 * @return mixed SQL conditions.
 */
function jpkcom_acf_references_rank_math_where( mixed $where, mixed $post_type ): mixed {

    return $post_type === 'reference' ? $where . jpkcom_acf_references_not_expired_sql( posts: 'p' ) : $where;

}
add_filter( 'rank_math/sitemap/get_posts/where', 'jpkcom_acf_references_rank_math_where', 10, 2 );
add_filter( 'rank_math/sitemap/post_count/where', 'jpkcom_acf_references_rank_math_where', 10, 2 );
add_filter( 'rank_math/html_sitemap/get_posts/where', 'jpkcom_acf_references_rank_math_where', 10, 2 );


/**
 * Renew Rank Math's stored sitemap of the references once a day
 *
 * Rank Math keeps a sitemap until a reference is saved. A reference expires
 * without being saved. Rank Math asks this filter before it reads the stored file.
 *
 * @since 1.3.0
 *
 * @param mixed $enabled Whether Rank Math stores its sitemaps.
 * @return mixed The given value.
 */
function jpkcom_acf_references_renew_rank_math_sitemap( mixed $enabled ): mixed {

    $today = current_time( 'Y-m-d' );

    if ( $enabled && is_callable( [ 'RankMath\Sitemap\Cache', 'invalidate_storage' ] ) && get_option( 'jpkcom_acf_references_sitemap_day' ) !== $today ) {

        update_option( 'jpkcom_acf_references_sitemap_day', $today, false );

        \RankMath\Sitemap\Cache::invalidate_storage( 'reference' );

    }

    return $enabled;

}
add_filter( 'rank_math/sitemap/enable_caching', 'jpkcom_acf_references_renew_rank_math_sitemap' );


/**
 * Leave expired references out of the sitemap of Yoast SEO
 *
 * @since 1.3.0
 *
 * @param mixed $where     SQL conditions, or false for none.
 * @param mixed $post_type Post type of the sitemap.
 * @return mixed SQL conditions.
 */
function jpkcom_acf_references_yoast_where( mixed $where, mixed $post_type ): mixed {

    global $wpdb;

    return $post_type === 'reference' ? $where . jpkcom_acf_references_not_expired_sql( posts: $wpdb->posts ) : $where;

}
add_filter( 'wpseo_posts_where', 'jpkcom_acf_references_yoast_where', 10, 2 );
add_filter( 'wpseo_typecount_where', 'jpkcom_acf_references_yoast_where', 10, 2 );


/**
 * Skip expired references in the previous and next links
 *
 * @since 1.3.0
 *
 * @param string  $where          SQL conditions; the posts table is p.
 * @param bool    $in_same_term   Unused.
 * @param mixed   $excluded_terms Unused.
 * @param string  $taxonomy       Unused.
 * @param WP_Post $post           The post whose neighbour is looked up.
 * @return string SQL conditions.
 */
function jpkcom_acf_references_skip_expired_neighbour( string $where, mixed $in_same_term, mixed $excluded_terms, mixed $taxonomy, mixed $post ): string {

    return $post instanceof WP_Post && $post->post_type === 'reference' ? $where . jpkcom_acf_references_not_expired_sql( posts: 'p' ) : $where;

}
add_filter( 'get_previous_post_where', 'jpkcom_acf_references_skip_expired_neighbour', 10, 5 );
add_filter( 'get_next_post_where', 'jpkcom_acf_references_skip_expired_neighbour', 10, 5 );


/**
 * The complete address a reference redirects to
 *
 * Editors may enter a path of their own site ("/contact/"). Addresses that no
 * browser follows in a redirect (mailto:, tel:) do not count: the page is shown.
 *
 * @since 1.3.0
 *
 * @param mixed $link Value of the link field reference_url.
 * @return string Complete address, or an empty string when the reference does not redirect.
 */
function jpkcom_acf_references_external_url( mixed $link ): string {

    $url = is_array( value: $link ) ? trim( string: (string) ( $link['url'] ?? '' ) ) : '';

    if ( $url === '' ) {

        return '';

    }

    if ( str_starts_with( haystack: $url, needle: '//' ) ) {

        return set_url_scheme( 'http:' . $url );

    }

    if ( preg_match( pattern: '/^([a-z][a-z0-9+.-]*):/i', subject: $url, matches: $match ) ) {

        return in_array( needle: strtolower( string: $match[1] ), haystack: [ 'http', 'https', 'ftp', 'ftps' ], strict: true ) ? $url : '';

    }

    return home_url( $url );

}


/**
 * Address of the page that lists the references
 *
 * The archive, or the address the site owner has entered for a disabled archive.
 *
 * @since 1.3.0
 *
 * @return string Address, or an empty string when the archive is disabled without one.
 */
function jpkcom_acf_references_overview_url(): string {

    if ( get_option( 'jpkcom_acf_ref_disable_archive', false ) ) {

        return (string) get_option( 'jpkcom_acf_ref_archive_redirect_url', '' );

    }

    return (string) get_post_type_archive_link( 'reference' );

}


/**
 * Name of one of the two free filters
 *
 * @since 1.3.0
 *
 * @param int $number 1 or 2.
 * @return string The name from References > Options, "Filter 1" or "Filter 2" without one.
 */
function jpkcom_acf_references_filter_label( int $number ): string {

    $label = trim( string: (string) get_option( "jpkcom_acf_ref_filter_label_{$number}", '' ) );

    if ( $label !== '' ) {

        return $label;

    }

    return $number === 2 ? __( 'Filter 2', 'jpkcom-acf-references' ) : __( 'Filter 1', 'jpkcom-acf-references' );

}
