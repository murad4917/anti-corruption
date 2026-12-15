<?php
/**
 * Private Google Drive storage for report attachments.
 *
 * @package TipManagementSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class TMS_Google_Drive {
    const OPTION_NAME = 'tms_google_drive_settings';
    const MAX_FILE_SIZE = 10485760;

    /**
     * Return non-secret configuration for the settings screen.
     *
     * @return array
     */
    public static function get_public_settings(): array {
        $settings = get_option( self::OPTION_NAME, array() );

        return array(
            'client_id'       => (string) ( $settings['client_id'] ?? '' ),
            'folder_name'     => (string) ( $settings['folder_name'] ?? 'Anti Corruption Reports' ),
            'delivery_mode'   => (string) ( $settings['delivery_mode'] ?? 'email' ),
            'email_recipient' => (string) ( $settings['email_recipient'] ?? get_option( 'admin_email' ) ),
            'client_secret_set' => ! empty( $settings['client_secret'] ),
            'connected'       => ! empty( $settings['refresh_token'] ),
            'local_storage_path' => self::get_local_storage_path_display(),
        );
    }

    /**
     * Save OAuth settings while preserving a secret omitted from the form.
     *
     * @param string $client_id Google OAuth client ID.
     * @param string $client_secret Google OAuth client secret, or empty to keep it.
     * @param string $folder_name Drive folder name.
     * @param string $delivery_mode Attachment delivery method.
     * @param string $email_recipient Attachment email recipient.
     * @return true|WP_Error
     */
    public static function save_settings( string $client_id, string $client_secret, string $folder_name, string $delivery_mode, string $email_recipient ) {
        if ( ! in_array( $delivery_mode, array( 'email', 'drive', 'local' ), true ) ) {
            return new WP_Error( 'invalid_delivery_mode', __( 'Choose email, Google Drive, or direct website attachment storage.', 'tip-management-system' ) );
        }
        if ( 'drive' === $delivery_mode && '' === trim( $client_id ) ) {
            return new WP_Error( 'drive_credentials_required', __( 'Enter a Google OAuth client ID before choosing Drive storage.', 'tip-management-system' ) );
        }
        $raw_email_recipient = trim( $email_recipient );
        $email_recipient = sanitize_email( $raw_email_recipient );
        if ( 'email' === $delivery_mode && ! is_email( $email_recipient ) ) {
            return new WP_Error( 'invalid_email', __( 'Enter a valid attachment recipient email address.', 'tip-management-system' ) );
        }

        $old = get_option( self::OPTION_NAME, array() );
        $old_client_id = (string) ( $old['client_id'] ?? '' );
        $secret = (string) ( $old['client_secret'] ?? '' );
        if ( 'drive' === $delivery_mode && '' === $secret && '' === $client_secret ) {
            return new WP_Error( 'drive_credentials_required', __( 'Enter a Google OAuth client secret before choosing Drive storage.', 'tip-management-system' ) );
        }

        if ( '' !== $client_secret ) {
            $secret = self::encrypt_secret( $client_secret );
            if ( is_wp_error( $secret ) ) {
                return $secret;
            }
        }

        $settings = array(
            'client_id'     => '' !== trim( $client_id ) ? sanitize_text_field( $client_id ) : $old_client_id,
            'client_secret' => $secret,
            'folder_name'   => sanitize_text_field( $folder_name ),
            'delivery_mode' => $delivery_mode,
            'email_recipient' => $email_recipient,
        );
        if ( ( $old['folder_name'] ?? 'Anti Corruption Reports' ) !== $settings['folder_name'] ) {
            $settings['folder_id'] = '';
        } else {
            $settings['folder_id'] = (string) ( $old['folder_id'] ?? '' );
        }

        $credentials_changed = $old_client_id !== $settings['client_id'] || ( '' !== $client_secret && $secret !== ( $old['client_secret'] ?? '' ) );
        if ( $credentials_changed ) {
            $settings['refresh_token'] = '';
            $settings['folder_id'] = '';
            delete_transient( 'tms_drive_access_token' );
        } else {
            $settings['refresh_token'] = (string) ( $old['refresh_token'] ?? '' );
        }

        update_option( self::OPTION_NAME, $settings, false );
        return true;
    }

    /**
     * Start the Google OAuth consent flow.
     *
     * @return string|WP_Error Authorization URL or error.
     */
    public static function get_authorization_url() {
        $settings = get_option( self::OPTION_NAME, array() );
        if ( empty( $settings['client_id'] ) || empty( $settings['client_secret'] ) ) {
            return new WP_Error( 'drive_not_configured', __( 'Save a Google OAuth client ID and secret first.', 'tip-management-system' ) );
        }

        $state = bin2hex( random_bytes( 24 ) );
        set_transient(
            'tms_drive_oauth_' . hash( 'sha256', $state ),
            array( 'user_id' => get_current_user_id() ),
            10 * MINUTE_IN_SECONDS
        );

        return add_query_arg(
            array(
                'client_id'     => $settings['client_id'],
                'redirect_uri'  => self::redirect_uri(),
                'response_type' => 'code',
                'scope'         => 'https://www.googleapis.com/auth/drive.file',
                'access_type'   => 'offline',
                'prompt'        => 'consent',
                'state'         => $state,
            ),
            'https://accounts.google.com/o/oauth2/v2/auth'
        );
    }

    /**
     * Complete OAuth and save the refresh token.
     *
     * @param string $code Authorization code.
     * @param string $state OAuth state.
     * @return true|WP_Error
     */
    public static function complete_authorization( string $code, string $state ) {
        $transient_key = 'tms_drive_oauth_' . hash( 'sha256', $state );
        $state_data = get_transient( $transient_key );
        delete_transient( $transient_key );

        if ( ! is_array( $state_data ) || (int) ( $state_data['user_id'] ?? 0 ) !== get_current_user_id() ) {
            return new WP_Error( 'drive_oauth_state', __( 'Google authorization expired or failed its security check.', 'tip-management-system' ) );
        }

        $settings = get_option( self::OPTION_NAME, array() );
        $secret = self::decrypt_secret( (string) ( $settings['client_secret'] ?? '' ) );
        if ( is_wp_error( $secret ) ) {
            return $secret;
        }

        $response = wp_remote_post(
            'https://oauth2.googleapis.com/token',
            array(
                'timeout' => 20,
                'body'    => array(
                    'code'          => $code,
                    'client_id'     => (string) ( $settings['client_id'] ?? '' ),
                    'client_secret' => $secret,
                    'redirect_uri'  => self::redirect_uri(),
                    'grant_type'    => 'authorization_code',
                ),
            )
        );

        if ( is_wp_error( $response ) ) {
            error_log( 'TMS Google Drive token exchange failed: ' . $response->get_error_message() );
            return new WP_Error( 'drive_oauth_exchange', __( 'Google Drive could not complete authorization. Check the OAuth client settings and try again.', 'tip-management-system' ) );
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( 200 !== wp_remote_retrieve_response_code( $response ) || empty( $body['refresh_token'] ) ) {
            error_log( 'TMS Google Drive token exchange returned HTTP ' . wp_remote_retrieve_response_code( $response ) . '.' );
            return new WP_Error( 'drive_oauth_exchange', __( 'Google did not provide Drive access. Review the OAuth consent setup and try again.', 'tip-management-system' ) );
        }

        $encrypted_token = self::encrypt_secret( sanitize_text_field( $body['refresh_token'] ) );
        if ( is_wp_error( $encrypted_token ) ) {
            return $encrypted_token;
        }

        $settings['refresh_token'] = $encrypted_token;
        update_option( self::OPTION_NAME, $settings, false );
        delete_transient( 'tms_drive_access_token' );
        return true;
    }

    /**
     * Remove the saved Google Drive connection.
     */
    public static function disconnect(): void {
        $settings = get_option( self::OPTION_NAME, array() );
        $settings['refresh_token'] = '';
        $settings['folder_id'] = '';
        update_option( self::OPTION_NAME, $settings, false );
        delete_transient( 'tms_drive_access_token' );
    }

    /**
     * Deliver an optional uploaded file using the configured attachment mode.
     *
     * @param array $file PHP upload entry.
     * @return array|WP_Error Attachment metadata, or an error.
     */
    public static function upload_attachment( array $file, array $report = array() ) {
        if ( UPLOAD_ERR_NO_FILE === (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) ) {
            return array( 'id' => '', 'name' => '', 'delivery' => '', 'local_path' => '' );
        }

        $upload_error = (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE );
        if ( UPLOAD_ERR_OK !== $upload_error ) {
            if ( in_array( $upload_error, array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ) {
                return new WP_Error( 'attachment_too_large', __( 'Attachments must be 10 MB or smaller.', 'tip-management-system' ) );
            }
            return new WP_Error( 'attachment_upload_error', __( 'The attachment could not be received. Please try again.', 'tip-management-system' ) );
        }

        if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
            return new WP_Error( 'attachment_invalid', __( 'The selected attachment is invalid.', 'tip-management-system' ) );
        }
        if ( (int) $file['size'] > self::MAX_FILE_SIZE ) {
            return new WP_Error( 'attachment_too_large', __( 'Attachments must be 10 MB or smaller.', 'tip-management-system' ) );
        }

        $filename = sanitize_file_name( (string) ( $file['name'] ?? '' ) );
        $checked  = wp_check_filetype_and_ext( $file['tmp_name'], $filename );
        $allowed  = array(
            'pdf'  => array( 'application/pdf' ),
            'jpg'  => array( 'image/jpeg' ),
            'jpeg' => array( 'image/jpeg' ),
            'png'  => array( 'image/png' ),
            'gif'  => array( 'image/gif' ),
            'txt'  => array( 'text/plain' ),
            'csv'  => array( 'text/csv', 'text/plain', 'application/vnd.ms-excel' ),
            'doc'  => array( 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' ),
            'docx' => array( 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip' ),
            'xls'  => array( 'application/vnd.ms-excel', 'application/octet-stream' ),
            'xlsx' => array( 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip' ),
        );
        $extension = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
        if ( '' === $filename || ! isset( $allowed[ $extension ] ) || empty( $checked['type'] ) || ! in_array( $checked['type'], $allowed[ $extension ], true ) ) {
            return new WP_Error( 'attachment_type_not_allowed', __( 'Use a PDF, image, text, Word, or Excel attachment.', 'tip-management-system' ) );
        }

        $settings = get_option( self::OPTION_NAME, array() );
        if ( 'local' === ( $settings['delivery_mode'] ?? 'email' ) ) {
            return self::store_local_attachment( $file['tmp_name'], $filename );
        }
        if ( 'email' === ( $settings['delivery_mode'] ?? 'email' ) ) {
            return self::email_attachment( $file['tmp_name'], $filename, $report, $settings );
        }

        $token = self::get_access_token();
        if ( is_wp_error( $token ) ) {
            return $token;
        }

        $boundary = 'tms_' . wp_generate_password( 24, false, false );
        $metadata = array( 'name' => $filename );
        $folder_id = self::get_or_create_folder( $token, $settings );
        if ( is_wp_error( $folder_id ) ) {
            return $folder_id;
        }
        $metadata['parents'] = array( $folder_id );

        $content = file_get_contents( $file['tmp_name'] );
        if ( false === $content ) {
            return new WP_Error( 'attachment_read_failed', __( 'The selected attachment could not be read.', 'tip-management-system' ) );
        }
        $body = "--{$boundary}\r\n"
            . "Content-Type: application/json; charset=UTF-8\r\n\r\n"
            . wp_json_encode( $metadata ) . "\r\n"
            . "--{$boundary}\r\n"
            . 'Content-Type: ' . $checked['type'] . "\r\n\r\n"
            . $content . "\r\n"
            . "--{$boundary}--";

        $response = wp_remote_post(
            'https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&fields=id,name',
            array(
                'timeout' => 60,
                'headers' => array(
                    'Authorization' => 'Bearer ' . $token,
                    'Content-Type'  => 'multipart/related; boundary=' . $boundary,
                ),
                'body'    => $body,
            )
        );

        if ( is_wp_error( $response ) ) {
            error_log( 'TMS Google Drive file upload failed: ' . $response->get_error_message() );
            return new WP_Error( 'drive_upload_failed', __( 'The attachment could not be saved to Google Drive. Please try again later.', 'tip-management-system' ) );
        }

        $result = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( ! in_array( wp_remote_retrieve_response_code( $response ), array( 200, 201 ), true ) || empty( $result['id'] ) ) {
            error_log( 'TMS Google Drive file upload returned HTTP ' . wp_remote_retrieve_response_code( $response ) . '.' );
            return new WP_Error( 'drive_upload_failed', __( 'The attachment could not be saved to Google Drive. Check the Drive connection and folder access.', 'tip-management-system' ) );
        }

        return array(
            'id'       => sanitize_text_field( $result['id'] ),
            'name'     => sanitize_file_name( $result['name'] ?? $filename ),
            'delivery' => 'drive',
            'local_path' => '',
        );
    }

    /**
     * Deliver a report's optional files and roll back completed storage on failure.
     *
     * @param array $files PHP upload data, either a single file or a multiple-file field.
     * @param array $report Report details for email delivery.
     * @return array|WP_Error Attachment metadata list.
     */
    public static function upload_attachments( array $files, array $report = array() ) {
        $files = self::normalize_uploads( $files );
        if ( is_wp_error( $files ) || empty( $files ) ) {
            return $files;
        }

        $prepared = array();
        foreach ( $files as $file ) {
            $validated = self::validate_upload( $file );
            if ( is_wp_error( $validated ) ) {
                return $validated;
            }
            $prepared[] = $validated;
        }

        $settings = get_option( self::OPTION_NAME, array() );
        if ( 'email' === ( $settings['delivery_mode'] ?? 'email' ) ) {
            return self::email_attachments( $prepared, $report, $settings );
        }

        $attachments = array();
        foreach ( $prepared as $upload ) {
            $attachment = self::upload_attachment( $upload['file'], $report );
            if ( is_wp_error( $attachment ) ) {
                foreach ( $attachments as $stored ) {
                    self::delete_attachment( $stored );
                }
                return $attachment;
            }
            $attachments[] = $attachment;
        }
        return $attachments;
    }

    /**
     * Read attachment metadata for a report, supporting older single-file rows.
     *
     * @param object|array $report Report database row.
     * @return array
     */
    public static function get_report_attachments( $report ): array {
        $report = (array) $report;
        $attachments = json_decode( (string) ( $report['attachment_list'] ?? '' ), true );
        if ( is_array( $attachments ) ) {
            return array_values( array_filter( $attachments, 'is_array' ) );
        }
        if ( empty( $report['attachment_name'] ) ) {
            return array();
        }
        return array(
            array(
                'id'         => (string) ( $report['attachment_drive_id'] ?? '' ),
                'name'       => (string) $report['attachment_name'],
                'delivery'   => (string) ( $report['attachment_delivery'] ?? '' ),
                'local_path' => (string) ( $report['attachment_local_path'] ?? '' ),
            ),
        );
    }

    /**
     * Normalize a PHP multi-file upload structure and enforce the file-count limit.
     *
     * @param array $files PHP upload data.
     * @return array|WP_Error
     */
    private static function normalize_uploads( array $files ) {
        if ( ! isset( $files['name'] ) || ! is_array( $files['name'] ) ) {
            if ( UPLOAD_ERR_NO_FILE === (int) ( $files['error'] ?? UPLOAD_ERR_NO_FILE ) ) {
                return array();
            }
            return array( $files );
        }

        $normalized = array();
        foreach ( array_keys( $files['name'] ) as $index ) {
            $upload = array();
            foreach ( array( 'name', 'type', 'tmp_name', 'error', 'size' ) as $key ) {
                $upload[ $key ] = $files[ $key ][ $index ] ?? ( 'error' === $key ? UPLOAD_ERR_NO_FILE : '' );
            }
            if ( UPLOAD_ERR_NO_FILE !== (int) $upload['error'] ) {
                $normalized[] = $upload;
            }
        }
        if ( count( $normalized ) > 5 ) {
            return new WP_Error( 'too_many_attachments', __( 'Attach no more than 5 files to a report.', 'tip-management-system' ) );
        }
        return $normalized;
    }

    /**
     * Validate one uploaded file before it is stored or emailed.
     *
     * @param array $file PHP upload entry.
     * @return array|WP_Error Validated upload and detected MIME type.
     */
    private static function validate_upload( array $file ) {
        $upload_error = (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE );
        if ( UPLOAD_ERR_OK !== $upload_error ) {
            if ( in_array( $upload_error, array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) || (int) ( $file['size'] ?? 0 ) > self::MAX_FILE_SIZE ) {
                return new WP_Error( 'attachment_too_large', __( 'Each attachment must be 10 MB or smaller.', 'tip-management-system' ) );
            }
            return new WP_Error( 'attachment_upload_error', __( 'An attachment could not be received. Please try again.', 'tip-management-system' ) );
        }
        if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
            return new WP_Error( 'attachment_invalid', __( 'A selected attachment is invalid.', 'tip-management-system' ) );
        }
        if ( (int) ( $file['size'] ?? 0 ) > self::MAX_FILE_SIZE ) {
            return new WP_Error( 'attachment_too_large', __( 'Each attachment must be 10 MB or smaller.', 'tip-management-system' ) );
        }

        $filename = sanitize_file_name( (string) ( $file['name'] ?? '' ) );
        $checked = wp_check_filetype_and_ext( $file['tmp_name'], $filename );
        $allowed = array(
            'pdf' => array( 'application/pdf' ),
            'jpg' => array( 'image/jpeg' ),
            'jpeg' => array( 'image/jpeg' ),
            'png' => array( 'image/png' ),
            'gif' => array( 'image/gif' ),
            'txt' => array( 'text/plain' ),
            'csv' => array( 'text/csv', 'text/plain', 'application/vnd.ms-excel' ),
            'doc' => array( 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' ),
            'docx' => array( 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip' ),
            'xls' => array( 'application/vnd.ms-excel', 'application/octet-stream' ),
            'xlsx' => array( 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip' ),
        );
        $extension = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
        if ( '' === $filename || ! isset( $allowed[ $extension ] ) || empty( $checked['type'] ) || ! in_array( $checked['type'], $allowed[ $extension ], true ) ) {
            return new WP_Error( 'attachment_type_not_allowed', __( 'Use PDF, image, text, Word, or Excel attachments.', 'tip-management-system' ) );
        }
        return array(
            'file' => array_merge( $file, array( 'name' => $filename ) ),
            'mime' => $checked['type'],
        );
    }

    /**
     * Send all validated evidence files in one message.
     *
     * @param array $uploads Validated upload records.
     * @param array $report Report details.
     * @param array $settings Attachment settings.
     * @return array|WP_Error Attachment metadata list.
     */
    private static function email_attachments( array $uploads, array $report, array $settings ) {
        $recipient = sanitize_email( (string) ( $settings['email_recipient'] ?? '' ) );
        if ( ! is_email( $recipient ) ) {
            return new WP_Error( 'email_not_configured', __( 'The administrator must configure a valid attachment email address before uploads are accepted.', 'tip-management-system' ) );
        }

        $directory = trailingslashit( sys_get_temp_dir() ) . 'tms-' . wp_generate_password( 24, false, false );
        if ( ! wp_mkdir_p( $directory ) || ! chmod( $directory, 0700 ) ) {
            return new WP_Error( 'attachment_temp_failed', __( 'The attachments could not be prepared for email.', 'tip-management-system' ) );
        }
        $paths = array();
        $names = array();
        try {
            foreach ( $uploads as $index => $upload ) {
                $filename = sanitize_file_name( $upload['file']['name'] );
                $temp_path = trailingslashit( $directory ) . $filename;
                if ( file_exists( $temp_path ) ) {
                    $temp_path = trailingslashit( $directory ) . sprintf( '%02d-', $index + 1 ) . $filename;
                }
                if ( ! copy( $upload['file']['tmp_name'], $temp_path ) ) {
                    if ( file_exists( $temp_path ) && ! unlink( $temp_path ) ) {
                        error_log( 'TMS could not remove a partial temporary email attachment.' );
                    }
                    return new WP_Error( 'attachment_temp_failed', __( 'An attachment could not be prepared for email.', 'tip-management-system' ) );
                }
                $paths[] = $temp_path;
                $names[] = $filename;
            }

            $tracking_code = sanitize_text_field( (string) ( $report['tracking_code'] ?? __( 'Staff report', 'tip-management-system' ) ) );
            $subject = sprintf( __( 'Anti Corruption report attachments: %s', 'tip-management-system' ), $tracking_code );
            $body = implode( "\n", array(
                __( 'A report was submitted with evidence attachments.', 'tip-management-system' ),
                '',
                __( 'Tracking code:', 'tip-management-system' ) . ' ' . $tracking_code,
                __( 'Location:', 'tip-management-system' ) . ' ' . sanitize_text_field( (string) ( $report['location'] ?? '' ) ),
                __( 'Submission date:', 'tip-management-system' ) . ' ' . sanitize_text_field( (string) ( $report['submission_date'] ?? '' ) ),
                __( 'Reported person or organization:', 'tip-management-system' ) . ' ' . sanitize_text_field( (string) ( $report['accused_entity'] ?? '' ) ),
                __( 'Sector:', 'tip-management-system' ) . ' ' . sanitize_text_field( (string) ( $report['sector'] ?? '' ) ),
                '',
                __( 'Report details:', 'tip-management-system' ),
                sanitize_textarea_field( (string) ( $report['description'] ?? '' ) ),
                '',
                __( 'Attachments:', 'tip-management-system' ) . ' ' . implode( ', ', $names ),
            ) );
            $sent = wp_mail( $recipient, $subject, $body, array( 'Content-Type: text/plain; charset=UTF-8' ), $paths );
            if ( ! $sent ) {
                error_log( 'TMS could not email report attachments to the configured recipient.' );
                return new WP_Error( 'attachment_email_failed', __( 'The attachment email could not be sent. Please try again later.', 'tip-management-system' ) );
            }
        } finally {
            foreach ( $paths as $path ) {
                if ( file_exists( $path ) ) {
                    unlink( $path );
                }
            }
            if ( is_dir( $directory ) && ! rmdir( $directory ) ) {
                error_log( 'TMS could not remove temporary email attachment storage.' );
            }
        }

        $attachments = array();
        foreach ( $names as $name ) {
            $attachments[] = array( 'id' => '', 'name' => $name, 'delivery' => 'email', 'local_path' => '' );
        }
        return $attachments;
    }

    /**
     * Save an uploaded file in the protected WordPress attachment directory.
     *
     * @param string $source_path Temporary upload path.
     * @param string $filename Sanitized original filename.
     * @return array|WP_Error Attachment metadata.
     */
    private static function store_local_attachment( string $source_path, string $filename ) {
        $upload_dir = wp_upload_dir();
        if ( ! empty( $upload_dir['error'] ) || empty( $upload_dir['basedir'] ) ) {
            return new WP_Error( 'local_storage_unavailable', __( 'The server attachment folder is not available.', 'tip-management-system' ) );
        }

        $directory = trailingslashit( $upload_dir['basedir'] ) . 'tms-private-attachments';
        if ( ! wp_mkdir_p( $directory ) || ! is_dir( $directory ) ) {
            return new WP_Error( 'local_storage_unavailable', __( 'The private attachment folder could not be created.', 'tip-management-system' ) );
        }

        $protections = array(
            '.htaccess' => "Options -Indexes\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n",
            'web.config' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration><system.webServer><directoryBrowse enabled=\"false\" /><security><authorization><remove users=\"*\" roles=\"\" verbs=\"\" /><add accessType=\"Deny\" users=\"*\" /></authorization></security></system.webServer></configuration>\n",
            'index.php' => "<?php\n// Silence is golden.\n",
        );
        foreach ( $protections as $file => $contents ) {
            $path = trailingslashit( $directory ) . $file;
            if ( ! is_file( $path ) && false === file_put_contents( $path, $contents, LOCK_EX ) ) {
                return new WP_Error( 'local_storage_unavailable', __( 'The private attachment folder could not be secured.', 'tip-management-system' ) );
            }
        }
        if ( function_exists( 'chmod' ) ) {
            @chmod( $directory, 0700 );
        }

        $extension = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
        $stored_name = bin2hex( random_bytes( 32 ) ) . '.' . $extension;
        $destination = trailingslashit( $directory ) . $stored_name;
        if ( ! copy( $source_path, $destination ) ) {
            return new WP_Error( 'local_storage_failed', __( 'The attachment could not be saved on this website.', 'tip-management-system' ) );
        }
        if ( function_exists( 'chmod' ) ) {
            @chmod( $destination, 0600 );
        }

        return array(
            'id'         => '',
            'name'       => $filename,
            'delivery'   => 'local',
            'local_path' => 'tms-private-attachments/' . $stored_name,
        );
    }

    /**
     * Show administrators where the protected files are stored.
     */
    private static function get_local_storage_path_display(): string {
        $upload_dir = wp_upload_dir();
        return empty( $upload_dir['basedir'] )
            ? ''
            : trailingslashit( $upload_dir['basedir'] ) . 'tms-private-attachments';
    }

    /**
     * Resolve a locally stored attachment while preventing path traversal.
     *
     * @param string $relative_path Relative attachment path from the report row.
     * @return string|WP_Error Absolute private file path or error.
     */
    public static function get_local_file_path( string $relative_path ) {
        if ( ! preg_match( '#^tms-private-attachments/[a-f0-9]{64}\.[a-z0-9]{1,10}$#', $relative_path ) ) {
            return new WP_Error( 'local_attachment_invalid', __( 'The attachment was not found.', 'tip-management-system' ) );
        }
        $upload_dir = wp_upload_dir();
        if ( ! empty( $upload_dir['error'] ) || empty( $upload_dir['basedir'] ) ) {
            return new WP_Error( 'local_storage_unavailable', __( 'The server attachment folder is not available.', 'tip-management-system' ) );
        }
        $base = realpath( trailingslashit( $upload_dir['basedir'] ) . 'tms-private-attachments' );
        $path = realpath( trailingslashit( $upload_dir['basedir'] ) . $relative_path );
        $normalized_base = false === $base ? false : trailingslashit( wp_normalize_path( $base ) );
        $normalized_path = false === $path ? false : wp_normalize_path( $path );
        if ( false === $normalized_base || false === $normalized_path || 0 !== strpos( $normalized_path, $normalized_base ) || ! is_file( $path ) || is_link( $path ) ) {
            return new WP_Error( 'local_attachment_not_found', __( 'The attachment was not found.', 'tip-management-system' ) );
        }
        return $path;
    }

    /**
     * Remove a private local attachment after its report is deleted.
     */
    public static function delete_local_file( string $relative_path ): void {
        $path = self::get_local_file_path( $relative_path );
        if ( ! is_wp_error( $path ) && file_exists( $path ) && ! unlink( $path ) ) {
            error_log( 'TMS could not delete a local report attachment.' );
        }
    }

    /**
     * Remove a report upload if its database insert failed.
     *
     * @param array $attachment Attachment storage metadata.
     */
    public static function delete_attachment( array $attachment ): void {
        if ( 'drive' === ( $attachment['delivery'] ?? '' ) ) {
            self::delete_file( (string) ( $attachment['id'] ?? '' ) );
        } elseif ( 'local' === ( $attachment['delivery'] ?? '' ) ) {
            self::delete_local_file( (string) ( $attachment['local_path'] ?? '' ) );
        }
    }

    /**
     * Email one validated attachment and its report details to the configured recipient.
     *
     * @param string $source_path Uploaded temporary file.
     * @param string $filename Sanitized original filename.
     * @param array  $report Report fields for the email.
     * @param array  $settings Attachment settings.
     * @return array|WP_Error
     */
    private static function email_attachment( string $source_path, string $filename, array $report, array $settings ) {
        $recipient = sanitize_email( (string) ( $settings['email_recipient'] ?? '' ) );
        if ( ! is_email( $recipient ) ) {
            return new WP_Error( 'email_not_configured', __( 'The administrator must configure a valid attachment email address before uploads are accepted.', 'tip-management-system' ) );
        }

        $temp_base = tempnam( sys_get_temp_dir(), 'tms-' );
        if ( ! $temp_base ) {
            return new WP_Error( 'attachment_temp_failed', __( 'The attachment could not be prepared for email.', 'tip-management-system' ) );
        }
        if ( file_exists( $temp_base ) && ! unlink( $temp_base ) ) {
            return new WP_Error( 'attachment_temp_failed', __( 'The attachment could not be prepared for email.', 'tip-management-system' ) );
        }
        $temp_dir = $temp_base . '-dir';
        if ( ! mkdir( $temp_dir, 0700 ) ) {
            return new WP_Error( 'attachment_temp_failed', __( 'The attachment could not be prepared for email.', 'tip-management-system' ) );
        }
        $temp_path = trailingslashit( $temp_dir ) . sanitize_file_name( $filename );
        if ( ! copy( $source_path, $temp_path ) ) {
            if ( file_exists( $temp_path ) ) {
                unlink( $temp_path );
            }
            rmdir( $temp_dir );
            return new WP_Error( 'attachment_temp_failed', __( 'The attachment could not be prepared for email.', 'tip-management-system' ) );
        }

        $subject = sprintf(
            /* translators: %s: report tracking code or staff label. */
            __( 'Anti Corruption report attachment: %s', 'tip-management-system' ),
            sanitize_text_field( (string) ( $report['tracking_code'] ?? __( 'Staff report', 'tip-management-system' ) ) )
        );
        $body = implode(
            "\n",
            array(
                __( 'A report was submitted with an attachment.', 'tip-management-system' ),
                '',
                __( 'Tracking code:', 'tip-management-system' ) . ' ' . sanitize_text_field( (string) ( $report['tracking_code'] ?? __( 'Staff report', 'tip-management-system' ) ) ),
                __( 'Location:', 'tip-management-system' ) . ' ' . sanitize_text_field( (string) ( $report['location'] ?? '' ) ),
                __( 'Submission date:', 'tip-management-system' ) . ' ' . sanitize_text_field( (string) ( $report['submission_date'] ?? '' ) ),
                __( 'Reported person or organization:', 'tip-management-system' ) . ' ' . sanitize_text_field( (string) ( $report['accused_entity'] ?? '' ) ),
                __( 'Sector:', 'tip-management-system' ) . ' ' . sanitize_text_field( (string) ( $report['sector'] ?? '' ) ),
                '',
                __( 'Report details:', 'tip-management-system' ),
                sanitize_textarea_field( (string) ( $report['description'] ?? '' ) ),
                '',
                __( 'Attachment:', 'tip-management-system' ) . ' ' . $filename,
            )
        );
        try {
            $sent = wp_mail( $recipient, $subject, $body, array( 'Content-Type: text/plain; charset=UTF-8' ), array( $temp_path ) );
        } finally {
            unlink( $temp_path );
            rmdir( $temp_dir );
        }

        if ( ! $sent ) {
            error_log( 'TMS could not email a report attachment to the configured recipient.' );
            return new WP_Error( 'attachment_email_failed', __( 'The attachment email could not be sent. Please try again later.', 'tip-management-system' ) );
        }

        return array( 'id' => '', 'name' => $filename, 'delivery' => 'email' );
    }

    /**
     * Delete an uploaded file when its report could not be saved.
     */
    public static function delete_file( string $file_id ): void {
        if ( '' === $file_id ) {
            return;
        }
        $token = self::get_access_token();
        if ( is_wp_error( $token ) ) {
            error_log( 'TMS could not remove an orphaned Drive attachment: ' . $token->get_error_message() );
            return;
        }
        $response = wp_remote_request(
            'https://www.googleapis.com/drive/v3/files/' . rawurlencode( $file_id ),
            array(
                'method'  => 'DELETE',
                'timeout' => 20,
                'headers' => array( 'Authorization' => 'Bearer ' . $token ),
            )
        );
        if ( is_wp_error( $response ) || ! in_array( wp_remote_retrieve_response_code( $response ), array( 200, 204, 404 ), true ) ) {
            error_log( 'TMS could not remove an orphaned Google Drive attachment.' );
        }
    }

    /**
     * Fetch an attachment from Drive for an authorized staff download.
     *
     * @param string $file_id Drive file ID.
     * @return array|WP_Error Response headers and binary body, or an error.
     */
    public static function download_file( string $file_id ) {
        $token = self::get_access_token();
        if ( is_wp_error( $token ) ) {
            return $token;
        }
        $response = wp_remote_get(
            'https://www.googleapis.com/drive/v3/files/' . rawurlencode( $file_id ) . '?alt=media',
            array(
                'timeout' => 60,
                'headers' => array( 'Authorization' => 'Bearer ' . $token ),
            )
        );
        if ( is_wp_error( $response ) ) {
            error_log( 'TMS Google Drive download failed: ' . $response->get_error_message() );
            return new WP_Error( 'drive_download_failed', __( 'The attachment could not be downloaded from Google Drive.', 'tip-management-system' ) );
        }
        if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
            error_log( 'TMS Google Drive download returned HTTP ' . wp_remote_retrieve_response_code( $response ) . '.' );
            return new WP_Error( 'drive_download_failed', __( 'The attachment could not be downloaded from Google Drive.', 'tip-management-system' ) );
        }
        return array(
            'body'        => wp_remote_retrieve_body( $response ),
            'content_type'=> (string) wp_remote_retrieve_header( $response, 'content-type' ),
        );
    }

    /**
     * Refresh a Google OAuth access token.
     *
     * @return string|WP_Error Bearer token or error.
     */
    private static function get_access_token() {
        $cached = get_transient( 'tms_drive_access_token' );
        if ( is_string( $cached ) && '' !== $cached ) {
            return $cached;
        }

        $settings = get_option( self::OPTION_NAME, array() );
        if ( empty( $settings['client_id'] ) || empty( $settings['refresh_token'] ) ) {
            return new WP_Error( 'drive_not_configured', __( 'Google Drive attachments are not configured. Please contact the site administrator.', 'tip-management-system' ) );
        }
        $secret = self::decrypt_secret( (string) ( $settings['client_secret'] ?? '' ) );
        $refresh_token = self::decrypt_secret( (string) $settings['refresh_token'] );
        if ( is_wp_error( $secret ) ) {
            return $secret;
        }
        if ( is_wp_error( $refresh_token ) ) {
            return $refresh_token;
        }

        $response = wp_remote_post(
            'https://oauth2.googleapis.com/token',
            array(
                'timeout' => 20,
                'body'    => array(
                    'client_id'     => $settings['client_id'],
                    'client_secret' => $secret,
                    'refresh_token' => $refresh_token,
                    'grant_type'    => 'refresh_token',
                ),
            )
        );
        if ( is_wp_error( $response ) ) {
            error_log( 'TMS Google Drive token refresh failed: ' . $response->get_error_message() );
            return new WP_Error( 'drive_token_failed', __( 'Google Drive is temporarily unavailable. Please try again later.', 'tip-management-system' ) );
        }
        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( 200 !== wp_remote_retrieve_response_code( $response ) || empty( $body['access_token'] ) ) {
            error_log( 'TMS Google Drive token refresh returned HTTP ' . wp_remote_retrieve_response_code( $response ) . '.' );
            return new WP_Error( 'drive_token_failed', __( 'Google Drive authorization has expired. Ask the administrator to reconnect it.', 'tip-management-system' ) );
        }
        set_transient( 'tms_drive_access_token', sanitize_text_field( $body['access_token'] ), max( 60, (int) ( $body['expires_in'] ?? 3600 ) - 60 ) );
        return (string) $body['access_token'];
    }

    /**
     * Create and remember an app-owned Drive folder using the narrow drive.file scope.
     *
     * @param string $token Bearer token.
     * @param array  $settings Drive settings.
     * @return string|WP_Error Folder ID or error.
     */
    private static function get_or_create_folder( string $token, array $settings ) {
        if ( ! empty( $settings['folder_id'] ) ) {
            return (string) $settings['folder_id'];
        }

        $folder_name = sanitize_text_field( (string) ( $settings['folder_name'] ?? 'Anti Corruption Reports' ) );
        $response = wp_remote_post(
            'https://www.googleapis.com/drive/v3/files?fields=id',
            array(
                'timeout' => 20,
                'headers' => array(
                    'Authorization' => 'Bearer ' . $token,
                    'Content-Type'  => 'application/json',
                ),
                'body'    => wp_json_encode(
                    array(
                        'name'     => '' !== $folder_name ? $folder_name : 'Anti Corruption Reports',
                        'mimeType' => 'application/vnd.google-apps.folder',
                    )
                ),
            )
        );
        if ( is_wp_error( $response ) ) {
            error_log( 'TMS Google Drive folder creation failed: ' . $response->get_error_message() );
            return new WP_Error( 'drive_folder_failed', __( 'The Google Drive folder could not be created.', 'tip-management-system' ) );
        }
        $result = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( ! in_array( wp_remote_retrieve_response_code( $response ), array( 200, 201 ), true ) || empty( $result['id'] ) ) {
            error_log( 'TMS Google Drive folder creation returned HTTP ' . wp_remote_retrieve_response_code( $response ) . '.' );
            return new WP_Error( 'drive_folder_failed', __( 'The Google Drive folder could not be created. Check the Drive connection.', 'tip-management-system' ) );
        }

        $settings['folder_id'] = sanitize_text_field( $result['id'] );
        update_option( self::OPTION_NAME, $settings, false );
        return $settings['folder_id'];
    }

    private static function redirect_uri(): string {
        return admin_url( 'admin-post.php?action=tms_drive_oauth_callback' );
    }

    /**
     * Encrypt an OAuth secret using the site-specific WordPress auth salt.
     *
     * @param string $value Secret to encrypt.
     * @return string|WP_Error
     */
    private static function encrypt_secret( string $value ) {
        if ( ! function_exists( 'openssl_encrypt' ) || ! function_exists( 'openssl_decrypt' ) ) {
            return new WP_Error( 'drive_crypto_unavailable', __( 'OpenSSL is required to store Google Drive credentials securely.', 'tip-management-system' ) );
        }
        $iv = random_bytes( 12 );
        $key = hash( 'sha256', wp_salt( 'auth' ), true );
        $tag = '';
        $encrypted = openssl_encrypt( $value, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag );
        if ( false === $encrypted ) {
            return new WP_Error( 'drive_crypto_failed', __( 'Google Drive credentials could not be encrypted.', 'tip-management-system' ) );
        }
        return 'enc:' . base64_encode( $iv . $tag . $encrypted );
    }

    /**
     * Decrypt a stored OAuth secret.
     *
     * @param string $value Encrypted secret.
     * @return string|WP_Error
     */
    private static function decrypt_secret( string $value ) {
        if ( 0 !== strpos( $value, 'enc:' ) || ! function_exists( 'openssl_decrypt' ) ) {
            return new WP_Error( 'drive_crypto_failed', __( 'Google Drive credentials could not be decrypted. Re-enter the credentials and reconnect Drive.', 'tip-management-system' ) );
        }
        $payload = base64_decode( substr( $value, 4 ), true );
        if ( false === $payload || strlen( $payload ) < 29 ) {
            return new WP_Error( 'drive_crypto_failed', __( 'Google Drive credentials could not be decrypted. Re-enter the credentials and reconnect Drive.', 'tip-management-system' ) );
        }
        $key = hash( 'sha256', wp_salt( 'auth' ), true );
        $decrypted = openssl_decrypt( substr( $payload, 28 ), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr( $payload, 0, 12 ), substr( $payload, 12, 16 ) );
        if ( false === $decrypted ) {
            return new WP_Error( 'drive_crypto_failed', __( 'Google Drive credentials could not be decrypted. Re-enter the credentials and reconnect Drive.', 'tip-management-system' ) );
        }
        return $decrypted;
    }
}
