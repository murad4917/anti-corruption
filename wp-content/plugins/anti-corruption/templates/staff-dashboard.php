<?php
/**
 * Frontend staff dashboard for supervisors and encoders.
 *
 * @var array   $tips
 * @var array   $pending
 * @var array   $kpis
 * @var int     $pending_count
 * @var array   $sectors
 * @var array   $referrals
 * @var array   $investigations
 * @var bool    $is_supervisor
 * @var bool    $can_add
 * @var bool    $can_edit
 * @var bool    $can_delete
 * @var string  $search
 * @var string  $sector_filter
 * @var string  $referral_filter
 * @var string  $investigation_filter
 * @var WP_User $user
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$message_code = isset( $_GET['tms_resource_msg'] ) ? sanitize_key( wp_unslash( $_GET['tms_resource_msg'] ) ) : ( isset( $_GET['tms_msg'] ) ? sanitize_key( wp_unslash( $_GET['tms_msg'] ) ) : '' );
$error_code   = isset( $_GET['tms_resource_error'] ) ? sanitize_key( wp_unslash( $_GET['tms_resource_error'] ) ) : ( isset( $_GET['tms_error'] ) ? sanitize_key( wp_unslash( $_GET['tms_error'] ) ) : '' );
$messages     = array(
	'tip_added'       => __( 'Record added successfully. / መዝገቡ በተሳካ ሁኔታ ተመዝግቧል።', 'tip-management-system' ),
	'status_updated'  => __( 'Record status updated. / የመዝገቡ ሁኔታ ተዘምኗል።', 'tip-management-system' ),
	'tip_deleted'     => __( 'Record deleted. / መዝገቡ ተሰርዟል።', 'tip-management-system' ),
	'public_approved' => __( 'Public report approved. / የሕዝብ ጥቆማው ጸድቋል።', 'tip-management-system' ),
	'public_rejected' => __( 'Public report rejected. / የሕዝብ ጥቆማው ውድቅ ተደርጓል።', 'tip-management-system' ),
	'profile_updated' => __( 'Your display name was updated. / የሚታየው ስምዎ ተዘምኗል።', 'tip-management-system' ),
	'password_updated' => __( 'Your password was updated. / የይለፍ ቃልዎ ተዘምኗል።', 'tip-management-system' ),
	'resource_saved'  => __( 'Resource saved and published. / ሰነዱ ተቀምጦ ታትሟል።', 'tip-management-system' ),
	'resource_deleted' => __( 'Resource moved to the trash. / ሰነዱ ወደ መጣያ ተወስዷል።', 'tip-management-system' ),
);
$errors       = array(
	'missing_fields' => __( 'Complete all required fields. / እባክዎ አስፈላጊ መስኮችን ይሙሉ።', 'tip-management-system' ),
	'invalid_id'     => __( 'Invalid record. / የመዝገብ መለያው ትክክል አይደለም።', 'tip-management-system' ),
	'not_found'      => __( 'Record not found. / መዝገቡ አልተገኘም።', 'tip-management-system' ),
	'profile_name_required'       => __( 'Enter a display name. / የሚታይ ስም ያስገቡ።', 'tip-management-system' ),
	'profile_update_failed'       => __( 'The display name could not be updated. / የሚታየው ስም ማዘመን አልተቻለም።', 'tip-management-system' ),
	'current_password_incorrect'  => __( 'The current password is incorrect. / አሁን ያለው የይለፍ ቃል ትክክል አይደለም።', 'tip-management-system' ),
	'password_too_short'          => __( 'Use a new password with at least 6 characters. / አዲሱ የይለፍ ቃል ቢያንስ 6 ቁምፊዎች ይኑሩት።', 'tip-management-system' ),
	'password_mismatch'           => __( 'The new passwords do not match. / አዲሶቹ የይለፍ ቃሎች አይዛመዱም።', 'tip-management-system' ),
	'password_update_failed'      => __( 'The password could not be updated. / የይለፍ ቃሉን ማዘመን አልተቻለም።', 'tip-management-system' ),
	'other_sector_required'       => __( 'Please specify the sector you selected as Other. / እባክዎ ሌላ የመረጡትን ዘርፍ ይግለጹ።', 'tip-management-system' ),
	'drive_not_configured'        => __( 'Google Drive is not connected. Please contact the site administrator. / Google Drive አልተገናኘም። እባክዎ አስተዳዳሪውን ያነጋግሩ።', 'tip-management-system' ),
	'email_not_configured'        => __( 'The administrator has not configured the attachment email. / አስተዳዳሪው የአባሪ ኢሜይል አላዘጋጀም።', 'tip-management-system' ),
	'attachment_too_large'        => __( 'Attachments must be 10 MB or smaller. / አባሪው ከ10 MB መብለጥ የለበትም።', 'tip-management-system' ),
	'attachment_type_not_allowed' => __( 'This attachment type is not allowed. / ይህ የፋይል አይነት አይፈቀድም።', 'tip-management-system' ),
	'attachment_failed'           => __( 'The attachment could not be uploaded. / አባሪውን መጫን አልተቻለም።', 'tip-management-system' ),
	'attachment_email_failed'     => __( 'The attachment email could not be sent. Please try again later. / ኢሜይሉን መላክ አልተቻለም። እባክዎ ቆይተው ይሞክሩ።', 'tip-management-system' ),
	'save_failed'                 => __( 'The report could not be saved. / ጥቆማውን ማስቀመጥ አልተቻለም።', 'tip-management-system' ),
	'resource_not_found'          => __( 'Resource not found. / ሰነዱ አልተገኘም።', 'tip-management-system' ),
	'resource_creation_disabled'  => __( 'Adding new resources is disabled. / አዲስ ሰነድ ማከል ተዘግቷል።', 'tip-management-system' ),
	'resource_fields_required'    => __( 'Enter a title and select a category. / ርዕስ ያስገቡና ምድብ ይምረጡ።', 'tip-management-system' ),
	'resource_category_name_required' => __( 'Specify the document type when you choose Other document. / ሌላ ሰነድ ሲመርጡ የሰነዱን አይነት ይግለጹ።', 'tip-management-system' ),
	'resource_save_failed'        => __( 'The resource could not be saved. / ሰነዱን ማስቀመጥ አልተቻለም።', 'tip-management-system' ),
	'resource_file_upload_failed' => __( 'The resource was not saved because a file upload failed. / የፋይል ጭነት ባለመሳካቱ ሰነዱ አልተቀመጠም።', 'tip-management-system' ),
	'resource_file_type_not_allowed' => __( 'A file type is not allowed. Use PDF, Word, Excel, CSV, or TXT. / የፋይሉ አይነት አይፈቀድም። PDF፣ Word፣ Excel፣ CSV ወይም TXT ይጠቀሙ።', 'tip-management-system' ),
	'resource_delete_failed'      => __( 'The resource could not be deleted. / ሰነዱን መሰረዝ አልተቻለም።', 'tip-management-system' ),
);
$available_sections = $is_supervisor
	? array( 'supervisor-tools', 'data-entry', 'case-management' )
	: array( 'data-entry', 'case-management' );
$default_section    = $is_supervisor ? 'supervisor-tools' : 'data-entry';
$raw_section        = isset( $_GET['tms_section'] ) ? wp_unslash( $_GET['tms_section'] ) : '';
$requested_section  = is_string( $raw_section ) ? sanitize_key( $raw_section ) : '';
$active_section     = in_array( $requested_section, $available_sections, true ) ? $requested_section : $default_section;
?>
<div class="tms-staff-dashboard" role="region" aria-label="<?php esc_attr_e( 'Staff workspace / የሰራተኞች የሥራ ቦታ', 'tip-management-system' ); ?>">
	<header class="tms-staff-header">
		<div class="tms-staff-heading">
			<p class="tms-staff-eyebrow">
				<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 20 6v5c0 5-3.4 8.5-8 10-4.6-1.5-8-5-8-10V6l8-3Z"/><path d="m8.5 12 2.2 2.2 4.8-5"/></svg>
				<span><?php esc_html_e( 'Staff workspace / የሰራተኞች የሥራ ቦታ', 'tip-management-system' ); ?></span>
			</p>
			<h1>
				<span class="tms-staff-title-english"><?php esc_html_e( 'Report Corruption', 'tip-management-system' ); ?></span>
				<span class="tms-staff-title-amharic" lang="am"><?php esc_html_e( 'ሙስናን ሪፖርት ያድርጉ', 'tip-management-system' ); ?></span>
			</h1>
			<p class="tms-staff-user">
				<span class="tms-staff-user-avatar" aria-hidden="true">
					<svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c.7-3.5 3.2-5.3 7-5.3s6.3 1.8 7 5.3"/></svg>
				</span>
				<?php echo esc_html( $user->display_name ); ?>
				<span class="tms-role-badge <?php echo $is_supervisor ? 'is-supervisor' : 'is-encoder'; ?>">
					<?php echo $is_supervisor ? esc_html__( 'Supervisor / አስተዳዳሪ', 'tip-management-system' ) : esc_html__( 'Encoder / መዝገብ አቅራቢ', 'tip-management-system' ); ?>
				</span>
			</p>
		</div>
		<div class="tms-staff-header-actions">
			<?php if ( current_user_can( 'tms_export_csv' ) ) : ?>
				<a class="tms-button is-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tms_export_csv' ), 'tms_export_csv', 'tms_nonce' ) ); ?>">
					<?php esc_html_e( 'Export CSV / CSV አውርድ', 'tip-management-system' ); ?>
				</a>
			<?php endif; ?>
			<a class="tms-logout-link" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">
				<?php esc_html_e( 'Sign out / ውጣ', 'tip-management-system' ); ?>
			</a>
		</div>
	</header>

	<?php if ( isset( $messages[ $message_code ] ) ) : ?>
		<div class="tms-staff-notice is-success" role="status"><?php echo esc_html( $messages[ $message_code ] ); ?></div>
	<?php endif; ?>
	<?php if ( isset( $errors[ $error_code ] ) ) : ?>
		<div class="tms-staff-notice is-error" role="alert"><?php echo esc_html( $errors[ $error_code ] ); ?></div>
	<?php endif; ?>

	<details class="tms-profile-settings" <?php echo isset( $_GET['tms_profile'] ) ? 'open' : ''; ?>>
		<summary><?php esc_html_e( 'Account settings / የመለያ ቅንብሮች', 'tip-management-system' ); ?></summary>
		<div class="tms-profile-settings-grid">
			<form class="tms-profile-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'tms_update_profile', 'tms_nonce' ); ?>
				<input type="hidden" name="action" value="tms_update_profile">
				<h2><?php esc_html_e( 'Change display name / የሚታይ ስም ይቀይሩ', 'tip-management-system' ); ?></h2>
				<label for="tms-display-name"><?php esc_html_e( 'Display name / የሚታይ ስም', 'tip-management-system' ); ?></label>
				<input id="tms-display-name" name="display_name" type="text" maxlength="250" value="<?php echo esc_attr( $user->display_name ); ?>" autocomplete="name" required>
				<button class="tms-button is-primary" type="submit"><?php esc_html_e( 'Save name / ስም ያስቀምጡ', 'tip-management-system' ); ?></button>
			</form>
			<form class="tms-profile-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'tms_update_password', 'tms_nonce' ); ?>
				<input type="hidden" name="action" value="tms_update_password">
				<h2><?php esc_html_e( 'Change password / የይለፍ ቃል ይቀይሩ', 'tip-management-system' ); ?></h2>
				<label for="tms-current-password"><?php esc_html_e( 'Current password / አሁን ያለው የይለፍ ቃል', 'tip-management-system' ); ?></label>
				<input id="tms-current-password" name="current_password" type="password" autocomplete="current-password" required>
				<label for="tms-new-password"><?php esc_html_e( 'New password (at least 6 characters) / አዲስ የይለፍ ቃል (ቢያንስ 6 ቁምፊዎች)', 'tip-management-system' ); ?></label>
				<input id="tms-new-password" name="new_password" type="password" minlength="6" autocomplete="new-password" required>
				<label for="tms-confirm-password"><?php esc_html_e( 'Confirm new password / አዲሱን የይለፍ ቃል ያረጋግጡ', 'tip-management-system' ); ?></label>
				<input id="tms-confirm-password" name="confirm_password" type="password" minlength="6" autocomplete="new-password" required>
				<button class="tms-button is-primary" type="submit"><?php esc_html_e( 'Update password / የይለፍ ቃል ያዘምኑ', 'tip-management-system' ); ?></button>
			</form>
		</div>
	</details>

	<section class="tms-staff-metrics" aria-label="<?php esc_attr_e( 'Report summary / የጥቆማ ማጠቃለያ', 'tip-management-system' ); ?>">
		<article class="tms-metric-card">
			<span><?php esc_html_e( 'Total records / ጠቅላላ መዝገቦች', 'tip-management-system' ); ?></span>
			<strong><?php echo esc_html( number_format_i18n( $kpis['total'] ) ); ?></strong>
		</article>
		<article class="tms-metric-card">
			<span><?php esc_html_e( 'In progress / በሂደት ላይ', 'tip-management-system' ); ?></span>
			<strong class="is-amber"><?php echo esc_html( number_format_i18n( $kpis['in_progress'] ) ); ?></strong>
		</article>
		<article class="tms-metric-card">
			<span><?php esc_html_e( 'Charged / ክስ ተመስርቷል', 'tip-management-system' ); ?></span>
			<strong class="is-red"><?php echo esc_html( number_format_i18n( $kpis['charged'] ) ); ?></strong>
		</article>
		<article class="tms-metric-card">
			<span><?php esc_html_e( 'Resolved / ውሳኔ አግኝቷል', 'tip-management-system' ); ?></span>
			<strong class="is-green"><?php echo esc_html( number_format_i18n( $kpis['resolved'] ) ); ?></strong>
		</article>
		<?php if ( $is_supervisor ) : ?>
			<article class="tms-metric-card is-pending">
				<span><?php esc_html_e( 'Awaiting review / ግምገማ የሚጠብቁ', 'tip-management-system' ); ?></span>
				<strong><?php echo esc_html( number_format_i18n( $pending_count ) ); ?></strong>
			</article>
		<?php endif; ?>
	</section>

	<div class="tms-workspace-nav" role="tablist" aria-label="<?php esc_attr_e( 'Staff workspace sections / የሰራተኞች የሥራ ክፍሎች', 'tip-management-system' ); ?>">
		<?php if ( $is_supervisor ) : ?>
			<button class="tms-workspace-tab" id="tms-tab-supervisor-tools" type="button" role="tab" aria-controls="tms-panel-supervisor-tools" aria-selected="<?php echo 'supervisor-tools' === $active_section ? 'true' : 'false'; ?>" tabindex="<?php echo 'supervisor-tools' === $active_section ? '0' : '-1'; ?>" data-tms-section="supervisor-tools">
				<span class="tms-workspace-tab-icon" aria-hidden="true">
					<svg viewBox="0 0 24 24" fill="none"><path d="M12 3 20 6v5c0 5-3.4 8.5-8 10-4.6-1.5-8-5-8-10V6l8-3Z"/><path d="m8.5 12 2.2 2.2 4.8-5"/></svg>
				</span>
				<span class="tms-workspace-tab-copy">
					<strong><?php esc_html_e( 'Supervisor tools / የአስተዳዳሪ መሣሪያዎች', 'tip-management-system' ); ?></strong>
					<small><?php esc_html_e( 'Review public reports / የሕዝብ ጥቆማዎችን ይገምግሙ', 'tip-management-system' ); ?></small>
				</span>
				<span class="tms-workspace-tab-count"><?php echo esc_html( number_format_i18n( $pending_count ) ); ?></span>
			</button>
		<?php endif; ?>
		<?php if ( $can_add ) : ?>
			<button class="tms-workspace-tab" id="tms-tab-data-entry" type="button" role="tab" aria-controls="tms-panel-data-entry" aria-selected="<?php echo 'data-entry' === $active_section ? 'true' : 'false'; ?>" tabindex="<?php echo 'data-entry' === $active_section ? '0' : '-1'; ?>" data-tms-section="data-entry">
				<span class="tms-workspace-tab-icon" aria-hidden="true">
					<svg viewBox="0 0 24 24" fill="none"><path d="M12 5v14M5 12h14"/><circle cx="12" cy="12" r="9"/></svg>
				</span>
				<span class="tms-workspace-tab-copy">
					<strong><?php esc_html_e( 'Data entry / የመረጃ ማስገቢያ', 'tip-management-system' ); ?></strong>
					<small><?php esc_html_e( 'Create a new record / አዲስ መዝገብ ያስገቡ', 'tip-management-system' ); ?></small>
				</span>
				<span class="tms-workspace-tab-arrow" aria-hidden="true">→</span>
			</button>
		<?php endif; ?>
		<button class="tms-workspace-tab" id="tms-tab-case-management" type="button" role="tab" aria-controls="tms-panel-case-management" aria-selected="<?php echo 'case-management' === $active_section ? 'true' : 'false'; ?>" tabindex="<?php echo 'case-management' === $active_section ? '0' : '-1'; ?>" data-tms-section="case-management">
			<span class="tms-workspace-tab-icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none"><path d="M4 5h16v15H4z"/><path d="M8 9h8M8 13h8M8 17h5M8 2v3M16 2v3"/></svg>
			</span>
			<span class="tms-workspace-tab-copy">
				<strong><?php esc_html_e( 'Case management / የጉዳይ አስተዳደር', 'tip-management-system' ); ?></strong>
				<small><?php esc_html_e( 'Search and update records / መዝገቦችን ይፈልጉ እና ያዘምኑ', 'tip-management-system' ); ?></small>
			</span>
			<span class="tms-workspace-tab-count"><?php echo esc_html( number_format_i18n( $kpis['total'] ) ); ?></span>
		</button>
	</div>

	<?php if ( $is_supervisor ) : ?>
		<div class="tms-workspace-panel" id="tms-panel-supervisor-tools" role="tabpanel" aria-labelledby="tms-tab-supervisor-tools" tabindex="0" <?php echo 'supervisor-tools' !== $active_section ? 'hidden' : ''; ?>>
		<section class="tms-staff-section">
			<div class="tms-section-heading">
				<div>
					<p class="tms-staff-eyebrow"><?php esc_html_e( 'Supervisor tools / የአስተዳዳሪ መሣሪያዎች', 'tip-management-system' ); ?></p>
					<h2><?php esc_html_e( 'Public reports awaiting review / ግምገማ የሚጠብቁ የሕዝብ ጥቆማዎች', 'tip-management-system' ); ?></h2>
				</div>
			</div>
			<?php if ( empty( $pending ) ) : ?>
				<p class="tms-empty-state"><?php esc_html_e( 'There are no reports awaiting review. / ግምገማ የሚጠብቅ ጥቆማ የለም።', 'tip-management-system' ); ?></p>
			<?php else : ?>
				<div class="tms-pending-list">
					<?php foreach ( $pending as $public_tip ) : ?>
						<article class="tms-pending-card">
							<div class="tms-pending-topline">
								<code><?php echo esc_html( $public_tip->tracking_code ); ?></code>
								<time><?php echo esc_html( $public_tip->created_at ); ?></time>
							</div>
							<p><strong><?php echo esc_html( $public_tip->location ); ?></strong> · <?php echo esc_html( $public_tip->accused_entity ); ?></p>
							<p class="tms-muted"><?php echo esc_html( TMS_Helpers::format_sector( $public_tip->sector, $public_tip->other_sector ) ); ?></p>
							<p class="tms-report-description"><?php echo esc_html( $public_tip->description ); ?></p>
							<?php foreach ( TMS_Google_Drive::get_report_attachments( $public_tip ) as $attachment_index => $public_attachment ) : ?>
								<p>
									<?php if ( in_array( $public_attachment['delivery'] ?? '', array( 'drive', 'local' ), true ) ) : ?>
										<a href="<?php echo esc_url( TMS_Helpers::get_attachment_download_url( 'public', (int) $public_tip->id, $attachment_index ) ); ?>"><?php echo esc_html( sprintf( __( 'Download attachment: %s', 'tip-management-system' ), $public_attachment['name'] ) ); ?></a>
										<?php if ( preg_match( '/\.(pdf|jpe?g|png|gif)$/i', (string) $public_attachment['name'] ) ) : ?>
											<a href="<?php echo esc_url( TMS_Helpers::get_attachment_download_url( 'public', (int) $public_tip->id, $attachment_index, true ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview', 'tip-management-system' ); ?></a>
										<?php endif; ?>
									<?php elseif ( 'email' === ( $public_attachment['delivery'] ?? '' ) ) : ?>
										<span class="tms-muted"><?php echo esc_html( sprintf( __( 'Attachment emailed to administrator: %s', 'tip-management-system' ), $public_attachment['name'] ) ); ?></span>
									<?php endif; ?>
								</p>
							<?php endforeach; ?>
							<div class="tms-review-actions">
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<?php wp_nonce_field( 'tms_approve_public', 'tms_nonce' ); ?>
									<input type="hidden" name="action" value="tms_approve_public">
									<input type="hidden" name="id" value="<?php echo esc_attr( $public_tip->id ); ?>">
									<input type="hidden" name="tms_section" value="supervisor-tools">
									<button class="tms-button is-primary" type="submit"><?php esc_html_e( 'Approve / አጽድቅ', 'tip-management-system' ); ?></button>
								</form>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<?php wp_nonce_field( 'tms_reject_public', 'tms_nonce' ); ?>
									<input type="hidden" name="action" value="tms_reject_public">
									<input type="hidden" name="id" value="<?php echo esc_attr( $public_tip->id ); ?>">
									<input type="hidden" name="tms_section" value="supervisor-tools">
									<button class="tms-button is-danger" type="submit"><?php esc_html_e( 'Reject / ውድቅ አድርግ', 'tip-management-system' ); ?></button>
								</form>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</section>
		</div>
	<?php endif; ?>

	<?php if ( $can_add ) : ?>
		<div class="tms-workspace-panel" id="tms-panel-data-entry" role="tabpanel" aria-labelledby="tms-tab-data-entry" tabindex="0" <?php echo 'data-entry' !== $active_section ? 'hidden' : ''; ?>>
		<section class="tms-staff-section">
			<div class="tms-section-heading">
				<div>
					<p class="tms-staff-eyebrow"><?php esc_html_e( 'Data entry / የመረጃ ማስገቢያ', 'tip-management-system' ); ?></p>
					<h2><?php esc_html_e( 'Add a report / አዲስ ጥቆማ ያስገቡ', 'tip-management-system' ); ?></h2>
				</div>
			</div>
			<form class="tms-staff-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'tms_add_tip', 'tms_nonce' ); ?>
				<input type="hidden" name="action" value="tms_add_tip">
				<input type="hidden" name="tms_section" value="data-entry">
				<div class="tms-form-grid">
					<div class="tms-staff-field">
						<label for="tms-location"><?php esc_html_e( 'Location / ቦታ', 'tip-management-system' ); ?></label>
						<input id="tms-location" name="location" type="text" required>
					</div>
					<div class="tms-staff-field">
						<label for="tms-submission-date"><?php esc_html_e( 'Submission date / የቀረበበት ቀን (የኢትዮጵያ ቀን መቁጠሪያ)', 'tip-management-system' ); ?></label>
						<input id="tms-submission-date" name="submission_date" type="date" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>">
					</div>
					<div class="tms-staff-field">
						<label for="tms-accused"><?php esc_html_e( 'Reported person or organization / የተጠቆመው አካል', 'tip-management-system' ); ?></label>
						<input id="tms-accused" name="accused_entity" type="text" required>
					</div>
					<div class="tms-staff-field">
						<label for="tms-sector"><?php esc_html_e( 'Sector / ዘርፍ', 'tip-management-system' ); ?></label>
						<select id="tms-sector" name="sector">
							<?php foreach ( $sectors as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="tms-staff-field" data-tms-other-sector-field hidden>
						<label for="tms-other-sector"><?php esc_html_e( 'Specify sector / ዘርፉን ይግለጹ', 'tip-management-system' ); ?></label>
						<input id="tms-other-sector" name="other_sector" type="text" maxlength="255">
					</div>
					<div class="tms-staff-field">
						<label for="tms-referral"><?php esc_html_e( 'Referral status / የሪፈራል ሁኔታ', 'tip-management-system' ); ?></label>
						<select id="tms-referral" name="referral_status">
							<?php foreach ( $referrals as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="tms-staff-field">
						<label for="tms-investigation"><?php esc_html_e( 'Investigation status / የምርመራ ሁኔታ', 'tip-management-system' ); ?></label>
						<select id="tms-investigation" name="investigation_status">
							<?php foreach ( $investigations as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="tms-staff-field is-full">
						<label for="tms-description"><?php esc_html_e( 'Report details / የጥቆማው ዝርዝር', 'tip-management-system' ); ?></label>
						<textarea id="tms-description" name="description" rows="4" required></textarea>
					</div>
					<div class="tms-staff-field is-full">
						<label for="tms-report-attachment"><?php esc_html_e( 'Optional attachment / አማራጭ አባሪ', 'tip-management-system' ); ?></label>
						<div class="tms-upload" data-tms-file-picker>
							<input id="tms-report-attachment" name="attachment[]" type="file" class="tms-upload-input" accept=".pdf,.jpg,.jpeg,.png,.gif,.txt,.csv,.doc,.docx,.xls,.xlsx" multiple>
							<label class="tms-upload-dropzone" for="tms-report-attachment" tabindex="0">
								<span class="tms-upload-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M5 14.5v3A2.5 2.5 0 0 0 7.5 20h9a2.5 2.5 0 0 0 2.5-2.5v-3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
								<span class="tms-upload-copy"><strong><?php esc_html_e( 'Drag and drop your files here', 'tip-management-system' ); ?></strong><span><?php esc_html_e( 'or browse from your device', 'tip-management-system' ); ?></span></span>
								<span class="tms-upload-browse"><?php esc_html_e( 'Choose files', 'tip-management-system' ); ?></span>
							</label>
							<div class="tms-upload-meta"><?php esc_html_e( 'Up to 5 files · 10 MB each · PDF, images, TXT, CSV, Word, Excel', 'tip-management-system' ); ?></div>
							<div class="tms-upload-error" role="alert" hidden></div>
							<ul class="tms-upload-list" aria-live="polite"></ul>
						</div>
					</div>
				</div>
				<button class="tms-button is-primary" type="submit"><?php esc_html_e( 'Save report / ጥቆማውን ያስቀምጡ', 'tip-management-system' ); ?></button>
			</form>
		</section>
		</div>
	<?php endif; ?>

	<div class="tms-workspace-panel" id="tms-panel-case-management" role="tabpanel" aria-labelledby="tms-tab-case-management" tabindex="0" <?php echo 'case-management' !== $active_section ? 'hidden' : ''; ?>>
	<section class="tms-staff-section">
		<div class="tms-section-heading">
			<div>
				<p class="tms-staff-eyebrow"><?php esc_html_e( 'Case management / የጉዳይ አስተዳደር', 'tip-management-system' ); ?></p>
				<h2><?php esc_html_e( 'Recent records / የቅርብ ጊዜ መዝገቦች', 'tip-management-system' ); ?></h2>
			</div>
			<p class="tms-muted"><?php esc_html_e( 'Showing the latest 100 records. / የቅርብ ጊዜ 100 መዝገቦች ይታያሉ።', 'tip-management-system' ); ?></p>
		</div>
		<form class="tms-staff-filters" method="get" action="<?php echo esc_url( TMS_Helpers::get_staff_dashboard_url() ); ?>">
			<input type="hidden" name="tms_section" value="case-management">
			<div class="tms-staff-field">
				<label for="tms-search"><?php esc_html_e( 'Search / ፈልግ', 'tip-management-system' ); ?></label>
				<input id="tms-search" name="tms_search" type="search" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Location, reported party, or details / ቦታ፣ አካል ወይም ዝርዝር', 'tip-management-system' ); ?>">
			</div>
			<div class="tms-staff-field">
				<label for="tms-filter-sector"><?php esc_html_e( 'Sector / ዘርፍ', 'tip-management-system' ); ?></label>
				<select id="tms-filter-sector" name="tms_sector">
					<option value=""><?php esc_html_e( 'All sectors / ሁሉም ዘርፎች', 'tip-management-system' ); ?></option>
					<?php foreach ( $sectors as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $sector_filter, $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="tms-staff-field">
				<label for="tms-filter-referral"><?php esc_html_e( 'Referral / ሪፈራል', 'tip-management-system' ); ?></label>
				<select id="tms-filter-referral" name="tms_referral">
					<option value=""><?php esc_html_e( 'All statuses / ሁሉም ሁኔታዎች', 'tip-management-system' ); ?></option>
					<?php foreach ( $referrals as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $referral_filter, $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="tms-staff-field">
				<label for="tms-filter-investigation"><?php esc_html_e( 'Investigation / ምርመራ', 'tip-management-system' ); ?></label>
				<select id="tms-filter-investigation" name="tms_investigation">
					<option value=""><?php esc_html_e( 'All statuses / ሁሉም ሁኔታዎች', 'tip-management-system' ); ?></option>
					<?php foreach ( $investigations as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $investigation_filter, $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="tms-filter-actions">
				<button class="tms-button is-primary" type="submit"><?php esc_html_e( 'Apply filters / ፈልግ', 'tip-management-system' ); ?></button>
				<a class="tms-button is-secondary" href="<?php echo esc_url( TMS_Helpers::get_staff_dashboard_url() ); ?>"><?php esc_html_e( 'Clear / አጽዳ', 'tip-management-system' ); ?></a>
			</div>
		</form>
		<div class="tms-records-wrap">
			<table class="tms-records-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'ID', 'tip-management-system' ); ?></th>
						<th><?php esc_html_e( 'Location / ቦታ', 'tip-management-system' ); ?></th>
						<th><?php esc_html_e( 'Date / ቀን', 'tip-management-system' ); ?></th>
						<th><?php esc_html_e( 'Reported party / የተጠቆመው', 'tip-management-system' ); ?></th>
						<th><?php esc_html_e( 'Sector / ዘርፍ', 'tip-management-system' ); ?></th>
						<th><?php esc_html_e( 'Attachment / አባሪ', 'tip-management-system' ); ?></th>
						<th><?php esc_html_e( 'Referral / ሪፈራል', 'tip-management-system' ); ?></th>
						<th><?php esc_html_e( 'Investigation / ምርመራ', 'tip-management-system' ); ?></th>
						<?php if ( $can_edit || $can_delete ) : ?>
							<th><?php esc_html_e( 'Actions / ድርጊቶች', 'tip-management-system' ); ?></th>
						<?php endif; ?>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $tips ) ) : ?>
						<tr><td class="tms-empty-state" colspan="<?php echo esc_attr( $can_edit || $can_delete ? '9' : '8' ); ?>"><?php esc_html_e( 'No records yet. / እስካሁን መዝገብ የለም።', 'tip-management-system' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $tips as $tip ) : ?>
							<?php $form_id = 'tms-status-form-' . absint( $tip->id ); ?>
							<tr>
								<td data-label="ID"><?php echo esc_html( $tip->id ); ?></td>
								<td data-label="<?php esc_attr_e( 'Location / ቦታ', 'tip-management-system' ); ?>"><?php echo esc_html( $tip->location ); ?></td>
								<td data-label="<?php esc_attr_e( 'Date / ቀን', 'tip-management-system' ); ?>"><?php echo esc_html( $tip->submission_date ); ?></td>
								<td data-label="<?php esc_attr_e( 'Reported party / የተጠቆመው', 'tip-management-system' ); ?>"><?php echo esc_html( $tip->accused_entity ); ?></td>
								<td data-label="<?php esc_attr_e( 'Sector / ዘርፍ', 'tip-management-system' ); ?>"><?php echo esc_html( TMS_Helpers::format_sector( $tip->sector, $tip->other_sector ) ); ?></td>
								<td data-label="<?php esc_attr_e( 'Attachment / አባሪ', 'tip-management-system' ); ?>">
									<?php $tip_attachments = TMS_Google_Drive::get_report_attachments( $tip ); ?>
									<?php if ( ! empty( $tip_attachments ) ) : ?>
										<?php foreach ( $tip_attachments as $attachment_index => $tip_attachment ) : ?>
											<div>
												<?php if ( in_array( $tip_attachment['delivery'] ?? '', array( 'drive', 'local' ), true ) ) : ?>
													<a href="<?php echo esc_url( TMS_Helpers::get_attachment_download_url( 'tip', (int) $tip->id, $attachment_index ) ); ?>"><?php echo esc_html( $tip_attachment['name'] ); ?></a>
													<?php if ( preg_match( '/\.(pdf|jpe?g|png|gif)$/i', (string) $tip_attachment['name'] ) ) : ?>
														<a href="<?php echo esc_url( TMS_Helpers::get_attachment_download_url( 'tip', (int) $tip->id, $attachment_index, true ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview', 'tip-management-system' ); ?></a>
													<?php endif; ?>
												<?php elseif ( 'email' === ( $tip_attachment['delivery'] ?? '' ) ) : ?>
													<?php echo esc_html( sprintf( __( 'Emailed: %s', 'tip-management-system' ), $tip_attachment['name'] ) ); ?>
												<?php endif; ?>
											</div>
										<?php endforeach; ?>
									<?php else : ?>
										—
									<?php endif; ?>
								</td>
								<td data-label="<?php esc_attr_e( 'Referral / ሪፈራል', 'tip-management-system' ); ?>">
									<?php if ( $can_edit ) : ?>
										<select name="referral_status" form="<?php echo esc_attr( $form_id ); ?>">
											<?php foreach ( $referrals as $value => $label ) : ?>
												<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $tip->referral_status, $value ); ?>><?php echo esc_html( $label ); ?></option>
											<?php endforeach; ?>
										</select>
									<?php else : ?>
										<?php echo esc_html( $referrals[ $tip->referral_status ] ?? $tip->referral_status ); ?>
									<?php endif; ?>
								</td>
								<td data-label="<?php esc_attr_e( 'Investigation / ምርመራ', 'tip-management-system' ); ?>">
									<?php if ( $can_edit ) : ?>
										<select name="investigation_status" form="<?php echo esc_attr( $form_id ); ?>">
											<?php foreach ( $investigations as $value => $label ) : ?>
												<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $tip->investigation_status, $value ); ?>><?php echo esc_html( $label ); ?></option>
											<?php endforeach; ?>
										</select>
									<?php else : ?>
										<?php echo esc_html( $investigations[ $tip->investigation_status ] ?? $tip->investigation_status ); ?>
									<?php endif; ?>
								</td>
								<?php if ( $can_edit || $can_delete ) : ?>
									<td class="tms-record-actions" data-label="<?php esc_attr_e( 'Actions / ድርጊቶች', 'tip-management-system' ); ?>">
										<?php if ( $can_edit ) : ?>
											<form id="<?php echo esc_attr( $form_id ); ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
												<?php wp_nonce_field( 'tms_update_status', 'tms_nonce' ); ?>
												<input type="hidden" name="action" value="tms_update_status">
												<input type="hidden" name="id" value="<?php echo esc_attr( $tip->id ); ?>">
												<input type="hidden" name="tms_section" value="case-management">
												<button class="tms-button is-small" type="submit"><?php esc_html_e( 'Update / አዘምን', 'tip-management-system' ); ?></button>
											</form>
										<?php endif; ?>
										<?php if ( $can_delete ) : ?>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Delete this record? This cannot be undone. / ይህን መዝገብ መሰረዝ ይፈልጋሉ?', 'tip-management-system' ) ); ?>');">
												<?php wp_nonce_field( 'tms_delete_tip_' . $tip->id, 'tms_nonce' ); ?>
												<input type="hidden" name="action" value="tms_delete_tip">
												<input type="hidden" name="id" value="<?php echo esc_attr( $tip->id ); ?>">
												<input type="hidden" name="tms_section" value="case-management">
												<button class="tms-button is-small is-danger" type="submit"><?php esc_html_e( 'Delete / ሰርዝ', 'tip-management-system' ); ?></button>
											</form>
										<?php endif; ?>
									</td>
								<?php endif; ?>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</section>
	</div>
</div>
