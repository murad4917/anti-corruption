<?php
/**
 * Admin class — super-admin menus, staff access rules, form handlers, and CSV export.
 *
 * @package TipManagementSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class TMS_Admin
 *
 * Registers the WordPress admin menus and guards the default admin area for
 * super administrators; staff use the frontend workspace.
 */
class TMS_Admin {

    /**
     * Wire admin hooks.
     */
    public function hooks(): void {
        add_action( 'admin_menu', array( $this, 'register_menus' ) );
        add_action( 'admin_init', array( $this, 'restrict_admin_area' ) );
        add_filter( 'login_redirect', array( $this, 'redirect_after_login' ), 10, 3 );
        add_filter( 'show_admin_bar', array( $this, 'filter_admin_bar' ) );
        add_action( 'admin_post_tms_add_tip', array( $this, 'handle_add_tip' ) );
        add_action( 'admin_post_tms_update_status', array( $this, 'handle_update_status' ) );
        add_action( 'admin_post_tms_delete_tip', array( $this, 'handle_delete_tip' ) );
        add_action( 'admin_post_tms_approve_public', array( $this, 'handle_approve_public' ) );
        add_action( 'admin_post_tms_reject_public', array( $this, 'handle_reject_public' ) );
        add_action( 'admin_post_tms_export_csv', array( $this, 'handle_export_csv' ) );
        add_action( 'admin_post_tms_update_profile', array( $this, 'handle_update_profile' ) );
        add_action( 'admin_post_tms_update_password', array( $this, 'handle_update_password' ) );
        add_action( 'admin_post_tms_save_drive_settings', array( $this, 'handle_save_drive_settings' ) );
        add_action( 'admin_post_tms_drive_connect', array( $this, 'handle_drive_connect' ) );
        add_action( 'admin_post_tms_drive_oauth_callback', array( $this, 'handle_drive_oauth_callback' ) );
        add_action( 'admin_post_tms_drive_disconnect', array( $this, 'handle_drive_disconnect' ) );
        add_action( 'admin_post_tms_download_attachment', array( $this, 'handle_download_attachment' ) );
        add_action( 'admin_post_tms_save_best_practice', array( $this, 'handle_save_best_practice' ) );
        add_action( 'admin_post_tms_delete_best_practice', array( $this, 'handle_delete_best_practice' ) );
        add_action( 'wp_ajax_tms_inline_status', array( $this, 'ajax_inline_status' ) );
    }

    /**
     * Keep the default WordPress administration area for super administrators.
     */
    public function restrict_admin_area(): void {
        global $pagenow;

        if ( is_super_admin() || wp_doing_ajax() || 'admin-post.php' === $pagenow || ! is_user_logged_in() ) {
            return;
        }

        $destination = current_user_can( 'tms_view_dashboard' )
            ? TMS_Helpers::get_staff_dashboard_url()
            : home_url( '/' );

        wp_safe_redirect( $destination );
        exit;
    }

    /**
     * Send staff to their frontend dashboard after authenticating with WordPress.
     *
     * @param string           $redirect_to           Requested redirect URL.
     * @param string           $requested_redirect_to Original redirect URL.
     * @param WP_User|WP_Error $user                  Authenticated user or error.
     */
    public function redirect_after_login( string $redirect_to, string $requested_redirect_to, $user ): string {
        if ( ! $user instanceof WP_User || is_super_admin( $user->ID ) ) {
            return $redirect_to;
        }

        return user_can( $user, 'tms_view_dashboard' )
            ? TMS_Helpers::get_staff_dashboard_url()
            : home_url( '/' );
    }

    /**
     * Hide the WordPress toolbar from users who cannot access the admin area.
     *
     * @param bool $show Whether to show the toolbar.
     */
    public function filter_admin_bar( bool $show ): bool {
        return is_super_admin() ? $show : false;
    }

    // -----------------------------------------------------------------------
    // Menu Registration
    // -----------------------------------------------------------------------

    /**
     * Register top-level menu and submenus.
     */
    public function register_menus(): void {
        // Top-level menu
        $hook = add_menu_page(
            __( 'የጥቆማ ሲስተም', 'tip-management-system' ),
            __( 'የጥቆማ ሲስተም', 'tip-management-system' ),
            'tms_view_dashboard',
            'tms-dashboard',
            array( $this, 'render_dashboard' ),
            'dashicons-shield-alt',
            25
        );
        add_action( 'load-' . $hook, array( $this, 'add_screen_options' ) );

        // Submenu: Records
        add_submenu_page(
            'tms-dashboard',
            __( 'መዝገቦች / Records', 'tip-management-system' ),
            __( 'መዝገቦች', 'tip-management-system' ),
            'tms_view_tips',
            'tms-records',
            array( $this, 'render_records' )
        );

        // Submenu: Public Submissions Queue
        add_submenu_page(
            'tms-dashboard',
            __( 'የሕዝብ አቤቱታዎች / Public Queue', 'tip-management-system' ),
            __( 'የሕዝብ አቤቱታዎች', 'tip-management-system' ),
            'tms_manage_public',
            'tms-public-queue',
            array( $this, 'render_public_queue' )
        );

        // Submenu: Export
        add_submenu_page(
            'tms-dashboard',
            __( 'ወደ Excel ወደድ / Export CSV', 'tip-management-system' ),
            __( 'ወደ Excel ወደድ', 'tip-management-system' ),
            'tms_export_csv',
            'tms-export',
            array( $this, 'render_export' )
        );

        add_submenu_page(
            'tms-dashboard',
            __( 'Google Drive settings', 'tip-management-system' ),
            __( 'Google Drive', 'tip-management-system' ),
            'manage_options',
            'tms-drive-settings',
            array( $this, 'render_drive_settings' )
        );
    }

    /**
     * Add screen options (stub for future per-page setting).
     */
    public function add_screen_options(): void {
        // Reserved for per-page screen options
    }

    // -----------------------------------------------------------------------
    // Page Renderers — delegate to template partials
    // -----------------------------------------------------------------------

