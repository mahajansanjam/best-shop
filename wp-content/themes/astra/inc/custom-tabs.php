<?php
/**
 * Custom Product Tabs Admin Management & Elementor Shortcode ([mk_tabs]).
 *
 * Provides a WP Admin form + listing (add, edit, delete tabs with tab label,
 * title, description, and Media Library image) and a JS-powered frontend
 * shortcode [mk_tabs] styled via the theme's style.css.
 *
 * @package Astra
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MK_TABS_OPTION_KEY', 'mk_product_tabs' );

/**
 * Retrieve all saved tab items.
 *
 * @return array
 */
function mk_tabs_get_items() {
	$items = get_option( MK_TABS_OPTION_KEY, array() );
	return is_array( $items ) ? array_values( $items ) : array();
}

/**
 * Find a single tab item by ID.
 *
 * @param string $tab_id Tab identifier.
 * @return array|null
 */
function mk_tabs_find_item( $tab_id ) {
	foreach ( mk_tabs_get_items() as $item ) {
		if ( isset( $item['id'] ) && $item['id'] === $tab_id ) {
			return $item;
		}
	}
	return null;
}

/**
 * Register the Product Tabs admin menu page.
 */
add_action(
	'admin_menu',
	function () {
		add_menu_page(
			__( 'Product Tabs', 'astra' ),
			__( 'Product Tabs', 'astra' ),
			'manage_options',
			'mk-custom-tabs',
			'mk_tabs_render_admin_page',
			'dashicons-index-card',
			26
		);
	}
);

/**
 * Enqueue WordPress Media Library scripts on the Product Tabs admin screen.
 *
 * @param string $hook_suffix Current admin page hook.
 */
add_action(
	'admin_enqueue_scripts',
	function ( $hook_suffix ) {
		$is_tabs_page = ( 'toplevel_page_mk-custom-tabs' === $hook_suffix )
			|| ( isset( $_GET['page'] ) && 'mk-custom-tabs' === $_GET['page'] );
		if ( ! $is_tabs_page ) {
			return;
		}
		wp_enqueue_media();
	}
);

/**
 * Handle Add, Update, and Delete tab actions before headers are sent.
 */
