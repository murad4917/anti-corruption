<?php
/**
 * Admin Records / Dashboard template
 *
 * Variables available:
 * @var array  $tips           List of tip records.
 * @var array  $kpis           KPI counts (total, in_progress, charged, resolved).
 * @var int    $pending_count  Number of pending public submissions.
 * @var array  $sectors        Sector label map.
 * @var array  $referrals      Referral status label map.
 * @var array  $investigations Investigation status label map.
 * @var bool   $can_add        Current user can add tips.
 * @var bool   $can_edit       Current user can edit tips.
 * @var bool   $can_delete     Current user can delete tips.
 * @var bool   $can_export     Current user can export CSV.
 * @var string $search         Current search term.
 * @var string $sector_f       Current sector filter.
 * @var string $referral_f     Current referral filter.
 * @var string $invest_f       Current investigation filter.
 * @var bool   $show_kpi       Whether to show KPI cards.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// Message handling
$msg_code  = isset( $_GET['tms_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['tms_msg'] ) ) : '';
$err_code  = isset( $_GET['tms_error'] ) ? sanitize_text_field( wp_unslash( $_GET['tms_error'] ) ) : '';

$msg_map = array(
    'tip_added'        => 'ጥቆማ በተሳካ ሁኔታ ተመዝግቧል።',
    'status_updated'   => 'ሁኔታው በተሳካ ሁኔታ ዘመንቷል።',
    'tip_deleted'      => 'መዝገቡ ተሰርዟል።',
    'public_approved'  => 'የሕዝብ አቤቱታ ጸድቆ ወደ ዋና መዝገብ ተዛውሯል።',
    'public_rejected'  => 'የሕዝብ አቤቱታ ውድቅ ተደርጓል።',
);
$err_map = array(
    'missing_fields' => 'እባክዎ ሁሉንም አስፈላጊ መስኮች ይሙሉ።',
    'other_sector_required' => 'ሌላ ዘርፍ ከመረጡ ዘርፉን ይግለጹ።',
    'drive_not_configured' => 'Google Drive አልተገናኘም። አባሪ ለመጫን እባክዎ አስተዳዳሪውን ያነጋግሩ።',
    'email_not_configured' => 'አስተዳዳሪው የአባሪ ኢሜይል አላዘጋጀም።',
    'attachment_too_large' => 'አባሪው ከ10 MB መብለጥ የለበትም።',
    'attachment_type_not_allowed' => 'ይህ የፋይል አይነት አይፈቀድም።',
    'attachment_failed' => 'አባሪውን መጫን አልተቻለም።',
    'attachment_email_failed' => 'ኢሜይሉን መላክ አልተቻለም። እባክዎ ቆይተው ይሞክሩ።',
    'save_failed' => 'ጥቆማውን ማስቀመጥ አልተቻለም።',
    'invalid_id'     => 'የተሳሳተ መለያ ቁጥር።',
    'not_found'      => 'መዝገቡ አልተገኘም።',
);
?>

<div class="wrap tms-wrap" style="font-family: 'Noto Sans Ethiopic', sans-serif;">

    <!-- Message banners -->
    <?php if ( $msg_code && isset( $msg_map[ $msg_code ] ) ): ?>
        <div class="notice notice-success is-dismissible"><p><?php echo esc_html( $msg_map[ $msg_code ] ); ?></p></div>
    <?php endif; ?>
    <?php if ( $err_code && isset( $err_map[ $err_code ] ) ): ?>
        <div class="notice notice-error is-dismissible"><p><?php echo esc_html( $err_map[ $err_code ] ); ?></p></div>
    <?php endif; ?>

    <h1 class="tms-title" style="font-size: 23px; font-weight: 700; padding: 9px 0; margin: 0 0 15px;">
        <?php esc_html_e( 'የጥቆማ እና አቤቱታ ቅበላ ሲስተም', 'tip-management-system' ); ?>
    </h1>

    <?php if ( $show_kpi ): ?>
    <!-- KPI Summary Cards -->
    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:16px; margin-bottom:24px;">
        <div style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:20px;">
            <div style="font-size:13px; color:#64748b; margin-bottom:4px;">ጠቅላላ መዝገቦች</div>
            <div style="font-size:28px; font-weight:700; color:#1e293b;"><?php echo esc_html( number_format_i18n( $kpis['total'] ) ); ?></div>
        </div>
        <div style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:20px;">
            <div style="font-size:13px; color:#64748b; margin-bottom:4px;">በሂደት ላይ</div>
            <div style="font-size:28px; font-weight:700; color:#f59e0b;"><?php echo esc_html( number_format_i18n( $kpis['in_progress'] ) ); ?></div>
        </div>
        <div style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:20px;">
            <div style="font-size:13px; color:#64748b; margin-bottom:4px;">ክስ ተመስርቷል</div>
            <div style="font-size:28px; font-weight:700; color:#ef4444;"><?php echo esc_html( number_format_i18n( $kpis['charged'] ) ); ?></div>
        </div>
        <div style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:20px;">
            <div style="font-size:13px; color:#64748b; margin-bottom:4px;">ውሳኔ አግኝቷል</div>
            <div style="font-size:28px; font-weight:700; color:#22c55e;"><?php echo esc_html( number_format_i18n( $kpis['resolved'] ) ); ?></div>
        </div>
        <?php if ( current_user_can( 'tms_manage_public' ) && $pending_count > 0 ): ?>
        <div style="background:#fffbeb; border:2px solid #f59e0b; border-radius:12px; padding:20px;">
            <div style="font-size:13px; color:#92400e; margin-bottom:4px;">በመገምገም ላይ</div>
            <div style="font-size:28px; font-weight:700; color:#b45309;">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=tms-public-queue' ) ); ?>" style="color:#b45309; text-decoration:none;"><?php echo esc_html( number_format_i18n( $pending_count ) ); ?></a>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Quick Entry Form -->
    <?php if ( $can_add ): ?>
    <details style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:16px 20px; margin-bottom:20px;">
        <summary style="font-size:15px; font-weight:600; cursor:pointer; color:#1e293b;">
            + <?php esc_html_e( 'አዲስ ጥቆማ ይጨምሩ', 'tip-management-system' ); ?>
        </summary>
        <form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:16px; display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:12px;">
            <?php wp_nonce_field( 'tms_add_tip', 'tms_nonce' ); ?>
            <input type="hidden" name="action" value="tms_add_tip">
            <div>
                <label style="font-size:13px; color:#475569; display:block; margin-bottom:4px;"><?php esc_html_e( 'ዞን፣ ወረዳ / ከተማ', 'tip-management-system' ); ?></label>
                <input type="text" name="location" required style="width:100%; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:14px;">
            </div>
            <div>
                <label for="tms-admin-submission-date" style="font-size:13px; color:#475569; display:block; margin-bottom:4px;"><?php esc_html_e( 'Submission date / የቀረበበት ቀን (የኢትዮጵያ ቀን መቁጠሪያ)', 'tip-management-system' ); ?></label>
                <input id="tms-admin-submission-date" type="date" name="submission_date" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" style="width:100%; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:14px;">
            </div>
            <div>
                <label style="font-size:13px; color:#475569; display:block; margin-bottom:4px;"><?php esc_html_e( 'ተከሳሽ አካል', 'tip-management-system' ); ?></label>
                <input type="text" name="accused_entity" required style="width:100%; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:14px;">
            </div>
            <div>
                <label style="font-size:13px; color:#475569; display:block; margin-bottom:4px;"><?php esc_html_e( 'ዘርፍ', 'tip-management-system' ); ?></label>
                <select name="sector" style="width:100%; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:14px;">
                    <?php foreach ( $sectors as $val => $label ): ?>
                        <option value="<?php echo esc_attr( $val ); ?>"><?php echo esc_html( $label ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div data-tms-other-sector-field hidden>
                <label style="font-size:13px; color:#475569; display:block; margin-bottom:4px;"><?php esc_html_e( 'ዘርፉን ይግለጹ / Specify sector', 'tip-management-system' ); ?></label>
                <input type="text" name="other_sector" maxlength="255" style="width:100%; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:14px;">
            </div>
            <div>
                <label style="font-size:13px; color:#475569; display:block; margin-bottom:4px;"><?php esc_html_e( 'ያለበት ደረጃ', 'tip-management-system' ); ?></label>
                <select name="referral_status" style="width:100%; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:14px;">
                    <?php foreach ( $referrals as $val => $label ): ?>
                        <option value="<?php echo esc_attr( $val ); ?>"><?php echo esc_html( $label ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label style="font-size:13px; color:#475569; display:block; margin-bottom:4px;"><?php esc_html_e( 'የምርመራ ሁኔታ', 'tip-management-system' ); ?></label>
                <select name="investigation_status" style="width:100%; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:14px;">
                    <?php foreach ( $investigations as $val => $label ): ?>
                        <option value="<?php echo esc_attr( $val ); ?>"><?php echo esc_html( $label ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="grid-column: 1 / -1;">
                <label style="font-size:13px; color:#475569; display:block; margin-bottom:4px;"><?php esc_html_e( 'የጥቆማው አቤቱታ መግለጫ', 'tip-management-system' ); ?></label>
                <textarea name="description" rows="3" required style="width:100%; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:14px; resize:vertical;"></textarea>
            </div>
            <div style="grid-column: 1 / -1;">
                <label for="tms-admin-attachment" style="font-size:13px; color:#475569; display:block; margin-bottom:4px;"><?php esc_html_e( 'Optional attachment / አማራጭ አባሪ', 'tip-management-system' ); ?></label>
                <div class="tms-upload" data-tms-file-picker>
                    <input id="tms-admin-attachment" type="file" name="attachment[]" class="tms-upload-input" accept=".pdf,.jpg,.jpeg,.png,.gif,.txt,.csv,.doc,.docx,.xls,.xlsx" multiple>
                    <label class="tms-upload-dropzone" for="tms-admin-attachment" tabindex="0">
                        <span class="tms-upload-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M5 14.5v3A2.5 2.5 0 0 0 7.5 20h9a2.5 2.5 0 0 0 2.5-2.5v-3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                        <span class="tms-upload-copy"><strong><?php esc_html_e( 'Drag and drop your files here', 'tip-management-system' ); ?></strong><span><?php esc_html_e( 'or browse from your device', 'tip-management-system' ); ?></span></span>
                        <span class="tms-upload-browse"><?php esc_html_e( 'Choose files', 'tip-management-system' ); ?></span>
                    </label>
                    <div class="tms-upload-meta"><?php esc_html_e( 'Up to 5 files · 10 MB each · PDF, images, TXT, CSV, Word, Excel', 'tip-management-system' ); ?></div>
                    <div class="tms-upload-error" role="alert" hidden></div>
                    <ul class="tms-upload-list" aria-live="polite"></ul>
                </div>
            </div>
            <div style="grid-column: 1 / -1;">
                <button type="submit" style="background:#0ea5e9; color:#fff; border:none; padding:10px 24px; border-radius:8px; font-size:14px; font-weight:600; cursor:pointer;">
                    <?php esc_html_e( 'መዝገብ ያስገቡ', 'tip-management-system' ); ?>
                </button>
            </div>
        </form>
    </details>
    <?php endif; ?>

    <!-- Search & Filters -->
    <form method="get" action="" style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:16px; margin-bottom:16px; display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end;">
        <input type="hidden" name="page" value="tms-records">
        <div>
            <label style="font-size:12px; color:#64748b; display:block; margin-bottom:2px;"><?php esc_html_e( 'ፍለጋ', 'tip-management-system' ); ?></label>
            <input type="text" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="ኮድ፣ ቦታ፣ አካል..." style="padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:14px; min-width:200px;">
        </div>
        <div>
            <label style="font-size:12px; color:#64748b; display:block; margin-bottom:2px;"><?php esc_html_e( 'ዘርፍ', 'tip-management-system' ); ?></label>
            <select name="sector" style="padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:14px;">
                <option value=""><?php esc_html_e( 'ሁሉም', 'tip-management-system' ); ?></option>
                <?php foreach ( $sectors as $val => $label ): ?>
                    <option value="<?php echo esc_attr( $val ); ?>" <?php selected( $sector_f, $val ); ?>><?php echo esc_html( $label ); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label style="font-size:12px; color:#64748b; display:block; margin-bottom:2px;"><?php esc_html_e( 'ያለበት ደረጃ', 'tip-management-system' ); ?></label>
            <select name="referral" style="padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:14px;">
                <option value=""><?php esc_html_e( 'ሁሉም', 'tip-management-system' ); ?></option>
                <?php foreach ( $referrals as $val => $label ): ?>
                    <option value="<?php echo esc_attr( $val ); ?>" <?php selected( $referral_f, $val ); ?>><?php echo esc_html( $label ); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label style="font-size:12px; color:#64748b; display:block; margin-bottom:2px;"><?php esc_html_e( 'የምርመራ ሁኔታ', 'tip-management-system' ); ?></label>
            <select name="investigation" style="padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:14px;">
                <option value=""><?php esc_html_e( 'ሁሉም', 'tip-management-system' ); ?></option>
                <?php foreach ( $investigations as $val => $label ): ?>
                    <option value="<?php echo esc_attr( $val ); ?>" <?php selected( $invest_f, $val ); ?>><?php echo esc_html( $label ); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" style="background:#334155; color:#fff; border:none; padding:9px 16px; border-radius:6px; font-size:14px; cursor:pointer;"><?php esc_html_e( 'ፈልግ', 'tip-management-system' ); ?></button>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=tms-records' ) ); ?>" style="border:1px solid #cbd5e1; padding:9px 16px; border-radius:6px; font-size:14px; text-decoration:none; color:#475569;"><?php esc_html_e( 'አጽዳ', 'tip-management-system' ); ?></a>
        <?php if ( $can_export ): ?>
        <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tms_export_csv' ), 'tms_export_csv', 'tms_nonce' ) ); ?>" style="margin-left:auto; background:#16a34a; color:#fff; border:none; padding:9px 16px; border-radius:6px; font-size:14px; text-decoration:none; font-weight:600;">
            <?php esc_html_e( 'CSV Export', 'tip-management-system' ); ?>
        </a>
        <?php endif; ?>
    </form>

    <!-- Records Table -->
    <div style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; overflow-x:auto;">
        <table class="wp-list-table widefat fixed striped" style="font-size:13px;">
            <thead>
                <tr>
                    <th style="width:50px;"><?php esc_html_e( 'ተ.ቁ', 'tip-management-system' ); ?></th>
                    <th><?php esc_html_e( 'ቦታ', 'tip-management-system' ); ?></th>
                    <th><?php esc_html_e( 'ቀን', 'tip-management-system' ); ?></th>
                    <th><?php esc_html_e( 'ተከሳሽ አካል', 'tip-management-system' ); ?></th>
                    <th><?php esc_html_e( 'ዘርፍ', 'tip-management-system' ); ?></th>
                    <th><?php esc_html_e( 'አባሪ', 'tip-management-system' ); ?></th>
                    <th><?php esc_html_e( 'ያለበት ደረጃ', 'tip-management-system' ); ?></th>
                    <th><?php esc_html_e( 'የምርመራ ሁኔታ', 'tip-management-system' ); ?></th>
                    <?php if ( $can_edit ): ?>
                        <th style="width:80px;"><?php esc_html_e( 'ድርጊት', 'tip-management-system' ); ?></th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ( empty( $tips ) ): ?>
                    <tr><td colspan="<?php echo $can_edit ? 9 : 8; ?>" style="text-align:center; padding:30px; color:#94a3b8;"><?php esc_html_e( 'ምንም መዝገብ አልተገኘም።', 'tip-management-system' ); ?></td></tr>
                <?php else: foreach ( $tips as $tip ): ?>
                    <tr id="tms-row-<?php echo esc_attr( $tip->id ); ?>">
                        <td><?php echo esc_html( $tip->id ); ?></td>
                        <td><?php echo esc_html( $tip->location ); ?></td>
                        <td><?php echo esc_html( $tip->submission_date ); ?></td>
                        <td><?php echo esc_html( $tip->accused_entity ); ?></td>
                        <td><?php echo esc_html( TMS_Helpers::format_sector( $tip->sector, $tip->other_sector ) ); ?></td>
                        <td>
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
                        <td>
                            <select class="tms-inline-referral" data-id="<?php echo esc_attr( $tip->id ); ?>" <?php echo $can_edit ? '' : 'disabled'; ?> style="padding:4px 6px; border:1px solid #cbd5e1; border-radius:4px; font-size:12px;">
                                <?php foreach ( $referrals as $val => $label ): ?>
                                    <option value="<?php echo esc_attr( $val ); ?>" <?php selected( $tip->referral_status, $val ); ?>><?php echo esc_html( $label ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <select class="tms-inline-investigation" data-id="<?php echo esc_attr( $tip->id ); ?>" <?php echo $can_edit ? '' : 'disabled'; ?> style="padding:4px 6px; border:1px solid #cbd5e1; border-radius:4px; font-size:12px;">
                                <?php foreach ( $investigations as $val => $label ): ?>
                                    <option value="<?php echo esc_attr( $val ); ?>" <?php selected( $tip->investigation_status, $val ); ?>><?php echo esc_html( $label ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <?php if ( $can_edit ): ?>
                        <td style="white-space:nowrap;">
                            <button type="button" class="tms-save-inline button button-small" data-id="<?php echo esc_attr( $tip->id ); ?>"><?php esc_html_e( 'አስቀምጥ', 'tip-management-system' ); ?></button>
                            <?php if ( $can_delete ): ?>
                            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;" onsubmit="return confirm('<?php esc_attr_e( 'እርግጠኛ ነዎት?', 'tip-management-system' ); ?>')">
                                <?php wp_nonce_field( 'tms_delete_tip_' . $tip->id, 'tms_nonce' ); ?>
                                <input type="hidden" name="action" value="tms_delete_tip">
                                <input type="hidden" name="id" value="<?php echo esc_attr( $tip->id ); ?>">
                                <button type="submit" class="button button-small" style="color:#dc2626;" onclick="event.stopPropagation();"><?php esc_html_e( 'ሰርዝ', 'tip-management-system' ); ?></button>
                            </form>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <p style="color:#94a3b8; font-size:13px; margin-top:10px;"><?php echo esc_html( count( $tips ) ); ?> <?php esc_html_e( 'መዝገቦች ተገኝተዋል።', 'tip-management-system' ); ?></p>
</div>
