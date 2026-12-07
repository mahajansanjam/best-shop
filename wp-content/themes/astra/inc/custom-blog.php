<?php
/**
 * Dynamic Blog Posts Grid Shortcode ([mk_blog_posts]) & AJAX Append Loader.
 *
 * Queries published posts from WP Admin -> Posts and supports appending
 * remaining posts via AJAX when clicking "View All Blog Posts".
 *
 * @package Astra
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render a single blog post card HTML.
 *
 * @param int    $post_id    WordPress post ID.
 * @param string $read_more  Read-more link label.
 * @param string $extra_cls  Optional extra CSS class on card.
 * @param array  $data_attrs Optional data-* attributes for filtering.
 * @return string
 */
function mk_blog_render_card_html( $post_id, $read_more = 'Read More', $extra_cls = '', $data_attrs = array() ) {
	$permalink = get_permalink( $post_id );
	$title     = get_the_title( $post_id );
	$thumb_url = get_the_post_thumbnail_url( $post_id, 'medium_large' );
	$cats      = get_the_category( $post_id );
	$cat_name  = ! empty( $cats ) ? $cats[0]->name : __( 'Blog', 'astra' );
	$raw_text  = has_excerpt( $post_id ) ? get_the_excerpt( $post_id ) : get_the_content( null, false, $post_id );
	$excerpt   = wp_trim_words( wp_strip_all_tags( $raw_text ), 22, '...' );
	$card_cls  = 'mk-blog-card' . ( ! empty( $extra_cls ) ? ' ' . $extra_cls : '' );

	$attr_html = '';
	foreach ( $data_attrs as $attr_key => $attr_val ) {
		$attr_html .= ' data-' . esc_attr( sanitize_key( $attr_key ) ) . '="' . esc_attr( $attr_val ) . '"';
	}

	ob_start();
	?>
	<article class="<?php echo esc_attr( $card_cls ); ?>"<?php echo $attr_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<a class="mk-blog-media" href="<?php echo esc_url( $permalink ); ?>" aria-label="<?php echo esc_attr( $title ); ?>">
			<?php if ( ! empty( $thumb_url ) ) : ?>
				<img class="mk-blog-img" src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy" />
			<?php else : ?>
				<div class="mk-blog-fallback">
					<svg class="mk-blog-fallback-icon" viewBox="0 0 24 24" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
						<path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z" />
					</svg>
				</div>
			<?php endif; ?>
			<span class="mk-blog-cat"><?php echo esc_html( $cat_name ); ?></span>
		</a>

		<div class="mk-blog-body">
			<span class="mk-blog-date"><?php echo esc_html( get_the_date( 'M j, Y', $post_id ) ); ?></span>
			<h3 class="mk-blog-title">
				<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
			</h3>
			<?php if ( ! empty( $excerpt ) ) : ?>
				<p class="mk-blog-excerpt"><?php echo esc_html( $excerpt ); ?></p>
			<?php endif; ?>
			<a class="mk-blog-read-more" href="<?php echo esc_url( $permalink ); ?>">
				<?php echo esc_html( $read_more ); ?> <span aria-hidden="true">&rarr;</span>
			</a>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

/**
 * AJAX handler to load and return remaining published blog posts for appending.
 */
function mk_blog_ajax_load_more() {
	check_ajax_referer( 'mk_blog_load_nonce', 'nonce' );

	$offset    = isset( $_POST['offset'] ) ? absint( $_POST['offset'] ) : 0;
	$per_load  = isset( $_POST['per_load'] ) ? absint( $_POST['per_load'] ) : 50;
	$per_load  = max( 1, min( 50, $per_load ) );
	$category  = isset( $_POST['category'] ) ? sanitize_title( wp_unslash( $_POST['category'] ) ) : '';
	$read_more = isset( $_POST['read_more'] ) ? sanitize_text_field( wp_unslash( $_POST['read_more'] ) ) : __( 'Read More', 'astra' );

	$query_args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => $per_load,
		'offset'              => $offset,
		'ignore_sticky_posts' => true,
		'orderby'             => 'date',
		'order'               => 'DESC',
	);

	if ( ! empty( $category ) ) {
		$query_args['category_name'] = $category;
	}

	$query = new WP_Query( $query_args );
	$html  = '';
	$count = 0;

	if ( $query->have_posts() ) {
		while ( $query->have_posts() ) {
			$query->the_post();
			$html .= mk_blog_render_card_html( get_the_ID(), $read_more, 'is-appended' );
			++$count;
		}
		wp_reset_postdata();
	}

	$total_posts = (int) $query->found_posts;
	$new_offset  = $offset + $count;

	wp_send_json_success(
		array(
			'html'     => $html,
			'loaded'   => $count,
			'offset'   => $new_offset,
			'total'    => $total_posts,
			'has_more' => $new_offset < $total_posts,
		)
	);
}
add_action( 'wp_ajax_mk_load_more_blogs', 'mk_blog_ajax_load_more' );
add_action( 'wp_ajax_nopriv_mk_load_more_blogs', 'mk_blog_ajax_load_more' );

