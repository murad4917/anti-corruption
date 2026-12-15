<?php
/**
 * Activator class — creates database tables and custom user roles.
 *
 * @package TipManagementSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class TMS_Activator
 *
 * Handles plugin activation: dbDelta table creation, custom roles,
 * and capability assignments.
 */
class TMS_Activator {

    /**
     * Plugin activation routine.
     *
     * @global wpdb $wpdb
     */
    public static function activate(): void {
        self::create_tables();
        self::create_roles();
        update_option( 'tms_db_version', TMS_VERSION );
        flush_rewrite_rules();
    }

    /**
     * Apply database changes after a plugin update.
     */
    public static function maybe_upgrade(): void {
        if ( get_option( 'tms_db_version' ) === TMS_VERSION ) {
            return;
        }

        self::create_tables();
        update_option( 'tms_db_version', TMS_VERSION );
    }

    /**
     * Create or update the plugin's database tables.
     *
     * @global wpdb $wpdb
     */
    private static function create_tables(): void {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();
        $tips_table      = $wpdb->prefix . 'tms_tips';
        $public_table    = $wpdb->prefix . 'tms_public_tips';

        // -----------------------------------------------------------------------
        // Main tips table (verified/official records managed by staff)
        // -----------------------------------------------------------------------
        $sql_tips = "CREATE TABLE {$tips_table} (
            id                    BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            location              VARCHAR(255)  NOT NULL DEFAULT '',
            submission_date       DATE          NOT NULL DEFAULT '1970-01-01',
            accused_entity        VARCHAR(255)  NOT NULL DEFAULT '',
            description           TEXT          NOT NULL,
            sector                VARCHAR(20)   NOT NULL DEFAULT 'other',
            other_sector          VARCHAR(255)  NOT NULL DEFAULT '',
            attachment_drive_id   VARCHAR(255)  NOT NULL DEFAULT '',
            attachment_name       VARCHAR(255)  NOT NULL DEFAULT '',
            attachment_delivery   VARCHAR(20)   NOT NULL DEFAULT '',
            attachment_local_path VARCHAR(255)  NOT NULL DEFAULT '',
            attachment_list       LONGTEXT      NOT NULL,
            referral_status       VARCHAR(30)   NOT NULL DEFAULT 'under_investigation',
            investigation_status  VARCHAR(20)   NOT NULL DEFAULT 'in_progress',
            created_by            BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            created_at            DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at            DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY idx_sector (sector),
            KEY idx_referral (referral_status),
            KEY idx_investigation (investigation_status)
        ) {$charset_collate};";

        // -----------------------------------------------------------------------
        // Public tips table (anonymous citizen submissions)
        // -----------------------------------------------------------------------
        $sql_public = "CREATE TABLE {$public_table} (
            id                BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            tracking_code     VARCHAR(20)   NOT NULL DEFAULT '',
            location          VARCHAR(255)  NOT NULL DEFAULT '',
            submission_date   DATE          NOT NULL DEFAULT '1970-01-01',
            accused_entity    VARCHAR(255)  NOT NULL DEFAULT '',
            description       TEXT          NOT NULL,
            sector            VARCHAR(20)   NOT NULL DEFAULT 'other',
            other_sector      VARCHAR(255)  NOT NULL DEFAULT '',
            attachment_drive_id VARCHAR(255) NOT NULL DEFAULT '',
            attachment_name   VARCHAR(255)  NOT NULL DEFAULT '',
            attachment_delivery VARCHAR(20)  NOT NULL DEFAULT '',
            attachment_local_path VARCHAR(255) NOT NULL DEFAULT '',
            attachment_list     LONGTEXT      NOT NULL,
            status            VARCHAR(20)   NOT NULL DEFAULT 'pending',
            created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY tracking_code (tracking_code),
            KEY idx_status (status)
        ) {$charset_collate};";

        // Load dbDelta and execute
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql_tips );
        dbDelta( $sql_public );

    }

    /**
     * Create custom user roles and capabilities.
     */
    private static function create_roles(): void {

        // -----------------------------------------------------------------------
        // tms_supervisor — full management access
        // -----------------------------------------------------------------------
        $supervisor_caps = array(
            'read'                    => true,
            'tms_view_tips'           => true,
            'tms_add_tip'             => true,
            'tms_edit_tip'            => true,
            'tms_delete_tip'          => true,
            'tms_manage_public'       => true,
            'tms_approve_public'      => true,
            'tms_reject_public'       => true,
            'tms_export_csv'          => true,
            'tms_manage_users'        => true,
            'tms_view_dashboard'      => true,
        );

        remove_role( 'tms_supervisor' );
        add_role( 'tms_supervisor', __( 'የጥቆማ አስተዳዳሪ / Supervisor', 'tip-management-system' ), $supervisor_caps );

        // -----------------------------------------------------------------------
        // tms_encoder — limited data-entry access
        // -----------------------------------------------------------------------
        $encoder_caps = array(
            'read'                    => true,
            'tms_view_tips'           => true,
            'tms_add_tip'             => true,
            'tms_edit_tip'            => true,
            'tms_delete_tip'          => false,
            'tms_manage_public'       => false,
            'tms_approve_public'      => false,
            'tms_reject_public'       => false,
            'tms_export_csv'          => false,
            'tms_manage_users'        => false,
            'tms_view_dashboard'      => true,
        );

        remove_role( 'tms_encoder' );
        add_role( 'tms_encoder', __( 'የጥቆማ መዝገብ አቅራቢ / Encoder', 'tip-management-system' ), $encoder_caps );

        // -----------------------------------------------------------------------
        // Grant all supervisor capabilities to WordPress Administrator
        // -----------------------------------------------------------------------
        $admin = get_role( 'administrator' );
        if ( $admin ) {
            foreach ( $supervisor_caps as $cap => $grant ) {
                $admin->add_cap( $cap, $grant );
            }
        }
    }

    /**
     * Plugin deactivation routine.
     */
    public static function deactivate(): void {
        // Flush rewrite rules
        flush_rewrite_rules();

        // Note: we intentionally do NOT remove roles or drop tables on
        // deactivation — data preservation is critical. Cleanup happens
        // in uninstall.php only.
    }
}
