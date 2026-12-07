<?php
/**
 * Astra functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package Astra
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Define Constants
 */
define( 'ASTRA_THEME_VERSION', '4.14.3' );
define( 'ASTRA_THEME_SETTINGS', 'astra-settings' );
define( 'ASTRA_THEME_DIR', trailingslashit( get_template_directory() ) );
define( 'ASTRA_THEME_URI', trailingslashit( esc_url( get_template_directory_uri() ) ) );
define( 'ASTRA_THEME_ORG_VERSION', file_exists( ASTRA_THEME_DIR . 'inc/w-org-version.php' ) );

/**
 * Minimum Version requirement of the Astra Pro addon.
 * This constant will be used to display the notice asking user to update the Astra addon to the version defined below.
 */
define( 'ASTRA_EXT_MIN_VER', '4.12.0' );

/**
 * Load in-house compatibility.
 */
if ( ASTRA_THEME_ORG_VERSION ) {
	require_once ASTRA_THEME_DIR . 'inc/w-org-version.php';
}

/**
 * Setup helper functions of Astra.
 */
require_once ASTRA_THEME_DIR . 'inc/core/class-astra-theme-options.php';
require_once ASTRA_THEME_DIR . 'inc/core/class-theme-strings.php';
require_once ASTRA_THEME_DIR . 'inc/core/common-functions.php';
require_once ASTRA_THEME_DIR . 'inc/core/class-astra-icons.php';

define( 'ASTRA_WEBSITE_BASE_URL', 'https://wpastra.com' );

/**
 * Update theme
 */
require_once ASTRA_THEME_DIR . 'inc/theme-update/astra-update-functions.php';
require_once ASTRA_THEME_DIR . 'inc/theme-update/class-astra-theme-background-updater.php';

/**
 * Fonts Files
 */
require_once ASTRA_THEME_DIR . 'inc/customizer/class-astra-font-families.php';
if ( is_admin() ) {
	require_once ASTRA_THEME_DIR . 'inc/customizer/class-astra-fonts-data.php';
}

require_once ASTRA_THEME_DIR . 'inc/lib/webfont/class-astra-webfont-loader.php';
require_once ASTRA_THEME_DIR . 'inc/lib/docs/class-astra-docs-loader.php';
require_once ASTRA_THEME_DIR . 'inc/customizer/class-astra-fonts.php';

require_once ASTRA_THEME_DIR . 'inc/dynamic-css/custom-menu-old-header.php';
require_once ASTRA_THEME_DIR . 'inc/dynamic-css/container-layouts.php';
require_once ASTRA_THEME_DIR . 'inc/dynamic-css/astra-icons.php';
require_once ASTRA_THEME_DIR . 'inc/core/class-astra-walker-page.php';
require_once ASTRA_THEME_DIR . 'inc/core/class-astra-enqueue-scripts.php';
require_once ASTRA_THEME_DIR . 'inc/core/class-gutenberg-editor-css.php';
require_once ASTRA_THEME_DIR . 'inc/core/class-astra-wp-editor-css.php';
require_once ASTRA_THEME_DIR . 'inc/core/class-astra-command-palette.php';
require_once ASTRA_THEME_DIR . 'inc/dynamic-css/block-editor-compatibility.php';
require_once ASTRA_THEME_DIR . 'inc/dynamic-css/inline-on-mobile.php';
require_once ASTRA_THEME_DIR . 'inc/dynamic-css/content-background.php';
require_once ASTRA_THEME_DIR . 'inc/dynamic-css/dark-mode.php';
require_once ASTRA_THEME_DIR . 'inc/class-astra-dynamic-css.php';
require_once ASTRA_THEME_DIR . 'inc/class-astra-global-palette.php';

// Disable Astra NPS Survey on local site and avoid extra load overhead.
add_filter( 'astra_nps_survey_disable', '__return_true' );