/**
 * Render [mk_blog_posts] shortcode for Elementor and pages.
 * All styling lives in style.css.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
add_shortcode(
	'mk_blog_posts',
	function ( $atts ) {
		$atts = shortcode_atts(
			array(
				'limit'     => '3',
				'per_load'  => '50',
				'category'  => '',
				'read_more' => __( 'Read More', 'astra' ),
			),
			$atts,
			'mk_blog_posts'
		);

		$limit    = max( 1, min( 24, absint( $atts['limit'] ) ) );
		$per_load = max( 1, min( 50, absint( $atts['per_load'] ) ) );
		$category = ! empty( $atts['category'] ) ? sanitize_title( $atts['category'] ) : '';

		$query_args = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => $limit,
			'ignore_sticky_posts' => true,
			'orderby'             => 'date',
			'order'               => 'DESC',
		);

		if ( ! empty( $category ) ) {
			$query_args['category_name'] = $category;
		}

		$query = new WP_Query( $query_args );

		if ( ! $query->have_posts() ) {
			if ( current_user_can( 'manage_options' ) ) {
				return '<div class="mk-blog-empty">' . esc_html__( 'No published blog posts found. Add posts from WP Admin → Posts.', 'astra' ) . '</div>';
			}
			return '';
		}

		static $blog_instance = 0;
		++$blog_instance;
		$grid_id     = 'mk-blog-grid-' . $blog_instance;
		$total_posts = (int) $query->found_posts;
		$shown_count = 0;

		ob_start();
		?>
		<div
			id="<?php echo esc_attr( $grid_id ); ?>"
			class="mk-blog-grid"
			data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
			data-nonce="<?php echo esc_attr( wp_create_nonce( 'mk_blog_load_nonce' ) ); ?>"
			data-offset="<?php echo esc_attr( (string) $limit ); ?>"
			data-per-load="<?php echo esc_attr( (string) $per_load ); ?>"
			data-total="<?php echo esc_attr( (string) $total_posts ); ?>"
			data-category="<?php echo esc_attr( $category ); ?>"
			data-read-more="<?php echo esc_attr( $atts['read_more'] ); ?>"
		>
			<?php
			while ( $query->have_posts() ) :
				$query->the_post();
				echo mk_blog_render_card_html( get_the_ID(), $atts['read_more'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				++$shown_count;
			endwhile;
			wp_reset_postdata();
			?>
		</div>

		<script>
		(function() {
			function mkInitBlogLoader() {
				var grid = document.getElementById('<?php echo esc_js( $grid_id ); ?>');
				if (!grid || grid.dataset.mkBlogInitialized) return;
				grid.dataset.mkBlogInitialized = '1';
				var section = grid.closest('.mk-blog-section') || grid.parentElement;
				var btnWrap = section ? section.querySelector('.mk-blog-view-all-btn') : null;
				var trigger = btnWrap ? btnWrap.querySelector('a, button') : null;
				if (!trigger) return;
				var total = parseInt(grid.dataset.total || '0', 10);
				var offset = grid.querySelectorAll('.mk-blog-card').length;
				grid.dataset.offset = String(offset);
				if (offset >= total) {
					if (btnWrap) btnWrap.classList.add('is-done');
				}
				trigger.addEventListener('click', function(e) {
					e.preventDefault();
					if (btnWrap.classList.contains('is-loading') || offset >= total) return;
					var labelSpan = trigger.querySelector('.elementor-button-text') || trigger;
					var origText = labelSpan.textContent;
					btnWrap.classList.add('is-loading');
					labelSpan.textContent = 'Loading...';
					var body = new URLSearchParams();
					body.append('action', 'mk_load_more_blogs');
					body.append('nonce', grid.dataset.nonce || '');
					body.append('offset', String(offset));
					body.append('per_load', grid.dataset.perLoad || '50');
					body.append('category', grid.dataset.category || '');
					body.append('read_more', grid.dataset.readMore || 'Read More');
					fetch(grid.dataset.ajaxUrl, {
						method: 'POST',
						headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
						body: body.toString()
					})
					.then(function(res) { return res.json(); })
					.then(function(json) {
						btnWrap.classList.remove('is-loading');
						if (json && json.success && json.data) {
							if (json.data.html) {
								grid.insertAdjacentHTML('beforeend', json.data.html);
							}
							offset = parseInt(json.data.offset || offset, 10);
							total = parseInt(json.data.total || total, 10);
							grid.dataset.offset = String(offset);
							if (!json.data.has_more || offset >= total) {
								labelSpan.textContent = 'All Blog Posts Loaded';
								btnWrap.classList.add('is-done');
							} else {
								labelSpan.textContent = origText;
							}
						} else {
							labelSpan.textContent = origText;
						}
					})
					.catch(function() {
						btnWrap.classList.remove('is-loading');
						labelSpan.textContent = origText;
					});
				});
			}
			if (document.readyState === 'loading') {
				document.addEventListener('DOMContentLoaded', mkInitBlogLoader);
			} else {
				mkInitBlogLoader();
			}
		})();
		</script>
		<?php
		return ob_get_clean();
	}
);

/**
 * Save a single inquiry entry into WP Admin -> Inquiries (mk_blog_inquiries).
 *
 * @param array $entry Inquiry fields.
 * @return void
 */
