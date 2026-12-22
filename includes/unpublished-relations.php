<?php
/**
 * Unpublished customers, locations and references stay off the website
 *
 * ACF resolves a post object field to posts of any status. So a customer who is
 * still a draft, or was set to private to take the entry offline, was shown on
 * every page of a reference linked to it, with website, logo and address. The link
 * fields of this plugin now only return published posts, where ACF formats a value
 * for display: that covers the plugin's templates, the copies of them in themes
 * and the shortcodes alike.
 *
 * Loaded directly by the main file, not through jpkcom_acfreferences_locate_file():
 * the rule must not depend on which modules a theme replaces.
 *
 * @package   JPKCom_ACF_References
 * @since     1.3.0
 */

declare(strict_types=1);

if ( ! defined( constant_name: 'ABSPATH' ) ) {
    exit;
}


/**
 * Whether a field value is formatted for the website
 *
 * True for the plugin's own link fields, on both sides of the relation, except on
 * the screens of wp-admin, which show an editor what is stored. AJAX and
 * admin-post.php requests also count as admin, but they answer visitors too.
 *
 * @since 1.3.0
 *
 * @param array $field The ACF field.
 * @return bool True when only published posts may be returned.
 */
function jpkcom_acf_references_is_public_relation( array $field ): bool {

    $keys = [
        'field_6926c1e3ff554', // reference_customer
        'field_6926c2ae274c6', // reference_location
        'field_673e31fde1264', // reference_customer_references
        'field_673e308b46c75', // reference_location_references
    ];

    // A clone field gives its copy a new key and keeps the original in __key.
    if ( ! in_array( needle: $field['__key'] ?? $field['key'] ?? '', haystack: $keys, strict: true ) ) {

        return false;

    }

    return ! is_admin() || wp_doing_ajax() || ( $GLOBALS['pagenow'] ?? '' ) === 'admin-post.php';

}


/**
 * Drop the IDs of unpublished posts before ACF turns them into posts
 *
 * On acf/format_value only, never where ACF loads or saves: what is hidden there
 * is deleted by the next save. Priority 5 is before ACF's own formatting at 10,
 * so the return format of the field and later filters keep working as they are.
 *
 * The same result for everybody, also for editors and in the preview.
 *
 * @since 1.3.0
 *
 * @param mixed $value   Stored value: a post ID, a list of them, or empty.
 * @param mixed $post_id ACF post ID.
 * @param array $field   The field.
 * @return mixed The value without unpublished posts.
 */
function jpkcom_acf_references_hide_unpublished_related( mixed $value, mixed $post_id, array $field ): mixed {

    if ( empty( $value ) || ! jpkcom_acf_references_is_public_relation( field: $field ) ) {

        return $value;

    }

    $is_published = static function ( mixed $related ): bool {

        // get_post_status( 0 ) would answer for the current post.
        $id = (int) acf_idval( $related );

        return $id > 0 && get_post_status( $id ) === 'publish';

    };

    if ( ! is_array( value: $value ) ) {

        return $is_published( $value ) ? $value : false;

    }

    // One query for the whole list instead of one per post.
    _prime_post_caches( array_map( callback: 'acf_idval', array: $value ), false, false );

    return array_values( array: array_filter( array: $value, callback: $is_published ) );

}
add_filter( 'acf/format_value', 'jpkcom_acf_references_hide_unpublished_related', 5, 3 );


/**
 * Return an empty list when no published post is left
 *
 * ACF formats an empty list as false. Templates pass the list to array functions.
 *
 * @since 1.3.0
 *
 * @param mixed $value   Formatted value.
 * @param mixed $post_id ACF post ID.
 * @param array $field   The field.
 * @return mixed An empty array for an empty field with several values, $value otherwise.
 */
function jpkcom_acf_references_empty_related_list( mixed $value, mixed $post_id, array $field ): mixed {

    return $value === false && ! empty( $field['multiple'] ) && jpkcom_acf_references_is_public_relation( field: $field ) ? [] : $value;

}
add_filter( 'acf/format_value', 'jpkcom_acf_references_empty_related_list', 20, 3 );
