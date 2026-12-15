<?php
/**
 * Best-practice resources and downloadable files.
 *
 * @package Anti_Corruption
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function anre_integrity_register_best_practices_post_type(): void {
	register_post_type( 'anre_best_practice', array(
		'labels' => array(
			'name'                  => __( 'Best Practices', 'anre-integrity' ),
			'singular_name'         => __( 'Best Practice', 'anre-integrity' ),
			'add_new_item'          => __( 'Add Best Practice', 'anre-integrity' ),
			'edit_item'             => __( 'Edit Best Practice', 'anre-integrity' ),
			'new_item'              => __( 'New Best Practice', 'anre-integrity' ),
			'view_item'             => __( 'View Best Practice', 'anre-integrity' ),
			'search_items'          => __( 'Search Best Practices', 'anre-integrity' ),
			'not_found'             => __( 'No best practices found.', 'anre-integrity' ),
			'not_found_in_trash'    => __( 'No best practices found in Trash.', 'anre-integrity' ),
			'all_items'             => __( 'All Best Practices', 'anre-integrity' ),
			'menu_name'             => __( 'Best Practices', 'anre-integrity' ),
		),
		'public'              => true,
		'publicly_queryable'  => true,
		'show_ui'             => false,
		'show_in_rest'        => false,
		'has_archive'         => false,
		'rewrite'      => array( 'slug' => 'best-practices', 'with_front' => false ),
		'menu_icon'    => 'dashicons-lightbulb',
		'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
	) );

	register_taxonomy( 'anre_resource_category', 'anre_best_practice', array(
		'labels' => array(
			'name'          => __( 'Resource categories', 'anre-integrity' ),
			'singular_name' => __( 'Resource category', 'anre-integrity' ),
		),
		'public'            => false,
		'show_ui'           => false,
		'show_in_rest'      => false,
		'hierarchical'      => true,
		'show_admin_column' => false,
	) );

	foreach ( array(
		'manual'   => array( 'Manual / መመሪያ', 'Manual' ),
		'form'     => array( 'Form / ቅጽ', 'Form' ),
		'document' => array( 'Other document / ሌላ ሰነድ', 'Other document' ),
	) as $slug => $category ) {
		if ( ! term_exists( $slug, 'anre_resource_category' ) ) {
			wp_insert_term( $category[0], 'anre_resource_category', array( 'slug' => $slug ) );
		}
	}

	if ( '1' !== get_option( 'anre_integrity_best_practices_rewrite_version' ) ) {
		flush_rewrite_rules( false );
		update_option( 'anre_integrity_best_practices_rewrite_version', '1', false );
	}
}
add_action( 'init', 'anre_integrity_register_best_practices_post_type' );

function anre_integrity_best_practice_file_ids( int $post_id ): array {
	$file_ids = get_post_meta( $post_id, '_anre_integrity_best_practice_files', true );
	if ( ! is_array( $file_ids ) ) {
		return array();
	}

	return array_values( array_unique( array_filter( array_map( 'absint', $file_ids ) ) ) );
}

function anre_integrity_best_practice_files_meta_box( WP_Post $post ): void {
	add_meta_box(
		'anre-integrity-best-practice-files',
		__( 'Best-practice files', 'anre-integrity' ),
		'anre_integrity_render_best_practice_files_meta_box',
		'anre_best_practice',
		'normal',
		'default',
		array( '__block_editor_compatible_meta_box' => true )
	);
}
add_action( 'add_meta_boxes_anre_best_practice', 'anre_integrity_best_practice_files_meta_box' );

function anre_integrity_render_best_practice_files_meta_box( WP_Post $post ): void {
	wp_nonce_field( 'anre_integrity_save_best_practice_files', 'anre_integrity_best_practice_files_nonce' );
	$file_ids = anre_integrity_best_practice_file_ids( $post->ID );
	?>
	<div class="anre-integrity-best-practice-files">
		<p><?php esc_html_e( 'Add public resources such as PDF guidance, checklists, templates, or reference documents. Supported formats: PDF, Word, Excel, CSV, and plain text.', 'anre-integrity' ); ?></p>
		<input type="hidden" name="anre_integrity_best_practice_files" class="anre-integrity-best-practice-files-value" value="<?php echo esc_attr( implode( ',', $file_ids ) ); ?>">
		<ul class="anre-integrity-best-practice-files-list">
			<?php foreach ( $file_ids as $file_id ) : ?>
				<?php if ( anre_integrity_is_allowed_manual_file( $file_id ) ) : ?>
					<li data-attachment-id="<?php echo esc_attr( (string) $file_id ); ?>">
						<span><?php echo esc_html( get_the_title( $file_id ) ?: wp_basename( (string) get_attached_file( $file_id ) ) ); ?></span>
						<button type="button" class="button-link-delete anre-integrity-best-practice-file-remove"><?php esc_html_e( 'Remove', 'anre-integrity' ); ?></button>
					</li>
				<?php endif; ?>
			<?php endforeach; ?>
		</ul>
		<button type="button" class="button anre-integrity-best-practice-file-add"><?php esc_html_e( 'Add files', 'anre-integrity' ); ?></button>
		<p class="description"><?php esc_html_e( 'Published files are downloadable by anyone. Save or update this item after editing its file list.', 'anre-integrity' ); ?></p>
	</div>
	<?php
}

function anre_integrity_enqueue_best_practice_admin( string $hook_suffix ): void {
	if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}

	$post_type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '';
	$post_id   = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
	if ( $post_id ) {
		$post      = get_post( $post_id );
		$post_type = $post ? $post->post_type : '';
	}
	if ( 'anre_best_practice' !== $post_type ) {
		return;
	}

	wp_enqueue_media();
	wp_enqueue_script(
		'anre-integrity-best-practices',
		get_template_directory_uri() . '/assets/js/best-practices.js',
		array( 'jquery', 'media-editor' ),
		wp_get_theme()->get( 'Version' ),
		true
	);
}
add_action( 'admin_enqueue_scripts', 'anre_integrity_enqueue_best_practice_admin' );

function anre_integrity_save_best_practice_files( int $post_id, WP_Post $post ): void {
	if ( 'anre_best_practice' !== $post->post_type || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
		return;
	}

	$nonce = isset( $_POST['anre_integrity_best_practice_files_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['anre_integrity_best_practice_files_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'anre_integrity_save_best_practice_files' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$raw_ids  = isset( $_POST['anre_integrity_best_practice_files'] ) ? sanitize_text_field( wp_unslash( $_POST['anre_integrity_best_practice_files'] ) ) : '';
	$file_ids = array_filter( array_map( 'absint', explode( ',', $raw_ids ) ) );
	$file_ids = array_values( array_unique( array_filter( $file_ids, 'anre_integrity_is_allowed_manual_file' ) ) );

	if ( $file_ids ) {
		update_post_meta( $post_id, '_anre_integrity_best_practice_files', $file_ids );
	} else {
		delete_post_meta( $post_id, '_anre_integrity_best_practice_files' );
	}
}
add_action( 'save_post_anre_best_practice', 'anre_integrity_save_best_practice_files', 10, 2 );

function anre_integrity_best_practices_dashboard_widget(): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$count = wp_count_posts( 'anre_best_practice' );
	?>
	<p><?php echo esc_html( sprintf( __( '%d published best-practice resources.', 'anre-integrity' ), (int) $count->publish ) ); ?></p>
	<p><?php esc_html_e( 'Manage resources from the frontend staff dashboard.', 'anre-integrity' ); ?></p>
	<?php
}

function anre_integrity_add_best_practices_dashboard_widget(): void {
	if ( current_user_can( 'edit_posts' ) ) {
		wp_add_dashboard_widget( 'anre-integrity-best-practices', __( 'Best-practice resources', 'anre-integrity' ), 'anre_integrity_best_practices_dashboard_widget' );
	}
}
add_action( 'wp_dashboard_setup', 'anre_integrity_add_best_practices_dashboard_widget' );

function anre_integrity_render_best_practices(): void {
	$resources = new WP_Query( array(
		'post_type'              => 'anre_best_practice',
		'post_status'            => 'publish',
		'posts_per_page'         => -1,
		'orderby'                => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
		'no_found_rows'          => true,
		'update_post_meta_cache' => true,
		'update_post_term_cache' => false,
	) );

	if ( ! $resources->have_posts() ) {
		return;
	}

	$groups = array(
		'manual'   => array( 'Manuals', 'መመሪያዎች' ),
		'form'     => array( 'Forms', 'ቅጾች' ),
		'document' => array( 'Documents', 'ሰነዶች' ),
	);
	$grouped_resources = array_fill_keys( array_keys( $groups ), array() );
	foreach ( $resources->posts as $resource ) {
		$resource_categories = get_the_terms( $resource->ID, 'anre_resource_category' );
		$category_slug       = $resource_categories && ! is_wp_error( $resource_categories ) ? $resource_categories[0]->slug : 'document';
		$group_slug          = isset( $groups[ $category_slug ] ) ? $category_slug : 'document';
		$grouped_resources[ $group_slug ][] = $resource;
	}

	foreach ( $groups as $group_slug => $group_label ) :
		if ( empty( $grouped_resources[ $group_slug ] ) ) {
			continue;
		}
		$section_id = 'anre-resource-' . $group_slug . 's';
		?>
		<section class="anre-manual-downloads anre-best-practice-resources" aria-labelledby="<?php echo esc_attr( $section_id ); ?>">
			<h2 id="<?php echo esc_attr( $section_id ); ?>">
				<span data-anre-english="<?php echo esc_attr( $group_label[0] ); ?>" data-anre-amharic="<?php echo esc_attr( $group_label[1] ); ?>"><?php echo esc_html( $group_label[0] ); ?></span>
			</h2>
			<?php foreach ( $grouped_resources[ $group_slug ] as $resource ) : ?>
				<?php
				setup_postdata( $resource );
				$category_name = get_post_meta( $resource->ID, '_tms_resource_category_name', true );
				$category_label = 'document' === $group_slug
					? ( $category_name ? $category_name : 'Document' )
					: ( 'manual' === $group_slug ? 'Manual' : 'Form' );
				?>
				<article class="anre-best-practice-resource">
					<p class="anre-best-practice-category"><?php echo esc_html( $category_label ); ?></p>
					<h3><?php the_title(); ?></h3>
					<?php if ( has_excerpt() ) : ?>
						<p><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>
					<?php if ( trim( (string) get_the_content() ) ) : ?>
						<div class="anre-best-practice-description"><?php echo wp_kses_post( wpautop( get_the_content() ) ); ?></div>
					<?php endif; ?>
					<?php
					$file_ids = anre_integrity_best_practice_file_ids( get_the_ID() );
					$file_ids = array_filter( $file_ids, 'anre_integrity_is_allowed_manual_file' );
					?>
					<?php if ( $file_ids ) : ?>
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
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</section>
		<?php
	endforeach;
	wp_reset_postdata();
}