function mk_blog_save_inquiry_entry( $entry ) {
	$inquiries = get_option( 'mk_blog_inquiries', array() );
	if ( ! is_array( $inquiries ) ) {
		$inquiries = array();
	}

	array_unshift(
		$inquiries,
		array(
			'id'         => uniqid( 'inq_', true ),
			'post_id'    => absint( $entry['post_id'] ?? 0 ),
			'post_title' => sanitize_text_field( $entry['post_title'] ?? '' ),
			'name'       => sanitize_text_field( $entry['name'] ?? '' ),
			'phone'      => sanitize_text_field( $entry['phone'] ?? '' ),
			'email'      => sanitize_email( $entry['email'] ?? '' ),
			'message'    => sanitize_textarea_field( $entry['message'] ?? '' ),
			'created_at' => current_time( 'mysql' ),
		)
	);

	update_option( 'mk_blog_inquiries', $inquiries );
}

/**
 * Handle AJAX submission for the custom Inquiry Form.
 */
function mk_blog_submit_inquiry() {
	check_ajax_referer( 'mk_blog_inquiry_nonce', 'nonce' );

	$post_id    = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	$post_title = isset( $_POST['post_title'] ) ? sanitize_text_field( wp_unslash( $_POST['post_title'] ) ) : '';
	$name       = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	$phone      = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
	$email      = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$message    = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';

	if ( empty( $name ) || empty( $phone ) ) {
		wp_send_json_error(
			array( 'message' => __( 'Please enter your Name and Phone number.', 'astra' ) )
		);
	}

	if ( ! empty( $_POST['email'] ) && empty( $email ) ) {
		wp_send_json_error(
			array( 'message' => __( 'Please enter a valid Email address.', 'astra' ) )
		);
	}

	mk_blog_save_inquiry_entry(
		array(
			'post_id'    => $post_id,
			'post_title' => $post_title,
			'name'       => $name,
			'phone'      => $phone,
			'email'      => $email,
			'message'    => $message,
		)
	);

	$admin_email = get_option( 'admin_email' );
	if ( is_email( $admin_email ) ) {
		$subject = sprintf( 'New Blog Inquiry: %s', $post_title ? $post_title : 'Website' );
		$body    = "Post: {$post_title}\nName: {$name}\nPhone: {$phone}\nEmail: {$email}\nMessage:\n{$message}";
		@wp_mail( $admin_email, $subject, $body ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}

	wp_send_json_success(
		array( 'message' => __( 'Thank you! Your inquiry has been sent successfully.', 'astra' ) )
	);
}
add_action( 'wp_ajax_mk_submit_blog_inquiry', 'mk_blog_submit_inquiry' );
add_action( 'wp_ajax_nopriv_mk_submit_blog_inquiry', 'mk_blog_submit_inquiry' );

/**
 * Save Contact Form 7 submissions into WP Admin -> Inquiries automatically.
 *
 * @param WPCF7_ContactForm       $contact_form CF7 form object.
 * @param bool                    $abort        Whether to abort sending.
 * @param WPCF7_Submission|null   $submission   CF7 submission object.
 */
add_action(
	'wpcf7_before_send_mail',
	function ( $contact_form, &$abort, $submission ) {
		if ( ! $submission ) {
			return;
		}
		$posted = $submission->get_posted_data();
		$cid    = absint( $submission->get_meta( 'container_post_id' ) );
		$ptitle = $cid ? get_the_title( $cid ) : $contact_form->title();

		$subject = is_array( $posted['your-subject'] ?? null )
			? implode( ', ', $posted['your-subject'] )
			: (string) ( $posted['your-subject'] ?? '' );
		$msg     = is_array( $posted['your-message'] ?? null )
			? implode( "\n", $posted['your-message'] )
			: (string) ( $posted['your-message'] ?? '' );

		if ( ! empty( $subject ) ) {
			$msg = ( ! empty( $msg ) ) ? ( $subject . "\n" . $msg ) : $subject;
		}

		mk_blog_save_inquiry_entry(
			array(
				'post_id'    => $cid,
				'post_title' => $ptitle,
				'name'       => (string) ( $posted['your-name'] ?? '' ),
				'phone'      => (string) ( $posted['your-phone'] ?? '' ),
				'email'      => (string) ( $posted['your-email'] ?? '' ),
				'message'    => $msg,
			)
		);
	},
	10,
	3
);

/**
 * On local XAMPP (localhost / 127.0.0.1) skip PHP mail() when no SMTP plugin is active
 * so Contact Form 7 displays success after saving to WP Admin -> Inquiries.
 */
add_filter(
	'wpcf7_skip_mail',
	function ( $skip_mail ) {
		$host = $_SERVER['HTTP_HOST'] ?? '';
		if ( ! defined( 'WPMS_PLUGIN_VER' ) && ( false !== strpos( $host, 'localhost' ) || false !== strpos( $host, '127.0.0.1' ) ) ) {
			return true;
		}
		return $skip_mail;
	}
);

/**
 * Prevent Contact Form 7 from injecting extra <p> and <br> tags into custom form markup.
 */
add_filter( 'wpcf7_autop_or_not', '__return_false' );

/**
 * Render the Inquiry Form card HTML + AJAX submit handler (shared by single.php and [mk_inquiry_form]).
 *
 * @param int    $post_id    Associated post/page ID.
 * @param string $post_title Associated post/page title.
 * @param string $heading    Form heading.
 * @param string $subtext    Form subtitle.
 * @return string
 */
function mk_blog_render_inquiry_form( $post_id = 0, $post_title = '', $heading = '', $subtext = '' ) {
	if ( empty( $heading ) ) {
		$heading = __( 'Ask About This Item', 'astra' );
	}
	if ( empty( $subtext ) ) {
		$subtext = __( 'Send us your requirement or bulk order inquiry and our team will get back to you shortly.', 'astra' );
	}

	static $form_instance = 0;
	++$form_instance;
	$form_id   = 'mk-blog-inquiry-form-' . $form_instance;
	$status_id = 'mk-inquiry-status-' . $form_instance;

	ob_start();
	?>
	<div class="mk-single-form-card">
		<span class="mk-inquiry-badge"><?php esc_html_e( 'Quick Inquiry', 'astra' ); ?></span>
		<h3 class="mk-inquiry-heading"><?php echo esc_html( $heading ); ?></h3>
		<p class="mk-inquiry-subtext"><?php echo esc_html( $subtext ); ?></p>

		<form id="<?php echo esc_attr( $form_id ); ?>" class="mk-inquiry-form" method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
			<input type="hidden" name="action" value="mk_submit_blog_inquiry" />
			<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'mk_blog_inquiry_nonce' ) ); ?>" />
			<input type="hidden" name="post_id" value="<?php echo esc_attr( (string) $post_id ); ?>" />
			<input type="hidden" name="post_title" value="<?php echo esc_attr( $post_title ); ?>" />

			<div class="mk-inquiry-field">
				<label for="<?php echo esc_attr( $form_id . '-name' ); ?>"><?php esc_html_e( 'Your Name', 'astra' ); ?> <span aria-hidden="true">*</span></label>
				<input type="text" id="<?php echo esc_attr( $form_id . '-name' ); ?>" name="name" required placeholder="<?php esc_attr_e( 'Enter your full name', 'astra' ); ?>" />
			</div>

			<div class="mk-inquiry-field">
				<label for="<?php echo esc_attr( $form_id . '-phone' ); ?>"><?php esc_html_e( 'Phone / WhatsApp', 'astra' ); ?> <span aria-hidden="true">*</span></label>
				<input type="tel" id="<?php echo esc_attr( $form_id . '-phone' ); ?>" name="phone" required placeholder="<?php esc_attr_e( 'e.g. +91 98765 43210', 'astra' ); ?>" />
			</div>

			<div class="mk-inquiry-field">
				<label for="<?php echo esc_attr( $form_id . '-email' ); ?>"><?php esc_html_e( 'Email Address', 'astra' ); ?></label>
				<input type="email" id="<?php echo esc_attr( $form_id . '-email' ); ?>" name="email" placeholder="<?php esc_attr_e( 'Enter your email (optional)', 'astra' ); ?>" />
			</div>

			<div class="mk-inquiry-field">
				<label for="<?php echo esc_attr( $form_id . '-msg' ); ?>"><?php esc_html_e( 'Message / Quantity', 'astra' ); ?></label>
				<textarea id="<?php echo esc_attr( $form_id . '-msg' ); ?>" name="message" rows="4" placeholder="<?php esc_attr_e( 'Write your message or product details...', 'astra' ); ?>"></textarea>
			</div>

			<button type="submit" class="mk-inquiry-submit">
				<?php esc_html_e( 'Send Inquiry', 'astra' ); ?>
			</button>

			<div id="<?php echo esc_attr( $status_id ); ?>" class="mk-inquiry-status" role="status" aria-live="polite"></div>
		</form>
	</div>

	<script>
	(function() {
		var form = document.getElementById('<?php echo esc_js( $form_id ); ?>');
		if (!form || form.dataset.mkFormInit) return;
		form.dataset.mkFormInit = '1';
		var statusBox = document.getElementById('<?php echo esc_js( $status_id ); ?>');
		var submitBtn = form.querySelector('.mk-inquiry-submit');
		form.addEventListener('submit', function(e) {
			e.preventDefault();
			if (submitBtn.disabled) return;
			var origText = submitBtn.textContent;
			submitBtn.disabled = true;
			submitBtn.textContent = 'Sending...';
			statusBox.className = 'mk-inquiry-status';
			statusBox.textContent = '';
			var body = new URLSearchParams(new FormData(form));
			fetch(form.getAttribute('action'), {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString()
			})
			.then(function(res) { return res.json(); })
			.then(function(json) {
				submitBtn.disabled = false;
				submitBtn.textContent = origText;
				if (json && json.success) {
					statusBox.className = 'mk-inquiry-status is-success';
					statusBox.textContent = (json.data && json.data.message) ? json.data.message : 'Inquiry saved successfully!';
					form.reset();
				} else {
					statusBox.className = 'mk-inquiry-status is-error';
					statusBox.textContent = (json && json.data && json.data.message) ? json.data.message : 'Something went wrong. Please try again.';
				}
			})
			.catch(function() {
				submitBtn.disabled = false;
				submitBtn.textContent = origText;
				statusBox.className = 'mk-inquiry-status is-error';
				statusBox.textContent = 'Network error. Please try again.';
			});
		});
	})();
	</script>
	<?php
	return ob_get_clean();
}

