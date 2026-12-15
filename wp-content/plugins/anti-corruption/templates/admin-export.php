<?php
/**
 * Admin Export template
 *
 * @var array $kpis KPI counts.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

$export_url = wp_nonce_url( admin_url( 'admin-post.php?action=tms_export_csv' ), 'tms_export_csv', 'tms_nonce' );
?>
<div class="wrap" style="font-family: 'Noto Sans Ethiopic', sans-serif;">
    <h1 style="font-size: 23px; font-weight: 700; padding: 9px 0; margin: 0 0 15px;">
        <?php esc_html_e( 'ወደ Excel ወደድ / Export CSV', 'tip-management-system' ); ?>
    </h1>

    <div style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:32px; max-width:600px;">
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap:16px; margin-bottom:24px;">
            <div style="text-align:center; background:#f8fafc; border-radius:8px; padding:16px;">
                <div style="font-size:11px; color:#64748b;">ጠቅላላ</div>
                <div style="font-size:24px; font-weight:700; color:#1e293b;"><?php echo esc_html( number_format_i18n( $kpis['total'] ) ); ?></div>
            </div>
            <div style="text-align:center; background:#f8fafc; border-radius:8px; padding:16px;">
                <div style="font-size:11px; color:#64748b;">በሂደት</div>
                <div style="font-size:24px; font-weight:700; color:#f59e0b;"><?php echo esc_html( number_format_i18n( $kpis['in_progress'] ) ); ?></div>
            </div>
            <div style="text-align:center; background:#f8fafc; border-radius:8px; padding:16px;">
                <div style="font-size:11px; color:#64748b;">ተመስርቷል</div>
                <div style="font-size:24px; font-weight:700; color:#ef4444;"><?php echo esc_html( number_format_i18n( $kpis['charged'] ) ); ?></div>
            </div>
            <div style="text-align:center; background:#f8fafc; border-radius:8px; padding:16px;">
                <div style="font-size:11px; color:#64748b;">ተፈትቷል</div>
                <div style="font-size:24px; font-weight:700; color:#22c55e;"><?php echo esc_html( number_format_i18n( $kpis['resolved'] ) ); ?></div>
            </div>
        </div>

        <p style="font-size:14px; color:#475569; margin-bottom:20px;">
            <?php esc_html_e( 'ሁሉንም የጥቆማ መዝገቦች ወደ CSV (Excel-compatible) ፋይል ወደድ። የ Amharic ፊደላት በትክክል እንዲታዩ UTF-8 BOM ይካተታል።', 'tip-management-system' ); ?>
        </p>

        <a href="<?php echo esc_url( $export_url ); ?>" style="display:inline-flex; align-items:center; gap:8px; background:#16a34a; color:#fff; text-decoration:none; padding:12px 24px; border-radius:8px; font-size:15px; font-weight:600;">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
            </svg>
            <?php esc_html_e( 'CSV ፋይል ያውርዱ', 'tip-management-system' ); ?>
        </a>
    </div>
</div>
