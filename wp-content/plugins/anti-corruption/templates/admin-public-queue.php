<?php
/**
 * Admin Public Submissions Queue template
 *
 * @var array $tips      List of public tip submissions.
 * @var array $sectors   Sector label map.
 * @var array $statuses  Public status label map.
 * @var string $status_filter Current status filter.
 */

if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="wrap" style="font-family: 'Noto Sans Ethiopic', sans-serif;">

    <h1 style="font-size: 23px; font-weight: 700; padding: 9px 0; margin: 0 0 15px;">
        <?php esc_html_e( 'የሕዝብ አቤቱታዎች ዳርዻ', 'tip-management-system' ); ?>
    </h1>

    <!-- Status filter tabs -->
    <div style="display:flex; gap:8px; margin-bottom:20px;">
        <a href="<?php echo esc_url( add_query_arg( 'status', 'pending', admin_url( 'admin.php?page=tms-public-queue' ) ) ); ?>"
           style="padding:8px 16px; border-radius:8px; font-size:14px; font-weight:600; text-decoration:none; <?php echo 'pending' === $status_filter ? 'background:#0ea5e9; color:#fff;' : 'background:#fff; border:1px solid #cbd5e1; color:#475569;'; ?>">
            <?php esc_html_e( 'በመገምገም ላይ', 'tip-management-system' ); ?>
        </a>
        <a href="<?php echo esc_url( add_query_arg( 'status', 'approved', admin_url( 'admin.php?page=tms-public-queue' ) ) ); ?>"
           style="padding:8px 16px; border-radius:8px; font-size:14px; font-weight:600; text-decoration:none; <?php echo 'approved' === $status_filter ? 'background:#0ea5e9; color:#fff;' : 'background:#fff; border:1px solid #cbd5e1; color:#475569;'; ?>">
            <?php esc_html_e( 'ጸድቋል', 'tip-management-system' ); ?>
        </a>
        <a href="<?php echo esc_url( add_query_arg( 'status', 'rejected', admin_url( 'admin.php?page=tms-public-queue' ) ) ); ?>"
           style="padding:8px 16px; border-radius:8px; font-size:14px; font-weight:600; text-decoration:none; <?php echo 'rejected' === $status_filter ? 'background:#0ea5e9; color:#fff;' : 'background:#fff; border:1px solid #cbd5e1; color:#475569;'; ?>">
            <?php esc_html_e( 'ውድቅ', 'tip-management-system' ); ?>
        </a>
        <a href="<?php echo esc_url( add_query_arg( 'status', 'all', admin_url( 'admin.php?page=tms-public-queue' ) ) ); ?>"
           style="padding:8px 16px; border-radius:8px; font-size:14px; font-weight:600; text-decoration:none; <?php echo 'all' === $status_filter ? 'background:#0ea5e9; color:#fff;' : 'background:#fff; border:1px solid #cbd5e1; color:#475569;'; ?>">
            <?php esc_html_e( 'ሁሉም', 'tip-management-system' ); ?>
        </a>
    </div>

    <?php if ( empty( $tips ) ): ?>
        <div style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:40px; text-align:center; color:#94a3b8;">
            <?php esc_html_e( 'ምንም አቤቱታ አልተገኘም።', 'tip-management-system' ); ?>
        </div>
    <?php else: foreach ( $tips as $tip ): ?>
        <div style="background:#fff; border:1px solid #e2e8f0; border-left:4px solid <?php echo 'pending' === $tip->status ? '#f59e0b' : ( 'approved' === $tip->status ? '#22c55e' : '#ef4444' ); ?>; border-radius:12px; padding:20px; margin-bottom:16px;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:12px; flex-wrap:wrap; gap:10px;">
                <div>
                    <code style="font-size:12px; background:#f1f5f9; padding:3px 8px; border-radius:4px; font-family:monospace;"><?php echo esc_html( $tip->tracking_code ); ?></code>
                    <span style="font-size:12px; color:#94a3b8; margin-left:8px;"><?php echo esc_html( $tip->created_at ); ?></span>
                    <span style="margin-left:8px; padding:2px 8px; border-radius:12px; font-size:11px; font-weight:600; <?php echo 'pending' === $tip->status ? 'background:#fef3c7; color:#92400e;' : ( 'approved' === $tip->status ? 'background:#dcfce7; color:#166534;' : 'background:#fee2e2; color:#991b1b;' ); ?>"><?php echo esc_html( $statuses[ $tip->status ] ?? $tip->status ); ?></span>
                </div>
                <?php if ( 'pending' === $tip->status ): ?>
                <div style="display:flex; gap:8px;">
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
                        <?php wp_nonce_field( 'tms_approve_public', 'tms_nonce' ); ?>
                        <input type="hidden" name="action" value="tms_approve_public">
                        <input type="hidden" name="id" value="<?php echo esc_attr( $tip->id ); ?>">
                        <button type="submit" style="background:#16a34a; color:#fff; border:none; padding:8px 14px; border-radius:6px; font-size:13px; font-weight:600; cursor:pointer;">
                            <?php esc_html_e( 'ጸድቅ & ወደ መዝገብ ተዛውር', 'tip-management-system' ); ?>
                        </button>
                    </form>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
                        <?php wp_nonce_field( 'tms_reject_public', 'tms_nonce' ); ?>
                        <input type="hidden" name="action" value="tms_reject_public">
                        <input type="hidden" name="id" value="<?php echo esc_attr( $tip->id ); ?>">
                        <button type="submit" style="background:#dc2626; color:#fff; border:none; padding:8px 14px; border-radius:6px; font-size:13px; font-weight:600; cursor:pointer;">
                            <?php esc_html_e( 'ውድቅ', 'tip-management-system' ); ?>
                        </button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap:12px; font-size:13px; margin-bottom:10px;">
                <div><span style="color:#94a3b8; font-size:11px; display:block;">ቦታ</span><span style="font-weight:500; color:#1e293b;"><?php echo esc_html( $tip->location ); ?></span></div>
                <div><span style="color:#94a3b8; font-size:11px; display:block;">ቀን</span><span style="color:#1e293b;"><?php echo esc_html( $tip->submission_date ); ?></span></div>
                <div><span style="color:#94a3b8; font-size:11px; display:block;">ተከሳሽ</span><span style="font-weight:500; color:#1e293b;"><?php echo esc_html( $tip->accused_entity ); ?></span></div>
                <div><span style="color:#94a3b8; font-size:11px; display:block;">ዘርፍ</span><span style="color:#1e293b;"><?php echo esc_html( TMS_Helpers::format_sector( $tip->sector, $tip->other_sector ) ); ?></span></div>
            </div>
            <div style="font-size:13px; color:#475569; background:#f8fafc; padding:10px 14px; border-radius:8px; white-space:pre-wrap;"><?php echo esc_html( $tip->description ); ?></div>
            <?php foreach ( TMS_Google_Drive::get_report_attachments( $tip ) as $attachment_index => $tip_attachment ) : ?>
                <p>
                    <?php if ( in_array( $tip_attachment['delivery'] ?? '', array( 'drive', 'local' ), true ) ) : ?>
                        <a href="<?php echo esc_url( TMS_Helpers::get_attachment_download_url( 'public', (int) $tip->id, $attachment_index ) ); ?>"><?php echo esc_html( sprintf( __( 'Download: %s', 'tip-management-system' ), $tip_attachment['name'] ) ); ?></a>
                        <?php if ( preg_match( '/\.(pdf|jpe?g|png|gif)$/i', (string) $tip_attachment['name'] ) ) : ?>
                            <a href="<?php echo esc_url( TMS_Helpers::get_attachment_download_url( 'public', (int) $tip->id, $attachment_index, true ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview', 'tip-management-system' ); ?></a>
                        <?php endif; ?>
                    <?php elseif ( 'email' === ( $tip_attachment['delivery'] ?? '' ) ) : ?>
                        <?php echo esc_html( sprintf( __( 'Attachment emailed to administrator: %s', 'tip-management-system' ), $tip_attachment['name'] ) ); ?>
                    <?php endif; ?>
                </p>
            <?php endforeach; ?>
        </div>
    <?php endforeach; endif; ?>
</div>