/**
 * Shortcode [mk_inquiry_form] for Elementor / Contact page.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
add_shortcode(
	'mk_inquiry_form',
	function ( $atts ) {
		$atts = shortcode_atts(
			array(
				'heading' => __( 'Send Us an Inquiry', 'astra' ),
				'subtext' => __( 'Have a question or grocery order inquiry? Fill out this form and we will contact you soon.', 'astra' ),
			),
			$atts,
			'mk_inquiry_form'
		);

		return mk_blog_render_inquiry_form(
			get_the_ID(),
			get_the_title(),
			$atts['heading'],
			$atts['subtext']
		);
	}
);

/**
 * Add top-level WP Admin menu for Inquiries right below Custom Slider & Product Tabs.
 */
add_action(
	'admin_menu',
	function () {
		$inquiries = get_option( 'mk_blog_inquiries', array() );
		$count     = is_array( $inquiries ) ? count( $inquiries ) : 0;
		$label     = __( 'Inquiries', 'astra' );
		if ( $count > 0 ) {
			$label .= ' <span class="awaiting-mod count-' . esc_attr( (string) $count ) . '"><span class="pending-count">' . esc_html( (string) $count ) . '</span></span>';
		}

		add_menu_page(
			__( 'Inquiries', 'astra' ),
			$label,
			'manage_options',
			'mk-blog-inquiries',
			'mk_blog_render_inquiries_admin_page',
			'dashicons-email-alt',
			27
		);
	}
);

