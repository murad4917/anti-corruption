<?php
/**
 * Theme functions for Tip Management System frontend integration.
 *
 * This file is meant to be added to your active theme's functions.php
 * or used as a minimal mu-plugin to ensure proper script enqueueing
 * and shortcode page setup for the Tip Management System plugin.
 *
 * @package TipManagementSystem_Theme_Integration
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Auto-create the public portal page with shortcode if it doesn't exist.
 */
function tms_theme_integration_create_pages(): void {
    // Create public portal page
    $portal_page = get_page_by_path( 'tip-portal' );
    if ( ! $portal_page ) {
        wp_insert_post( array(
            'post_title'   => 'የጥቆማ አቤቱታ ገጽ / Tip Portal',
            'post_name'    => 'tip-portal',
            'post_content' => '[tms_public_portal]',
            'post_status'  => 'publish',
            'post_type'    => 'page',
        ) );
    }

    // Create staff dashboard page
    $staff_page = get_page_by_path( 'staff-dashboard' );
    if ( ! $staff_page ) {
        wp_insert_post( array(
            'post_title'   => 'Staff Dashboard / የስነ-ምግባር መኮነን',
            'post_name'    => 'staff-dashboard',
            'post_content' => '[tms_staff_dashboard]',
            'post_status'  => 'publish',
            'post_type'    => 'page',
        ) );
    }
}
add_action( 'after_switch_theme', 'tms_theme_integration_create_pages' );