    /**
     * Render the dashboard page (KPIs + quick-entry + records table).
     */
    public function render_dashboard(): void {
        if ( ! current_user_can( 'tms_view_dashboard' ) ) {
            wp_die( esc_html__( 'እርስዎ ይህን ገጽ ለመድረስ ፍቃድ የለዎትም።', 'tip-management-system' ) );
        }
        $this->render_records( true );
    }

    /**
     * Render the full records page with search/filter and KPI cards.
     *
     * @param bool $show_kpi Whether to show KPI summary cards (dashboard view).
     */
    public function render_records( bool $show_kpi = false ): void {
        if ( ! current_user_can( 'tms_view_tips' ) ) {
            wp_die( esc_html__( 'እርስዎ ይህን ገጽ ለመድረስ ፍቃድ የለዎትም።', 'tip-management-system' ) );
        }

        global $wpdb;
        $table = $wpdb->prefix . 'tms_tips';

        // Build search/filter query
        $where  = array( '1=1' );
        $params = array();

        $search      = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
        $sector_f    = isset( $_GET['sector'] ) ? sanitize_text_field( wp_unslash( $_GET['sector'] ) ) : '';
        $referral_f  = isset( $_GET['referral'] ) ? sanitize_text_field( wp_unslash( $_GET['referral'] ) ) : '';
        $invest_f    = isset( $_GET['investigation'] ) ? sanitize_text_field( wp_unslash( $_GET['investigation'] ) ) : '';

        if ( '' !== $search ) {
            $where[]  = '(location LIKE %s OR accused_entity LIKE %s OR description LIKE %s)';
            $like     = '%' . $wpdb->esc_like( $search ) . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ( '' !== $sector_f ) {
            $where[]  = 'sector = %s';
            $params[] = $sector_f;
        }
        if ( '' !== $referral_f ) {
            $where[]  = 'referral_status = %s';
            $params[] = $referral_f;
        }
        if ( '' !== $invest_f ) {
            $where[]  = 'investigation_status = %s';
            $params[] = $invest_f;
        }

        $where_clause = implode( ' AND ', $where );
        $sql = "SELECT * FROM {$table} WHERE {$where_clause} ORDER BY created_at DESC, id DESC LIMIT 500";

        if ( ! empty( $params ) ) {
            $sql = $wpdb->prepare( $sql, $params );
        }

        $tips = $wpdb->get_results( $sql );
        $kpis = TMS_Helpers::get_kpi_counts();
        $pending_count = TMS_Helpers::get_pending_count();

        $sectors       = TMS_Helpers::get_sectors();
        $referrals     = TMS_Helpers::get_referral_statuses();
        $investigations= TMS_Helpers::get_investigation_statuses();

        $can_add    = current_user_can( 'tms_add_tip' );
        $can_edit   = current_user_can( 'tms_edit_tip' );
        $can_delete = current_user_can( 'tms_delete_tip' );
        $can_export = current_user_can( 'tms_export_csv' );

        include TMS_PLUGIN_DIR . 'templates/admin-records.php';
    }

    /**
     * Render the public submissions queue.
     */
    public function render_public_queue(): void {
        if ( ! current_user_can( 'tms_manage_public' ) ) {
            wp_die( esc_html__( 'እርስዎ ይህን ገጽ ለመድረስ ፍቃድ የለዎትም።', 'tip-management-system' ) );
        }

        global $wpdb;
        $table = $wpdb->prefix . 'tms_public_tips';

        $status_filter = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : 'pending';

        if ( 'all' === $status_filter ) {
            $sql = "SELECT * FROM {$table} ORDER BY created_at DESC, id DESC LIMIT 500";
        } else {
            $sql = $wpdb->prepare( "SELECT * FROM {$table} WHERE status = %s ORDER BY created_at DESC, id DESC LIMIT 500", $status_filter );
        }

        $tips     = $wpdb->get_results( $sql );
        $sectors  = TMS_Helpers::get_sectors();
        $statuses = TMS_Helpers::get_public_statuses();

        include TMS_PLUGIN_DIR . 'templates/admin-public-queue.php';
    }

    /**
     * Render the export page.
     */
    public function render_export(): void {
        if ( ! current_user_can( 'tms_export_csv' ) ) {
            wp_die( esc_html__( 'እርስዎ ይህን ገጽ ለመድረስ ፍቃድ የለዎትም።', 'tip-management-system' ) );
        }

        $kpis = TMS_Helpers::get_kpi_counts();
        include TMS_PLUGIN_DIR . 'templates/admin-export.php';
    }

    /**
     * Render Google Drive OAuth and upload settings for site administrators.
     */
    public function render_drive_settings(): void {
        if ( ! is_super_admin() || ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Only a site administrator can configure Google Drive.', 'tip-management-system' ) );
        }

        $settings = TMS_Google_Drive::get_public_settings();
        $status   = isset( $_GET['drive_status'] ) ? sanitize_key( wp_unslash( $_GET['drive_status'] ) ) : '';
        $openssl_available = function_exists( 'openssl_encrypt' ) && function_exists( 'openssl_decrypt' );
        $https_available = wp_http_supports( array( 'ssl' => true ) );
        include TMS_PLUGIN_DIR . 'templates/admin-drive-settings.php';
    }

    /**
     * Save Google Drive OAuth client configuration.
     */
    public function handle_save_drive_settings(): void {
        check_admin_referer( 'tms_save_drive_settings', 'tms_nonce' );
        if ( ! is_super_admin() || ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Only a site administrator can configure Google Drive.', 'tip-management-system' ) );
        }

        $client_id = isset( $_POST['client_id'] ) && is_string( $_POST['client_id'] ) ? sanitize_text_field( wp_unslash( $_POST['client_id'] ) ) : '';
        $client_secret = isset( $_POST['client_secret'] ) && is_string( $_POST['client_secret'] ) ? wp_unslash( $_POST['client_secret'] ) : '';
        $folder_name = isset( $_POST['folder_name'] ) && is_string( $_POST['folder_name'] ) ? sanitize_text_field( wp_unslash( $_POST['folder_name'] ) ) : '';
        $delivery_mode = isset( $_POST['delivery_mode'] ) && is_string( $_POST['delivery_mode'] ) ? sanitize_key( wp_unslash( $_POST['delivery_mode'] ) ) : '';
        $email_recipient = isset( $_POST['email_recipient'] ) && is_string( $_POST['email_recipient'] ) ? wp_unslash( $_POST['email_recipient'] ) : '';
        $result = TMS_Google_Drive::save_settings( $client_id, $client_secret, $folder_name, $delivery_mode, $email_recipient );
        $status = is_wp_error( $result )
            ? ( 'invalid_email' === $result->get_error_code() ? 'invalid_email' : ( 'drive_credentials_required' === $result->get_error_code() ? 'drive_credentials_required' : 'save_failed' ) )
            : 'saved';
        wp_safe_redirect( admin_url( 'admin.php?page=tms-drive-settings&drive_status=' . $status ) );
        exit;
    }

    /**
     * Redirect administrator to Google OAuth consent.
     */
    public function handle_drive_connect(): void {
        check_admin_referer( 'tms_drive_connect', 'tms_nonce' );
        if ( ! is_super_admin() || ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Only a site administrator can configure Google Drive.', 'tip-management-system' ) );
        }
        $url = TMS_Google_Drive::get_authorization_url();
        if ( is_wp_error( $url ) ) {
            wp_safe_redirect( admin_url( 'admin.php?page=tms-drive-settings&drive_status=save_first' ) );
            exit;
        }
        wp_redirect( $url );
        exit;
    }

    /**
     * Receive Google's OAuth redirect.
     */
    public function handle_drive_oauth_callback(): void {
        if ( ! is_super_admin() || ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Only a site administrator can configure Google Drive.', 'tip-management-system' ) );
        }
        if ( isset( $_GET['error'] ) ) {
            wp_safe_redirect( admin_url( 'admin.php?page=tms-drive-settings&drive_status=authorization_failed' ) );
            exit;
        }

        $code  = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';
        $state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
        $result = '' !== $code && '' !== $state
            ? TMS_Google_Drive::complete_authorization( $code, $state )
            : new WP_Error( 'drive_oauth_callback', __( 'Google authorization response was incomplete.', 'tip-management-system' ) );

        $status = is_wp_error( $result ) ? 'authorization_failed' : 'connected';
        wp_safe_redirect( admin_url( 'admin.php?page=tms-drive-settings&drive_status=' . $status ) );
        exit;
    }

    /**
     * Disconnect the Google Drive account.
     */
    public function handle_drive_disconnect(): void {
        check_admin_referer( 'tms_drive_disconnect', 'tms_nonce' );
        if ( ! is_super_admin() || ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Only a site administrator can configure Google Drive.', 'tip-management-system' ) );
        }
        TMS_Google_Drive::disconnect();
        wp_safe_redirect( admin_url( 'admin.php?page=tms-drive-settings&drive_status=disconnected' ) );
        exit;
    }

    /**
     * Download a private Drive attachment after checking staff access to its report.
     */
    public function handle_download_attachment(): void {
        if ( ! is_user_logged_in() || ! current_user_can( 'tms_view_tips' ) ) {
            wp_die( esc_html__( 'You are not allowed to access this attachment.', 'tip-management-system' ), '', array( 'response' => 403 ) );
        }

        $source = isset( $_GET['source'] ) ? sanitize_key( wp_unslash( $_GET['source'] ) ) : '';
        $id     = absint( $_GET['id'] ?? 0 );
        if ( ! in_array( $source, array( 'public', 'tip' ), true ) || $id < 1 ) {
            wp_die( esc_html__( 'Invalid attachment request.', 'tip-management-system' ), '', array( 'response' => 400 ) );
        }
        if ( 'public' === $source && ! current_user_can( 'tms_manage_public' ) ) {
            wp_die( esc_html__( 'You are not allowed to access this attachment.', 'tip-management-system' ), '', array( 'response' => 403 ) );
        }
        $attachment_index = isset( $_GET['attachment'] ) ? absint( $_GET['attachment'] ) : 0;
        $is_preview = isset( $_GET['preview'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['preview'] ) );
        $nonce_action = 'tms_download_attachment_' . $source . '_' . $id;
        if ( $attachment_index > 0 ) {
            $nonce_action .= '_' . $attachment_index;
        }
        check_admin_referer( $nonce_action );

        global $wpdb;
        $table = $wpdb->prefix . ( 'public' === $source ? 'tms_public_tips' : 'tms_tips' );
        $report = $wpdb->get_row( $wpdb->prepare(
            "SELECT attachment_drive_id, attachment_name, attachment_delivery, attachment_local_path, attachment_list FROM {$table} WHERE id = %d",
            $id
        ) );
        $attachments = $report ? TMS_Google_Drive::get_report_attachments( $report ) : array();
        if ( ! isset( $attachments[ $attachment_index ] ) ) {
            wp_die( esc_html__( 'The attachment was not found.', 'tip-management-system' ), '', array( 'response' => 404 ) );
        }
        $attachment = $attachments[ $attachment_index ];
        if ( ! in_array( $attachment['delivery'] ?? '', array( 'drive', 'local' ), true ) ) {
            wp_die( esc_html__( 'The attachment was not found.', 'tip-management-system' ), '', array( 'response' => 404 ) );
        }
        $previewable = (bool) preg_match( '/\.(pdf|jpe?g|png|gif)$/i', (string) ( $attachment['name'] ?? '' ) );
        if ( $is_preview && ! $previewable ) {
            wp_die( esc_html__( 'Preview is available for PDF and image files only.', 'tip-management-system' ), '', array( 'response' => 415 ) );
        }

        if ( 'local' === $attachment['delivery'] ) {
            $local_path = TMS_Google_Drive::get_local_file_path( (string) ( $attachment['local_path'] ?? '' ) );
            if ( is_wp_error( $local_path ) ) {
                wp_die( esc_html( $local_path->get_error_message() ), '', array( 'response' => 404 ) );
            }
            $file_contents = file_get_contents( $local_path );
            if ( false === $file_contents ) {
                wp_die( esc_html__( 'The attachment could not be read.', 'tip-management-system' ), '', array( 'response' => 500 ) );
            }
            $mime = 'application/octet-stream';
        } else {
            $download = TMS_Google_Drive::download_file( (string) ( $attachment['id'] ?? '' ) );
            if ( is_wp_error( $download ) ) {
                wp_die( esc_html( $download->get_error_message() ), '', array( 'response' => 502 ) );
            }
            $file_contents = $download['body'];
            $mime = sanitize_mime_type( $download['content_type'] );
        }

        nocache_headers();
        header( 'X-Content-Type-Options: nosniff' );
        if ( $is_preview ) {
            $extension = strtolower( pathinfo( (string) $attachment['name'], PATHINFO_EXTENSION ) );
            $mime = 'pdf' === $extension ? 'application/pdf' : ( 'jpg' === $extension ? 'image/jpeg' : 'image/' . $extension );
        }
        header( 'Content-Type: ' . ( '' !== $mime ? $mime : 'application/octet-stream' ) );
        header( 'Content-Disposition: ' . ( $is_preview ? 'inline' : 'attachment' ) . '; filename="' . str_replace( '"', '', sanitize_file_name( (string) $attachment['name'] ) ) . '"; filename*=UTF-8\'\'' . rawurlencode( (string) $attachment['name'] ) );
        header( 'Content-Length: ' . strlen( $file_contents ) );
        echo $file_contents; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binary file response.
        exit;
    }

    // -----------------------------------------------------------------------
    // Form Handlers (admin_post)
    // -----------------------------------------------------------------------

    /**
     * Handle adding a new tip.
     */
    public function handle_add_tip(): void {
        check_admin_referer( 'tms_add_tip', 'tms_nonce' );

        if ( ! current_user_can( 'tms_add_tip' ) ) {
            wp_die( esc_html__( 'ፍቃድ የለዎትም።', 'tip-management-system' ) );
        }

        global $wpdb;
        $table = $wpdb->prefix . 'tms_tips';

        $location     = sanitize_text_field( wp_unslash( $_POST['location'] ?? '' ) );
        $submit_date  = sanitize_text_field( wp_unslash( $_POST['submission_date'] ?? current_time( 'Y-m-d' ) ) );
        $accused      = sanitize_text_field( wp_unslash( $_POST['accused_entity'] ?? '' ) );
        $description  = sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) );
        $sector       = TMS_Helpers::validate_sector( sanitize_text_field( wp_unslash( $_POST['sector'] ?? 'other' ) ) );
        $raw_other_sector = isset( $_POST['other_sector'] ) ? wp_unslash( $_POST['other_sector'] ) : '';
        $other_sector     = 'other' === $sector && is_string( $raw_other_sector )
            ? TMS_Helpers::sanitize_other_sector( $raw_other_sector )
            : '';
        $referral     = TMS_Helpers::validate_referral_status( sanitize_text_field( wp_unslash( $_POST['referral_status'] ?? 'under_investigation' ) ) );
        $investigation= TMS_Helpers::validate_investigation_status( sanitize_text_field( wp_unslash( $_POST['investigation_status'] ?? 'in_progress' ) ) );

