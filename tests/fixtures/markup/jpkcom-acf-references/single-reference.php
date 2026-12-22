<?php
/**
 * A theme's own single-reference.php with its own markup, without the_content() and
 * without the plugin's partials. Used by tests/test-password-protection.php.
 */

get_header();
the_post();

the_title( '<h1>', '</h1>' );
echo '<p>' . get_field( 'reference_short_description' ) . '</p>';
echo '<p>' . implode( ', ', array_column( get_field( 'reference_type' ), 'name' ) ) . '</p>';

get_footer();
