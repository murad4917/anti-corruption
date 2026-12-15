<?php
/**
 * Shortcodes class — public portal, tracking lookup, and frontend staff dashboard.
 *
 * @package TipManagementSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class TMS_Shortcodes
 *
 * Registers shortcodes:
 *   [tms_public_portal]    — anonymous submission + tracking
 *   [tms_staff_dashboard]  — frontend management for logged-in staff
 */
class TMS_Shortcodes {

    /**
     * Wire shortcode hooks.
     */
    public function hooks(): void {
        add_shortcode( 'tms_public_portal', array( $this, 'shortcode_public_portal' ) );
        add_shortcode( 'tms_staff_dashboard', array( $this, 'shortcode_staff_dashboard' ) );

        // AJAX handlers for public portal
        add_action( 'wp_ajax_tms_public_submit', array( $this, 'ajax_public_submit' ) );
        add_action( 'wp_ajax_nopriv_tms_public_submit', array( $this, 'ajax_public_submit' ) );
        add_action( 'wp_ajax_tms_public_track', array( $this, 'ajax_public_track' ) );
        add_action( 'wp_ajax_nopriv_tms_public_track', array( $this, 'ajax_public_track' ) );
    }

    // -----------------------------------------------------------------------
    // [tms_public_portal] — anonymous submission + tracking
    // -----------------------------------------------------------------------

    /**
     * Render the public portal shortcode.
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML output.
     */
    public function shortcode_public_portal( array $atts = array() ): string {
        ob_start();
        $sectors = TMS_Helpers::get_sectors();
        include TMS_PLUGIN_DIR . 'templates/public-portal.php';
        return ob_get_clean();
    }

    // -----------------------------------------------------------------------
    // [tms_staff_dashboard] — frontend staff view
    // -----------------------------------------------------------------------

