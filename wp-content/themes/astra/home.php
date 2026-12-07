<?php
/**
 * Custom Blog Page Template (Posts Home / Blog Archive).
 *
 * Renders a full-width hero banner with background image and "Home / Blog"
 * breadcrumb, followed by a filterable, user-friendly blog post card grid.
 * All styling lives in style.css.
 *
 * @package Astra
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$blog_page_id = (int) get_option( 'page_for_posts' );
$hero_title   = $blog_page_id ? get_the_title( $blog_page_id ) : __( 'Blog', 'astra' );
$hero_bg_url  = $blog_page_id ? get_the_post_thumbnail_url( $blog_page_id, 'full' ) : '';

if ( ! $hero_bg_url ) {
	$fallback_bg = wp_get_attachment_image_url( 97, 'full' );
	$hero_bg_url = $fallback_bg ? $fallback_bg : '';
}

$categories = get_categories(
	array(
		'hide_empty' => true,
		'orderby'    => 'name',
		'order'      => 'ASC',
	)
);
?>

<div id="primary" class="content-area primary mk-blog-primary">
	<main id="main" class="site-main">

		<section class="mk-page-hero"<?php echo $hero_bg_url ? ' style="background-image: url(\'' . esc_url( $hero_bg_url ) . '\');"' : ''; ?>>
			<div class="mk-page-hero-overlay"></div>
			<div class="mk-page-hero-inner">
				<nav class="mk-breadcrumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'astra' ); ?>">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'astra' ); ?></a>
					<span class="mk-breadcrumb-sep" aria-hidden="true">/</span>
					<span class="mk-breadcrumb-current" aria-current="page"><?php echo esc_html( $hero_title ); ?></span>
				</nav>
				<h1 class="mk-page-hero-title"><?php echo esc_html( $hero_title ); ?></h1>
				<p class="mk-page-hero-subtitle">
					<?php esc_html_e( 'Discover kitchen guides, pure grocery insights, and fresh updates from Mahajan Karyana Shop.', 'astra' ); ?>
				</p>
			</div>
		</section>

		<section class="mk-blog-page-section">
			<div class="mk-blog-page-inner">

				<div class="mk-blog-toolbar">
					<div class="mk-blog-cats-bar" role="tablist" aria-label="<?php esc_attr_e( 'Filter by category', 'astra' ); ?>">
						<button type="button" class="mk-blog-cat-pill is-active" data-filter-cat="all">
							<?php esc_html_e( 'All Posts', 'astra' ); ?>
						</button>
						<?php foreach ( $categories as $cat ) : ?>
							<button type="button" class="mk-blog-cat-pill" data-filter-cat="<?php echo esc_attr( $cat->slug ); ?>">
								<?php echo esc_html( $cat->name ); ?>
								<span class="mk-blog-cat-count"><?php echo esc_html( (string) $cat->count ); ?></span>
							</button>
						<?php endforeach; ?>
					</div>

					<div class="mk-blog-search-box">
						<label class="screen-reader-text" for="mk-blog-search-input"><?php esc_html_e( 'Search blog posts', 'astra' ); ?></label>
						<input
							type="search"
							id="mk-blog-search-input"
							class="mk-blog-search-input"
							placeholder="<?php esc_attr_e( 'Search articles...', 'astra' ); ?>"
						/>
					</div>
				</div>

				<?php if ( have_posts() ) : ?>
					<div id="mk-blog-page-grid" class="mk-blog-grid mk-blog-page-grid">
						<?php
						while ( have_posts() ) :
							the_post();
							$pid        = get_the_ID();
							$post_cats  = get_the_category( $pid );
							$cat_slugs  = wp_list_pluck( $post_cats, 'slug' );
							$search_str = strtolower( get_the_title( $pid ) . ' ' . wp_strip_all_tags( get_the_excerpt( $pid ) ) );

							if ( function_exists( 'mk_blog_render_card_html' ) ) {
								echo mk_blog_render_card_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
									$pid,
									__( 'Read Article', 'astra' ),
									'',
									array(
										'cats'   => implode( ',', $cat_slugs ),
										'search' => $search_str,
									)
								);
							}
						endwhile;
						?>
					</div>

					<div id="mk-blog-no-results" class="mk-blog-empty mk-blog-no-results" style="display: none;">
						<?php esc_html_e( 'No matching blog posts found. Try another keyword or category.', 'astra' ); ?>
					</div>

					<div class="mk-blog-pagination">
						<?php
						the_posts_pagination(
							array(
								'mid_size'  => 2,
								'prev_text' => '&larr; ' . esc_html__( 'Previous', 'astra' ),
								'next_text' => esc_html__( 'Next', 'astra' ) . ' &rarr;',
							)
						);
						?>
					</div>
				<?php else : ?>
					<div class="mk-blog-empty">
						<?php esc_html_e( 'No blog posts published yet. Check back soon!', 'astra' ); ?>
					</div>
				<?php endif; ?>

			</div>
		</section>

	</main>
</div>

<script>
(function() {
	function initBlogPageFilter() {
		var grid = document.getElementById('mk-blog-page-grid');
		if (!grid) return;
		var cards = grid.querySelectorAll('.mk-blog-card');
		var pills = document.querySelectorAll('.mk-blog-cat-pill');
		var searchInput = document.getElementById('mk-blog-search-input');
		var emptyBox = document.getElementById('mk-blog-no-results');
		var activeCat = 'all';
		var searchTerm = '';

		function applyFilter() {
			var visible = 0;
			for (var i = 0; i < cards.length; i++) {
				var card = cards[i];
				var cats = (card.dataset.cats || '').split(',');
				var hay = card.dataset.search || '';
				var matchCat = (activeCat === 'all') || (cats.indexOf(activeCat) !== -1);
				var matchSearch = !searchTerm || (hay.indexOf(searchTerm) !== -1);
				var show = matchCat && matchSearch;
				card.style.display = show ? '' : 'none';
				if (show) visible++;
			}
			if (emptyBox) {
				emptyBox.style.display = visible === 0 ? 'block' : 'none';
			}
		}

		for (var p = 0; p < pills.length; p++) {
			(function(btn) {
				btn.addEventListener('click', function() {
					activeCat = btn.dataset.filterCat || 'all';
					for (var k = 0; k < pills.length; k++) {
						pills[k].classList.toggle('is-active', pills[k] === btn);
					}
					applyFilter();
				});
			})(pills[p]);
		}

		if (searchInput) {
			searchInput.addEventListener('input', function() {
				searchTerm = (searchInput.value || '').trim().toLowerCase();
				applyFilter();
			});
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initBlogPageFilter);
	} else {
		initBlogPageFilter();
	}
})();
</script>

<?php
get_footer();