        if ( '' === $location || '' === $accused || '' === $description ) {
            $this->redirect_back( 'tms_error', 'missing_fields' );
        }
        if ( 'other' === $sector && '' === $other_sector ) {
            $this->redirect_back( 'tms_error', 'other_sector_required' );
        }

        $attachments = TMS_Google_Drive::upload_attachments(
            is_array( $_FILES['attachment'] ?? null ) ? $_FILES['attachment'] : array(),
            array(
                'location'       => $location,
                'submission_date'=> $submit_date,
                'accused_entity' => $accused,
                'description'    => $description,
                'sector'         => TMS_Helpers::format_sector( $sector, $other_sector ),
                'tracking_code'  => __( 'Staff report', 'tip-management-system' ),
            )
        );
        if ( is_wp_error( $attachments ) ) {
            $this->redirect_back( 'tms_error', $this->attachment_error_code( $attachments ) );
        }
        $primary_attachment = $attachments[0] ?? array( 'id' => '', 'name' => '', 'delivery' => '', 'local_path' => '' );

        $inserted = $wpdb->insert(
            $table,
            array(
                'location'             => $location,
                'submission_date'      => $submit_date,
                'accused_entity'       => $accused,
                'description'          => $description,
                'sector'               => $sector,
                'other_sector'         => $other_sector,
                'attachment_drive_id'  => $primary_attachment['id'],
                'attachment_name'      => $primary_attachment['name'],
                'attachment_delivery'  => $primary_attachment['delivery'],
                'attachment_local_path'=> $primary_attachment['local_path'],
                'attachment_list'      => wp_json_encode( $attachments, JSON_UNESCAPED_SLASHES ),
                'referral_status'      => $referral,
                'investigation_status' => $investigation,
                'created_by'           => get_current_user_id(),
            ),
            array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d' )
        );
        if ( false === $inserted ) {
            foreach ( $attachments as $stored_attachment ) {
                TMS_Google_Drive::delete_attachment( $stored_attachment );
            }
            error_log( 'TMS could not save a report after processing its attachment: ' . $wpdb->last_error );
            $this->redirect_back( 'tms_error', 'save_failed' );
        }

