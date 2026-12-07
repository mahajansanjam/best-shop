<?php
/**
 * Custom Slider Admin Management & Elementor Shortcode ([mk_slider]).
 *
 * Provides a WP Admin form + listing (add, edit, delete slides with title,
 * description, and Media Library image) and a frontend shortcode [mk_slider]
 * styled via the theme's style.css.
 *
 * @package Astra
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MK_SLIDER_OPTION_KEY', 'mk_home_slides' );

/**
 * Retrieve all saved slider items.
 *
 * @return array
 */
function mk_slider_get_slides() {
	$slides = get_option( MK_SLIDER_OPTION_KEY, array() );
	return is_array( $slides ) ? array_values( $slides ) : array();
}

/**
 * Find a single slide by ID.
 *
 * @param string $slide_id Slide identifier.
 * @return array|null
 */
function mk_slider_find_slide( $slide_id ) {
	foreach ( mk_slider_get_slides() as $slide ) {
		if ( isset( $slide['id'] ) && $slide['id'] === $slide_id ) {
			return $slide;
		}
	}
	return null;
}

/**
 * Register the Custom Slider admin menu page.
 */
add_action(
	'admin_menu',
	function () {
		add_menu_page(
			__( 'Custom Slider', 'astra' ),
			__( 'Custom Slider', 'astra' ),
			'manage_options',
			'mk-custom-slider',
			'mk_slider_render_admin_page',
			'dashicons-images-alt2',
			25
		);
	}
);

/**
 * Enqueue WordPress Media Library scripts on the Custom Slider admin screen.
 *
 * @param string $hook_suffix Current admin page hook.
 */
add_action(
	'admin_enqueue_scripts',
	function ( $hook_suffix ) {
		$is_slider_page = ( 'toplevel_page_mk-custom-slider' === $hook_suffix )
			|| ( isset( $_GET['page'] ) && 'mk-custom-slider' === $_GET['page'] );
		if ( ! $is_slider_page ) {
			return;
		}
		wp_enqueue_media();
	}
);

/**
 * Handle Add, Update, and Delete slide actions cleanly before output.
 */
