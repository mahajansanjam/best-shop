<?php
/**
 * Single Post / Single Blog Details Template.
 *
 * Displays a hero banner with "Home / Blog / Title" breadcrumb, a 2-column
 * detail layout (Left: Featured Image, Title, Description; Right: Sticky Inquiry
 * Form), and omits the comments section. All styling lives in style.css.
 *
 * @package Astra
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

if ( 'post' === get_post_type() ) :
	while ( have_posts() ) :
		the_post();
		$post_id      = get_the_ID();
		$post_title   = get_the_title( $post_id );
		$thumb_url    = get_the_post_thumbnail_url( $post_id, 'full' );
		$hero_bg_url  = $thumb_url ? $thumb_url : wp_get_attachment_image_url( 97, 'full' );
		$cats         = get_the_category( $post_id );
		$cat_name     = ! empty( $cats ) ? $cats[0]->name : __( 'Blog', 'astra' );
		$blog_page_id = (int) get_option( 'page_for_posts' );
		$blog_url     = $blog_page_id ? get_permalink( $blog_page_id ) : home_url( '/index.php/blog/' );
		?>

		<div id="primary" class="content-area primary mk-single-primary">
			<main id="main" class="site-main">

				<section class="mk-page-hero mk-single-hero"<?php echo $hero_bg_url ? ' style="background-image: url(\'' . esc_url( $hero_bg_url ) . '\');"' : ''; ?>>
					<div class="mk-page-hero-overlay"></div>
					<div class="mk-page-hero-inner">
						<nav class="mk-breadcrumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'astra' ); ?>">
							<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'astra' ); ?></a>
							<span class="mk-breadcrumb-sep" aria-hidden="true">/</span>
							<a href="<?php echo esc_url( $blog_url ); ?>"><?php esc_html_e( 'Blog', 'astra' ); ?></a>
							<span class="mk-breadcrumb-sep" aria-hidden="true">/</span>
							<span class="mk-breadcrumb-current" aria-current="page"><?php echo esc_html( $post_title ); ?></span>
						</nav>
						<h1 class="mk-page-hero-title"><?php echo esc_html( $post_title ); ?></h1>
						<div class="mk-single-hero-meta">
							<span class="mk-single-hero-badge"><?php echo esc_html( $cat_name ); ?></span>
							<span class="mk-single-hero-date"><?php echo esc_html( get_the_date( 'M j, Y', $post_id ) ); ?></span>
						</div>
					</div>
				</section>

				<section class="mk-single-section">
					<div class="mk-single-layout">

						<article id="post-<?php echo esc_attr( (string) $post_id ); ?>" <?php post_class( 'mk-single-main' ); ?>>
							<?php if ( ! empty( $thumb_url ) ) : ?>
								<div class="mk-single-featured">
									<img class="mk-single-img" src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( $post_title ); ?>" />
								</div>
							<?php endif; ?>

							<div class="mk-single-meta">
								<span class="mk-single-cat"><?php echo esc_html( $cat_name ); ?></span>
								<span class="mk-single-dot" aria-hidden="true">&bull;</span>
								<span class="mk-single-date"><?php echo esc_html( get_the_date( 'F j, Y', $post_id ) ); ?></span>
								<span class="mk-single-dot" aria-hidden="true">&bull;</span>
								<span class="mk-single-author"><?php echo esc_html( get_the_author() ); ?></span>
							</div>

							<h2 class="mk-single-title"><?php echo esc_html( $post_title ); ?></h2>

							<div class="mk-single-content entry-content">
								<?php the_content(); ?>
							</div>

							<div class="mk-single-back-bar">
								<a href="<?php echo esc_url( $blog_url ); ?>" class="mk-single-back-btn">
									&larr; <?php esc_html_e( 'Back to All Blog Posts', 'astra' ); ?>
								</a>
							</div>
						</article>

						<aside class="mk-single-sidebar" aria-label="<?php esc_attr_e( 'Product Inquiry Form', 'astra' ); ?>">
							<?php if ( shortcode_exists( 'contact-form-7' ) && get_post( 176 ) ) : ?>
								<div class="mk-single-form-card">
									<span class="mk-inquiry-badge"><?php esc_html_e( 'Quick Inquiry', 'astra' ); ?></span>
									<h3 class="mk-inquiry-heading"><?php esc_html_e( 'Ask About This Item', 'astra' ); ?></h3>
									<p class="mk-inquiry-subtext">
										<?php esc_html_e( 'Send us your requirement or bulk order inquiry and our team will get back to you shortly.', 'astra' ); ?>
									</p>
									<?php echo do_shortcode( '[contact-form-7 id="5f93912" title="Enquiry form"]' ); ?>
								</div>
							<?php elseif ( function_exists( 'mk_blog_render_inquiry_form' ) ) : ?>
								<?php echo mk_blog_render_inquiry_form( $post_id, $post_title ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php endif; ?>
						</aside>

					</div>
				</section>

			</main>
		</div>

		<?php
	endwhile;
else :
	if ( astra_page_layout() === 'left-sidebar' ) {
		get_sidebar();
	}
	?>
	<div id="primary" <?php astra_primary_class(); ?>>
		<?php astra_primary_content_top(); ?>
		<?php astra_content_loop(); ?>
		<?php astra_primary_content_bottom(); ?>
	</div>
	<?php
	if ( astra_page_layout() === 'right-sidebar' ) {
		get_sidebar();
	}
endif;

get_footer();
