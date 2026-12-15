<?php
/**
 * Site header.
 *
 * @package Anti_Corruption
 */
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="anre-skip-link" href="#main-content" data-anre-aria-english="Skip to content" data-anre-aria-amharic="ወደ ዋናው ይዘት ይሂዱ"><?php anre_integrity_bilingual_text( 'Skip to content', 'ወደ ዋናው ይዘት ይሂዱ' ); ?></a>
<header class="anre-header">
	<div class="anre-container anre-header-inner">
		<a class="anre-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<?php if ( has_custom_logo() ) : ?>
				<?php
				echo wp_get_attachment_image(
					(int) get_theme_mod( 'custom_logo' ),
					'full',
					false,
					array( 'class' => 'custom-logo' )
				);
				?>
			<?php else : ?>
				<span class="anre-brand-mark" aria-hidden="true">
					<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
						<path d="M12 2.8 20 6v5.1c0 5-3.4 8.5-8 10.1-4.6-1.6-8-5.1-8-10.1V6l8-3.2Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
						<path d="m8.4 12.1 2.3 2.3 4.9-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
				</span>
			<?php endif; ?>
			<span class="anre-brand-text">
				<span class="anre-brand-name"><?php echo esc_html( get_bloginfo( 'name' ) ?: 'Anti Corruption' ); ?></span>
			</span>
		</a>

		<div class="anre-header-tools">
			<div class="anre-language-switcher" role="group" aria-label="Choose language" data-anre-aria-english="Choose language" data-anre-aria-amharic="ቋንቋ ይምረጡ">
				<button type="button" data-anre-language="en" aria-label="English" title="English" aria-pressed="true" lang="en">Eng</button>
				<button type="button" data-anre-language="am" aria-label="Amharic" title="Amharic" aria-pressed="false" lang="am">አማ</button>
			</div>
			<button class="anre-install-button" id="anre-install-button" type="button" hidden>
				<span data-anre-english="Install app" data-anre-amharic="መተግበሪያውን ይጫኑ">Install app</span>
			</button>
			<button class="anre-menu-toggle" type="button" aria-expanded="false" aria-controls="anre-primary-navigation" data-anre-aria-english="Menu" data-anre-aria-amharic="ምናሌ">
				<svg class="anre-menu-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
					<path d="M4 7h16M4 12h16M4 17h16" />
				</svg>
				<?php anre_integrity_bilingual_text( 'Menu', 'ምናሌ' ); ?>
			</button>
		</div>

		<nav class="anre-navigation" id="anre-primary-navigation" aria-label="Primary navigation" data-anre-aria-english="Primary navigation" data-anre-aria-amharic="ዋና ማውጫ">
			<?php if ( has_nav_menu( 'primary' ) ) : ?>
				<?php
				wp_nav_menu( array(
					'theme_location' => 'primary',
					'container'      => false,
					'items_wrap'     => '<ul class="anre-menu">%3$s</ul>',
					'depth'          => 1,
				) );
				?>
			<?php else : ?>
				<?php if ( get_theme_mod( 'anre_integrity_show_process', true ) ) : ?>
					<a href="<?php echo esc_url( home_url( '/#process' ) ); ?>"><?php anre_integrity_custom_text( 'nav_process', 'How it works', 'አሰራሩ እንዴት ነው' ); ?></a>
				<?php endif; ?>
				<?php if ( get_theme_mod( 'anre_integrity_show_news', true ) ) : ?>
					<a href="<?php echo esc_url( home_url( '/#news' ) ); ?>"><?php anre_integrity_custom_text( 'nav_news', 'News', 'ዜናዎች' ); ?></a>
				<?php endif; ?>
				<?php if ( get_theme_mod( 'anre_integrity_show_awareness', true ) ) : ?>
					<a href="<?php echo esc_url( home_url( '/#awareness' ) ); ?>"><?php anre_integrity_custom_text( 'nav_awareness', 'Good practices', 'መልካም አሰራር' ); ?></a>
				<?php endif; ?>
				<?php if ( get_theme_mod( 'anre_integrity_show_reporting', true ) ) : ?>
					<a class="anre-nav-cta" href="<?php echo esc_url( home_url( '/#report' ) ); ?>"><?php anre_integrity_custom_text( 'nav_report', 'Report a concern', 'ጉዳይ ሪፖርት ያድርጉ' ); ?></a>
				<?php endif; ?>
			<?php endif; ?>
		</nav>
	</div>
</header>
<dialog class="anre-install-dialog" id="anre-install-dialog" aria-labelledby="anre-install-title">
	<div class="anre-install-dialog-heading">
		<div>
			<p class="anre-install-eyebrow"><span data-anre-english="TAKE IT WITH YOU" data-anre-amharic="ይህን መተግበሪያ ይጠቀሙ">TAKE IT WITH YOU</span></p>
			<h2 id="anre-install-title"><span data-anre-english="Install Anti-corruption" data-anre-amharic="Anti-corruption መተግበሪያን ይጫኑ">Install Anti-corruption</span></h2>
		</div>
		<button class="anre-install-dialog-close" type="button" data-anre-aria-english="Close install instructions" data-anre-aria-amharic="የመጫኛ መመሪያውን ዝጋ" aria-label="Close install instructions">&times;</button>
	</div>
	<p class="anre-install-description" data-anre-english="Get faster access to reporting and public accountability. Add this site to your device for a more app-like experience." data-anre-amharic="ሪፖርት እና ተጠያቂነትን በፍጥነት ይድረሱ። እንደ መተግበሪያ ለመጠቀም ይህን ድረ-ገጽ ወደ መሣሪያዎ ያክሉ።">Get faster access to reporting and public accountability. Add this site to your device for a more app-like experience.</p>
	<ul class="anre-install-steps">
		<li tabindex="-1"><span data-anre-english="iPhone or iPad: in Safari, tap Share, then Add to Home Screen." data-anre-amharic="iPhone ወይም iPad፦ በSafari የማጋራት ምልክቱን ከዚያም ወደ መነሻ ማያ አክልን ይንኩ።">iPhone or iPad: in Safari, tap Share, then Add to Home Screen.</span></li>
		<li><span data-anre-english="Android: open the browser menu and choose Install app or Add to Home screen." data-anre-amharic="Android፦ የአሳሹን ምናሌ ከፍተው መተግበሪያን ጫን ወይም ወደ መነሻ ማያ አክልን ይምረጡ።">Android: open the browser menu and choose Install app or Add to Home screen.</span></li>
		<li><span data-anre-english="Desktop: choose Install from your browser's address bar or menu." data-anre-amharic="ዴስክቶፕ፦ በአሳሹ የአድራሻ መስመር ወይም ምናሌ ውስጥ ጫንን ይምረጡ።">Desktop: choose Install from your browser's address bar or menu.</span></li>
	</ul>
	<div class="anre-install-dialog-actions">
		<button class="anre-install-dialog-action" id="anre-install-dialog-action" type="button" data-anre-english="Install app" data-anre-amharic="መተግበሪያውን ይጫኑ">Install app</button>
		<button class="anre-install-dialog-dismiss" type="button" data-anre-english="Not now" data-anre-amharic="አሁን አይደለም">Not now</button>
	</div>
</dialog>
