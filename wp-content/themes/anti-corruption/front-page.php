<?php
/**
 * Anti-corruption and public reporting landing page.
 *
 * @package Anti_Corruption
 */

$show_process   = (bool) get_theme_mod( 'anre_integrity_show_process', true );
$show_news      = (bool) get_theme_mod( 'anre_integrity_show_news', true );
$show_reporting = (bool) get_theme_mod( 'anre_integrity_show_reporting', true );
$show_awareness = (bool) get_theme_mod( 'anre_integrity_show_awareness', true );
$hero_image_ids = array_filter( array_map( 'absint', explode( ',', (string) get_theme_mod( 'anre_integrity_hero_gallery', '' ) ) ) );
$hero_slides    = array();
$hero_video_url = esc_url_raw( (string) get_theme_mod( 'anre_integrity_hero_video', '' ) );
$hero_video_mime = '';

foreach ( $hero_image_ids as $hero_image_id ) {
	if ( ! wp_attachment_is_image( $hero_image_id ) ) {
		continue;
	}

	$image_url = wp_get_attachment_image_url( $hero_image_id, 'full' );
	if ( $image_url ) {
		$hero_slides[] = array(
			'type' => 'image',
			'url'  => $image_url,
		);
	}
}

if ( $hero_video_url ) {
	$video_path = (string) wp_parse_url( $hero_video_url, PHP_URL_PATH );
	$video_type = wp_check_filetype( $video_path );
	$allowed_video_types = array(
		'mp4'  => 'video/mp4',
		'm4v'  => 'video/mp4',
		'webm' => 'video/webm',
		'ogv'  => 'video/ogg',
	);

	if ( isset( $allowed_video_types[ $video_type['ext'] ?? '' ] ) ) {
		$hero_video_mime = $allowed_video_types[ $video_type['ext'] ];
		$hero_slides[]   = array(
			'type' => 'video',
			'url'  => $hero_video_url,
		);
	}
}

