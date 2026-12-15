<?php
/**
 * Single post template.
 *
 * @package Anti_Corruption
 */

get_header();
?>
<main id="main-content" class="anre-content">
	<div class="anre-container">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
				<h1><?php the_title(); ?></h1>
				<div class="entry-content">
					<?php the_content(); ?>
					<?php if ( 'report-manual' === get_post_field( 'post_name', get_the_ID() ) ) : ?>
						<?php anre_integrity_render_manual_files( get_the_ID() ); ?>
					<?php endif; ?>
				</div>
			</article>
		<?php endwhile; ?>
	</div>
</main>
<?php
get_footer();
