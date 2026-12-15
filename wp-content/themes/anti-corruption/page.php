<?php
/**
 * Default page template.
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
			$is_staff_dashboard = has_shortcode( get_post()->post_content, 'tms_staff_dashboard' );
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( $is_staff_dashboard ? 'anre-staff-dashboard-page' : '' ); ?>>
				<?php if ( $is_staff_dashboard ) : ?>
					<div class="anre-staff-page-title">
						<span class="anre-staff-page-icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M12 2.8 20 6v5.1c0 5-3.4 8.5-8 10.1-4.6-1.6-8-5.1-8-10.1V6l8-3.2Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
								<path d="m8.4 12.1 2.3 2.3 4.9-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
							</svg>
						</span>
						<div>
							<p><?php anre_integrity_bilingual_text( 'Staff portal', 'የሰራተኞች መግቢያ' ); ?></p>
							<h1>
								<?php
								$staff_title = get_the_title();
								$title_parts = explode( ' / ', $staff_title, 2 );
								if ( 2 === count( $title_parts ) && preg_match( '/[\x{1200}-\x{137F}]/u', $title_parts[1] ) ) {
									anre_integrity_bilingual_text( trim( $title_parts[0] ), trim( $title_parts[1] ) );
								} else {
									echo esc_html( $staff_title );
								}
								?>
							</h1>
						</div>
					</div>
				<?php else : ?>
					<h1><?php the_title(); ?></h1>
				<?php endif; ?>
				<div class="entry-content">
					<?php the_content(); ?>
				</div>
			</article>
		<?php endwhile; ?>
	</div>
</main>
<?php
get_footer();
