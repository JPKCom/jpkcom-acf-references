<?php
/**
 * Template: Single Reference
 */

// Exit if accessed directly
defined(constant_name: 'ABSPATH') || exit;

get_header();

if ( have_posts() ) :
    while ( have_posts() ) : the_post();
?>

<main id="reference-<?php the_ID(); ?>" <?php post_class( 'jpkcom-acf-reference--single-reference container mx-auto py-12' ); ?>>

<div class="container my-5">
    <div class="row">
        <div class="col-md-8 offset-md-2">
            <h1 class="display-4 mb-3"><?php the_title(); ?></h1>

            <?php if ( has_post_thumbnail() ): ?>
                <div class="mb-4">
                    <?php the_post_thumbnail('large', ['class'=>'img-fluid rounded']); ?>
                </div>
            <?php endif; ?>

            <div class="mb-5">
                <?php the_content(); ?>
            </div>

            <h2 class="h4 mb-3">Details</h2>
            <?php jpkcom_render_acf_fields(); ?>

            <?php
                if ( current_user_can( 'edit_post', get_the_ID() ) ) {

                    edit_post_link( __( 'Edit reference', 'jpkcom-acf-references' ), '<p class="edit-link">', '</p>' );

                }
            ?>

            <?php if ( jpkcom_acf_references_overview_url() !== '' ) : ?>
            <p><a href="<?php echo esc_url( jpkcom_acf_references_overview_url() ); ?>" class="btn btn-primary">&larr; <?php echo esc_html__( 'Back to overview', 'jpkcom-acf-references' ); ?></a></p>
            <?php endif; ?>
        </div>
    </div>
</div>

</main>

<?php
    endwhile;
endif;

get_footer();
