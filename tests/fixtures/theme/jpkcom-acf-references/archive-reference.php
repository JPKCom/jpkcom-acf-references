<?php
/**
 * A theme's own copy of archive-reference.php, made before the plugin checked passwords.
 * It shows the image of every reference. Used by tests/test-password-protection.php.
 */

get_header();

while ( have_posts() ) {
	the_post();
	the_title( '<h2>', '</h2>' );
	if ( has_post_thumbnail() ) {
		the_post_thumbnail( 'jpkcom-acf-reference-16x9' );
	}
	echo '<p>' . get_field( 'reference_short_description' ) . '</p>';
}

get_footer();