get_header();
?>
<main id="main-content">
	<section class="anre-hero<?php echo $hero_slides ? ' has-media' : ''; ?>"<?php echo $hero_slides ? ' data-anre-hero-carousel' : ''; ?>>
		<?php if ( $hero_slides ) : ?>
			<div class="anre-hero-media" aria-hidden="true">
				<?php foreach ( $hero_slides as $slide_index => $slide ) : ?>
					<div class="anre-hero-slide<?php echo 0 === $slide_index ? ' is-active' : ''; ?>" data-anre-hero-slide="<?php echo esc_attr( (string) $slide_index ); ?>" aria-hidden="<?php echo 0 === $slide_index ? 'false' : 'true'; ?>">
						<?php if ( 'image' === $slide['type'] ) : ?>
							<img src="<?php echo esc_url( $slide['url'] ); ?>" alt="" <?php echo 0 === $slide_index ? 'fetchpriority="high"' : 'loading="lazy"'; ?> decoding="async">
						<?php else : ?>
							<video muted playsinline loop preload="metadata"<?php echo isset( $hero_slides[0]['url'] ) && 'image' === $hero_slides[0]['type'] ? ' poster="' . esc_url( $hero_slides[0]['url'] ) . '"' : ''; ?>>
								<source src="<?php echo esc_url( $slide['url'] ); ?>" type="<?php echo esc_attr( $hero_video_mime ); ?>">
							</video>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
			<?php if ( count( $hero_slides ) > 1 || 'video' === $hero_slides[0]['type'] ) : ?>
				<div class="anre-hero-controls" data-anre-hero-controls role="group" aria-label="Hero media controls" data-anre-aria-english="Hero media controls" data-anre-aria-amharic="የጀርባ ምስል መቆጣጠሪያዎች">
					<?php if ( count( $hero_slides ) > 1 ) : ?>
						<button class="anre-hero-control" type="button" data-anre-hero-previous aria-label="Previous slide" data-anre-aria-english="Previous slide" data-anre-aria-amharic="ያለፈው ስላይድ">
							<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
						</button>
						<div class="anre-hero-indicators" data-anre-hero-indicators></div>
						<button class="anre-hero-control" type="button" data-anre-hero-next aria-label="Next slide" data-anre-aria-english="Next slide" data-anre-aria-amharic="ቀጣይ ስላይድ">
							<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
						</button>
					<?php endif; ?>
					<button class="anre-hero-control anre-hero-play-toggle" type="button" data-anre-hero-toggle aria-pressed="false" aria-label="Pause slideshow" data-anre-aria-english="Pause slideshow" data-anre-aria-amharic="ስላይድ ሾውን አቁም">
						<svg class="anre-hero-pause-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5h3v14H8zM15 5h3v14h-3z"/></svg>
						<svg class="anre-hero-play-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m8 5 11 7-11 7z"/></svg>
						<span data-anre-english="Pause" data-anre-amharic="አቁም">Pause</span>
					</button>
				</div>
			<?php endif; ?>
		<?php endif; ?>
		<div class="anre-container anre-hero-inner">
			<div>
				<p class="anre-eyebrow"><?php anre_integrity_custom_text( 'hero_eyebrow', 'Transparency starts with speaking up', 'ግልጽነት የሚጀምረው በመናገር ነው' ); ?></p>
				<h1><?php anre_integrity_custom_text( 'hero_title', 'Together for a corruption-free society', 'ሙስናን በጋራ እንከላከል' ); ?></h1>
				<p class="anre-hero-copy"><?php anre_integrity_custom_text( 'hero_intro', 'Share a concern about suspected corruption or misconduct. Clear, factual information helps the appropriate staff review and follow up on reports.', 'ሙስና ወይም ሥነ ምግባርን የሚጥስ ድርጊት እንዳለ ጥርጣሬ ካለዎት ያጋሩ። ግልጽና ትክክለኛ መረጃ ተገቢው አካል ጉዳዩን እንዲመረምርና ክትትል እንዲያደርግ ይረዳል።' ); ?></p>
				<?php if ( $show_reporting || $show_process ) : ?>
					<div class="anre-actions">
						<?php if ( $show_reporting ) : ?>
							<a class="anre-button" href="#report">
								<?php anre_integrity_custom_text( 'hero_submit_label', 'Submit a report', 'ሪፖርት ያቅርቡ' ); ?>
								<span aria-hidden="true">→</span>
							</a>
						<?php endif; ?>
						<?php if ( $show_process ) : ?>
							<a class="anre-button anre-button-secondary" href="#process"><?php anre_integrity_custom_text( 'hero_process_label', 'Learn how it works', 'አሰራሩን ይወቁ' ); ?></a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>

			<aside class="anre-hero-card" aria-label="Reporting reminder" data-anre-aria-english="Reporting reminder" data-anre-aria-amharic="የሪፖርት ማስታወሻ">
				<span class="anre-hero-card-icon" aria-hidden="true">
					<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
						<path d="M12 3 21 19H3L12 3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
						<path d="M12 9v4.5M12 16.5h.01" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
					</svg>
				</span>
				<h2><?php anre_integrity_custom_text( 'hero_card_title', 'Your information matters', 'የእርስዎ መረጃ ጠቃሚ ነው' ); ?></h2>
				<p><?php anre_integrity_custom_text( 'hero_card_body', 'Include what happened, where and when it happened, and any relevant details. Do not include passwords or unrelated sensitive information.', 'ምን እንደተፈጠረ፣ የትና መቼ እንደተፈጠረ እና አስፈላጊ ዝርዝሮችን ያካትቱ። የይለፍ ቃሎችን ወይም ከጉዳዩ ጋር ያልተያያዙ ሚስጥራዊ መረጃዎችን አያካትቱ።' ); ?></p>
				<span class="anre-hero-card-note"><?php anre_integrity_custom_text( 'hero_card_note', 'Keep your tracking code if one is provided.', 'የክትትል ኮድ ከተሰጠዎት ያስቀምጡት።' ); ?></span>
			</aside>
		</div>
	</section>

	<?php if ( $show_process ) : ?>
		<section class="anre-section" id="process">
			<div class="anre-container">
				<div class="anre-section-heading">
					<p class="anre-kicker"><?php anre_integrity_custom_text( 'process_kicker', 'The reporting process', 'የሪፖርት ማቅረቢያ ሂደት' ); ?></p>
					<h2><?php anre_integrity_custom_text( 'process_title', 'A clear way to raise a concern', 'ጉዳይን ለማቅረብ ግልጽ መንገድ' ); ?></h2>
					<p><?php anre_integrity_custom_text( 'process_intro', 'Use the public portal to share information and keep track of your submission.', 'መረጃ ለማጋራትና ያቀረቡትን ሪፖርት ለመከታተል የሕዝብ ፖርታሉን ይጠቀሙ።' ); ?></p>
				</div>
				<div class="anre-steps">
					<article class="anre-step">
						<span class="anre-step-number">01</span>
						<h3><?php anre_integrity_custom_text( 'step1_title', 'Describe the concern', 'ጉዳዩን ይግለጹ' ); ?></h3>
						<p><?php anre_integrity_custom_text( 'step1_body', 'Provide accurate details about the event, people or institution involved, and its location.', 'ስለ ክስተቱ፣ ስለተሳተፉ ሰዎች ወይም ተቋም እና ስለቦታው ትክክለኛ ዝርዝሮችን ያቅርቡ።' ); ?></p>
					</article>
					<article class="anre-step">
						<span class="anre-step-number">02</span>
						<h3><?php anre_integrity_custom_text( 'step2_title', 'Save your reference code', 'የመከታተያ ኮድዎን ያስቀምጡ' ); ?></h3>
						<p><?php anre_integrity_custom_text( 'step2_body', 'If the portal provides a tracking code, keep it somewhere safe so you can check your report later.', 'ፖርታሉ የክትትል ኮድ ከሰጠዎት ሪፖርትዎን በኋላ ለመፈተሽ በደህና ያስቀምጡት።' ); ?></p>
					</article>
					<article class="anre-step">
						<span class="anre-step-number">03</span>
						<h3><?php anre_integrity_custom_text( 'step3_title', 'Follow up responsibly', 'ኃላፊነት በተሞላበት መንገድ ክትትል ያድርጉ' ); ?></h3>
						<p><?php anre_integrity_custom_text( 'step3_body', 'Use the tracking option on this page to check for updates with your reference code.', 'የመከታተያ ኮድዎን በመጠቀም ዝማኔዎችን ለማየት በዚህ ገጽ ያለውን የክትትል አማራጭ ይጠቀሙ።' ); ?></p>
					</article>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $show_news ) : ?>
		<section class="anre-section anre-news" id="news">
			<div class="anre-container">
				<div class="anre-section-heading">
					<p class="anre-kicker"><?php anre_integrity_custom_text( 'news_kicker', 'Updates and announcements', 'ዜናዎች እና ማስታወቂያዎች' ); ?></p>
					<h2><?php anre_integrity_custom_text( 'news_title', 'News and updates', 'ዜናዎች እና ዝማኔዎች' ); ?></h2>
					<p><?php anre_integrity_custom_text( 'news_intro', 'Follow the latest public notices, integrity initiatives, and institutional updates.', 'የቅርብ ጊዜ የሕዝብ ማስታወቂያዎችን፣ የታማኝነት ተነሳሽነቶችን እና የተቋም ዝማኔዎችን ይከታተሉ።' ); ?></p>
				</div>
				<?php
				$news_args = array(
					'post_type'           => 'post',
					'post_status'         => 'publish',
					'posts_per_page'      => anre_integrity_sanitize_news_count( get_theme_mod( 'anre_integrity_news_count', 3 ) ),
					'ignore_sticky_posts' => true,
					'no_found_rows'       => true,
				);
				$report_manual_post = get_page_by_path( 'report-manual', OBJECT, 'post' );
				if ( $report_manual_post ) {
					$news_args['post__not_in'] = array( $report_manual_post->ID );
				}
				$news_category = absint( get_theme_mod( 'anre_integrity_news_category', 0 ) );

				if ( $news_category ) {
					$news_args['cat'] = $news_category;
				}

				$news_query = new WP_Query( $news_args );
				?>
				<?php if ( $news_query->have_posts() ) : ?>
					<div class="anre-news-grid">
						<?php while ( $news_query->have_posts() ) : ?>
							<?php $news_query->the_post(); ?>
							<article <?php post_class( 'anre-news-card' ); ?>>
								<?php if ( has_post_thumbnail() ) : ?>
									<div class="anre-news-image">
										<?php the_post_thumbnail( 'large', array( 'loading' => 'lazy' ) ); ?>
									</div>
								<?php else : ?>
									<div class="anre-news-image anre-news-image-placeholder" aria-hidden="true"><span>Anti Corruption</span></div>
								<?php endif; ?>
								<div class="anre-news-card-body">
									<time class="anre-news-date" datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
									<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
									<div class="anre-news-excerpt"><?php the_excerpt(); ?></div>
									<a class="anre-news-link" href="<?php the_permalink(); ?>"><?php anre_integrity_custom_text( 'news_read_more', 'Read the update', 'ዝማኔውን ያንብቡ' ); ?><span aria-hidden="true"> →</span></a>
								</div>
							</article>
						<?php endwhile; ?>
					</div>
					<?php wp_reset_postdata(); ?>
				<?php else : ?>
					<p class="anre-news-empty"><?php anre_integrity_custom_text( 'news_empty', 'There are no news updates yet. Please check back soon.', 'እስካሁን የተጋሩ ዜናዎች የሉም። እባክዎ በቅርቡ ይመለሱ።' ); ?></p>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $show_reporting ) : ?>
		<section class="anre-section anre-report" id="report">
			<div class="anre-container">
				<div class="anre-report-intro">
					<div class="anre-section-heading">
						<p class="anre-kicker"><?php anre_integrity_custom_text( 'report_kicker', 'Public reporting portal', 'የሕዝብ ሪፖርት ማቅረቢያ ፖርታል' ); ?></p>
						<h2><?php anre_integrity_custom_text( 'report_title', 'Submit or track a report', 'ሪፖርት ያቅርቡ ወይም ይከታተሉ' ); ?></h2>
						<p><?php anre_integrity_custom_text( 'report_intro', 'Share a new concern or use your tracking code to follow up on a previous submission.', 'አዲስ ጉዳይ ያጋሩ ወይም ያለፈውን ሪፖርት ለመከታተል የክትትል ኮድዎን ይጠቀሙ።' ); ?></p>
					</div>
					<p class="anre-report-hint"><?php anre_integrity_custom_text( 'report_hint', 'Please provide truthful information. The handling of submissions is governed by the responsible institution’s procedures.', 'እባክዎ እውነተኛ መረጃ ያቅርቡ። ሪፖርቶች የሚስተናገዱት በኃላፊነት ባለው ተቋም ሥነ ሥርዓት መሠረት ነው።' ); ?></p>
				</div>
				<div class="anre-report-form">
					<?php if ( shortcode_exists( 'tms_public_portal' ) ) : ?>
						<?php echo do_shortcode( '[tms_public_portal]' ); ?>
					<?php else : ?>
						<div class="anre-no-portal">
							<p><?php anre_integrity_custom_text( 'report_unavailable', 'The reporting portal is not currently available. Please contact the site administrator for assistance.', 'የሪፖርት ማቅረቢያ ፖርታሉ በአሁኑ ጊዜ አይገኝም። እባክዎ እርዳታ ለማግኘት የድረ ገጹን አስተዳዳሪ ያነጋግሩ።' ); ?></p>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $show_awareness ) : ?>
		<section class="anre-section anre-awareness" id="awareness">
			<div class="anre-container">
				<div class="anre-section-heading">
					<p class="anre-kicker"><?php anre_integrity_custom_text( 'awareness_kicker', 'Awareness and best practices', 'ግንዛቤ እና መልካም አሰራር' ); ?></p>
					<h2><?php anre_integrity_custom_text( 'awareness_title', 'Speak up safely and responsibly', 'በደህናና በኃላፊነት ይናገሩ' ); ?></h2>
					<p><?php anre_integrity_custom_text( 'awareness_intro', 'A useful report is factual, relevant, and submitted through the appropriate channel. Keep yourself and others safe.', 'ጠቃሚ ሪፖርት በእውነታ ላይ የተመሠረተ፣ ተዛማጅ እና በተገቢው መንገድ የቀረበ ነው። ራስዎንና ሌሎችን ይጠብቁ።' ); ?></p>
				</div>
				<div class="anre-practices-grid">
					<?php
					$practices = array(
						array( 'Report what you know', 'የሚያውቁትን ብቻ ያቅርቡ', 'Describe what you observed, when and where it happened. Clearly separate first-hand facts from assumptions or hearsay.', 'ያዩትን፣ መቼና የት እንደተፈጠረ ይግለጹ። በቀጥታ ያወቁትን እውነታ ከግምት ወይም ከሰሙት ወሬ በግልጽ ለይተው ያቅርቡ።' ),
						array( 'Protect private information', 'የግል መረጃን ይጠብቁ', 'Share only details needed to explain the concern. Do not include passwords or unrelated personal or sensitive information.', 'ጉዳዩን ለማብራራት የሚያስፈልጉ ዝርዝሮችን ብቻ ያጋሩ። የይለፍ ቃሎችን ወይም ያልተያያዙ የግልና ሚስጥራዊ መረጃዎችን አያካትቱ።' ),
						array( 'Do not interfere', 'ጣልቃ አይግቡ', 'Do not confront anyone or access, move, or alter records to investigate a concern yourself. Leave review to authorized staff.', 'ጉዳዩን ለራስዎ ለመመርመር ማንንም አይጋፈጡ፤ መዝገቦችንም አይድረሱ፣ አያንቀሳቅሱ ወይም አይቀይሩ። ምርመራውን ለሥልጣን ላላቸው ሠራተኞች ይተዉ።' ),
						array( 'Use the right channel', 'ተገቢውን የሪፖርት መንገድ ይጠቀሙ', 'This portal is not an emergency service. If someone is in immediate danger, contact local emergency services.', 'ይህ ፖርታል የአደጋ ጊዜ አገልግሎት አይደለም። ማንኛውም ሰው ወዲያውኑ አደጋ ላይ ከሆነ፣ በአካባቢዎ ያለውን የአደጋ ጊዜ አገልግሎት ያነጋግሩ።' ),
					);

					foreach ( $practices as $index => $practice ) :
						?>
						<article class="anre-practice-card">
							<span class="anre-practice-number"><?php echo esc_html( sprintf( '%02d', $index + 1 ) ); ?></span>
							<h3><?php anre_integrity_custom_text( 'practice' . ( $index + 1 ) . '_title', $practice[0], $practice[1] ); ?></h3>
							<p><?php anre_integrity_custom_text( 'practice' . ( $index + 1 ) . '_body', $practice[2], $practice[3] ); ?></p>
						</article>
					<?php endforeach; ?>
				</div>

				<div class="anre-guidance">
					<div class="anre-guidance-copy">
						<p class="anre-kicker"><?php anre_integrity_custom_text( 'guidance_kicker', 'Before you submit', 'ከማቅረብዎ በፊት' ); ?></p>
						<h2><?php anre_integrity_custom_text( 'guidance_title', 'Help make your report useful', 'ሪፖርትዎ ጠቃሚ እንዲሆን ያግዙ' ); ?></h2>
						<p><?php anre_integrity_custom_text( 'guidance_intro', 'A detailed, factual report can help reviewers understand what happened. Share only information relevant to the concern.', 'ዝርዝርና በእውነታ ላይ የተመሠረተ ሪፖርት ገምጋሚዎች የተፈጠረውን እንዲረዱ ይረዳል። ከጉዳዩ ጋር የተያያዘ መረጃ ብቻ ያጋሩ።' ); ?></p>
					</div>
					<ul class="anre-guidance-list">
						<li>
							<strong><?php anre_integrity_custom_text( 'guidance1_title', 'Be specific', 'ግልጽ ይሁኑ' ); ?></strong>
							<span><?php anre_integrity_custom_text( 'guidance1_body', 'Include dates, locations, and a clear description of what you observed.', 'ቀኖችን፣ ቦታዎችን እና ያዩትን ነገር ግልጽ መግለጫ ያካትቱ።' ); ?></span>
						</li>
						<li>
							<strong><?php anre_integrity_custom_text( 'guidance2_title', 'Separate facts from assumptions', 'እውነታን ከግምት ለይተው ያቅርቡ' ); ?></strong>
							<span><?php anre_integrity_custom_text( 'guidance2_body', 'Explain what you know directly and identify anything you are unsure about.', 'በቀጥታ የሚያውቁትን ያብራሩ፤ እርግጠኛ ያልሆኑትንም ይግለጹ።' ); ?></span>
						</li>
						<li>
							<strong><?php anre_integrity_custom_text( 'guidance3_title', 'Protect private information', 'የግል መረጃን ይጠብቁ' ); ?></strong>
							<span><?php anre_integrity_custom_text( 'guidance3_body', 'Do not share passwords or personal details that are not needed to explain the concern.', 'ጉዳዩን ለማብራራት አስፈላጊ ያልሆኑ የይለፍ ቃሎችን ወይም የግል ዝርዝሮችን አያጋሩ።' ); ?></span>
						</li>
					</ul>
				</div>
			</div>
		</section>
	<?php endif; ?>
</main>
<?php
get_footer();
