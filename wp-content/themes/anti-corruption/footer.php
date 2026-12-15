<?php
/**
 * Site footer.
 *
 * @package Anti_Corruption
 */
$staff_dashboard_url = add_query_arg( 'pagename', 'staff-dashboard', home_url( '/' ) );
?>
<footer class="anre-footer">
	<div class="anre-container anre-footer-inner">
		<div class="anre-footer-main">
			<div class="anre-footer-brand">
				<span class="anre-footer-brand-mark" aria-hidden="true">
					<svg viewBox="0 0 24 24" fill="none" focusable="false">
						<path d="M12 2.8 20 6v5.1c0 5-3.4 8.5-8 10.1-4.6-1.6-8-5.1-8-10.1V6l8-3.2Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
						<path d="m8.4 12.1 2.3 2.3 4.9-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
				</span>
				<div>
					<strong class="anre-footer-site-name"><?php echo esc_html( get_bloginfo( 'name' ) ?: 'Anti Corruption' ); ?></strong>
					<p><?php anre_integrity_custom_text( 'footer_text', 'Integrity, accountability, and public trust.', 'ታማኝነት፣ ተጠያቂነት እና የሕዝብ እምነት።' ); ?></p>
				</div>
			</div>
			<nav class="anre-footer-links" aria-label="Footer links" data-anre-aria-english="Footer links" data-anre-aria-amharic="የግርጌ አገናኞች">
				<?php if ( get_theme_mod( 'anre_integrity_show_awareness', true ) ) : ?>
					<a class="anre-footer-icon-link anre-footer-practices-link" href="<?php echo esc_url( home_url( '/#awareness' ) ); ?>" aria-label="Good practices" data-anre-aria-english="Good practices" data-anre-aria-amharic="መልካም አሰራር" title="Good practices">
						<svg viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">
							<path d="M5 4.5h10.5A2.5 2.5 0 0 1 18 7v13H7a2 2 0 0 1-2-2V4.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
							<path d="M8.5 9h6M8.5 12.5h6M8.5 16h3.5M18 8.5h1a2 2 0 0 1 2 2V20h-3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
						</svg>
						<span class="anre-footer-link-label"><?php anre_integrity_custom_text( 'nav_awareness', 'Good practices', 'መልካም አሰራር' ); ?></span>
						<span class="anre-footer-link-arrow" aria-hidden="true">↗</span>
					</a>
				<?php endif; ?>
				<?php $report_manual_post = get_page_by_path( 'report-manual', OBJECT, 'post' ); ?>
				<?php if ( $report_manual_post && 'publish' === $report_manual_post->post_status ) : ?>
					<a class="anre-footer-icon-link anre-footer-manual-link" href="<?php echo esc_url( get_permalink( $report_manual_post ) ); ?>" aria-label="Report manual" data-anre-aria-english="Report manual" data-anre-aria-amharic="የሪፖርት መመሪያ" title="Report manual">
						<svg viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">
							<path d="M6 3.75h8l4 4v12.5H6a2 2 0 0 1-2-2v-12.5a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
							<path d="M14 4v4h4M8 12h8M8 15.5h8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
						</svg>
						<span class="anre-footer-link-label"><?php anre_integrity_bilingual_text( 'Report manual', 'የሪፖርት መመሪያ' ); ?></span>
						<span class="anre-footer-link-arrow" aria-hidden="true">↗</span>
					</a>
				<?php endif; ?>
				<a class="anre-footer-icon-link anre-footer-staff-link" href="<?php echo esc_url( $staff_dashboard_url ); ?>" aria-label="<?php echo is_user_logged_in() ? esc_attr__( 'Staff dashboard', 'anre-integrity' ) : esc_attr__( 'Staff sign in', 'anre-integrity' ); ?>" data-anre-aria-english="<?php echo is_user_logged_in() ? esc_attr__( 'Staff dashboard', 'anre-integrity' ) : esc_attr__( 'Staff sign in', 'anre-integrity' ); ?>" data-anre-aria-amharic="<?php echo is_user_logged_in() ? esc_attr__( 'የሰራተኞች ዳሽቦርድ', 'anre-integrity' ) : esc_attr__( 'የሰራተኞች መግቢያ', 'anre-integrity' ); ?>" title="<?php echo is_user_logged_in() ? esc_attr__( 'Staff dashboard', 'anre-integrity' ) : esc_attr__( 'Staff sign in', 'anre-integrity' ); ?>">
					<svg viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">
						<path d="M13.5 4H5.75A1.75 1.75 0 0 0 4 5.75v12.5A1.75 1.75 0 0 0 5.75 20h7.75" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
						<path d="M11 12h9m-3.5-3.5L20 12l-3.5 3.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
					<span class="anre-footer-link-label">
						<?php if ( is_user_logged_in() ) : ?>
							<?php anre_integrity_bilingual_text( 'Staff dashboard', 'የሰራተኞች ዳሽቦርድ' ); ?>
						<?php else : ?>
							<?php anre_integrity_bilingual_text( 'Staff sign in', 'የሰራተኞች መግቢያ' ); ?>
						<?php endif; ?>
					</span>
					<span class="anre-footer-link-arrow" aria-hidden="true">↗</span>
				</a>
			</nav>
		</div>
		<div class="anre-footer-bottom">
			<p><span data-anre-english="© <?php echo esc_attr( wp_date( 'Y' ) ); ?>. All rights reserved." data-anre-amharic="© <?php echo esc_attr( wp_date( 'Y' ) ); ?>። መብቱ በሕግ የተጠበቀ ነው።">© <?php echo esc_html( wp_date( 'Y' ) ); ?>. All rights reserved.</span></p>
			<p><span data-anre-english="Designed and developed by" data-anre-amharic="ዲዛይንና ልማት በ">Designed and developed by</span> <a href="https://murad.com.et/">Murad Mohammed</a></p>
		</div>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
