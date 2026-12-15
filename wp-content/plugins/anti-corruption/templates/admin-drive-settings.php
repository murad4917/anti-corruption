<?php
/**
 * Google Drive settings screen.
 *
 * @var array  $settings Public Google Drive configuration.
 * @var string $status   Result code from a Drive settings action.
 * @var bool   $openssl_available Whether PHP OpenSSL is available.
 * @var bool   $https_available   Whether WordPress has an SSL HTTP transport.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$status_messages = array(
    'saved'                => array( 'success', __( 'Attachment delivery settings saved.', 'tip-management-system' ) ),
    'connected'            => array( 'success', __( 'Google Drive connected successfully. New attachments will be stored in Drive.', 'tip-management-system' ) ),
    'disconnected'         => array( 'success', __( 'Google Drive disconnected. Existing Drive attachments remain stored.', 'tip-management-system' ) ),
    'save_failed'          => array( 'error', __( 'Settings could not be saved securely. Confirm OpenSSL is enabled on the server.', 'tip-management-system' ) ),
    'save_first'           => array( 'error', __( 'Save a Google OAuth client ID and secret before connecting.', 'tip-management-system' ) ),
    'authorization_failed' => array( 'error', __( 'Google authorization failed. Check the OAuth client and redirect URI, then try again.', 'tip-management-system' ) ),
    'invalid_email'        => array( 'error', __( 'Enter a valid recipient email address.', 'tip-management-system' ) ),
    'drive_credentials_required' => array( 'error', __( 'Enter both the Google OAuth client ID and secret before choosing Drive storage.', 'tip-management-system' ) ),
);
?>
<div class="wrap">
    <h1><?php esc_html_e( 'Report attachment delivery', 'tip-management-system' ); ?></h1>
    <p><?php esc_html_e( 'Choose whether report evidence is emailed to an administrator or stored in a private Google Drive account. Drive attachments are downloaded only by authorized staff.', 'tip-management-system' ); ?></p>

    <?php if ( isset( $status_messages[ $status ] ) ) : ?>
        <div class="notice notice-<?php echo esc_attr( $status_messages[ $status ][0] ); ?> is-dismissible"><p><?php echo esc_html( $status_messages[ $status ][1] ); ?></p></div>
    <?php endif; ?>
    <?php if ( ! $openssl_available || ! $https_available ) : ?>
        <div class="notice notice-error"><p><?php esc_html_e( 'This server is not ready for Google Drive. Enable the PHP OpenSSL extension and an HTTPS-capable WordPress HTTP transport (cURL or OpenSSL streams), then reload this page.', 'tip-management-system' ); ?></p></div>
    <?php endif; ?>

    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <?php wp_nonce_field( 'tms_save_drive_settings', 'tms_nonce' ); ?>
        <input type="hidden" name="action" value="tms_save_drive_settings">
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="tms-delivery-mode"><?php esc_html_e( 'Attachment delivery', 'tip-management-system' ); ?></label></th>
                <td>
                    <select id="tms-delivery-mode" name="delivery_mode">
                        <option value="email" <?php selected( $settings['delivery_mode'], 'email' ); ?>><?php esc_html_e( 'Email attachment to administrator', 'tip-management-system' ); ?></option>
                        <option value="drive" <?php selected( $settings['delivery_mode'], 'drive' ); ?>><?php esc_html_e( 'Store privately in Google Drive', 'tip-management-system' ); ?></option>
                        <option value="local" <?php selected( $settings['delivery_mode'], 'local' ); ?>><?php esc_html_e( 'Attach directly to this website', 'tip-management-system' ); ?></option>
                    </select>
                </td>
            </tr>
            <tr id="tms-email-settings">
                <th scope="row"><label for="tms-drive-email-recipient"><?php esc_html_e( 'Attachment email recipient', 'tip-management-system' ); ?></label></th>
                <td>
                    <input id="tms-drive-email-recipient" name="email_recipient" type="email" class="regular-text" value="<?php echo esc_attr( $settings['email_recipient'] ); ?>">
                    <p class="description"><?php esc_html_e( 'Each report email includes its report details and all selected evidence files.', 'tip-management-system' ); ?></p>
                </td>
            </tr>
        </table>

        <div id="tms-drive-oauth-settings">
        <h2><?php esc_html_e( 'Google Drive OAuth configuration', 'tip-management-system' ); ?></h2>
        <p><?php esc_html_e( 'To use Drive storage, enable the Google Drive API and create an OAuth 2.0 Web application. Add this exact redirect URI to the OAuth client:', 'tip-management-system' ); ?></p>
        <p><code><?php echo esc_html( admin_url( 'admin-post.php?action=tms_drive_oauth_callback' ) ); ?></code></p>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="tms-drive-client-id"><?php esc_html_e( 'OAuth Client ID', 'tip-management-system' ); ?></label></th>
                <td><input id="tms-drive-client-id" name="client_id" type="text" class="regular-text" value="<?php echo esc_attr( $settings['client_id'] ); ?>" autocomplete="off"></td>
            </tr>
            <tr>
                <th scope="row"><label for="tms-drive-client-secret"><?php esc_html_e( 'OAuth Client secret', 'tip-management-system' ); ?></label></th>
                <td>
                    <input id="tms-drive-client-secret" name="client_secret" type="password" class="regular-text" value="" autocomplete="new-password">
                    <p class="description"><?php echo $settings['client_secret_set'] ? esc_html__( 'A secret is saved. Leave this blank to keep it unchanged.', 'tip-management-system' ) : esc_html__( 'The secret is encrypted before it is stored in the WordPress database.', 'tip-management-system' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="tms-drive-folder-name"><?php esc_html_e( 'Drive folder name', 'tip-management-system' ); ?></label></th>
                <td>
                    <input id="tms-drive-folder-name" name="folder_name" type="text" class="regular-text" value="<?php echo esc_attr( $settings['folder_name'] ); ?>" autocomplete="off" required>
                    <p class="description"><?php esc_html_e( 'The plugin creates this private folder in the connected account. This uses Google’s narrower drive.file permission.', 'tip-management-system' ); ?></p>
                </td>
            </tr>
        </table>
        </div>
        <div id="tms-local-storage-settings">
            <h2><?php esc_html_e( 'Private website attachment storage', 'tip-management-system' ); ?></h2>
            <p><?php esc_html_e( 'Files are kept in a guarded server folder and are served through the authorized staff download endpoint.', 'tip-management-system' ); ?></p>
            <p><code><?php echo esc_html( $settings['local_storage_path'] ); ?></code></p>
            <p class="description"><?php esc_html_e( 'Apache and IIS access guards are created automatically. For Nginx, configure a deny rule for /wp-content/uploads/tms-private-attachments/.', 'tip-management-system' ); ?></p>
        </div>
        <?php submit_button( __( 'Save attachment settings', 'tip-management-system' ) ); ?>
    </form>

    <hr>
    <div id="tms-drive-connection">
    <h2><?php esc_html_e( 'Connect the Google account', 'tip-management-system' ); ?></h2>
    <p>
        <strong><?php echo $settings['connected'] ? esc_html__( 'Connected', 'tip-management-system' ) : esc_html__( 'Not connected', 'tip-management-system' ); ?></strong>
    </p>
    <?php if ( $settings['connected'] ) : ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( 'tms_drive_disconnect', 'tms_nonce' ); ?>
            <input type="hidden" name="action" value="tms_drive_disconnect">
            <?php submit_button( __( 'Disconnect Google Drive', 'tip-management-system' ), 'secondary', 'submit', false ); ?>
        </form>
    <?php else : ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( 'tms_drive_connect', 'tms_nonce' ); ?>
            <input type="hidden" name="action" value="tms_drive_connect">
            <?php submit_button( __( 'Connect Google Drive', 'tip-management-system' ), 'primary', 'submit', false ); ?>
        </form>
    <?php endif; ?>
    </div>

    <hr>
    <p><strong><?php esc_html_e( 'Attachment limit:', 'tip-management-system' ); ?></strong> <?php esc_html_e( '10 MB per report. Allowed formats: PDF, JPG, PNG, GIF, TXT, CSV, DOC, DOCX, XLS, XLSX.', 'tip-management-system' ); ?></p>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var mode = document.getElementById('tms-delivery-mode');
    var emailRow = document.getElementById('tms-email-settings');
    var driveFields = document.getElementById('tms-drive-oauth-settings');
    var driveConnection = document.getElementById('tms-drive-connection');
    var localSettings = document.getElementById('tms-local-storage-settings');
    var clientId = document.getElementById('tms-drive-client-id');
    var clientSecret = document.getElementById('tms-drive-client-secret');
    var emailRecipient = document.getElementById('tms-drive-email-recipient');
    function updateDeliveryFields() {
        var useDrive = mode.value === 'drive';
        var useEmail = mode.value === 'email';
        emailRow.hidden = !useEmail;
        driveFields.hidden = !useDrive;
        driveConnection.hidden = !useDrive;
        localSettings.hidden = mode.value !== 'local';
        clientId.required = useDrive;
        clientSecret.required = useDrive && !<?php echo $settings['client_secret_set'] ? 'true' : 'false'; ?>;
        emailRecipient.required = useEmail;
    }
    mode.addEventListener('change', updateDeliveryFields);
    updateDeliveryFields();
});
</script>