    /**
     * Render the staff dashboard shortcode (frontend).
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML output.
     */
    public function shortcode_staff_dashboard( array $atts = array() ): string {
        if ( ! is_user_logged_in() ) {
            ob_start();
            ?>
            <section class="tms-staff-login">
                <h2><?php esc_html_e( 'Staff sign in / የሰራተኛ መግቢያ', 'tip-management-system' ); ?></h2>
                <?php
                wp_login_form( array(
                    'echo'           => true,
                    'redirect'       => TMS_Helpers::get_staff_dashboard_url(),
                    'form_id'        => 'tms-staff-loginform',
                    'label_username' => __( 'Username or email / የተጠቃሚ ስም ወይም ኢሜይል', 'tip-management-system' ),
                    'label_password' => __( 'Password / የይለፍ ቃል', 'tip-management-system' ),
                    'label_remember' => __( 'Remember me / አስታውሰኝ', 'tip-management-system' ),
                    'label_log_in'   => __( 'Sign in / ግባ', 'tip-management-system' ),
                    'remember'       => true,
                ) );
                ?>
                <a class="tms-lost-password" href="<?php echo esc_url( wp_lostpassword_url( TMS_Helpers::get_staff_dashboard_url() ) ); ?>">
                    <?php esc_html_e( 'Forgot password? / የይለፍ ቃል ረሱ?', 'tip-management-system' ); ?>
                </a>
            </section>
            <?php
            return (string) ob_get_clean();
        }

        $user = wp_get_current_user();
        if ( ! current_user_can( 'tms_view_dashboard' ) || ! current_user_can( 'tms_view_tips' ) ) {
            return '<div class="tms-notice tms-notice-error">'
                . esc_html__( 'እርስዎ ይህን ገጽ ለመድረስ ፍቃድ የለዎትም።', 'tip-management-system' )
                . '</div>';
        }

        $is_supervisor = current_user_can( 'tms_manage_public' );
        $can_add       = current_user_can( 'tms_add_tip' );
        $can_edit      = current_user_can( 'tms_edit_tip' );
        $can_delete    = current_user_can( 'tms_delete_tip' );

        global $wpdb;
        $tips_table    = $wpdb->prefix . 'tms_tips';
        $public_table  = $wpdb->prefix . 'tms_public_tips';

        $sectors        = TMS_Helpers::get_sectors();
        $referrals      = TMS_Helpers::get_referral_statuses();
        $investigations = TMS_Helpers::get_investigation_statuses();
        $raw_search    = isset( $_GET['tms_search'] ) ? wp_unslash( $_GET['tms_search'] ) : '';
        $raw_sector    = isset( $_GET['tms_sector'] ) ? wp_unslash( $_GET['tms_sector'] ) : '';
        $raw_referral  = isset( $_GET['tms_referral'] ) ? wp_unslash( $_GET['tms_referral'] ) : '';
        $raw_investigation = isset( $_GET['tms_investigation'] ) ? wp_unslash( $_GET['tms_investigation'] ) : '';
        $search        = is_string( $raw_search ) ? sanitize_text_field( $raw_search ) : '';
        $sector_filter = is_string( $raw_sector ) ? sanitize_key( $raw_sector ) : '';
        $referral_filter = is_string( $raw_referral ) ? sanitize_key( $raw_referral ) : '';
        $investigation_filter = is_string( $raw_investigation ) ? sanitize_key( $raw_investigation ) : '';

        if ( ! array_key_exists( $sector_filter, $sectors ) ) {
            $sector_filter = '';
        }
        if ( ! array_key_exists( $referral_filter, $referrals ) ) {
            $referral_filter = '';
        }
        if ( ! array_key_exists( $investigation_filter, $investigations ) ) {
            $investigation_filter = '';
        }

        $where  = array( '1=1' );
        $params = array();

        if ( '' !== $search ) {
            $where[] = '(location LIKE %s OR accused_entity LIKE %s OR description LIKE %s)';
            $like    = '%' . $wpdb->esc_like( $search ) . '%';
            $params  = array_merge( $params, array( $like, $like, $like ) );
        }
        if ( '' !== $sector_filter ) {
            $where[]  = 'sector = %s';
            $params[] = $sector_filter;
        }
        if ( '' !== $referral_filter ) {
            $where[]  = 'referral_status = %s';
            $params[] = $referral_filter;
        }
        if ( '' !== $investigation_filter ) {
            $where[]  = 'investigation_status = %s';
            $params[] = $investigation_filter;
        }

        $tips_sql = "SELECT * FROM {$tips_table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY created_at DESC, id DESC LIMIT 100';
        if ( ! empty( $params ) ) {
            $tips_sql = $wpdb->prepare( $tips_sql, $params );
        }
        $tips = $wpdb->get_results( $tips_sql );

        $pending = $is_supervisor
            ? $wpdb->get_results( "SELECT * FROM {$public_table} WHERE status = 'pending' ORDER BY created_at DESC, id DESC LIMIT 100" )
            : array();

        $kpis          = TMS_Helpers::get_kpi_counts();
        $pending_count = $is_supervisor ? TMS_Helpers::get_pending_count() : 0;

        ob_start();
        include TMS_PLUGIN_DIR . 'templates/staff-dashboard.php';
        return ob_get_clean();
    }

    // -----------------------------------------------------------------------
    // AJAX: Public anonymous submission
    // -----------------------------------------------------------------------

