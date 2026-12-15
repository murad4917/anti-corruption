<?php
/**
 * Downloadable best-practice files for the report manual post.
 *
 * @package Anti_Corruption
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function anre_integrity_render_manual_files( int $post_id ): void {
	$file_ids = anre_integrity_get_manual_file_ids( $post_id );
	$file_ids = array_filter( $file_ids, 'anre_integrity_is_allowed_manual_file' );
	if ( $file_ids ) :
		?>
	<section class="anre-manual-downloads" aria-labelledby="anre-manual-downloads-title">
		<h2 id="anre-manual-downloads-title">
			<span data-anre-english="Best-practice files" data-anre-amharic="የመልካም አሰራር ፋይሎች">Best-practice files</span>
		</h2>
		<ul>
			<?php foreach ( $file_ids as $file_id ) : ?>
				<?php
				$file_url  = wp_get_attachment_url( $file_id );
				$file_path = get_attached_file( $file_id );
				$file_name = get_the_title( $file_id ) ?: ( $file_path ? wp_basename( $file_path ) : '' );
				?>
				<?php if ( $file_url && $file_name ) : ?>
					<li>
						<a href="<?php echo esc_url( $file_url ); ?>" download>
							<span><?php echo esc_html( $file_name ); ?></span>
							<span aria-hidden="true"><?php esc_html_e( 'Download', 'anre-integrity' ); ?> ↓</span>
						</a>
					</li>
				<?php endif; ?>
			<?php endforeach; ?>
		</ul>
	</section>
		<?php
	endif;
	anre_integrity_render_best_practices();
}

function anre_integrity_get_manual_file_ids( int $post_id ): array {
	$file_ids = get_post_meta( $post_id, '_anre_integrity_manual_files', true );
	if ( ! is_array( $file_ids ) ) {
		return array();
	}

	return array_values( array_unique( array_filter( array_map( 'absint', $file_ids ) ) ) );
}

function anre_integrity_is_allowed_manual_file( int $attachment_id ): bool {
	$attachment = get_post( $attachment_id );
	if ( ! $attachment || 'attachment' !== $attachment->post_type ) {
		return false;
	}

	$allowed_mimes = array(
		'application/pdf',
		'application/msword',
		'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
		'application/vnd.ms-excel',
		'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
		'text/plain',
		'text/csv',
	);

	return in_array( (string) get_post_mime_type( $attachment_id ), $allowed_mimes, true );
}

function anre_integrity_add_manual_files_meta_box( WP_Post $post ): void {
	if ( 'report-manual' !== $post->post_name ) {
		return;
	}

	add_meta_box(
		'anre-integrity-manual-files',
		__( 'Best-practice downloads', 'anre-integrity' ),
		'anre_integrity_render_manual_files_meta_box',
		'post',
		'normal',
		'default',
		array( '__block_editor_compatible_meta_box' => true )
	);
}
add_action( 'add_meta_boxes_post', 'anre_integrity_add_manual_files_meta_box' );

function anre_integrity_render_manual_files_meta_box( WP_Post $post ): void {
	if ( 'report-manual' !== $post->post_name ) {
		return;
	}

	wp_nonce_field( 'anre_integrity_save_manual_files', 'anre_integrity_manual_files_nonce' );
	$file_ids = anre_integrity_get_manual_file_ids( $post->ID );
	?>
	<p><?php esc_html_e( 'Choose public downloads to show on the Report Manual page. PDF, Word, Excel, CSV, and plain-text files are supported.', 'anre-integrity' ); ?></p>
	<input type="hidden" name="anre_integrity_manual_files" class="anre-integrity-manual-files-value" value="<?php echo esc_attr( implode( ',', $file_ids ) ); ?>">
	<ul class="anre-integrity-manual-files-list">
		<?php foreach ( $file_ids as $file_id ) : ?>
			<?php if ( anre_integrity_is_allowed_manual_file( $file_id ) ) : ?>
				<li data-attachment-id="<?php echo esc_attr( (string) $file_id ); ?>">
					<span><?php echo esc_html( get_the_title( $file_id ) ?: wp_basename( (string) get_attached_file( $file_id ) ) ); ?></span>
					<button type="button" class="button-link-delete anre-integrity-manual-file-remove"><?php esc_html_e( 'Remove', 'anre-integrity' ); ?></button>
				</li>
			<?php endif; ?>
		<?php endforeach; ?>
	</ul>
	<button type="button" class="button anre-integrity-manual-file-add"><?php esc_html_e( 'Add best-practice files', 'anre-integrity' ); ?></button>
	<p class="description"><?php esc_html_e( 'Files are publicly downloadable from the manual page. Save or update the post after changing the file list.', 'anre-integrity' ); ?></p>
	<?php
}

function anre_integrity_enqueue_manual_files_admin( string $hook_suffix ): void {
	if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) || ! isset( $_GET['post'] ) ) {
		return;
	}

	$post_id = absint( $_GET['post'] );
	$post    = get_post( $post_id );
	if ( ! $post || 'report-manual' !== $post->post_name ) {
		return;
	}

	wp_enqueue_media();
	wp_enqueue_script(
		'anre-integrity-manual-files',
		get_template_directory_uri() . '/assets/js/manual-files.js',
		array( 'jquery', 'media-editor' ),
		wp_get_theme()->get( 'Version' ),
		true
	);
}
add_action( 'admin_enqueue_scripts', 'anre_integrity_enqueue_manual_files_admin' );

function anre_integrity_save_manual_files( int $post_id, WP_Post $post ): void {
	if ( 'report-manual' !== $post->post_name || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
		return;
	}

	$nonce = isset( $_POST['anre_integrity_manual_files_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['anre_integrity_manual_files_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'anre_integrity_save_manual_files' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$raw_ids = isset( $_POST['anre_integrity_manual_files'] ) ? sanitize_text_field( wp_unslash( $_POST['anre_integrity_manual_files'] ) ) : '';
	$file_ids = array_filter( array_map( 'absint', explode( ',', $raw_ids ) ) );
	$file_ids = array_values( array_unique( array_filter( $file_ids, 'anre_integrity_is_allowed_manual_file' ) ) );

	if ( $file_ids ) {
		update_post_meta( $post_id, '_anre_integrity_manual_files', $file_ids );
	} else {
		delete_post_meta( $post_id, '_anre_integrity_manual_files' );
	}
}
add_action( 'save_post_post', 'anre_integrity_save_manual_files', 10, 2 );