add_action(
	'admin_init',
	function () {
		if ( ! isset( $_GET['page'] ) || 'mk-custom-slider' !== $_GET['page'] ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Handle Delete action.
		if ( isset( $_GET['action'], $_GET['slide_id'] ) && 'delete' === $_GET['action'] ) {
			$slide_id = sanitize_text_field( wp_unslash( $_GET['slide_id'] ) );
			check_admin_referer( 'mk_slider_delete_' . $slide_id );

			$slides = array_values(
				array_filter(
					mk_slider_get_slides(),
					function ( $slide ) use ( $slide_id ) {
						return ( $slide['id'] ?? '' ) !== $slide_id;
					}
				)
			);

			update_option( MK_SLIDER_OPTION_KEY, $slides );

			wp_safe_redirect(
				add_query_arg(
					array(
						'page'   => 'mk-custom-slider',
						'status' => 'deleted',
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}

		// Handle Save / Update form submission.
		if ( isset( $_POST['mk_slider_submit'] ) ) {
			check_admin_referer( 'mk_slider_save_action', 'mk_slider_nonce' );

			$slide_id    = isset( $_POST['slide_id'] ) ? sanitize_text_field( wp_unslash( $_POST['slide_id'] ) ) : '';
			$title       = isset( $_POST['slide_title'] ) ? sanitize_text_field( wp_unslash( $_POST['slide_title'] ) ) : '';
			$description = isset( $_POST['slide_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['slide_description'] ) ) : '';
			$image_id    = isset( $_POST['slide_image_id'] ) ? absint( $_POST['slide_image_id'] ) : 0;
			$image_url   = isset( $_POST['slide_image_url'] ) ? esc_url_raw( wp_unslash( $_POST['slide_image_url'] ) ) : '';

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
							'page'   => 'mk-custom-slider',
							'status' => 'error',
						),
						admin_url( 'admin.php' )
					)
				);
				exit;
			}

			$slides = mk_slider_get_slides();
			$status = 'added';

			if ( ! empty( $slide_id ) ) {
				$updated = false;
				foreach ( $slides as &$slide ) {
					if ( ( $slide['id'] ?? '' ) === $slide_id ) {
						$slide['title']       = $title;
						$slide['description'] = $description;
						$slide['image_id']    = $image_id;
						$slide['image_url']   = $image_url;
						$updated              = true;
						$status               = 'updated';
						break;
					}
				}
				unset( $slide );

				if ( ! $updated ) {
					$slides[] = array(
						'id'          => $slide_id,
						'title'       => $title,
						'description' => $description,
						'image_id'    => $image_id,
						'image_url'   => $image_url,
					);
				}
			} else {
				$slides[] = array(
					'id'          => uniqid( 'slide_', true ),
					'title'       => $title,
					'description' => $description,
					'image_id'    => $image_id,
					'image_url'   => $image_url,
				);
			}

			update_option( MK_SLIDER_OPTION_KEY, $slides );

			wp_safe_redirect(
				add_query_arg(
					array(
						'page'   => 'mk-custom-slider',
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
 * Render the WP Admin page (Form + Slides Listing).
 */
function mk_slider_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$slides      = mk_slider_get_slides();
	$edit_slide  = null;
	$is_editing  = false;
	$action_page = admin_url( 'admin.php?page=mk-custom-slider' );

	if ( isset( $_GET['action'], $_GET['slide_id'] ) && 'edit' === $_GET['action'] ) {
		$edit_id    = sanitize_text_field( wp_unslash( $_GET['slide_id'] ) );
		$edit_slide = mk_slider_find_slide( $edit_id );
		$is_editing = null !== $edit_slide;
	}

	$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
	$notices = array(
		'added'   => array( 'notice-success', __( 'Slide saved successfully.', 'astra' ) ),
		'updated' => array( 'notice-success', __( 'Slide updated successfully.', 'astra' ) ),
		'deleted' => array( 'notice-success', __( 'Slide deleted successfully.', 'astra' ) ),
		'error'   => array( 'notice-error', __( 'Please enter a Title and select an Image.', 'astra' ) ),
	);

	$form_id    = $is_editing ? $edit_slide['id'] : '';
	$form_title = $is_editing ? $edit_slide['title'] : '';
	$form_desc  = $is_editing ? $edit_slide['description'] : '';
	$form_img   = $is_editing ? absint( $edit_slide['image_id'] ?? 0 ) : 0;
	$form_url   = $is_editing ? ( $edit_slide['image_url'] ?? '' ) : '';

	if ( $form_img > 0 ) {
		$resolved = wp_get_attachment_image_url( $form_img, 'medium' );
		if ( $resolved ) {
			$preview_url = $resolved;
		} else {
			$preview_url = $form_url;
		}
	} else {
		$preview_url = $form_url;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Custom Slider Manager', 'astra' ); ?></h1>

		<?php if ( isset( $notices[ $status ] ) ) : ?>
			<div class="notice <?php echo esc_attr( $notices[ $status ][0] ); ?> is-dismissible">
				<p><?php echo esc_html( $notices[ $status ][1] ); ?></p>
			</div>
		<?php endif; ?>

		<div class="notice notice-info" style="padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
			<div>
				<strong><?php esc_html_e( 'Elementor Shortcode:', 'astra' ); ?></strong>
				<code id="mk-slider-shortcode-code" style="font-size: 14px; padding: 4px 8px; margin-left: 6px;">[mk_slider]</code>
				<span class="description" style="margin-left: 8px;"><?php esc_html_e( 'Paste this shortcode into an Elementor Shortcode widget on any page.', 'astra' ); ?></span>
			</div>
			<button type="button" class="button" id="mk-copy-shortcode-btn"><?php esc_html_e( 'Copy Shortcode', 'astra' ); ?></button>
		</div>

		<div class="card" style="max-width: 900px; margin-top: 16px; padding: 16px 24px;">
			<h2><?php echo $is_editing ? esc_html__( 'Edit Slide', 'astra' ) : esc_html__( 'Add New Slide', 'astra' ); ?></h2>

			<form method="post" action="<?php echo esc_url( $action_page ); ?>">
				<?php wp_nonce_field( 'mk_slider_save_action', 'mk_slider_nonce' ); ?>
				<input type="hidden" name="slide_id" value="<?php echo esc_attr( $form_id ); ?>" />

				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row">
								<label for="mk_slide_title"><?php esc_html_e( 'Title', 'astra' ); ?> <span style="color:#d63638;">*</span></label>
							</th>
							<td>
								<input type="text" id="mk_slide_title" name="slide_title" class="regular-text" value="<?php echo esc_attr( $form_title ); ?>" required placeholder="<?php esc_attr_e( 'Enter slide heading', 'astra' ); ?>" />
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="mk_slide_description"><?php esc_html_e( 'Description', 'astra' ); ?></label>
							</th>
							<td>
								<textarea id="mk_slide_description" name="slide_description" rows="4" class="large-text" placeholder="<?php esc_attr_e( 'Enter slide description', 'astra' ); ?>"><?php echo esc_textarea( $form_desc ); ?></textarea>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="mk_slide_image_url"><?php esc_html_e( 'Image', 'astra' ); ?> <span style="color:#d63638;">*</span></label>
							</th>
							<td>
								<input type="hidden" id="mk_slide_image_id" name="slide_image_id" value="<?php echo esc_attr( $form_img ); ?>" />
								<input type="url" id="mk_slide_image_url" name="slide_image_url" class="regular-text" value="<?php echo esc_attr( $form_url ); ?>" placeholder="<?php esc_attr_e( 'Select image from Media Library or paste URL', 'astra' ); ?>" />
								<button type="button" class="button button-secondary" id="mk_upload_image_btn"><?php esc_html_e( 'Select / Upload Image', 'astra' ); ?></button>
								<button type="button" class="button button-link-delete" id="mk_remove_image_btn" style="<?php echo empty( $preview_url ) ? 'display:none;' : ''; ?>"><?php esc_html_e( 'Remove', 'astra' ); ?></button>

								<div id="mk_slide_image_preview" style="margin-top: 12px;">
									<?php if ( ! empty( $preview_url ) ) : ?>
										<img src="<?php echo esc_url( $preview_url ); ?>" alt="" style="max-width: 240px; max-height: 150px; border-radius: 6px; border: 1px solid #ccd0d4; object-fit: cover;" />
									<?php endif; ?>
								</div>
							</td>
						</tr>
					</tbody>
				</table>

				<p class="submit" style="display: flex; align-items: center; gap: 10px;">
					<button type="submit" name="mk_slider_submit" class="button button-primary">
						<?php echo $is_editing ? esc_html__( 'Update Slide', 'astra' ) : esc_html__( 'Save Slide', 'astra' ); ?>
					</button>
					<?php if ( $is_editing ) : ?>
						<a href="<?php echo esc_url( $action_page ); ?>" class="button"><?php esc_html_e( 'Cancel Edit', 'astra' ); ?></a>
					<?php endif; ?>
				</p>
			</form>
		</div>

		<h2 style="margin-top: 28px;"><?php esc_html_e( 'Saved Slides', 'astra' ); ?> (<?php echo count( $slides ); ?>)</h2>

		<table class="wp-list-table widefat fixed striped" style="max-width: 1100px;">
			<thead>
				<tr>
					<th scope="col" style="width: 55px;"><?php esc_html_e( '#', 'astra' ); ?></th>
					<th scope="col" style="width: 120px;"><?php esc_html_e( 'Image', 'astra' ); ?></th>
					<th scope="col" style="width: 240px;"><?php esc_html_e( 'Title', 'astra' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Description', 'astra' ); ?></th>
					<th scope="col" style="width: 160px;"><?php esc_html_e( 'Actions', 'astra' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $slides ) ) : ?>
					<tr>
						<td colspan="5"><?php esc_html_e( 'No slides added yet. Use the form above to add your first slide.', 'astra' ); ?></td>
					</tr>
				<?php else : ?>
					<?php foreach ( $slides as $index => $slide ) : ?>
						<?php
						$sid       = $slide['id'] ?? '';
						$img_id    = absint( $slide['image_id'] ?? 0 );
						$thumb_url = $img_id > 0 ? wp_get_attachment_image_url( $img_id, 'thumbnail' ) : '';
						if ( ! $thumb_url ) {
							$thumb_url = $slide['image_url'] ?? '';
						}
						$edit_url = add_query_arg(
							array(
								'page'     => 'mk-custom-slider',
								'action'   => 'edit',
								'slide_id' => $sid,
							),
							admin_url( 'admin.php' )
						);
						$delete_url = wp_nonce_url(
							add_query_arg(
								array(
									'page'     => 'mk-custom-slider',
									'action'   => 'delete',
									'slide_id' => $sid,
								),
								admin_url( 'admin.php' )
							),
							'mk_slider_delete_' . $sid
						);
						?>
						<tr>
							<td><?php echo esc_html( (string) ( $index + 1 ) ); ?></td>
							<td>
								<?php if ( ! empty( $thumb_url ) ) : ?>
									<img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( $slide['title'] ?? '' ); ?>" style="width: 90px; height: 56px; object-fit: cover; border-radius: 4px; border: 1px solid #dcdcde;" />
								<?php endif; ?>
							</td>
							<td><strong><?php echo esc_html( $slide['title'] ?? '' ); ?></strong></td>
							<td><?php echo esc_html( $slide['description'] ?? '' ); ?></td>
							<td>
								<a href="<?php echo esc_url( $edit_url ); ?>" class="button button-small"><?php esc_html_e( 'Edit', 'astra' ); ?></a>
								<a href="<?php echo esc_url( $delete_url ); ?>" class="button button-small button-link-delete" onclick="return confirm('Are you sure you want to delete this slide?');"><?php esc_html_e( 'Delete', 'astra' ); ?></a>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>

	<script>
	(function() {
		var uploadBtn = document.getElementById('mk_upload_image_btn');
		var removeBtn = document.getElementById('mk_remove_image_btn');
		var imgIdInput = document.getElementById('mk_slide_image_id');
		var imgUrlInput = document.getElementById('mk_slide_image_url');
		var previewBox = document.getElementById('mk_slide_image_preview');
		var copyBtn = document.getElementById('mk_copy_shortcode_btn');
		var frame;

		if (copyBtn) {
			copyBtn.addEventListener('click', function() {
				var code = document.getElementById('mk-slider-shortcode-code').textContent;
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
					title: 'Select Slider Image',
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
 * Render frontend slider shortcode [mk_slider].
 * All slider styling lives in the theme's style.css.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
add_shortcode(
	'mk_slider',
	function ( $atts ) {
		$atts = shortcode_atts(
			array(
				'autoplay' => 'true',
				'interval' => '3500',
			),
			$atts,
			'mk_slider'
		);

		$slides = mk_slider_get_slides();
		if ( empty( $slides ) ) {
			if ( current_user_can( 'manage_options' ) ) {
				return '<div class="mk-slider-empty">' . esc_html__( 'No slides found. Add slides from WP Admin → Custom Slider.', 'astra' ) . '</div>';
			}
			return '';
		}

		static $instance_count = 0;
		++$instance_count;
		$slider_id = 'mk-slider-' . $instance_count;
		$autoplay  = ( 'false' !== strtolower( $atts['autoplay'] ) ) ? 'true' : 'false';
		$interval  = max( 1500, absint( $atts['interval'] ) );
		$total     = count( $slides );

		ob_start();
		?>
		<div id="<?php echo esc_attr( $slider_id ); ?>" class="mk-slider-wrapper" data-autoplay="<?php echo esc_attr( $autoplay ); ?>" data-interval="<?php echo esc_attr( (string) $interval ); ?>">
			<div class="mk-slider-viewport">
				<div class="mk-slider-track">
					<?php foreach ( $slides as $index => $slide ) : ?>
						<?php
						$img_id  = absint( $slide['image_id'] ?? 0 );
						$img_url = $img_id > 0 ? wp_get_attachment_image_url( $img_id, 'full' ) : '';
						if ( ! $img_url ) {
							$img_url = $slide['image_url'] ?? '';
						}
						$title = $slide['title'] ?? '';
						$desc  = $slide['description'] ?? '';
						?>
						<div class="mk-slider-slide<?php echo 0 === $index ? ' is-active' : ''; ?>" data-slide-index="<?php echo esc_attr( (string) $index ); ?>">
							<?php if ( ! empty( $img_url ) ) : ?>
								<img class="mk-slider-img" src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="<?php echo 0 === $index ? 'eager' : 'lazy'; ?>" />
							<?php endif; ?>
							<div class="mk-slider-overlay"></div>
							<?php if ( ! empty( $title ) || ! empty( $desc ) ) : ?>
								<div class="mk-slider-content">
									<?php if ( ! empty( $title ) ) : ?>
										<h2 class="mk-slider-title"><?php echo esc_html( $title ); ?></h2>
									<?php endif; ?>
									<?php if ( ! empty( $desc ) ) : ?>
										<p class="mk-slider-desc"><?php echo wp_kses_post( nl2br( esc_html( $desc ) ) ); ?></p>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>

				<?php if ( $total > 1 ) : ?>
					<button type="button" class="mk-slider-arrow mk-slider-prev" aria-label="<?php esc_attr_e( 'Previous slide', 'astra' ); ?>">&#10094;</button>
					<button type="button" class="mk-slider-arrow mk-slider-next" aria-label="<?php esc_attr_e( 'Next slide', 'astra' ); ?>">&#10095;</button>
				<?php endif; ?>
			</div>

			<?php if ( $total > 1 ) : ?>
				<div class="mk-slider-dots" role="tablist" aria-label="<?php esc_attr_e( 'Slide navigation', 'astra' ); ?>">
					<?php foreach ( $slides as $index => $slide ) : ?>
						<button type="button" class="mk-slider-dot<?php echo 0 === $index ? ' is-active' : ''; ?>" data-slide-to="<?php echo esc_attr( (string) $index ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Go to slide %d', 'astra' ), $index + 1 ) ); ?>"></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<script>
		(function() {
			function initSlider() {
				var root = document.getElementById('<?php echo esc_js( $slider_id ); ?>');
				if (!root || root.dataset.mkInitialized) return;
				root.dataset.mkInitialized = '1';
				var track = root.querySelector('.mk-slider-track');
				var slides = root.querySelectorAll('.mk-slider-slide');
				var dots = root.querySelectorAll('.mk-slider-dot');
				var prevBtn = root.querySelector('.mk-slider-prev');
				var nextBtn = root.querySelector('.mk-slider-next');
				var total = slides.length;
				if (total <= 1) return;
				var current = 0;
				var timer = null;
				var autoplay = root.dataset.autoplay !== 'false';
				var interval = parseInt(root.dataset.interval || '3500', 10);
				if (isNaN(interval) || interval < 1500) interval = 3500;
				function goTo(index) {
					current = (index + total) % total;
					track.style.transform = 'translateX(-' + (current * 100) + '%)';
					for (var i = 0; i < total; i++) {
						slides[i].classList.toggle('is-active', i === current);
						if (dots[i]) dots[i].classList.toggle('is-active', i === current);
					}
				}
				function stopAuto() {
					if (timer) { clearInterval(timer); timer = null; }
				}
				function startAuto() {
					if (!autoplay) return;
					stopAuto();
					timer = setInterval(function() {
						if (!document.hidden) {
							goTo(current + 1);
						}
					}, interval);
				}
				if (prevBtn) prevBtn.addEventListener('click', function() { goTo(current - 1); startAuto(); });
				if (nextBtn) nextBtn.addEventListener('click', function() { goTo(current + 1); startAuto(); });
				for (var d = 0; d < dots.length; d++) {
					(function(idx) {
						dots[idx].addEventListener('click', function() { goTo(idx); startAuto(); });
					})(d);
				}
				var touchStartX = 0;
				root.addEventListener('touchstart', function(e) {
					if (e.touches && e.touches.length) touchStartX = e.touches[0].clientX;
				}, { passive: true });
				root.addEventListener('touchend', function(e) {
					if (!e.changedTouches || !e.changedTouches.length) return;
					var diff = e.changedTouches[0].clientX - touchStartX;
					if (Math.abs(diff) > 40) {
						goTo(diff < 0 ? current + 1 : current - 1);
						startAuto();
					}
				}, { passive: true });
				startAuto();
			}
			if (document.readyState === 'loading') {
				document.addEventListener('DOMContentLoaded', initSlider);
			} else {
				initSlider();
			}
		})();
		</script>
		<?php
		return ob_get_clean();
	}
);