        $this->redirect_back( 'tms_msg', 'tip_added' );
    }

    /**
     * Handle updating a tip's investigation/referral status.
     */
    public function handle_update_status(): void {
        check_admin_referer( 'tms_update_status', 'tms_nonce' );

        if ( ! current_user_can( 'tms_edit_tip' ) ) {
            wp_die( esc_html__( 'ፍቃድ የለዎትም።', 'tip-management-system' ) );
        }

        global $wpdb;
        $table = $wpdb->prefix . 'tms_tips';

        $id           = absint( $_POST['id'] ?? 0 );
        $referral     = TMS_Helpers::validate_referral_status( sanitize_text_field( wp_unslash( $_POST['referral_status'] ?? '' ) ) );
        $investigation= TMS_Helpers::validate_investigation_status( sanitize_text_field( wp_unslash( $_POST['investigation_status'] ?? '' ) ) );

        if ( $id > 0 ) {
            $wpdb->update(
                $table,
                array(
                    'referral_status'      => $referral,
                    'investigation_status' => $investigation,
                ),
                array( 'id' => $id ),
                array( '%s', '%s' ),
                array( '%d' )
            );
        }

        $this->redirect_back( 'tms_msg', 'status_updated' );
    }

    /**
     * Handle deleting a tip (supervisor only).
     */
    public function handle_delete_tip(): void {
        check_admin_referer( 'tms_delete_tip_' . ( $_POST['id'] ?? 0 ), 'tms_nonce' );

        if ( ! current_user_can( 'tms_delete_tip' ) ) {
            wp_die( esc_html__( 'ፍቃድ የለዎትም።', 'tip-management-system' ) );
        }

        global $wpdb;
        $table = $wpdb->prefix . 'tms_tips';
        $id    = absint( $_POST['id'] ?? 0 );

        if ( $id > 0 ) {
            $tip = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
            $deleted = $wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) );
            if ( $deleted && $tip ) {
                $public_table = $wpdb->prefix . 'tms_public_tips';
                foreach ( TMS_Google_Drive::get_report_attachments( $tip ) as $stored_attachment ) {
                    if ( 'local' === ( $stored_attachment['delivery'] ?? '' ) ) {
                        $value = (string) ( $stored_attachment['local_path'] ?? '' );
                        if ( '' === $value ) {
                            continue;
                        }
                        $is_public_attachment = $wpdb->get_var( $wpdb->prepare(
                            "SELECT id FROM {$public_table} WHERE attachment_local_path = %s OR attachment_list LIKE %s LIMIT 1",
                            $value,
                            '%' . $wpdb->esc_like( $value ) . '%'
                        ) );
                        if ( ! $is_public_attachment ) {
                            TMS_Google_Drive::delete_local_file( $value );
                        }
                    } elseif ( 'drive' === ( $stored_attachment['delivery'] ?? '' ) ) {
                        $value = (string) ( $stored_attachment['id'] ?? '' );
                        if ( '' === $value ) {
                            continue;
                        }
                        $is_public_attachment = $wpdb->get_var( $wpdb->prepare(
                            "SELECT id FROM {$public_table} WHERE attachment_drive_id = %s OR attachment_list LIKE %s LIMIT 1",
                            $value,
                            '%' . $wpdb->esc_like( $value ) . '%'
                        ) );
                        if ( ! $is_public_attachment ) {
                            TMS_Google_Drive::delete_file( $value );
                        }
                    }
                }
            }
        }

        $this->redirect_back( 'tms_msg', 'tip_deleted' );
    }

    /**
     * Handle approving a public submission — moves it to the main tips table.
     */
    public function handle_approve_public(): void {
        check_admin_referer( 'tms_approve_public', 'tms_nonce' );

        if ( ! current_user_can( 'tms_approve_public' ) ) {
            wp_die( esc_html__( 'ፍቃድ የለዎትም።', 'tip-management-system' ) );
        }

        global $wpdb;
        $pub_table   = $wpdb->prefix . 'tms_public_tips';
        $tips_table  = $wpdb->prefix . 'tms_tips';
        $id          = absint( $_POST['id'] ?? 0 );

        if ( $id <= 0 ) {
            $this->redirect_back( 'tms_error', 'invalid_id' );
        }

        // Fetch the public submission
        $pub = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$pub_table} WHERE id = %d", $id ) );
        if ( ! $pub ) {
            $this->redirect_back( 'tms_error', 'not_found' );
        }

        // Insert into main tips table
        $inserted = $wpdb->insert(
            $tips_table,
            array(
                'location'             => $pub->location,
                'submission_date'      => $pub->submission_date,
                'accused_entity'       => $pub->accused_entity,
                'description'          => $pub->description,
                'sector'               => $pub->sector,
                'other_sector'         => $pub->other_sector,
                'attachment_drive_id'  => $pub->attachment_drive_id,
                'attachment_name'      => $pub->attachment_name,
                'attachment_delivery'  => $pub->attachment_delivery,
                'attachment_local_path'=> $pub->attachment_local_path,
                'attachment_list'      => $pub->attachment_list,
                'referral_status'      => 'under_investigation',
                'investigation_status' => 'in_progress',
                'created_by'           => get_current_user_id(),
            ),
            array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d' )
        );
        if ( false === $inserted ) {
            error_log( 'TMS could not approve a report: ' . $wpdb->last_error );
            $this->redirect_back( 'tms_error', 'save_failed' );
        }

        // Mark public submission as approved
        $wpdb->update(
            $pub_table,
            array( 'status' => 'approved' ),
            array( 'id' => $id ),
            array( '%s' ),
            array( '%d' )
        );

        $this->redirect_back( 'tms_msg', 'public_approved' );
    }

    /**
     * Handle rejecting a public submission.
     */
    public function handle_reject_public(): void {
        check_admin_referer( 'tms_reject_public', 'tms_nonce' );

        if ( ! current_user_can( 'tms_reject_public' ) ) {
            wp_die( esc_html__( 'ፍቃድ የለዎትም።', 'tip-management-system' ) );
        }

        global $wpdb;
        $pub_table = $wpdb->prefix . 'tms_public_tips';
        $id        = absint( $_POST['id'] ?? 0 );

        if ( $id > 0 ) {
            $wpdb->update(
                $pub_table,
                array( 'status' => 'rejected' ),
                array( 'id' => $id ),
                array( '%s' ),
                array( '%d' )
            );
        }

        $this->redirect_back( 'tms_msg', 'public_rejected' );
    }

    /**
     * Update the current staff member's display name.
     */
    public function handle_update_profile(): void {
        check_admin_referer( 'tms_update_profile', 'tms_nonce' );

        if ( ! current_user_can( 'tms_view_dashboard' ) || ! current_user_can( 'tms_view_tips' ) ) {
            wp_die( esc_html__( 'You are not allowed to update this profile.', 'tip-management-system' ) );
        }

        $raw_name = isset( $_POST['display_name'] ) ? wp_unslash( $_POST['display_name'] ) : '';
        $name     = is_string( $raw_name ) ? sanitize_text_field( $raw_name ) : '';

        if ( '' === trim( $name ) ) {
            $this->redirect_profile_result( 'tms_error', 'profile_name_required' );
        }

        $result = wp_update_user(
            array(
                'ID'           => get_current_user_id(),
                'display_name' => $name,
            )
        );

        if ( is_wp_error( $result ) ) {
            $this->redirect_profile_result( 'tms_error', 'profile_update_failed' );
        }

        $this->redirect_profile_result( 'tms_msg', 'profile_updated' );
    }

    /**
     * Update the current staff member's password after verifying the current password.
     */
    public function handle_update_password(): void {
        check_admin_referer( 'tms_update_password', 'tms_nonce' );

        if ( ! current_user_can( 'tms_view_dashboard' ) || ! current_user_can( 'tms_view_tips' ) ) {
            wp_die( esc_html__( 'You are not allowed to update this password.', 'tip-management-system' ) );
        }

        $raw_current  = isset( $_POST['current_password'] ) ? wp_unslash( $_POST['current_password'] ) : '';
        $raw_password = isset( $_POST['new_password'] ) ? wp_unslash( $_POST['new_password'] ) : '';
        $raw_confirm  = isset( $_POST['confirm_password'] ) ? wp_unslash( $_POST['confirm_password'] ) : '';
        $current      = is_string( $raw_current ) ? $raw_current : '';
        $password     = is_string( $raw_password ) ? $raw_password : '';
        $confirm      = is_string( $raw_confirm ) ? $raw_confirm : '';
        $user         = wp_get_current_user();

        if ( ! wp_check_password( $current, $user->user_pass, $user->ID ) ) {
            $this->redirect_profile_result( 'tms_error', 'current_password_incorrect' );
        }

        $password_length = function_exists( 'mb_strlen' )
            ? mb_strlen( $password, 'UTF-8' )
            : preg_match_all( '/./us', $password );

        if ( false === $password_length || $password_length < 6 ) {
            $this->redirect_profile_result( 'tms_error', 'password_too_short' );
        }

        if ( $password !== $confirm ) {
            $this->redirect_profile_result( 'tms_error', 'password_mismatch' );
        }

        $result = wp_update_user(
            array(
                'ID'        => $user->ID,
                'user_pass' => $password,
            )
        );

        if ( is_wp_error( $result ) ) {
            $this->redirect_profile_result( 'tms_error', 'password_update_failed' );
        }

        $this->redirect_profile_result( 'tms_msg', 'password_updated' );
    }

    // -----------------------------------------------------------------------
    // AJAX handler — inline status update
    // -----------------------------------------------------------------------

    /**
     * AJAX handler for inline status updates from the records table.
     */
    public function ajax_inline_status(): void {
        check_ajax_referer( 'tms_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'tms_edit_tip' ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'ፍቃድ የለዎትም።', 'tip-management-system' ) ), 403 );
        }

        global $wpdb;
        $table           = $wpdb->prefix . 'tms_tips';
        $id              = absint( $_POST['id'] ?? 0 );
        $referral        = TMS_Helpers::validate_referral_status( sanitize_text_field( wp_unslash( $_POST['referral_status'] ?? '' ) ) );
        $investigation   = TMS_Helpers::validate_investigation_status( sanitize_text_field( wp_unslash( $_POST['investigation_status'] ?? '' ) ) );

        if ( $id <= 0 ) {
            wp_send_json_error( array( 'message' => 'Invalid ID' ), 400 );
        }

        $wpdb->update(
            $table,
            array(
                'referral_status'      => $referral,
                'investigation_status' => $investigation,
            ),
            array( 'id' => $id ),
            array( '%s', '%s' ),
            array( '%d' )
        );

        wp_send_json_success( array(
            'message'               => esc_html__( 'ሁኔታው ተዘምኗል።', 'tip-management-system' ),
            'referral_status'       => $referral,
            'investigation_status'  => $investigation,
        ) );
    }

    // -----------------------------------------------------------------------
    // CSV Export
    // -----------------------------------------------------------------------

    /**
     * Handle CSV export with UTF-8 BOM for Excel compatibility.
     */
    public function handle_export_csv(): void {
        check_admin_referer( 'tms_export_csv', 'tms_nonce' );

        if ( ! current_user_can( 'tms_export_csv' ) ) {
            wp_die( esc_html__( 'ፍቃድ የለዎትም።', 'tip-management-system' ) );
        }

        global $wpdb;
        $table = $wpdb->prefix . 'tms_tips';

        $tips = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC" );

        $sectors        = TMS_Helpers::get_sectors();
        $referrals      = TMS_Helpers::get_referral_statuses();
        $investigations = TMS_Helpers::get_investigation_statuses();

        $filename = 'complaints_export_' . gmdate( 'Y-m-d_His' ) . '.csv';

        // Send headers
        nocache_headers();
        header( 'Content-Type: text/csv; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
        header( 'Cache-Control: no-cache, no-store, must-revalidate' );
        header( 'Pragma: no-cache' );
        header( 'Expires: 0' );

        $output = fopen( 'php://output', 'w' );

        // Write UTF-8 BOM — critical for Excel to display Amharic correctly
        fputs( $output, "\xEF\xBB\xBF" );

        // Header row (bilingual)
        fputcsv( $output, array(
            'ተ.ቁ (ID)',
            'ዞን፣ ወረዳ / ከተማ (Location)',
            'የቀረበበት ቀን (Submission Date)',
            'ተከሳሽ አካል / ግለሰብ (Accused Entity)',
            'የጥቆማው አቤቱታ መግለጫ (Description)',
            'ዘርፍ (Sector)',
            'ያለበት ደረጃ (Referral Status)',
            'የምርመራው ሁኔታ (Investigation Status)',
            'የመዝገብ ቀን (Created At)',
        ) );

        // Data rows — translate enum values to Amharic labels
        foreach ( $tips as $tip ) {
            fputcsv( $output, array(
                $tip->id,
                $tip->location,
                $tip->submission_date,
                $tip->accused_entity,
                $tip->description,
                TMS_Helpers::format_sector( $tip->sector, $tip->other_sector ),
                $referrals[ $tip->referral_status ] ?? $tip->referral_status,
                $investigations[ $tip->investigation_status ] ?? $tip->investigation_status,
                $tip->created_at,
            ) );
        }

        fclose( $output );
        exit;
    }

    // -----------------------------------------------------------------------
    // Supervisor resource management
    // -----------------------------------------------------------------------

    public function handle_save_best_practice(): void {
        if ( ! current_user_can( 'tms_manage_public' ) ) {
            wp_die( esc_html__( 'You are not allowed to manage public resources.', 'tip-management-system' ), '', array( 'response' => 403 ) );
        }
        check_admin_referer( 'tms_save_best_practice', 'tms_nonce' );

        $post_id = isset( $_POST['resource_id'] ) ? absint( $_POST['resource_id'] ) : 0;
        if ( ! $post_id ) {
            $this->redirect_resource_result( 'tms_resource_error', 'resource_creation_disabled' );
        }
        $existing = get_post( $post_id );
        if ( ! $existing || 'anre_best_practice' !== $existing->post_type || 'publish' !== $existing->post_status ) {
            $this->redirect_resource_result( 'tms_resource_error', 'resource_not_found' );
        }

        $title         = isset( $_POST['resource_title'] ) ? sanitize_text_field( wp_unslash( $_POST['resource_title'] ) ) : '';
        $description   = isset( $_POST['resource_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['resource_description'] ) ) : '';
        $content       = isset( $_POST['resource_content'] ) ? wp_kses_post( wp_unslash( $_POST['resource_content'] ) ) : '';
        $raw_name      = isset( $_POST['resource_category_name'] ) ? wp_unslash( $_POST['resource_category_name'] ) : '';
        $category_name = is_string( $raw_name ) ? sanitize_text_field( $raw_name ) : '';
        $raw_category = isset( $_POST['resource_category'] ) ? wp_unslash( $_POST['resource_category'] ) : '';
        $category     = is_string( $raw_category ) ? sanitize_key( $raw_category ) : '';
        $term         = get_term_by( 'slug', $category, 'anre_resource_category' );

        if ( '' === $title || ! $term || is_wp_error( $term ) ) {
            $this->redirect_resource_result( 'tms_resource_error', 'resource_fields_required' );
        }
        if ( 'document' === $category && '' === $category_name ) {
            $this->redirect_resource_result( 'tms_resource_error', 'resource_category_name_required' );
        }

        $existing_files = isset( $_POST['resource_file_ids'] ) && is_array( $_POST['resource_file_ids'] )
            ? array_map( 'absint', wp_unslash( $_POST['resource_file_ids'] ) )
            : array();
        $existing_files = array_values( array_unique( array_filter( $existing_files, array( $this, 'is_allowed_resource_attachment' ) ) ) );
        $uploaded_files = $this->upload_best_practice_files( 0 );
        if ( is_wp_error( $uploaded_files ) ) {
            $this->redirect_resource_result(
                'tms_resource_error',
                'resource_file_type_not_allowed' === $uploaded_files->get_error_code() ? 'resource_file_type_not_allowed' : 'resource_file_upload_failed'
            );
        }

        $post_data = array(
            'post_type'    => 'anre_best_practice',
            'post_status'  => 'publish',
            'post_title'   => $title,
            'post_excerpt' => $description,
            'post_content' => $content,
            'post_author'  => get_current_user_id(),
        );
        if ( $post_id ) {
            $post_data['ID'] = $post_id;
        }

        $saved_post_id = wp_insert_post( $post_data, true );
        if ( is_wp_error( $saved_post_id ) ) {
            foreach ( $uploaded_files as $uploaded_file_id ) {
                wp_delete_attachment( $uploaded_file_id, true );
            }
            $this->redirect_resource_result( 'tms_resource_error', 'resource_save_failed' );
        }

        $assigned_terms = wp_set_object_terms( $saved_post_id, array( (int) $term->term_id ), 'anre_resource_category', false );
        if ( is_wp_error( $assigned_terms ) ) {
            if ( ! $post_id ) {
                wp_delete_post( $saved_post_id, true );
            }
            foreach ( $uploaded_files as $uploaded_file_id ) {
                wp_delete_attachment( $uploaded_file_id, true );
            }
            $this->redirect_resource_result( 'tms_resource_error', 'resource_save_failed' );
        }

        if ( 'document' === $category ) {
            update_post_meta( $saved_post_id, '_tms_resource_category_name', $category_name );
        } else {
            delete_post_meta( $saved_post_id, '_tms_resource_category_name' );
        }

        foreach ( $uploaded_files as $uploaded_file_id ) {
            $attached = wp_update_post( array( 'ID' => $uploaded_file_id, 'post_parent' => $saved_post_id ), true );
            if ( is_wp_error( $attached ) ) {
                foreach ( $uploaded_files as $cleanup_file_id ) {
                    wp_delete_attachment( $cleanup_file_id, true );
                }
                $this->redirect_resource_result( 'tms_resource_error', 'resource_file_upload_failed' );
            }
        }

        $file_ids = array_values( array_unique( array_merge( $existing_files, $uploaded_files ) ) );
        if ( $file_ids ) {
            update_post_meta( $saved_post_id, '_anre_integrity_best_practice_files', $file_ids );
        } else {
            delete_post_meta( $saved_post_id, '_anre_integrity_best_practice_files' );
        }

        $this->redirect_resource_result( 'tms_resource_msg', 'resource_saved' );
    }

    public function handle_delete_best_practice(): void {
        if ( ! current_user_can( 'tms_manage_public' ) ) {
            wp_die( esc_html__( 'You are not allowed to manage public resources.', 'tip-management-system' ), '', array( 'response' => 403 ) );
        }
        $post_id = isset( $_POST['resource_id'] ) ? absint( $_POST['resource_id'] ) : 0;
        check_admin_referer( 'tms_delete_best_practice_' . $post_id, 'tms_nonce' );

        $resource = get_post( $post_id );
        if ( ! $resource || 'anre_best_practice' !== $resource->post_type ) {
            $this->redirect_resource_result( 'tms_resource_error', 'resource_not_found' );
        }

        if ( ! wp_trash_post( $post_id ) ) {
            $this->redirect_resource_result( 'tms_resource_error', 'resource_delete_failed' );
        }
        $this->redirect_resource_result( 'tms_resource_msg', 'resource_deleted' );
    }

    private function is_allowed_resource_attachment( int $attachment_id ): bool {
        $attachment = get_post( $attachment_id );
        $allowed_mimes = array(
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'text/plain',
            'text/csv',
        );

        return $attachment && 'attachment' === $attachment->post_type
            && in_array( (string) get_post_mime_type( $attachment_id ), $allowed_mimes, true );
    }

    private function upload_best_practice_files( int $post_id ) {
        if ( empty( $_FILES['resource_files'] ) || ! is_array( $_FILES['resource_files']['name'] ) ) {
            return array();
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        $upload = $_FILES['resource_files'];
        $uploads = array();
        foreach ( $upload['name'] as $index => $name ) {
            if ( '' === (string) $name ) {
                continue;
            }
            if (
                ! isset( $upload['error'][ $index ], $upload['size'][ $index ], $upload['type'][ $index ], $upload['tmp_name'][ $index ] )
                || UPLOAD_ERR_OK !== (int) $upload['error'][ $index ]
            ) {
                foreach ( $uploads as $uploaded_file_id ) {
                    wp_delete_attachment( $uploaded_file_id, true );
                }
                return new WP_Error( 'resource_file_upload_failed' );
            }
            $extension = strtolower( pathinfo( sanitize_file_name( $name ), PATHINFO_EXTENSION ) );
            if ( ! in_array( $extension, array( 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt' ), true ) ) {
                foreach ( $uploads as $uploaded_file_id ) {
                    wp_delete_attachment( $uploaded_file_id, true );
                }
                return new WP_Error( 'resource_file_type_not_allowed' );
            }
            if ( (int) $upload['size'][ $index ] > 10 * MB_IN_BYTES ) {
                foreach ( $uploads as $uploaded_file_id ) {
                    wp_delete_attachment( $uploaded_file_id, true );
                }
                return new WP_Error( 'resource_file_upload_failed' );
            }

            $_FILES['tms_resource_file'] = array(
                'name'     => $upload['name'][ $index ],
                'type'     => $upload['type'][ $index ],
                'tmp_name' => $upload['tmp_name'][ $index ],
                'error'    => $upload['error'][ $index ],
                'size'     => $upload['size'][ $index ],
            );
            $attachment_id = media_handle_upload( 'tms_resource_file', $post_id );
            unset( $_FILES['tms_resource_file'] );
            if ( is_wp_error( $attachment_id ) ) {
                foreach ( $uploads as $uploaded_file_id ) {
                    wp_delete_attachment( $uploaded_file_id, true );
                }
                return $attachment_id;
            }
            if ( ! $this->is_allowed_resource_attachment( (int) $attachment_id ) ) {
                wp_delete_attachment( (int) $attachment_id, true );
                foreach ( $uploads as $uploaded_file_id ) {
                    wp_delete_attachment( $uploaded_file_id, true );
                }
                return new WP_Error( 'resource_file_type_not_allowed' );
            }
            $uploads[] = (int) $attachment_id;
        }

        return $uploads;
    }

    private function redirect_resource_result( string $param, string $code ): void {
        $redirect = add_query_arg(
            array(
                $param       => $code,
                'tms_section' => 'resources',
            ),
            TMS_Helpers::get_staff_dashboard_url()
        );
        wp_safe_redirect( $redirect );
        exit;
    }

    // Utilities
    // -----------------------------------------------------------------------

    /**
     * Redirect back to the referring admin page with a message code.
     *
     * @param string $param  Query param name ('tms_msg' or 'tms_error').
     * @param string $code   Message code for translation lookup.
     */
    private function redirect_back( string $param, string $code ): void {
        $redirect = wp_get_referer();
        if ( ! $redirect ) {
            $redirect = admin_url( 'admin.php?page=tms-dashboard' );
        }
        $redirect = add_query_arg( $param, $code, $redirect );
        $section  = isset( $_POST['tms_section'] ) ? sanitize_key( wp_unslash( $_POST['tms_section'] ) ) : '';
        $sections = array( 'data-entry', 'case-management' );
        if ( current_user_can( 'tms_manage_public' ) ) {
            $sections[] = 'supervisor-tools';
        }
        if ( in_array( $section, $sections, true ) ) {
            $redirect = add_query_arg( 'tms_section', $section, $redirect );
        }
        wp_safe_redirect( $redirect );
        exit;
    }

    /**
     * Map upload errors to a safe staff-facing message key.
     *
     * @param WP_Error $error Upload error.
     * @return string
     */
    private function attachment_error_code( WP_Error $error ): string {
        $code = $error->get_error_code();
        if ( 'email_not_configured' === $code ) {
            return 'email_not_configured';
        }
        if ( in_array( $code, array( 'local_storage_unavailable', 'local_storage_failed' ), true ) ) {
            return 'attachment_failed';
        }
        if ( in_array( $code, array( 'drive_not_configured', 'drive_token_failed', 'drive_crypto_failed' ), true ) ) {
            return 'drive_not_configured';
        }
        if ( 'attachment_email_failed' === $code ) {
            return 'attachment_email_failed';
        }
        if ( 'attachment_too_large' === $code ) {
            return 'attachment_too_large';
        }
        if ( 'attachment_type_not_allowed' === $code ) {
            return 'attachment_type_not_allowed';
        }
        return 'attachment_failed';
    }

    /**
     * Return to the staff dashboard with the account settings panel open.
     *
     * @param string $param Query parameter for the result message.
     * @param string $code  Result code.
     */
    private function redirect_profile_result( string $param, string $code ): void {
        $redirect = add_query_arg(
            array(
                $param        => $code,
                'tms_profile' => '1',
            ),
            TMS_Helpers::get_staff_dashboard_url()
        );

        wp_safe_redirect( $redirect );
        exit;
    }
}