// Enable NPS Survey only if the starter templates version is < 4.3.7 or > 4.4.4 to prevent fatal error.
if ( ! defined( 'ASTRA_SITES_VER' ) || version_compare( ASTRA_SITES_VER, '4.3.7', '<' ) || version_compare( ASTRA_SITES_VER, '4.4.4', '>' ) ) {
	// NPS Survey Integration
	require_once ASTRA_THEME_DIR . 'inc/lib/class-astra-nps-notice.php';
	require_once ASTRA_THEME_DIR . 'inc/lib/class-astra-nps-survey.php';
}

/**
 * Custom template tags for this theme.
 */
require_once ASTRA_THEME_DIR . 'inc/core/class-astra-attr.php';
require_once ASTRA_THEME_DIR . 'inc/template-tags.php';

require_once ASTRA_THEME_DIR . 'inc/widgets.php';
require_once ASTRA_THEME_DIR . 'inc/core/theme-hooks.php';
require_once ASTRA_THEME_DIR . 'inc/admin-functions.php';
require_once ASTRA_THEME_DIR . 'inc/class-astra-memory-limit-notice.php';
require_once ASTRA_THEME_DIR . 'inc/core/sidebar-manager.php';

/**
 * Markup Functions
 */
require_once ASTRA_THEME_DIR . 'inc/markup-extras.php';
require_once ASTRA_THEME_DIR . 'inc/extras.php';
require_once ASTRA_THEME_DIR . 'inc/blog/blog-config.php';
require_once ASTRA_THEME_DIR . 'inc/blog/blog.php';
require_once ASTRA_THEME_DIR . 'inc/blog/single-blog.php';

/**
 * Markup Files
 */
require_once ASTRA_THEME_DIR . 'inc/template-parts.php';
require_once ASTRA_THEME_DIR . 'inc/class-astra-loop.php';
require_once ASTRA_THEME_DIR . 'inc/class-astra-mobile-header.php';

/**
 * Functions and definitions.
 */
require_once ASTRA_THEME_DIR . 'inc/class-astra-after-setup-theme.php';

// Required files.
require_once ASTRA_THEME_DIR . 'inc/core/class-astra-admin-helper.php';

require_once ASTRA_THEME_DIR . 'inc/schema/class-astra-schema.php';

/* Setup API */
require_once ASTRA_THEME_DIR . 'admin/includes/class-astra-learn.php';
require_once ASTRA_THEME_DIR . 'admin/includes/class-astra-api-init.php';

if ( is_admin() ) {
	/**
	 * Admin Menu Settings
	 */
	require_once ASTRA_THEME_DIR . 'inc/core/class-astra-admin-settings.php';
	require_once ASTRA_THEME_DIR . 'admin/class-astra-admin-loader.php';
	require_once ASTRA_THEME_DIR . 'inc/lib/astra-notices/class-bsf-admin-notices.php';
}

/**
 * BSF Analytics.
 */
require_once ASTRA_THEME_DIR . 'admin/class-astra-bsf-analytics.php';

/**
 * Metabox additions.
 */
require_once ASTRA_THEME_DIR . 'inc/metabox/class-astra-meta-boxes.php';
require_once ASTRA_THEME_DIR . 'inc/metabox/class-astra-meta-box-operations.php';
require_once ASTRA_THEME_DIR . 'inc/metabox/class-astra-elementor-editor-settings.php';

/**
 * Customizer additions.
 */
require_once ASTRA_THEME_DIR . 'inc/customizer/class-astra-customizer.php';

/**
 * Astra Modules.
 */
require_once ASTRA_THEME_DIR . 'inc/modules/posts-structures/class-astra-post-structures.php';
require_once ASTRA_THEME_DIR . 'inc/modules/related-posts/class-astra-related-posts.php';

/**
 * Compatibility
 */