add_action(
	'admin_init',
	function () {
		if ( ! isset( $_GET['page'] ) || 'mk-custom-tabs' !== $_GET['page'] ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Handle Delete action.
		if ( isset( $_GET['action'], $_GET['tab_id'] ) && 'delete' === $_GET['action'] ) {
			$tab_id = sanitize_text_field( wp_unslash( $_GET['tab_id'] ) );
			check_admin_referer( 'mk_tabs_delete_' . $tab_id );

			$items = array_values(
				array_filter(
					mk_tabs_get_items(),
					function ( $item ) use ( $tab_id ) {
						return ( $item['id'] ?? '' ) !== $tab_id;
					}
				)
			);

			update_option( MK_TABS_OPTION_KEY, $items );

			wp_safe_redirect(
				add_query_arg(
					array(
						'page'   => 'mk-custom-tabs',
						'status' => 'deleted',
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}

		// Handle Save / Update form submission.
		if ( isset( $_POST['mk_tabs_submit'] ) ) {
			check_admin_referer( 'mk_tabs_save_action', 'mk_tabs_nonce' );

			$tab_id      = isset( $_POST['tab_id'] ) ? sanitize_text_field( wp_unslash( $_POST['tab_id'] ) ) : '';
			$tab_label   = isset( $_POST['tab_label'] ) ? sanitize_text_field( wp_unslash( $_POST['tab_label'] ) ) : '';
			$title       = isset( $_POST['tab_title'] ) ? sanitize_text_field( wp_unslash( $_POST['tab_title'] ) ) : '';
			$description = isset( $_POST['tab_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['tab_description'] ) ) : '';
			$image_id    = isset( $_POST['tab_image_id'] ) ? absint( $_POST['tab_image_id'] ) : 0;
			$image_url   = isset( $_POST['tab_image_url'] ) ? esc_url_raw( wp_unslash( $_POST['tab_image_url'] ) ) : '';

			if ( empty( $tab_label ) ) {
				$tab_label = $title;
			}

			if ( $image_id > 0 && empty( $image_url ) ) {
				$resolved = wp_get_attachment_image_url( $image_id, 'full' );
				if ( $resolved ) {
					$image_url = esc_url_raw( $resolved );
				}
			}

			if ( empty( $title ) || ( $image_id <= 0 && empty( $image_url ) ) ) {
				wp_safe_redirect(
					add_query_arg(
						array(
							'page'   => 'mk-custom-tabs',
							'status' => 'error',
						),
						admin_url( 'admin.php' )
					)
				);
				exit;
			}

			$items  = mk_tabs_get_items();
			$status = 'added';

			if ( ! empty( $tab_id ) ) {
				$updated = false;
				foreach ( $items as &$item ) {
					if ( ( $item['id'] ?? '' ) === $tab_id ) {
						$item['tab_label']   = $tab_label;
						$item['title']       = $title;
						$item['description'] = $description;
						$item['image_id']    = $image_id;
						$item['image_url']   = $image_url;
						$updated             = true;
						$status              = 'updated';
						break;
					}
				}
				unset( $item );

				if ( ! $updated ) {
					$items[] = array(
						'id'          => $tab_id,
						'tab_label'   => $tab_label,
						'title'       => $title,
						'description' => $description,
						'image_id'    => $image_id,
						'image_url'   => $image_url,
					);
				}
			} else {
				$items[] = array(
					'id'          => uniqid( 'tab_', true ),
					'tab_label'   => $tab_label,
					'title'       => $title,
					'description' => $description,
					'image_id'    => $image_id,
					'image_url'   => $image_url,
				);
			}

			update_option( MK_TABS_OPTION_KEY, $items );

			wp_safe_redirect(
				add_query_arg(
					array(
						'page'   => 'mk-custom-tabs',
						'status' => $status,
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}
	}
);

/**
 * Render the WP Admin page (Form + Saved Tabs Listing).
 */
function mk_tabs_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$items       = mk_tabs_get_items();
	$edit_item   = null;
	$is_editing  = false;
	$action_page = admin_url( 'admin.php?page=mk-custom-tabs' );

	if ( isset( $_GET['action'], $_GET['tab_id'] ) && 'edit' === $_GET['action'] ) {
		$edit_id    = sanitize_text_field( wp_unslash( $_GET['tab_id'] ) );
		$edit_item  = mk_tabs_find_item( $edit_id );
		$is_editing = null !== $edit_item;
	}

	$status  = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
	$notices = array(
		'added'   => array( 'notice-success', __( 'Tab item saved successfully.', 'astra' ) ),
		'updated' => array( 'notice-success', __( 'Tab item updated successfully.', 'astra' ) ),
		'deleted' => array( 'notice-success', __( 'Tab item deleted successfully.', 'astra' ) ),
		'error'   => array( 'notice-error', __( 'Please enter a Title and select an Image.', 'astra' ) ),
	);

	$form_id    = $is_editing ? $edit_item['id'] : '';
	$form_label = $is_editing ? ( $edit_item['tab_label'] ?? $edit_item['title'] ) : '';
	$form_title = $is_editing ? $edit_item['title'] : '';
	$form_desc  = $is_editing ? $edit_item['description'] : '';
	$form_img   = $is_editing ? absint( $edit_item['image_id'] ?? 0 ) : 0;
	$form_url   = $is_editing ? ( $edit_item['image_url'] ?? '' ) : '';

	$preview_url = $form_url;
	if ( $form_img > 0 ) {
		$resolved = wp_get_attachment_image_url( $form_img, 'medium' );
		if ( $resolved ) {
			$preview_url = $resolved;
		}
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Product Tabs Manager', 'astra' ); ?></h1>

		<?php if ( isset( $notices[ $status ] ) ) : ?>
			<div class="notice <?php echo esc_attr( $notices[ $status ][0] ); ?> is-dismissible">
				<p><?php echo esc_html( $notices[ $status ][1] ); ?></p>
			</div>
		<?php endif; ?>

		<div class="notice notice-info" style="padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
			<div>
				<strong><?php esc_html_e( 'Elementor Shortcode:', 'astra' ); ?></strong>
				<code id="mk-tabs-shortcode-code" style="font-size: 14px; padding: 4px 8px; margin-left: 6px;">[mk_tabs]</code>
				<span class="description" style="margin-left: 8px;"><?php esc_html_e( 'Paste [mk_tabs] in an Elementor Shortcode widget. Optional: [mk_tabs tab="1"] to show a single tab item.', 'astra' ); ?></span>
			</div>
			<button type="button" class="button" id="mk-copy-tabs-shortcode-btn"><?php esc_html_e( 'Copy Shortcode', 'astra' ); ?></button>
		</div>

		<div class="card" style="max-width: 900px; margin-top: 16px; padding: 16px 24px;">
			<h2><?php echo $is_editing ? esc_html__( 'Edit Tab Item', 'astra' ) : esc_html__( 'Add New Tab Item', 'astra' ); ?></h2>

			<form method="post" action="<?php echo esc_url( $action_page ); ?>">
				<?php wp_nonce_field( 'mk_tabs_save_action', 'mk_tabs_nonce' ); ?>
				<input type="hidden" name="tab_id" value="<?php echo esc_attr( $form_id ); ?>" />

				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row">
								<label for="mk_tab_label"><?php esc_html_e( 'Tab Button Name', 'astra' ); ?></label>
							</th>
							<td>
								<input type="text" id="mk_tab_label" name="tab_label" class="regular-text" value="<?php echo esc_attr( $form_label ); ?>" placeholder="<?php esc_attr_e( 'e.g. Premium Basmati Rice', 'astra' ); ?>" />
								<p class="description"><?php esc_html_e( 'Shown on the clickable tab button. If left blank, Title is used.', 'astra' ); ?></p>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="mk_tab_title"><?php esc_html_e( 'Title', 'astra' ); ?> <span style="color:#d63638;">*</span></label>
							</th>
							<td>
								<input type="text" id="mk_tab_title" name="tab_title" class="regular-text" value="<?php echo esc_attr( $form_title ); ?>" required placeholder="<?php esc_attr_e( 'Enter tab content heading', 'astra' ); ?>" />
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="mk_tab_description"><?php esc_html_e( 'Description', 'astra' ); ?></label>
							</th>
							<td>
								<textarea id="mk_tab_description" name="tab_description" rows="4" class="large-text" placeholder="<?php esc_attr_e( 'Enter tab description', 'astra' ); ?>"><?php echo esc_textarea( $form_desc ); ?></textarea>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="mk_tab_image_url"><?php esc_html_e( 'Image', 'astra' ); ?> <span style="color:#d63638;">*</span></label>
							</th>
							<td>
								<input type="hidden" id="mk_tab_image_id" name="tab_image_id" value="<?php echo esc_attr( $form_img ); ?>" />
								<input type="url" id="mk_tab_image_url" name="tab_image_url" class="regular-text" value="<?php echo esc_attr( $form_url ); ?>" placeholder="<?php esc_attr_e( 'Select image from Media Library or paste URL', 'astra' ); ?>" />
								<button type="button" class="button button-secondary" id="mk_tab_upload_image_btn"><?php esc_html_e( 'Select / Upload Image', 'astra' ); ?></button>
								<button type="button" class="button button-link-delete" id="mk_tab_remove_image_btn" style="<?php echo empty( $preview_url ) ? 'display:none;' : ''; ?>"><?php esc_html_e( 'Remove', 'astra' ); ?></button>

								<div id="mk_tab_image_preview" style="margin-top: 12px;">
									<?php if ( ! empty( $preview_url ) ) : ?>
										<img src="<?php echo esc_url( $preview_url ); ?>" alt="" style="max-width: 240px; max-height: 150px; border-radius: 6px; border: 1px solid #ccd0d4; object-fit: cover;" />
									<?php endif; ?>
								</div>
							</td>
						</tr>
					</tbody>
				</table>

				<p class="submit" style="display: flex; align-items: center; gap: 10px;">
					<button type="submit" name="mk_tabs_submit" class="button button-primary">
						<?php echo $is_editing ? esc_html__( 'Update Tab', 'astra' ) : esc_html__( 'Save Tab', 'astra' ); ?>
					</button>
					<?php if ( $is_editing ) : ?>
						<a href="<?php echo esc_url( $action_page ); ?>" class="button"><?php esc_html_e( 'Cancel Edit', 'astra' ); ?></a>
					<?php endif; ?>
				</p>
			</form>
		</div>

		<h2 style="margin-top: 28px;"><?php esc_html_e( 'Saved Tabs', 'astra' ); ?> (<?php echo count( $items ); ?>)</h2>

		<table class="wp-list-table widefat fixed striped" style="max-width: 1150px;">
			<thead>
				<tr>
					<th scope="col" style="width: 55px;"><?php esc_html_e( '#', 'astra' ); ?></th>
					<th scope="col" style="width: 115px;"><?php esc_html_e( 'Image', 'astra' ); ?></th>
					<th scope="col" style="width: 180px;"><?php esc_html_e( 'Tab Button', 'astra' ); ?></th>
					<th scope="col" style="width: 220px;"><?php esc_html_e( 'Title', 'astra' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Description', 'astra' ); ?></th>
					<th scope="col" style="width: 160px;"><?php esc_html_e( 'Actions', 'astra' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $items ) ) : ?>
					<tr>
						<td colspan="6"><?php esc_html_e( 'No tabs added yet. Use the form above to add your first tab.', 'astra' ); ?></td>
					</tr>
				<?php else : ?>
					<?php foreach ( $items as $index => $item ) : ?>
						<?php
						$tid       = $item['id'] ?? '';
						$img_id    = absint( $item['image_id'] ?? 0 );
						$thumb_url = $img_id > 0 ? wp_get_attachment_image_url( $img_id, 'thumbnail' ) : '';
						if ( ! $thumb_url ) {
							$thumb_url = $item['image_url'] ?? '';
						}
						$edit_url = add_query_arg(
							array(
								'page'   => 'mk-custom-tabs',
								'action' => 'edit',
								'tab_id' => $tid,
							),
							admin_url( 'admin.php' )
						);
						$delete_url = wp_nonce_url(
							add_query_arg(
								array(
									'page'   => 'mk-custom-tabs',
									'action' => 'delete',
									'tab_id' => $tid,
								),
								admin_url( 'admin.php' )
							),
							'mk_tabs_delete_' . $tid
						);
						?>
						<tr>
							<td><?php echo esc_html( (string) ( $index + 1 ) ); ?></td>
							<td>
								<?php if ( ! empty( $thumb_url ) ) : ?>
									<img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( $item['title'] ?? '' ); ?>" style="width: 90px; height: 56px; object-fit: cover; border-radius: 4px; border: 1px solid #dcdcde;" />
								<?php endif; ?>
							</td>
							<td><strong><?php echo esc_html( $item['tab_label'] ?? ( $item['title'] ?? '' ) ); ?></strong></td>
							<td><?php echo esc_html( $item['title'] ?? '' ); ?></td>
							<td><?php echo esc_html( $item['description'] ?? '' ); ?></td>
							<td>
								<a href="<?php echo esc_url( $edit_url ); ?>" class="button button-small"><?php esc_html_e( 'Edit', 'astra' ); ?></a>
								<a href="<?php echo esc_url( $delete_url ); ?>" class="button button-small button-link-delete" onclick="return confirm('Are you sure you want to delete this tab?');"><?php esc_html_e( 'Delete', 'astra' ); ?></a>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>

	<script>
	(function() {
		var uploadBtn = document.getElementById('mk_tab_upload_image_btn');
		var removeBtn = document.getElementById('mk_tab_remove_image_btn');
		var imgIdInput = document.getElementById('mk_tab_image_id');
		var imgUrlInput = document.getElementById('mk_tab_image_url');
		var previewBox = document.getElementById('mk_tab_image_preview');
		var copyBtn = document.getElementById('mk-copy-tabs-shortcode-btn');
		var frame;

		if (copyBtn) {
			copyBtn.addEventListener('click', function() {
				var code = document.getElementById('mk-tabs-shortcode-code').textContent;
				if (navigator.clipboard) {
					navigator.clipboard.writeText(code).then(function() {
						copyBtn.textContent = 'Copied!';
						setTimeout(function() { copyBtn.textContent = 'Copy Shortcode'; }, 1800);
					});
				}
			});
		}

		if (uploadBtn) {
			uploadBtn.addEventListener('click', function(e) {
				e.preventDefault();
				if (typeof wp === 'undefined' || !wp.media) {
					alert('WordPress Media Library failed to load. Please refresh the page.');
					return;
				}
				if (frame) {
					frame.open();
					return;
				}
				frame = wp.media({
					title: 'Select Tab Image',
					button: { text: 'Use this image' },
					library: { type: 'image' },
					multiple: false
				});
				frame.on('select', function() {
					var attachment = frame.state().get('selection').first().toJSON();
					imgIdInput.value = attachment.id || '';
					imgUrlInput.value = attachment.url || '';
					previewBox.innerHTML = '<img src="' + attachment.url + '" alt="" style="max-width:240px;max-height:150px;border-radius:6px;border:1px solid #ccd0d4;object-fit:cover;" />';
					removeBtn.style.display = 'inline-block';
				});
				frame.open();
			});
		}

		if (removeBtn) {
			removeBtn.addEventListener('click', function(e) {
				e.preventDefault();
				imgIdInput.value = '';
				imgUrlInput.value = '';
				previewBox.innerHTML = '';
				removeBtn.style.display = 'none';
			});
		}
	})();
	</script>
	<?php
}

/**
 * Resolve the image URL for a tab item.
 *
 * @param array $item Tab item data.
 * @return string
 */
function mk_tabs_get_item_image_url( $item ) {
	$img_id  = absint( $item['image_id'] ?? 0 );
	$img_url = $img_id > 0 ? wp_get_attachment_image_url( $img_id, 'full' ) : '';
	if ( ! $img_url ) {
		$img_url = $item['image_url'] ?? '';
	}
	return $img_url;
}

/**
 * Render frontend tabbed showcase shortcode [mk_tabs].
 * Supports [mk_tabs] (full interactive tabs) or [mk_tabs tab="1"] (single item).
 * All frontend styling lives in style.css.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
add_shortcode(
	'mk_tabs',
	function ( $atts ) {
		$atts = shortcode_atts(
			array(
				'tab' => '',
			),
			$atts,
			'mk_tabs'
		);

		$items = mk_tabs_get_items();
		if ( empty( $items ) ) {
			if ( current_user_can( 'manage_options' ) ) {
				return '<div class="mk-tabs-empty">' . esc_html__( 'No tabs found. Add tabs from WP Admin → Product Tabs.', 'astra' ) . '</div>';
			}
			return '';
		}

		// Optional single-tab mode if user passes [mk_tabs tab="1"].
		$single_num = absint( $atts['tab'] );
		if ( $single_num > 0 ) {
			$target_index = $single_num - 1;
			if ( ! isset( $items[ $target_index ] ) ) {
				return '';
			}
			$item    = $items[ $target_index ];
			$img_url = mk_tabs_get_item_image_url( $item );
			$title   = $item['title'] ?? '';
			$desc    = $item['description'] ?? '';

			ob_start();
			?>
			<div class="mk-tabs-wrapper mk-tabs-single">
				<div class="mk-tab-card">
					<?php if ( ! empty( $img_url ) ) : ?>
						<div class="mk-tab-media">
							<img class="mk-tab-img" src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy" />
						</div>
					<?php endif; ?>
					<div class="mk-tab-body">
						<?php if ( ! empty( $title ) ) : ?>
							<h3 class="mk-tab-title"><?php echo esc_html( $title ); ?></h3>
						<?php endif; ?>
						<?php if ( ! empty( $desc ) ) : ?>
							<p class="mk-tab-desc"><?php echo wp_kses_post( nl2br( esc_html( $desc ) ) ); ?></p>
						<?php endif; ?>
					</div>
				</div>
			</div>
			<?php
			return ob_get_clean();
		}

		static $tabs_instance = 0;
		++$tabs_instance;
		$wrapper_id = 'mk-tabs-' . $tabs_instance;

		ob_start();
		?>
		<div id="<?php echo esc_attr( $wrapper_id ); ?>" class="mk-tabs-wrapper">
			<div class="mk-tabs-nav" role="tablist" aria-label="<?php esc_attr_e( 'Product Categories', 'astra' ); ?>">
				<?php foreach ( $items as $index => $item ) : ?>
					<?php
					$label     = $item['tab_label'] ?? ( $item['title'] ?? '' );
					$is_active = 0 === $index;
					?>
					<button
						type="button"
						class="mk-tab-btn<?php echo $is_active ? ' is-active' : ''; ?>"
						role="tab"
						id="<?php echo esc_attr( $wrapper_id . '-tab-' . $index ); ?>"
						aria-controls="<?php echo esc_attr( $wrapper_id . '-panel-' . $index ); ?>"
						aria-selected="<?php echo $is_active ? 'true' : 'false'; ?>"
						data-tab-index="<?php echo esc_attr( (string) $index ); ?>"
					>
						<?php echo esc_html( $label ); ?>
					</button>
				<?php endforeach; ?>
			</div>

			<div class="mk-tabs-panels">
				<?php foreach ( $items as $index => $item ) : ?>
					<?php
					$img_url   = mk_tabs_get_item_image_url( $item );
					$title     = $item['title'] ?? '';
					$desc      = $item['description'] ?? '';
					$is_active = 0 === $index;
					?>
					<div
						class="mk-tab-panel<?php echo $is_active ? ' is-active' : ''; ?>"
						role="tabpanel"
						id="<?php echo esc_attr( $wrapper_id . '-panel-' . $index ); ?>"
						aria-labelledby="<?php echo esc_attr( $wrapper_id . '-tab-' . $index ); ?>"
						aria-hidden="<?php echo $is_active ? 'false' : 'true'; ?>"
						data-tab-panel="<?php echo esc_attr( (string) $index ); ?>"
					>
						<div class="mk-tab-card">
							<?php if ( ! empty( $img_url ) ) : ?>
								<div class="mk-tab-media">
									<img class="mk-tab-img" src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="<?php echo $is_active ? 'eager' : 'lazy'; ?>" />
								</div>
							<?php endif; ?>
							<div class="mk-tab-body">
								<?php if ( ! empty( $title ) ) : ?>
									<h3 class="mk-tab-title"><?php echo esc_html( $title ); ?></h3>
								<?php endif; ?>
								<?php if ( ! empty( $desc ) ) : ?>
									<p class="mk-tab-desc"><?php echo wp_kses_post( nl2br( esc_html( $desc ) ) ); ?></p>
								<?php endif; ?>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<div id="<?php echo esc_attr( $wrapper_id . '-modal' ); ?>" class="mk-modal-backdrop" aria-hidden="true">
				<div class="mk-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr( $wrapper_id . '-modal-title' ); ?>">
					<button type="button" class="mk-modal-close" aria-label="<?php esc_attr_e( 'Close modal', 'astra' ); ?>">&times;</button>
					<div class="mk-modal-grid">
						<div class="mk-modal-media">
							<img class="mk-modal-img" src="" alt="" />
						</div>
						<div class="mk-modal-body">
							<span class="mk-modal-badge"></span>
							<h3 id="<?php echo esc_attr( $wrapper_id . '-modal-title' ); ?>" class="mk-modal-title"></h3>
							<div class="mk-modal-desc"></div>
							<div class="mk-modal-footer">
								<button type="button" class="mk-modal-nav-btn mk-modal-prev">&#10094; <?php esc_html_e( 'Previous', 'astra' ); ?></button>
								<button type="button" class="mk-modal-nav-btn mk-modal-next"><?php esc_html_e( 'Next', 'astra' ); ?> &#10095;</button>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<script>
		(function() {
			function mkSwitchTab(root, targetIndex) {
				var buttons = root.querySelectorAll('.mk-tab-btn');
				var panels = root.querySelectorAll('.mk-tab-panel');
				for (var i = 0; i < buttons.length; i++) {
					var active = i === targetIndex;
					buttons[i].classList.toggle('is-active', active);
					buttons[i].setAttribute('aria-selected', active ? 'true' : 'false');
				}
				for (var j = 0; j < panels.length; j++) {
					var panelActive = j === targetIndex;
					panels[j].classList.toggle('is-active', panelActive);
					panels[j].setAttribute('aria-hidden', panelActive ? 'false' : 'true');
				}
			}
			function mkOpenTabModal(root, modal, idx) {
				var buttons = root.querySelectorAll('.mk-tab-btn');
				var panel = root.querySelector('.mk-tab-panel[data-tab-panel="' + idx + '"]');
				if (!panel || !modal) return;
				var badgeEl = modal.querySelector('.mk-modal-badge');
				var titleEl = modal.querySelector('.mk-modal-title');
				var descEl = modal.querySelector('.mk-modal-desc');
				var mediaEl = modal.querySelector('.mk-modal-media');
				var imgEl = modal.querySelector('.mk-modal-img');
				var panelTitle = panel.querySelector('.mk-tab-title');
				var panelDesc = panel.querySelector('.mk-tab-desc');
				var panelImg = panel.querySelector('.mk-tab-img');
				var labelText = buttons[idx] ? buttons[idx].textContent.trim() : '';
				if (badgeEl) {
					badgeEl.textContent = labelText;
					badgeEl.style.display = labelText ? 'inline-block' : 'none';
				}
				if (titleEl) titleEl.textContent = panelTitle ? panelTitle.textContent : '';
				if (descEl) descEl.innerHTML = panelDesc ? panelDesc.innerHTML : '';
				if (panelImg && panelImg.getAttribute('src')) {
					imgEl.setAttribute('src', panelImg.getAttribute('src'));
					imgEl.setAttribute('alt', panelImg.getAttribute('alt') || '');
					mediaEl.style.display = '';
				} else {
					imgEl.setAttribute('src', '');
					mediaEl.style.display = 'none';
				}
				modal.dataset.currentIndex = String(idx);
				modal.classList.add('is-open');
				modal.setAttribute('aria-hidden', 'false');
				document.body.classList.add('mk-modal-open');
			}
			function mkCloseTabModal(modal) {
				if (!modal) return;
				modal.classList.remove('is-open');
				modal.setAttribute('aria-hidden', 'true');
				document.body.classList.remove('mk-modal-open');
			}
			function mkInitTabs() {
				var root = document.getElementById('<?php echo esc_js( $wrapper_id ); ?>');
				var modal = document.getElementById('<?php echo esc_js( $wrapper_id . '-modal' ); ?>');
				if (!root || !modal || root.dataset.mkTabsInitialized) return;
				root.dataset.mkTabsInitialized = '1';
				if (modal.parentNode !== document.body) {
					document.body.appendChild(modal);
				}
				var buttons = root.querySelectorAll('.mk-tab-btn');
				var total = buttons.length;
				var closeBtn = modal.querySelector('.mk-modal-close');
				var prevBtn = modal.querySelector('.mk-modal-prev');
				var nextBtn = modal.querySelector('.mk-modal-next');
				for (var i = 0; i < total; i++) {
					(function(idx) {
						buttons[idx].addEventListener('click', function() {
							mkSwitchTab(root, idx);
							mkOpenTabModal(root, modal, idx);
						});
						buttons[idx].addEventListener('keydown', function(e) {
							if (e.key === 'ArrowRight') {
								var next = (idx + 1) % total;
								mkSwitchTab(root, next);
								buttons[next].focus();
							} else if (e.key === 'ArrowLeft') {
								var prev = (idx - 1 + total) % total;
								mkSwitchTab(root, prev);
								buttons[prev].focus();
							}
						});
					})(i);
				}
				if (closeBtn) {
					closeBtn.addEventListener('click', function() { mkCloseTabModal(modal); });
				}
				if (prevBtn) {
					prevBtn.addEventListener('click', function() {
						var cur = parseInt(modal.dataset.currentIndex || '0', 10);
						var target = (cur - 1 + total) % total;
						mkSwitchTab(root, target);
						mkOpenTabModal(root, modal, target);
					});
				}
				if (nextBtn) {
					nextBtn.addEventListener('click', function() {
						var cur = parseInt(modal.dataset.currentIndex || '0', 10);
						var target = (cur + 1) % total;
						mkSwitchTab(root, target);
						mkOpenTabModal(root, modal, target);
					});
				}
				modal.addEventListener('click', function(e) {
					if (e.target === modal) {
						mkCloseTabModal(modal);
					}
				});
				document.addEventListener('keydown', function(e) {
					if (e.key === 'Escape' && modal.classList.contains('is-open')) {
						mkCloseTabModal(modal);
					}
				});
			}
			if (document.readyState === 'loading') {
				document.addEventListener('DOMContentLoaded', mkInitTabs);
			} else {
				mkInitTabs();
			}
		})();
		</script>
		<?php
		return ob_get_clean();
	}
);
