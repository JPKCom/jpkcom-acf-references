<?php
/**
 * A theme's own copy of single-reference.php, made before the plugin checked passwords.
 *
 * It knows nothing about a password, prints the image and reads one field directly.
 * Used by tests/test-password-protection.php.
 */

get_header();
the_post();

the_title( '<h1>', '</h1>' );
the_post_thumbnail( 'jpkcom-acf-reference-header' );

jpkcom_acf_references_get_template_part( slug: 'partials/reference/reference_short_description' );
jpkcom_acf_references_get_template_part( slug: 'partials/reference/reference_image_gallery' );

the_content();

jpkcom_acf_references_get_template_part( slug: 'partials/reference/reference_type' );
jpkcom_acf_references_get_template_part( slug: 'partials/reference/reference_customer' );
jpkcom_acf_references_get_template_part( slug: 'partials/reference/reference_location' );
jpkcom_acf_references_get_template_part( slug: 'partials/reference/reference_year' );

echo '<p class="direct">' . get_field( 'reference_short_description' ) . '</p>';

get_footer();