/**
 * Handle inquiry deletion cleanly before output.
 */
add_action(
	'admin_init',
	function () {
		if ( ! isset( $_GET['page'] ) || 'mk-blog-inquiries' !== $_GET['page'] ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( isset( $_GET['action'], $_GET['inq_id'] ) && 'delete' === $_GET['action'] ) {
			$inq_id = sanitize_text_field( wp_unslash( $_GET['inq_id'] ) );
			check_admin_referer( 'mk_inq_delete_' . $inq_id );

			$inquiries = get_option( 'mk_blog_inquiries', array() );
			if ( ! is_array( $inquiries ) ) {
				$inquiries = array();
			}
			$inquiries = array_values(
				array_filter(
					$inquiries,
					function ( $row ) use ( $inq_id ) {
						return ( $row['id'] ?? '' ) !== $inq_id;
					}
				)
			);
			update_option( 'mk_blog_inquiries', $inquiries );

			wp_safe_redirect(
				add_query_arg(
					array(
						'page'   => 'mk-blog-inquiries',
						'status' => 'deleted',
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}
	}
);

/**
 * Render the WP Admin Inquiries table page.
 */
function mk_blog_render_inquiries_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$inquiries = get_option( 'mk_blog_inquiries', array() );
	if ( ! is_array( $inquiries ) ) {
		$inquiries = array();
	}
	$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Customer Inquiries', 'astra' ); ?> (<?php echo count( $inquiries ); ?>)</h1>

		<?php if ( 'deleted' === $status ) : ?>
			<div class="notice notice-success is-dismissible">
				<p><?php esc_html_e( 'Inquiry deleted successfully.', 'astra' ); ?></p>
			</div>
		<?php endif; ?>

		<div class="notice notice-info" style="padding: 10px 16px;">
			<strong><?php esc_html_e( 'Shortcode:', 'astra' ); ?></strong>
			<code>[mk_inquiry_form]</code>
			<span class="description" style="margin-left: 8px;"><?php esc_html_e( 'All submissions from Single Blog pages and [mk_inquiry_form] are saved here automatically.', 'astra' ); ?></span>
		</div>

		<table class="wp-list-table widefat fixed striped" style="margin-top: 16px;">
			<thead>
				<tr>
					<th scope="col" style="width: 150px;"><?php esc_html_e( 'Date', 'astra' ); ?></th>
					<th scope="col" style="width: 210px;"><?php esc_html_e( 'Page / Blog Post', 'astra' ); ?></th>
					<th scope="col" style="width: 160px;"><?php esc_html_e( 'Name', 'astra' ); ?></th>
					<th scope="col" style="width: 140px;"><?php esc_html_e( 'Phone', 'astra' ); ?></th>
					<th scope="col" style="width: 180px;"><?php esc_html_e( 'Email', 'astra' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Message', 'astra' ); ?></th>
					<th scope="col" style="width: 90px;"><?php esc_html_e( 'Action', 'astra' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $inquiries ) ) : ?>
					<tr>
						<td colspan="7"><?php esc_html_e( 'No inquiries submitted yet.', 'astra' ); ?></td>
					</tr>
				<?php else : ?>
					<?php foreach ( $inquiries as $row ) : ?>
						<?php
						$iid        = $row['id'] ?? '';
						$delete_url = wp_nonce_url(
							add_query_arg(
								array(
									'page'   => 'mk-blog-inquiries',
									'action' => 'delete',
									'inq_id' => $iid,
								),
								admin_url( 'admin.php' )
							),
							'mk_inq_delete_' . $iid
						);
						?>
						<tr>
							<td><?php echo esc_html( $row['created_at'] ?? '' ); ?></td>
							<td><strong><?php echo esc_html( $row['post_title'] ?? '' ); ?></strong></td>
							<td><?php echo esc_html( $row['name'] ?? '' ); ?></td>
							<td><?php echo esc_html( $row['phone'] ?? '' ); ?></td>
							<td><?php echo esc_html( $row['email'] ?? '' ); ?></td>
							<td><?php echo esc_html( $row['message'] ?? '' ); ?></td>
							<td>
								<a href="<?php echo esc_url( $delete_url ); ?>" class="button button-small button-link-delete" onclick="return confirm('Delete this inquiry?');"><?php esc_html_e( 'Delete', 'astra' ); ?></a>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php
}