require_once ASTRA_THEME_DIR . 'inc/compatibility/class-astra-gutenberg.php';
require_once ASTRA_THEME_DIR . 'inc/compatibility/class-astra-jetpack.php';
require_once ASTRA_THEME_DIR . 'inc/compatibility/woocommerce/class-astra-woocommerce.php';
require_once ASTRA_THEME_DIR . 'inc/compatibility/edd/class-astra-edd.php';
require_once ASTRA_THEME_DIR . 'inc/compatibility/lifterlms/class-astra-lifterlms.php';
require_once ASTRA_THEME_DIR . 'inc/compatibility/learndash/class-astra-learndash.php';
require_once ASTRA_THEME_DIR . 'inc/compatibility/class-astra-beaver-builder.php';
require_once ASTRA_THEME_DIR . 'inc/compatibility/class-astra-bb-ultimate-addon.php';
require_once ASTRA_THEME_DIR . 'inc/compatibility/class-astra-contact-form-7.php';
require_once ASTRA_THEME_DIR . 'inc/compatibility/class-astra-visual-composer.php';
require_once ASTRA_THEME_DIR . 'inc/compatibility/class-astra-site-origin.php';
require_once ASTRA_THEME_DIR . 'inc/compatibility/class-astra-gravity-forms.php';
require_once ASTRA_THEME_DIR . 'inc/compatibility/class-astra-bne-flyout.php';
require_once ASTRA_THEME_DIR . 'inc/compatibility/class-astra-ubermeu.php';
require_once ASTRA_THEME_DIR . 'inc/compatibility/class-astra-divi-builder.php';
require_once ASTRA_THEME_DIR . 'inc/compatibility/class-astra-amp.php';
require_once ASTRA_THEME_DIR . 'inc/compatibility/class-astra-yoast-seo.php';
require_once ASTRA_THEME_DIR . 'inc/compatibility/surecart/class-astra-surecart.php';
require_once ASTRA_THEME_DIR . 'inc/compatibility/class-astra-starter-content.php';
require_once ASTRA_THEME_DIR . 'inc/compatibility/class-astra-buddypress.php';
require_once ASTRA_THEME_DIR . 'inc/addons/transparent-header/class-astra-ext-transparent-header.php';
require_once ASTRA_THEME_DIR . 'inc/addons/breadcrumbs/class-astra-breadcrumbs.php';
require_once ASTRA_THEME_DIR . 'inc/addons/scroll-to-top/class-astra-scroll-to-top.php';
require_once ASTRA_THEME_DIR . 'inc/addons/heading-colors/class-astra-heading-colors.php';
require_once ASTRA_THEME_DIR . 'inc/builder/class-astra-builder-loader.php';

// Elementor Compatibility requires PHP 5.4 for namespaces.
if ( version_compare( PHP_VERSION, '5.4', '>=' ) ) {
	require_once ASTRA_THEME_DIR . 'inc/compatibility/class-astra-elementor.php';
	require_once ASTRA_THEME_DIR . 'inc/compatibility/class-astra-elementor-pro.php';
	require_once ASTRA_THEME_DIR . 'inc/compatibility/class-astra-web-stories.php';
}

// Beaver Themer compatibility requires PHP 5.3 for anonymous functions.
if ( version_compare( PHP_VERSION, '5.3', '>=' ) ) {
	require_once ASTRA_THEME_DIR . 'inc/compatibility/class-astra-beaver-themer.php';
}

require_once ASTRA_THEME_DIR . 'inc/core/markup/class-astra-markup.php';

/**
 * Abilities API integration.
 */
require_once ASTRA_THEME_DIR . 'inc/abilities/bootstrap.php';

/**
 * Load deprecated functions
 */
require_once ASTRA_THEME_DIR . 'inc/core/deprecated/deprecated-filters.php';
require_once ASTRA_THEME_DIR . 'inc/core/deprecated/deprecated-hooks.php';
require_once ASTRA_THEME_DIR . 'inc/core/deprecated/deprecated-functions.php';

