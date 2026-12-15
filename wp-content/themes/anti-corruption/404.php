<?php
/**
 * Not found template.
 *
 * @package Anti_Corruption
 */

get_header();
?>
<main id="main-content" class="anre-content">
	<div class="anre-container">
		<h1><?php anre_integrity_bilingual_text( 'Page not found', 'ገጹ አልተገኘም' ); ?></h1>
		<p><?php anre_integrity_bilingual_text( 'The page you are looking for may have moved or no longer exists.', 'የሚፈልጉት ገጽ ተንቀሳቅሶ ወይም ከአሁን በኋላ የማይገኝ ሊሆን ይችላል።' ); ?></p>
		<p><a class="anre-button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php anre_integrity_bilingual_text( 'Return to the homepage', 'ወደ መነሻ ገጽ ይመለሱ' ); ?></a></p>
	</div>
</main>
<?php
get_footer();