    /**
     * AJAX handler for anonymous tip submission from the public portal.
     */
    public function ajax_public_submit(): void {
        check_ajax_referer( 'tms_public_nonce', 'nonce' );

        global $wpdb;
        $table = $wpdb->prefix . 'tms_public_tips';

        $location    = sanitize_text_field( wp_unslash( $_POST['location'] ?? '' ) );
        $submit_date = sanitize_text_field( wp_unslash( $_POST['submission_date'] ?? current_time( 'Y-m-d' ) ) );
        $accused     = sanitize_text_field( wp_unslash( $_POST['accused_entity'] ?? '' ) );
        $description = sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) );
        $sector      = TMS_Helpers::validate_sector( sanitize_text_field( wp_unslash( $_POST['sector'] ?? 'other' ) ) );
        $raw_other_sector = isset( $_POST['other_sector'] ) ? wp_unslash( $_POST['other_sector'] ) : '';
        $other_sector     = 'other' === $sector && is_string( $raw_other_sector )
            ? TMS_Helpers::sanitize_other_sector( $raw_other_sector )
            : '';

        if ( '' === $location || '' === $accused || '' === $description ) {
            wp_send_json_error( array(
                'message' => esc_html__( 'እባክዎ ሁሉንም አስፈላጊ መስኮች ይሙሉ።', 'tip-management-system' ),
            ), 400 );
        }
        if ( 'other' === $sector && '' === $other_sector ) {
            wp_send_json_error( array(
                'message' => esc_html__( 'Please specify the sector you selected as Other. / እባክዎ ሌላ የመረጡትን ዘርፍ ይግለጹ።', 'tip-management-system' ),
            ), 400 );
        }

        $tracking_code = TMS_Helpers::generate_tracking_code();

        $attachments = TMS_Google_Drive::upload_attachments(
            is_array( $_FILES['attachment'] ?? null ) ? $_FILES['attachment'] : array(),
            array(
                'tracking_code'  => $tracking_code,
                'location'       => $location,
                'submission_date'=> $submit_date,
                'accused_entity' => $accused,
                'description'    => $description,
                'sector'         => TMS_Helpers::format_sector( $sector, $other_sector ),
            )
        );
        if ( is_wp_error( $attachments ) ) {
            $status = in_array( $attachments->get_error_code(), array( 'drive_not_configured', 'email_not_configured', 'local_storage_unavailable', 'local_storage_failed' ), true ) ? 503 : 400;
            wp_send_json_error( array( 'message' => $attachments->get_error_message() ), $status );
        }
        $primary_attachment = $attachments[0] ?? array( 'id' => '', 'name' => '', 'delivery' => '', 'local_path' => '' );

        $inserted = $wpdb->insert(
            $table,
            array(
                'tracking_code'   => $tracking_code,
                'location'        => $location,
                'submission_date' => $submit_date,
                'accused_entity'  => $accused,
                'description'     => $description,
                'sector'          => $sector,
                'other_sector'    => $other_sector,
                'attachment_drive_id' => $primary_attachment['id'],
                'attachment_name'     => $primary_attachment['name'],
                'attachment_delivery' => $primary_attachment['delivery'],
                'attachment_local_path' => $primary_attachment['local_path'],
                'attachment_list'     => wp_json_encode( $attachments, JSON_UNESCAPED_SLASHES ),
                'status'          => 'pending',
            ),
            array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
        );
        if ( false === $inserted ) {
            foreach ( $attachments as $stored_attachment ) {
                TMS_Google_Drive::delete_attachment( $stored_attachment );
            }
            error_log( 'TMS could not save a public report after processing its attachment: ' . $wpdb->last_error );
            wp_send_json_error( array( 'message' => esc_html__( 'The report could not be saved. Please try again.', 'tip-management-system' ) ), 500 );
        }

        wp_send_json_success( array(
            'tracking_code' => $tracking_code,
            'message'       => esc_html__( 'ጥቆማዎ በተሳካ ሁኔታ ተመዝግቧል!', 'tip-management-system' ),
        ) );
    }

    /**
     * AJAX handler for tracking code lookup from the public portal.
     */
    public function ajax_public_track(): void {
        check_ajax_referer( 'tms_public_nonce', 'nonce' );

        global $wpdb;
        $pub_table   = $wpdb->prefix . 'tms_public_tips';
        $tips_table  = $wpdb->prefix . 'tms_tips';

        $code = sanitize_text_field( wp_unslash( $_POST['tracking_code'] ?? '' ) );

        if ( '' === $code ) {
            wp_send_json_error( array(
                'message' => esc_html__( 'እባክዎ የመከታተል ኮድ ያስገቡ።', 'tip-management-system' ),
            ), 400 );
        }

        $code = strtoupper( $code );

        // Check public submissions first
        $pub = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$pub_table} WHERE tracking_code = %s",
            $code
        ) );

        if ( ! $pub ) {
            wp_send_json_error( array(
                'message' => esc_html__( 'በዚህ ኮድ ምንም መዝገብ አልተገኘም።', 'tip-management-system' ),
            ), 404 );
        }

        $sectors = TMS_Helpers::get_sectors();
        $referrals = TMS_Helpers::get_referral_statuses();
        $investigations = TMS_Helpers::get_investigation_statuses();

        $result = array(
            'tracking_code'  => $pub->tracking_code,
            'location'       => $pub->location,
            'submission_date'=> $pub->submission_date,
            'sector'         => TMS_Helpers::format_sector( $pub->sector, $pub->other_sector ),
            'status'         => $pub->status,
        );

        // If approved, fetch the main tip record for current status
        if ( 'approved' === $pub->status ) {
            $tip = $wpdb->get_row( $wpdb->prepare(
                "SELECT * FROM {$tips_table}
                 WHERE location = %s AND accused_entity = %s AND description = %s
                 ORDER BY id DESC LIMIT 1",
                $pub->location,
                $pub->accused_entity,
                $pub->description
            ) );

            if ( $tip ) {
                $result['referral_status']      = $referrals[ $tip->referral_status ] ?? '';
                $result['investigation_status'] = $investigations[ $tip->investigation_status ] ?? '';
            }
        }

        wp_send_json_success( $result );
    }

    // -----------------------------------------------------------------------
    // REST API handlers
    // -----------------------------------------------------------------------

    /**
     * REST API: Public tip submission.
     *
     * @param WP_REST_Request $request REST request object.
     * @return WP_REST_Response
     */
    public function rest_submit_tip( WP_REST_Request $request ): WP_REST_Response {
        global $wpdb;
        $table = $wpdb->prefix . 'tms_public_tips';

        $location    = sanitize_text_field( $request->get_param( 'location' ) ?? '' );
        $submit_date = sanitize_text_field( $request->get_param( 'submission_date' ) ?? current_time( 'Y-m-d' ) );
        $accused     = sanitize_text_field( $request->get_param( 'accused_entity' ) ?? '' );
        $description = sanitize_textarea_field( $request->get_param( 'description' ) ?? '' );
        $sector      = TMS_Helpers::validate_sector( sanitize_text_field( $request->get_param( 'sector' ) ?? 'other' ) );
        $raw_other_sector = $request->get_param( 'other_sector' );
        $other_sector     = 'other' === $sector && is_string( $raw_other_sector )
            ? TMS_Helpers::sanitize_other_sector( $raw_other_sector )
            : '';

        if ( '' === $location || '' === $accused || '' === $description ) {
            return new WP_REST_Response( array(
                'success' => false,
                'message' => __( 'እባክዎ ሁሉንም አስፈላጊ መስኮች ይሙሉ።', 'tip-management-system' ),
            ), 400 );
        }
        if ( 'other' === $sector && '' === $other_sector ) {
            return new WP_REST_Response( array(
                'success' => false,
                'message' => __( 'Please specify the sector you selected as Other. / እባክዎ ሌላ የመረጡትን ዘርፍ ይግለጹ።', 'tip-management-system' ),
            ), 400 );
        }

        $tracking_code = TMS_Helpers::generate_tracking_code();

        $file_params = $request->get_file_params();
        $attachments = TMS_Google_Drive::upload_attachments(
            is_array( $file_params['attachment'] ?? null ) ? $file_params['attachment'] : array(),
            array(
                'tracking_code'  => $tracking_code,
                'location'       => $location,
                'submission_date'=> $submit_date,
                'accused_entity' => $accused,
                'description'    => $description,
                'sector'         => TMS_Helpers::format_sector( $sector, $other_sector ),
            )
        );
        if ( is_wp_error( $attachments ) ) {
            return new WP_REST_Response( array(
                'success' => false,
                'message' => $attachments->get_error_message(),
            ), in_array( $attachments->get_error_code(), array( 'drive_not_configured', 'email_not_configured', 'local_storage_unavailable', 'local_storage_failed' ), true ) ? 503 : 400 );
        }
        $primary_attachment = $attachments[0] ?? array( 'id' => '', 'name' => '', 'delivery' => '', 'local_path' => '' );

        $inserted = $wpdb->insert(
            $table,
            array(
                'tracking_code'   => $tracking_code,
                'location'        => $location,
                'submission_date' => $submit_date,
                'accused_entity'  => $accused,
                'description'     => $description,
                'sector'          => $sector,
                'other_sector'    => $other_sector,
                'attachment_drive_id' => $primary_attachment['id'],
                'attachment_name'     => $primary_attachment['name'],
                'attachment_delivery' => $primary_attachment['delivery'],
                'attachment_local_path' => $primary_attachment['local_path'],
                'attachment_list'     => wp_json_encode( $attachments, JSON_UNESCAPED_SLASHES ),
                'status'          => 'pending',
            ),
            array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
        );
        if ( false === $inserted ) {
            foreach ( $attachments as $stored_attachment ) {
                TMS_Google_Drive::delete_attachment( $stored_attachment );
            }
            error_log( 'TMS could not save a public REST report after processing its attachment: ' . $wpdb->last_error );
            return new WP_REST_Response( array(
                'success' => false,
                'message' => __( 'The report could not be saved. Please try again.', 'tip-management-system' ),
            ), 500 );
        }

        return new WP_REST_Response( array(
            'success'       => true,
            'tracking_code' => $tracking_code,
            'message'       => __( 'ጥቆማዎ በተሳካ ሁኔታ ተመዝግቧል!', 'tip-management-system' ),
        ), 201 );
    }

    /**
     * REST API: Track a tip by tracking code.
     *
     * @param WP_REST_Request $request REST request object.
     * @return WP_REST_Response
     */
    public function rest_track_tip( WP_REST_Request $request ): WP_REST_Response {
        global $wpdb;
        $pub_table  = $wpdb->prefix . 'tms_public_tips';
        $tips_table = $wpdb->prefix . 'tms_tips';

        $code = strtoupper( sanitize_text_field( $request->get_param( 'tracking_code' ) ?? '' ) );

        if ( '' === $code ) {
            return new WP_REST_Response( array(
                'success' => false,
                'message' => __( 'የመከታተል ኮድ ያስገቡ።', 'tip-management-system' ),
            ), 400 );
        }

        $pub = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$pub_table} WHERE tracking_code = %s",
            $code
        ) );

        if ( ! $pub ) {
            return new WP_REST_Response( array(
                'success' => false,
                'message' => __( 'በዚህ ኮድ ምንም መዝገብ አልተገኘም።', 'tip-management-system' ),
            ), 404 );
        }

        $sectors        = TMS_Helpers::get_sectors();
        $referrals      = TMS_Helpers::get_referral_statuses();
        $investigations = TMS_Helpers::get_investigation_statuses();

        $result = array(
            'tracking_code'   => $pub->tracking_code,
            'location'        => $pub->location,
            'submission_date' => $pub->submission_date,
            'sector'          => TMS_Helpers::format_sector( $pub->sector, $pub->other_sector ),
            'status'          => $pub->status,
        );

        if ( 'approved' === $pub->status ) {
            $tip = $wpdb->get_row( $wpdb->prepare(
                "SELECT * FROM {$tips_table}
                 WHERE location = %s AND accused_entity = %s AND description = %s
                 ORDER BY id DESC LIMIT 1",
                $pub->location,
                $pub->accused_entity,
                $pub->description
            ) );

            if ( $tip ) {
                $result['referral_status']      = $referrals[ $tip->referral_status ] ?? '';
                $result['investigation_status'] = $investigations[ $tip->investigation_status ] ?? '';
            }
        }

        return new WP_REST_Response( array(
            'success' => true,
            'data'    => $result,
        ), 200 );
    }
}