/**
 * Custom Slider Admin & Shortcode ([mk_slider]).
 */
require_once ASTRA_THEME_DIR . 'inc/custom-slider.php';

/**
 * Custom Product Tabs Admin & Shortcode ([mk_tabs]).
 */
require_once ASTRA_THEME_DIR . 'inc/custom-tabs.php';

/**
 * Dynamic Blog Posts Grid Shortcode ([mk_blog_posts]).
 */
require_once ASTRA_THEME_DIR . 'inc/custom-blog.php';

/**
 * Enqueue custom theme stylesheet (style.css) after Astra and Elementor styles.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$style_path = get_stylesheet_directory() . '/style.css';
		$version    = file_exists( $style_path ) ? filemtime( $style_path ) : ASTRA_THEME_VERSION;
		wp_enqueue_style( 'astra-custom-style', get_stylesheet_uri(), array(), $version );
	},
	99
);

/**
 * Duplicate marquee list items seamlessly for Elementor .mk-marquee-track infinite loop.
 */
add_action(
	'wp_footer',
	function () {
		?>
		<script>
		(function() {
			function initMarquees() {
				var tracks = document.querySelectorAll('.mk-marquee-track');
				for (var i = 0; i < tracks.length; i++) {
					var track = tracks[i];
					if (track.dataset.mkCloned || track.querySelectorAll('.mk-marquee-list').length >= 2) continue;
					var list = track.querySelector('.mk-marquee-list');
					if (!list) continue;
					track.dataset.mkCloned = '1';
					var clone = list.cloneNode(true);
					clone.setAttribute('aria-hidden', 'true');
					clone.classList.add('mk-marquee-clone');
					track.appendChild(clone);
				}
			}
			if (document.readyState === 'loading') {
				document.addEventListener('DOMContentLoaded', initMarquees);
			} else {
				initMarquees();
			}
		})();

		(function() {
			function initReviewsSliders() {
				if (document.body && document.body.classList.contains('elementor-editor-active')) {
					return;
				}
				var tracks = document.querySelectorAll('.mk-about-reviews-slider');
				for (var t = 0; t < tracks.length; t++) {
					(function(track) {
						if (!track || track.dataset.mkReviewSliderInit) return;
						var cards = track.querySelectorAll(':scope > .mk-about-review-card');
						if (!cards.length) return;
						track.dataset.mkReviewSliderInit = '1';

						var carousel = document.createElement('div');
						carousel.className = 'mk-reviews-carousel is-slider-ready';
						var viewport = document.createElement('div');
						viewport.className = 'mk-reviews-viewport';

						track.parentNode.insertBefore(carousel, track);
						viewport.appendChild(track);
						carousel.appendChild(viewport);

						var controls = document.createElement('div');
						controls.className = 'mk-reviews-controls';
						var prevBtn = document.createElement('button');
						prevBtn.type = 'button';
						prevBtn.className = 'mk-reviews-nav-btn mk-reviews-prev';
						prevBtn.setAttribute('aria-label', 'Previous review');
						prevBtn.innerHTML = '&#10094;';

						var dotsWrap = document.createElement('div');
						dotsWrap.className = 'mk-reviews-dots';

						var nextBtn = document.createElement('button');
						nextBtn.type = 'button';
						nextBtn.className = 'mk-reviews-nav-btn mk-reviews-next';
						nextBtn.setAttribute('aria-label', 'Next review');
						nextBtn.innerHTML = '&#10095;';

						controls.appendChild(prevBtn);
						controls.appendChild(dotsWrap);
						controls.appendChild(nextBtn);
						carousel.appendChild(controls);

						var current = 0;
						var perView = 3;
						var maxIndex = 0;
						var cardStep = 0;
						var gap = 24;
						var timer = null;
						var paused = false;

						function getPerView() {
							var w = window.innerWidth || document.documentElement.clientWidth;
							if (w <= 767) return 1;
							if (w <= 1024) return 2;
							return 3;
						}

						function renderDots() {
							dotsWrap.innerHTML = '';
							for (var d = 0; d <= maxIndex; d++) {
								(function(idx) {
									var dot = document.createElement('button');
									dot.type = 'button';
									dot.className = 'mk-reviews-dot' + (idx === current ? ' is-active' : '');
									dot.setAttribute('aria-label', 'Go to review slide ' + (idx + 1));
									dot.addEventListener('click', function() {
										goTo(idx);
										restartAuto();
									});
									dotsWrap.appendChild(dot);
								})(d);
							}
						}

						function goTo(index) {
							if (maxIndex <= 0) {
								current = 0;
								track.style.transform = 'translateX(0px)';
								return;
							}
							if (index > maxIndex) current = 0;
							else if (index < 0) current = maxIndex;
							else current = index;

							track.style.transform = 'translateX(-' + (current * cardStep) + 'px)';
							var dots = dotsWrap.querySelectorAll('.mk-reviews-dot');
							for (var i = 0; i < dots.length; i++) {
								dots[i].classList.toggle('is-active', i === current);
							}
						}

						function layout() {
							perView = Math.min(getPerView(), cards.length);
							maxIndex = Math.max(0, cards.length - perView);
							if (current > maxIndex) current = 0;

							var vpStyle = window.getComputedStyle(viewport);
							var padL = parseFloat(vpStyle.paddingLeft) || 0;
							var padR = parseFloat(vpStyle.paddingRight) || 0;
							var avail = Math.max(240, viewport.clientWidth - padL - padR);
							var cardWidth = (avail - (gap * (perView - 1))) / perView;
							cardStep = cardWidth + gap;

							for (var c = 0; c < cards.length; c++) {
								cards[c].style.setProperty('width', cardWidth + 'px', 'important');
								cards[c].style.setProperty('min-width', cardWidth + 'px', 'important');
								cards[c].style.setProperty('max-width', cardWidth + 'px', 'important');
								cards[c].style.setProperty('flex', '0 0 ' + cardWidth + 'px', 'important');
							}
							controls.style.display = maxIndex > 0 ? 'flex' : 'none';
							renderDots();
							goTo(current);
						}

						function stopAuto() {
							if (timer) { clearInterval(timer); timer = null; }
						}

						function startAuto() {
							stopAuto();
							if (maxIndex <= 0) return;
							timer = setInterval(function() {
								if (!document.hidden && !paused) {
									goTo(current + 1);
								}
							}, 3500);
						}

						function restartAuto() {
							startAuto();
						}

						prevBtn.addEventListener('click', function() { goTo(current - 1); restartAuto(); });
						nextBtn.addEventListener('click', function() { goTo(current + 1); restartAuto(); });

						carousel.addEventListener('mouseenter', function() { paused = true; });
						carousel.addEventListener('mouseleave', function() { paused = false; });
						carousel.addEventListener('focusin', function() { paused = true; });
						carousel.addEventListener('focusout', function() { paused = false; });

						var touchStartX = 0;
						viewport.addEventListener('touchstart', function(e) {
							if (e.touches && e.touches.length) touchStartX = e.touches[0].clientX;
						}, { passive: true });
						viewport.addEventListener('touchend', function(e) {
							if (!e.changedTouches || !e.changedTouches.length) return;
							var diff = e.changedTouches[0].clientX - touchStartX;
							if (Math.abs(diff) > 40) {
								goTo(diff < 0 ? current + 1 : current - 1);
								restartAuto();
							}
						}, { passive: true });

						layout();
						startAuto();

						var resizeTick = null;
						window.addEventListener('resize', function() {
							clearTimeout(resizeTick);
							resizeTick = setTimeout(function() {
								layout();
							}, 120);
						});
					})(tracks[t]);
				}
			}
			if (document.readyState === 'loading') {
				document.addEventListener('DOMContentLoaded', initReviewsSliders);
			} else {
				initReviewsSliders();
			}
		})();

		(function() {
			function initFaqAccordions() {
				if (document.body && document.body.classList.contains('elementor-editor-active')) {
					return;
				}
				var widgets = document.querySelectorAll('.mk-about-faq-accordion .elementor-accordion');
				for (var w = 0; w < widgets.length; w++) {
					(function(acc) {
						if (!acc || acc.dataset.mkFaqInit) return;
						acc.dataset.mkFaqInit = '1';

						var items = acc.querySelectorAll(':scope > .elementor-accordion-item');
						if (!items.length) return;

						for (var k = 0; k < items.length; k++) {
							var rawContent = items[k].querySelector(':scope > .elementor-tab-content');
							if (rawContent && !rawContent.parentElement.classList.contains('mk-faq-collapse')) {
								var inner = document.createElement('div');
								inner.className = 'mk-faq-answer-inner';
								while (rawContent.firstChild) {
									inner.appendChild(rawContent.firstChild);
								}
								rawContent.appendChild(inner);

								var collapse = document.createElement('div');
								collapse.className = 'mk-faq-collapse';
								rawContent.parentNode.insertBefore(collapse, rawContent);
								collapse.appendChild(rawContent);
							}
						}

						function setState(item, isOpen) {
							var title = item.querySelector(':scope > .elementor-tab-title');
							var content = item.querySelector('.elementor-tab-content');
							item.classList.toggle('is-open', !!isOpen);
							if (title) {
								title.classList.toggle('elementor-active', !!isOpen);
								title.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
								title.setAttribute('aria-selected', isOpen ? 'true' : 'false');
							}
							if (content) {
								content.classList.toggle('elementor-active', !!isOpen);
								content.removeAttribute('hidden');
								content.style.removeProperty('display');
							}
						}

						function resetInitial() {
							for (var i = 0; i < items.length; i++) {
								setState(items[i], i === 0);
							}
						}
						resetInitial();

						// Prevent late Elementor accordion chunk initialization from injecting display:none or hidden attributes.
						function syncAllStates() {
							if (!acc.dataset.mkUserToggled) {
								resetInitial();
							} else {
								for (var i = 0; i < items.length; i++) {
									setState(items[i], items[i].classList.contains('is-open'));
								}
							}
						}
						setTimeout(syncAllStates, 450);
						window.addEventListener('load', syncAllStates);

						function handleToggle(titleEl) {
							acc.dataset.mkUserToggled = '1';
							var clickedItem = titleEl.closest('.elementor-accordion-item');
							if (!clickedItem) return;
							var wasOpen = clickedItem.classList.contains('is-open');
							for (var j = 0; j < items.length; j++) {
								if (items[j] !== clickedItem && items[j].classList.contains('is-open')) {
									setState(items[j], false);
								}
							}
							setState(clickedItem, !wasOpen);
						}

						acc.addEventListener('click', function(e) {
							var titleEl = e.target.closest('.elementor-tab-title');
							if (!titleEl || !acc.contains(titleEl)) return;
							e.preventDefault();
							e.stopPropagation();
							handleToggle(titleEl);
						}, true);

						acc.addEventListener('keydown', function(e) {
							if (e.key !== 'Enter' && e.key !== ' ') return;
							var titleEl = e.target.closest('.elementor-tab-title');
							if (!titleEl || !acc.contains(titleEl)) return;
							e.preventDefault();
							e.stopPropagation();
							handleToggle(titleEl);
						}, true);
					})(widgets[w]);
				}
			}

			if (document.readyState === 'loading') {
				document.addEventListener('DOMContentLoaded', initFaqAccordions);
			} else {
				initFaqAccordions();
			}
		})();
		</script>
		<?php
	},
	99
);
