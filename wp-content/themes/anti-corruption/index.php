<?php
/**
 * Default posts template.
 *
 * @package Anti_Corruption
 */

get_header();
?>
<main id="main-content" class="anre-content">
	<div class="anre-container">
		<?php if ( have_posts() ) : ?>
			<?php while ( have_posts() ) : the_post(); ?>
				<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
					<h1><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h1>
					<div class="entry-content"><?php the_excerpt(); ?></div>
				</article>
			<?php endwhile; ?>
			<?php the_posts_navigation(); ?>
		<?php else : ?>
			<h1><?php anre_integrity_bilingual_text( 'No posts found', 'ምንም ልጥፎች አልተገኙም' ); ?></h1>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
