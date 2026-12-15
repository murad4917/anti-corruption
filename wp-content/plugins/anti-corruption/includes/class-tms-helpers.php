<?php
/**
 * Helper class — constants, label mappings, tracking code generation.
 *
 * @package TipManagementSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class TMS_Helpers
 *
 * Central registry for sector labels, status labels, and utility functions.
 */
class TMS_Helpers {

    /**
     * Get the frontend staff dashboard URL.
     */
    public static function get_staff_dashboard_url(): string {
        return (string) add_query_arg( 'pagename', 'staff-dashboard', home_url( '/' ) );
    }

    /**
     * Build a nonce-protected staff download URL for a stored attachment.
     */
    public static function get_attachment_download_url( string $source, int $id, int $index = 0, bool $preview = false ): string {
        $action = 'tms_download_attachment_' . $source . '_' . $id;
        if ( $index > 0 ) {
            $action .= '_' . $index;
        }
        return wp_nonce_url(
            add_query_arg(
                array(
                    'action' => 'tms_download_attachment',
                    'source' => $source,
                    'id'     => $id,
                    'attachment' => $index,
                    'preview' => $preview ? 1 : 0,
                ),
                admin_url( 'admin-post.php' )
            ),
            $action
        );
    }

    /**
     * Sector value → Amharic label map.
     *
     * @return array<string,string>
     */
    public static function get_sectors(): array {
        return array(
            'land'        => __( 'መሬት', 'tip-management-system' ),
            'justice'     => __( 'ፍትሕ', 'tip-management-system' ),
            'procurement' => __( 'ግዥ', 'tip-management-system' ),
            'hr'          => __( 'የሰራተኞች ስምሪት', 'tip-management-system' ),
            'finance'     => __( 'ፋይናንስ', 'tip-management-system' ),
            'other'       => __( 'ሌላ', 'tip-management-system' ),
        );
    }

    /**
     * Get a display label for a sector, including the custom "Other" value.
     */
    public static function format_sector( string $sector, string $other_sector = '' ): string {
        $sectors = self::get_sectors();
        $label   = $sectors[ $sector ] ?? $sector;

        if ( 'other' === $sector && '' !== trim( $other_sector ) ) {
            $label .= ': ' . trim( $other_sector );
        }

        return $label;
    }

    /**
     * Sanitize a custom sector name to fit its database column.
     */
    public static function sanitize_other_sector( string $sector ): string {
        $sector = sanitize_text_field( $sector );

        return function_exists( 'mb_substr' )
            ? mb_substr( $sector, 0, 255, 'UTF-8' )
            : substr( $sector, 0, 255 );
    }

    /**
     * Referral status value → Amharic label map.
     *
     * @return array<string,string>
     */
    public static function get_referral_statuses(): array {
        return array(
            'sent_to_police'      => __( 'ለፖሊስ ተልኳል', 'tip-management-system' ),
            'sent_to_admin'       => __( 'በአስተዳደር እንዲፈታ ለሚመለከተው ተልኳል', 'tip-management-system' ),
            'under_investigation' => __( 'በቢሮ ደረጃ በመጣራት ላይ', 'tip-management-system' ),
        );
    }

    /**
     * Investigation status value → Amharic label map.
     *
     * @return array<string,string>
     */
    public static function get_investigation_statuses(): array {
        return array(
            'in_progress' => __( 'በሂደት ላይ', 'tip-management-system' ),
            'charged'     => __( 'ክስ ተመስርቷል', 'tip-management-system' ),
            'resolved'    => __( 'ውሳኔ አግኝቷል', 'tip-management-system' ),
        );
    }

    /**
     * Public tip status value → Amharic label map.
     *
     * @return array<string,string>
     */
    public static function get_public_statuses(): array {
        return array(
            'pending'   => __( 'በመገምገም ላይ', 'tip-management-system' ),
            'approved'  => __( 'ጸድቋል', 'tip-management-system' ),
            'rejected'  => __( 'ውድቅ ተደርጓል', 'tip-management-system' ),
        );
    }

    /**
     * Generate a unique tracking code (TIP-XXXXXX).
     *
     * @global wpdb $wpdb WordPress database abstraction object.
     * @return string Unique tracking code.
     */
    public static function generate_tracking_code(): string {
        global $wpdb;

        $table = $wpdb->prefix . 'tms_public_tips';
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

        do {
            $code = 'TIP-';
            for ( $i = 0; $i < 6; $i++ ) {
                $code .= $chars[ random_int( 0, strlen( $chars ) - 1 ) ];
            }
            $exists = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE tracking_code = %s", $code ) );
        } while ( $exists > 0 );

        return $code;
    }

    /**
     * Get KPI counts for the admin dashboard.
     *
     * @global wpdb $wpdb
     * @return array{total:int,in_progress:int,charged:int,resolved:int}
     */
    public static function get_kpi_counts(): array {
        global $wpdb;
        $table = $wpdb->prefix . 'tms_tips';

        $total       = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
        $in_progress = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE investigation_status = 'in_progress'" );
        $charged     = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE investigation_status = 'charged'" );
        $resolved    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE investigation_status = 'resolved'" );

        return array(
            'total'       => $total,
            'in_progress' => $in_progress,
            'charged'     => $charged,
            'resolved'    => $resolved,
        );
    }

    /**
     * Count pending public submissions.
     *
     * @global wpdb $wpdb
     * @return int
     */
    public static function get_pending_count(): int {
        global $wpdb;
        $table = $wpdb->prefix . 'tms_public_tips';
        return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status = 'pending'" );
    }

    /**
     * Validate a sector value.
     *
     * @param string $sector Sector to validate.
     * @return string Sanitized sector or 'other' default.
     */
    public static function validate_sector( string $sector ): string {
        $valid = array_keys( self::get_sectors() );
        return in_array( $sector, $valid, true ) ? $sector : 'other';
    }

    /**
     * Validate a referral status value.
     *
     * @param string $status Status to validate.
     * @return string
     */
    public static function validate_referral_status( string $status ): string {
        $valid = array_keys( self::get_referral_statuses() );
        return in_array( $status, $valid, true ) ? $status : 'under_investigation';
    }

    /**
     * Validate an investigation status value.
     *
     * @param string $status Status to validate.
     * @return string
     */
    public static function validate_investigation_status( string $status ): string {
        $valid = array_keys( self::get_investigation_statuses() );
        return in_array( $status, $valid, true ) ? $status : 'in_progress';
    }
}
