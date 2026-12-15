<?php
/**
 * Uninstall Tip and Complaint Management System
 *
 * Removes all plugin data: database tables, custom roles, and options.
 * This file is executed only when the plugin is deleted from WordPress.
 *
 * @package TipManagementSystem
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

global $wpdb;

// ---------------------------------------------------------------------------
// Drop custom database tables
// ---------------------------------------------------------------------------
$tips_table   = $wpdb->prefix . 'tms_tips';
$public_table = $wpdb->prefix . 'tms_public_tips';

$wpdb->query( "DROP TABLE IF EXISTS {$tips_table}" );
$wpdb->query( "DROP TABLE IF EXISTS {$public_table}" );

// ---------------------------------------------------------------------------
// Remove custom user roles
// ---------------------------------------------------------------------------
remove_role( 'tms_supervisor' );
remove_role( 'tms_encoder' );

// Remove TMS capabilities from administrator
$admin = get_role( 'administrator' );
if ( $admin ) {
    $caps = array(
        'tms_view_tips', 'tms_add_tip', 'tms_edit_tip', 'tms_delete_tip',
        'tms_manage_public', 'tms_approve_public', 'tms_reject_public',
        'tms_export_csv', 'tms_manage_users', 'tms_view_dashboard',
    );
    foreach ( $caps as $cap ) {
        $admin->remove_cap( $cap );
    }
}

// ---------------------------------------------------------------------------
// Delete plugin options
// ---------------------------------------------------------------------------
delete_option( 'tms_db_version' );
delete_option( 'tms_google_drive_settings' );
delete_transient( 'tms_drive_access_token' );

// Flush rewrite rules
flush_rewrite_rules();
