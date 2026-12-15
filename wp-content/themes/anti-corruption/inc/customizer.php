<?php
/**
 * WordPress Customizer settings for the Anti Corruption theme.
 *
 * @package Anti_Corruption
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function anre_integrity_sanitize_news_count( $value ): int {
	return min( 9, max( 1, absint( $value ) ) );
}

function anre_integrity_sanitize_hero_gallery( $value ): string {
	$attachment_ids = array_filter( array_map( 'absint', explode( ',', (string) $value ) ) );
	$attachment_ids = array_values( array_unique( $attachment_ids ) );
	$attachment_ids = array_filter( $attachment_ids, 'wp_attachment_is_image' );

	return implode( ',', array_slice( $attachment_ids, 0, 8 ) );
}

function anre_integrity_register_gallery_control_class(): void {
	if ( ! class_exists( 'WP_Customize_Control' ) || class_exists( 'ANRE_Integrity_Image_Gallery_Control' ) ) {
		return;
	}

	class ANRE_Integrity_Image_Gallery_Control extends WP_Customize_Control {
		public $type = 'anre_image_gallery';

		public function render_content(): void {
			$attachment_ids = array_filter( array_map( 'absint', explode( ',', (string) $this->value() ) ) );
			?>
			<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
			<?php if ( $this->description ) : ?>
				<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
			<?php endif; ?>
			<div class="anre-integrity-gallery-preview">
				<?php foreach ( $attachment_ids as $attachment_id ) : ?>
					<?php if ( wp_attachment_is_image( $attachment_id ) ) : ?>
						<?php echo wp_get_attachment_image( $attachment_id, 'thumbnail' ); ?>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
			<input class="anre-integrity-gallery-value" type="hidden" value="<?php echo esc_attr( $this->value() ); ?>" <?php $this->link(); ?>>
			<button type="button" class="button button-secondary anre-integrity-gallery-select"><?php esc_html_e( 'Choose hero images', 'anre-integrity' ); ?></button>
			<button type="button" class="button-link anre-integrity-gallery-clear"><?php esc_html_e( 'Clear images', 'anre-integrity' ); ?></button>
			<?php
		}
	}
}
add_action( 'customize_register', 'anre_integrity_register_gallery_control_class', 0 );

function anre_integrity_customize_copy_pair( WP_Customize_Manager $wp_customize, string $section, string $key, string $label, string $default_english, string $default_amharic, bool $multiline = false ): void {
	$sanitizer = $multiline ? 'sanitize_textarea_field' : 'sanitize_text_field';
	$control   = $multiline ? 'textarea' : 'text';

	foreach ( array(
		'en' => array( 'English', $default_english ),
		'am' => array( 'አማርኛ', $default_amharic ),
	) as $language => $values ) {
		$setting_id = 'anre_integrity_' . $key . '_' . $language;

		$wp_customize->add_setting( $setting_id, array(
			'default'           => $values[1],
			'sanitize_callback' => $sanitizer,
			'transport'         => 'refresh',
		) );

		$wp_customize->add_control( $setting_id, array(
			'section' => $section,
			'label'   => $label . ' — ' . $values[0],
			'type'    => $control,
		) );
	}
}

function anre_integrity_customize_register( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section( 'anre_integrity_colors', array(
		'title'    => __( 'Anti Corruption — Colors', 'anre-integrity' ),
		'description' => __( 'Set the main colors used across the header, reporting section, cards, and homepage hero.', 'anre-integrity' ),
		'priority' => 30,
	) );

	$color_settings = array(
		'color_primary'      => array( __( 'Primary green', 'anre-integrity' ), '#176b52' ),
		'color_primary_dark' => array( __( 'Dark green', 'anre-integrity' ), '#10513f' ),
		'color_accent'       => array( __( 'Accent', 'anre-integrity' ), '#e2b764' ),
		'color_text'         => array( __( 'Main text', 'anre-integrity' ), '#172a35' ),
		'color_background'   => array( __( 'Page background', 'anre-integrity' ), '#f7f8f5' ),
		'color_surface'      => array( __( 'Card and header background', 'anre-integrity' ), '#ffffff' ),
		'color_hero_start'   => array( __( 'Hero gradient — start', 'anre-integrity' ), '#102d34' ),
		'color_hero_end'     => array( __( 'Hero gradient — end', 'anre-integrity' ), '#206653' ),
	);

	foreach ( $color_settings as $key => $values ) {
		$setting_id = 'anre_integrity_' . $key;

		$wp_customize->add_setting( $setting_id, array(
			'default'           => $values[1],
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'refresh',
		) );

		$wp_customize->add_control( new WP_Customize_Color_Control(
			$wp_customize,
			$setting_id,
			array(
				'label'   => $values[0],
				'section' => 'anre_integrity_colors',
			)
		) );
	}

	$copy_sections = array(
		'anre_integrity_branding' => array( __( 'Anti Corruption — Branding', 'anre-integrity' ), __( 'Edit the default navigation labels. Use Site Identity and Menus for your site title, logo, and custom links.', 'anre-integrity' ) ),
		'anre_integrity_hero' => array( __( 'Anti Corruption — Hero', 'anre-integrity' ), __( 'Customize the homepage text, background slideshow images, and optional video.', 'anre-integrity' ) ),
		'anre_integrity_process' => array( __( 'Anti Corruption — How It Works', 'anre-integrity' ), __( 'Edit the reporting steps or hide this section from the homepage.', 'anre-integrity' ) ),
		'anre_integrity_news' => array( __( 'Anti Corruption — News', 'anre-integrity' ), __( 'News comes from published WordPress posts. Add featured images and excerpts in Posts; optionally filter this section by category.', 'anre-integrity' ) ),
		'anre_integrity_reporting' => array( __( 'Anti Corruption — Reporting', 'anre-integrity' ), __( 'Customize the portal introduction or hide the portal section on the homepage. The reporting plugin must be active for submissions.', 'anre-integrity' ) ),
		'anre_integrity_awareness' => array( __( 'Anti Corruption — Awareness', 'anre-integrity' ), __( 'Customize the safety guidance and best-practice cards, or hide the awareness section.', 'anre-integrity' ) ),
		'anre_integrity_footer' => array( __( 'Anti Corruption — Footer', 'anre-integrity' ), __( 'Edit the bilingual footer statement.', 'anre-integrity' ) ),
	);

	foreach ( $copy_sections as $section_id => $section ) {
		$wp_customize->add_section( $section_id, array(
			'title'       => $section[0],
			'description' => $section[1],
			'priority' => 31,
		) );
	}

	$copy_options = array(
		array( 'anre_integrity_branding', 'nav_process', __( 'How it works menu label', 'anre-integrity' ), 'How it works', 'አሰራሩ እንዴት ነው' ),
		array( 'anre_integrity_branding', 'nav_news', __( 'News menu label', 'anre-integrity' ), 'News', 'ዜናዎች' ),
		array( 'anre_integrity_branding', 'nav_awareness', __( 'Awareness menu label', 'anre-integrity' ), 'Good practices', 'መልካም አሰራር' ),
		array( 'anre_integrity_branding', 'nav_report', __( 'Reporting menu label', 'anre-integrity' ), 'Report a concern', 'ጉዳይ ሪፖርት ያድርጉ' ),
		array( 'anre_integrity_hero', 'hero_eyebrow', __( 'Intro label', 'anre-integrity' ), 'Transparency starts with speaking up', 'ግልጽነት የሚጀምረው በመናገር ነው' ),
		array( 'anre_integrity_hero', 'hero_title', __( 'Main headline', 'anre-integrity' ), 'Together for a corruption-free society', 'ሙስናን በጋራ እንከላከል' ),
		array( 'anre_integrity_hero', 'hero_intro', __( 'Introductory text', 'anre-integrity' ), 'Share a concern about suspected corruption or misconduct. Clear, factual information helps the appropriate staff review and follow up on reports.', 'ሙስና ወይም ሥነ ምግባርን የሚጥስ ድርጊት እንዳለ ጥርጣሬ ካለዎት ያጋሩ። ግልጽና ትክክለኛ መረጃ ተገቢው አካል ጉዳዩን እንዲመረምርና ክትትል እንዲያደርግ ይረዳል።', true ),
		array( 'anre_integrity_hero', 'hero_card_title', __( 'Reminder card title', 'anre-integrity' ), 'Your information matters', 'የእርስዎ መረጃ ጠቃሚ ነው' ),
		array( 'anre_integrity_hero', 'hero_card_body', __( 'Reminder card text', 'anre-integrity' ), 'Include what happened, where and when it happened, and any relevant details. Do not include passwords or unrelated sensitive information.', 'ምን እንደተፈጠረ፣ የትና መቼ እንደተፈጠረ እና አስፈላጊ ዝርዝሮችን ያካትቱ። የይለፍ ቃሎችን ወይም ከጉዳዩ ጋር ያልተያያዙ ሚስጥራዊ መረጃዎችን አያካትቱ።', true ),
		array( 'anre_integrity_hero', 'hero_card_note', __( 'Reminder card note', 'anre-integrity' ), 'Keep your tracking code if one is provided.', 'የክትትል ኮድ ከተሰጠዎት ያስቀምጡት።' ),
		array( 'anre_integrity_hero', 'hero_submit_label', __( 'Report button label', 'anre-integrity' ), 'Submit a report', 'ሪፖርት ያቅርቡ' ),
		array( 'anre_integrity_hero', 'hero_process_label', __( 'Learn-more button label', 'anre-integrity' ), 'Learn how it works', 'አሰራሩን ይወቁ' ),
		array( 'anre_integrity_process', 'process_kicker', __( 'Section label', 'anre-integrity' ), 'The reporting process', 'የሪፖርት ማቅረቢያ ሂደት' ),
		array( 'anre_integrity_process', 'process_title', __( 'Section heading', 'anre-integrity' ), 'A clear way to raise a concern', 'ጉዳይን ለማቅረብ ግልጽ መንገድ' ),
		array( 'anre_integrity_process', 'process_intro', __( 'Section introduction', 'anre-integrity' ), 'Use the public portal to share information and keep track of your submission.', 'መረጃ ለማጋራትና ያቀረቡትን ሪፖርት ለመከታተል የሕዝብ ፖርታሉን ይጠቀሙ።', true ),
		array( 'anre_integrity_process', 'step1_title', __( 'Step 1 heading', 'anre-integrity' ), 'Describe the concern', 'ጉዳዩን ይግለጹ' ),
		array( 'anre_integrity_process', 'step1_body', __( 'Step 1 text', 'anre-integrity' ), 'Provide accurate details about the event, people or institution involved, and its location.', 'ስለ ክስተቱ፣ ስለተሳተፉ ሰዎች ወይም ተቋም እና ስለቦታው ትክክለኛ ዝርዝሮችን ያቅርቡ።', true ),
		array( 'anre_integrity_process', 'step2_title', __( 'Step 2 heading', 'anre-integrity' ), 'Save your reference code', 'የመከታተያ ኮድዎን ያስቀምጡ' ),
		array( 'anre_integrity_process', 'step2_body', __( 'Step 2 text', 'anre-integrity' ), 'If the portal provides a tracking code, keep it somewhere safe so you can check your report later.', 'ፖርታሉ የክትትል ኮድ ከሰጠዎት ሪፖርትዎን በኋላ ለመፈተሽ በደህና ያስቀምጡት።', true ),
		array( 'anre_integrity_process', 'step3_title', __( 'Step 3 heading', 'anre-integrity' ), 'Follow up responsibly', 'ኃላፊነት በተሞላበት መንገድ ክትትል ያድርጉ' ),
		array( 'anre_integrity_process', 'step3_body', __( 'Step 3 text', 'anre-integrity' ), 'Use the tracking option on this page to check for updates with your reference code.', 'የመከታተያ ኮድዎን በመጠቀም ዝማኔዎችን ለማየት በዚህ ገጽ ያለውን የክትትል አማራጭ ይጠቀሙ።', true ),
		array( 'anre_integrity_news', 'news_kicker', __( 'Section label', 'anre-integrity' ), 'Updates and announcements', 'ዜናዎች እና ማስታወቂያዎች' ),
		array( 'anre_integrity_news', 'news_title', __( 'Section heading', 'anre-integrity' ), 'News and updates', 'ዜናዎች እና ዝማኔዎች' ),
		array( 'anre_integrity_news', 'news_intro', __( 'Section introduction', 'anre-integrity' ), 'Follow the latest public notices, integrity initiatives, and institutional updates.', 'የቅርብ ጊዜ የሕዝብ ማስታወቂያዎችን፣ የታማኝነት ተነሳሽነቶችን እና የተቋም ዝማኔዎችን ይከታተሉ።', true ),
		array( 'anre_integrity_news', 'news_empty', __( 'Empty-state text', 'anre-integrity' ), 'There are no news updates yet. Please check back soon.', 'እስካሁን የተጋሩ ዜናዎች የሉም። እባክዎ በቅርቡ ይመለሱ።', true ),
		array( 'anre_integrity_news', 'news_read_more', __( 'Article link label', 'anre-integrity' ), 'Read the update', 'ዝማኔውን ያንብቡ' ),
		array( 'anre_integrity_reporting', 'report_kicker', __( 'Section label', 'anre-integrity' ), 'Public reporting portal', 'የሕዝብ ሪፖርት ማቅረቢያ ፖርታል' ),
		array( 'anre_integrity_reporting', 'report_title', __( 'Section heading', 'anre-integrity' ), 'Submit or track a report', 'ሪፖርት ያቅርቡ ወይም ይከታተሉ' ),
		array( 'anre_integrity_reporting', 'report_intro', __( 'Section introduction', 'anre-integrity' ), 'Share a new concern or use your tracking code to follow up on a previous submission.', 'አዲስ ጉዳይ ያጋሩ ወይም ያለፈውን ሪፖርት ለመከታተል የክትትል ኮድዎን ይጠቀሙ።', true ),
		array( 'anre_integrity_reporting', 'report_hint', __( 'Submission reminder', 'anre-integrity' ), 'Please provide truthful information. The handling of submissions is governed by the responsible institution’s procedures.', 'እባክዎ እውነተኛ መረጃ ያቅርቡ። ሪፖርቶች የሚስተናገዱት በኃላፊነት ባለው ተቋም ሥነ ሥርዓት መሠረት ነው።', true ),
		array( 'anre_integrity_reporting', 'report_unavailable', __( 'Portal unavailable message', 'anre-integrity' ), 'The reporting portal is not currently available. Please contact the site administrator for assistance.', 'የሪፖርት ማቅረቢያ ፖርታሉ በአሁኑ ጊዜ አይገኝም። እባክዎ እርዳታ ለማግኘት የድረ ገጹን አስተዳዳሪ ያነጋግሩ።', true ),
		array( 'anre_integrity_awareness', 'awareness_kicker', __( 'Section label', 'anre-integrity' ), 'Awareness and best practices', 'ግንዛቤ እና መልካም አሰራር' ),
		array( 'anre_integrity_awareness', 'awareness_title', __( 'Section heading', 'anre-integrity' ), 'Speak up safely and responsibly', 'በደህናና በኃላፊነት ይናገሩ' ),
		array( 'anre_integrity_awareness', 'awareness_intro', __( 'Section introduction', 'anre-integrity' ), 'A useful report is factual, relevant, and submitted through the appropriate channel. Keep yourself and others safe.', 'ጠቃሚ ሪፖርት በእውነታ ላይ የተመሠረተ፣ ተዛማጅ እና በተገቢው መንገድ የቀረበ ነው። ራስዎንና ሌሎችን ይጠብቁ።', true ),
		array( 'anre_integrity_awareness', 'practice1_title', __( 'Practice 1 heading', 'anre-integrity' ), 'Report what you know', 'የሚያውቁትን ብቻ ያቅርቡ' ),
		array( 'anre_integrity_awareness', 'practice1_body', __( 'Practice 1 text', 'anre-integrity' ), 'Describe what you observed, when and where it happened. Clearly separate first-hand facts from assumptions or hearsay.', 'ያዩትን፣ መቼና የት እንደተፈጠረ ይግለጹ። በቀጥታ ያወቁትን እውነታ ከግምት ወይም ከሰሙት ወሬ በግልጽ ለይተው ያቅርቡ።', true ),
		array( 'anre_integrity_awareness', 'practice2_title', __( 'Practice 2 heading', 'anre-integrity' ), 'Protect private information', 'የግል መረጃን ይጠብቁ' ),
		array( 'anre_integrity_awareness', 'practice2_body', __( 'Practice 2 text', 'anre-integrity' ), 'Share only details needed to explain the concern. Do not include passwords or unrelated personal or sensitive information.', 'ጉዳዩን ለማብራራት የሚያስፈልጉ ዝርዝሮችን ብቻ ያጋሩ። የይለፍ ቃሎችን ወይም ያልተያያዙ የግልና ሚስጥራዊ መረጃዎችን አያካትቱ።', true ),
		array( 'anre_integrity_awareness', 'practice3_title', __( 'Practice 3 heading', 'anre-integrity' ), 'Do not interfere', 'ጣልቃ አይግቡ' ),
		array( 'anre_integrity_awareness', 'practice3_body', __( 'Practice 3 text', 'anre-integrity' ), 'Do not confront anyone or access, move, or alter records to investigate a concern yourself. Leave review to authorized staff.', 'ጉዳዩን ለራስዎ ለመመርመር ማንንም አይጋፈጡ፤ መዝገቦችንም አይድረሱ፣ አያንቀሳቅሱ ወይም አይቀይሩ። ምርመራውን ለሥልጣን ላላቸው ሠራተኞች ይተዉ።', true ),
		array( 'anre_integrity_awareness', 'practice4_title', __( 'Practice 4 heading', 'anre-integrity' ), 'Use the right channel', 'ተገቢውን የሪፖርት መንገድ ይጠቀሙ' ),
		array( 'anre_integrity_awareness', 'practice4_body', __( 'Practice 4 text', 'anre-integrity' ), 'This portal is not an emergency service. If someone is in immediate danger, contact local emergency services.', 'ይህ ፖርታል የአደጋ ጊዜ አገልግሎት አይደለም። ማንኛውም ሰው ወዲያውኑ አደጋ ላይ ከሆነ፣ በአካባቢዎ ያለውን የአደጋ ጊዜ አገልግሎት ያነጋግሩ።', true ),
		array( 'anre_integrity_awareness', 'guidance_kicker', __( 'Further guidance label', 'anre-integrity' ), 'Before you submit', 'ከማቅረብዎ በፊት' ),
		array( 'anre_integrity_awareness', 'guidance_title', __( 'Further guidance heading', 'anre-integrity' ), 'Help make your report useful', 'ሪፖርትዎ ጠቃሚ እንዲሆን ያግዙ' ),
		array( 'anre_integrity_awareness', 'guidance_intro', __( 'Further guidance text', 'anre-integrity' ), 'A detailed, factual report can help reviewers understand what happened. Share only information relevant to the concern.', 'ዝርዝርና በእውነታ ላይ የተመሠረተ ሪፖርት ገምጋሚዎች የተፈጠረውን እንዲረዱ ይረዳል። ከጉዳዩ ጋር የተያያዘ መረጃ ብቻ ያጋሩ።', true ),
		array( 'anre_integrity_awareness', 'guidance1_title', __( 'Guidance 1 heading', 'anre-integrity' ), 'Be specific', 'ግልጽ ይሁኑ' ),
		array( 'anre_integrity_awareness', 'guidance1_body', __( 'Guidance 1 text', 'anre-integrity' ), 'Include dates, locations, and a clear description of what you observed.', 'ቀኖችን፣ ቦታዎችን እና ያዩትን ነገር ግልጽ መግለጫ ያካትቱ።', true ),
		array( 'anre_integrity_awareness', 'guidance2_title', __( 'Guidance 2 heading', 'anre-integrity' ), 'Separate facts from assumptions', 'እውነታን ከግምት ለይተው ያቅርቡ' ),
		array( 'anre_integrity_awareness', 'guidance2_body', __( 'Guidance 2 text', 'anre-integrity' ), 'Explain what you know directly and identify anything you are unsure about.', 'በቀጥታ የሚያውቁትን ያብራሩ፤ እርግጠኛ ያልሆኑትንም ይግለጹ።', true ),
		array( 'anre_integrity_awareness', 'guidance3_title', __( 'Guidance 3 heading', 'anre-integrity' ), 'Protect private information', 'የግል መረጃን ይጠብቁ' ),
		array( 'anre_integrity_awareness', 'guidance3_body', __( 'Guidance 3 text', 'anre-integrity' ), 'Do not share passwords or personal details that are not needed to explain the concern.', 'ጉዳዩን ለማብራራት አስፈላጊ ያልሆኑ የይለፍ ቃሎችን ወይም የግል ዝርዝሮችን አያጋሩ።', true ),
		array( 'anre_integrity_footer', 'footer_text', __( 'Footer statement', 'anre-integrity' ), 'Integrity, accountability, and public trust.', 'ታማኝነት፣ ተጠያቂነት እና የሕዝብ እምነት።' ),
	);

	foreach ( $copy_options as $option ) {
		anre_integrity_customize_copy_pair(
			$wp_customize,
			$option[0],
			$option[1],
			$option[2],
			$option[3],
			$option[4],
			isset( $option[5] ) && $option[5]
		);
	}

	$wp_customize->add_setting( 'anre_integrity_hero_gallery', array(
		'default'           => '',
		'sanitize_callback' => 'anre_integrity_sanitize_hero_gallery',
		'transport'         => 'refresh',
	) );

	if ( class_exists( 'ANRE_Integrity_Image_Gallery_Control' ) ) {
		$wp_customize->add_control( new ANRE_Integrity_Image_Gallery_Control(
			$wp_customize,
			'anre_integrity_hero_gallery',
			array(
				'label'       => __( 'Hero slideshow images', 'anre-integrity' ),
				'description' => __( 'Choose up to 8 images. They rotate behind the hero text; landscape images work best.', 'anre-integrity' ),
				'section'     => 'anre_integrity_hero',
			)
		) );
	}

	$wp_customize->add_setting( 'anre_integrity_hero_video', array(
		'default'           => '',
		'sanitize_callback' => 'esc_url_raw',
		'transport'         => 'refresh',
	) );

	$wp_customize->add_control( 'anre_integrity_hero_video', array(
		'label'       => __( 'Hero background video URL', 'anre-integrity' ),
		'description' => __( 'Choose an MP4, WebM, or OGV video from your Media Library, or paste its direct file URL. It plays muted after the images and loops.', 'anre-integrity' ),
		'section'     => 'anre_integrity_hero',
		'type'        => 'url',
	) );

	foreach ( array(
		'show_process'   => array( __( 'Show the reporting process', 'anre-integrity' ), true, 'anre_integrity_process' ),
		'show_news'      => array( __( 'Show the news section', 'anre-integrity' ), true, 'anre_integrity_news' ),
		'show_reporting' => array( __( 'Show the public reporting portal', 'anre-integrity' ), true, 'anre_integrity_reporting' ),
		'show_awareness' => array( __( 'Show the awareness and best-practices section', 'anre-integrity' ), true, 'anre_integrity_awareness' ),
	) as $key => $values ) {
		$setting_id = 'anre_integrity_' . $key;

		$wp_customize->add_setting( $setting_id, array(
			'default'           => $values[1],
			'sanitize_callback' => 'wp_validate_boolean',
			'transport'         => 'refresh',
		) );

		$wp_customize->add_control( $setting_id, array(
			'section' => $values[2],
			'label'   => $values[0],
			'type'    => 'checkbox',
		) );
	}

	$wp_customize->add_setting( 'anre_integrity_news_count', array(
		'default'           => 3,
		'sanitize_callback' => 'anre_integrity_sanitize_news_count',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'anre_integrity_news_count', array(
		'section'     => 'anre_integrity_news',
		'label'       => __( 'Number of posts to show (1–9)', 'anre-integrity' ),
		'type'        => 'number',
		'input_attrs' => array(
			'min'  => 1,
			'max'  => 9,
			'step' => 1,
		),
	) );

	$category_choices = array( 0 => __( 'All categories', 'anre-integrity' ) );
	foreach ( get_categories( array( 'hide_empty' => false ) ) as $category ) {
		$category_choices[ $category->term_id ] = $category->name;
	}

	$wp_customize->add_setting( 'anre_integrity_news_category', array(
		'default'           => 0,
		'sanitize_callback' => 'absint',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'anre_integrity_news_category', array(
		'section' => 'anre_integrity_news',
		'label'   => __( 'News category', 'anre-integrity' ),
		'type'    => 'select',
		'choices' => $category_choices,
	) );
}
add_action( 'customize_register', 'anre_integrity_customize_register' );

function anre_integrity_enqueue_customizer_gallery(): void {
	wp_enqueue_media();
	wp_enqueue_script(
		'anre-integrity-customizer-gallery',
		get_template_directory_uri() . '/assets/js/customizer-gallery.js',
		array( 'jquery', 'customize-controls' ),
		wp_get_theme()->get( 'Version' ),
		true
	);
}
add_action( 'customize_controls_enqueue_scripts', 'anre_integrity_enqueue_customizer_gallery' );
