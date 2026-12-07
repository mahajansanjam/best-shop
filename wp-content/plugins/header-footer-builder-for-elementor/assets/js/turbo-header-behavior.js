jQuery(function ($) {
  // Skip behavior only inside our own CPT template editors
  if ( $('body').is('.tahefobu-header-template-editor, .tahefobu-footer-template-editor') ) return;

  // Inside the Elementor editor preview iframe, just make the header visible and stop.
  if ( window.location.search.indexOf('elementor-preview') !== -1 ) {
    $('#tahefobu-header, .turbo-header-template').first().addClass('tahefobu-ready');
    return;
  }

  // Prefer the new wrapper if present, else fall back to your existing class
  var $wrap = $('#tahefobu-header');
  if (!$wrap.length) {
    $wrap = $('.turbo-header-template').first();
    if (!$wrap.length) return;
  }

  // Reveal the header right after the first paint (two frames after DOM
  // ready) so it appears together with the page — render-blocking
  // stylesheets are already applied by this point. `load` and a timeout are
  // safety nets in case the ready event is missed.
  var revealed = false;
  function revealHeader() {
    if (revealed) return;
    revealed = true;
    $wrap.addClass('tahefobu-ready');
  }
  function revealSoon() {
    requestAnimationFrame(function () {
      requestAnimationFrame(revealHeader);
    });
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', revealSoon);
  } else {
    revealSoon();
  }
  $(window).on('load.tahefobuReveal pageshow.tahefobuReveal', revealHeader);
  setTimeout(revealHeader, 2500);

  // Read sticky/animation flags from data attributes
  var sticky = $wrap.data('sticky');
  var anim   = $wrap.data('animation');
  // Back-compat if data-* not present: infer from classes
  sticky = String(sticky === undefined ? $wrap.hasClass('ta-sticky-header') : sticky) === '1';
  anim   = String(anim   === undefined ? $wrap.hasClass('ta-header-scroll-animation') : anim) === '1';

  // Fixed/sticky positions are measured from the viewport, so the WP admin
  // bar (position:fixed, 32px / 46px) must be added to the top offset or the
  // header slides over it and blocks its links. Below 600px the bar is
  // position:absolute and scrolls away, so the offset is 0 there.
  var $adminBar = $('#wpadminbar');
  var topOffset = 0;

  function calcTopOffset() {
    var off = 0;
    if ($adminBar.length && $adminBar.css('position') === 'fixed') {
      off = $adminBar.outerHeight() || 0;
    }
    if (off !== topOffset || !$wrap[0].style.getPropertyValue('--ta-sticky-top')) {
      topOffset = off;
      $wrap[0].style.setProperty('--ta-sticky-top', topOffset + 'px');
    }
  }
  calcTopOffset();

  // Animation-only mode: stick via CSS sticky. Inline, because the base
  // `#tahefobu-header { position: relative }` rule out-ranks class selectors.
  if (anim && !sticky) {
    $wrap.css({ position: 'sticky', top: 'var(--ta-sticky-top, 0px)' });
  }

  // ── Sticky-only or Sticky+Animation mode ─────────────────────────────────
  // CSS already sets top: var(--ta-sticky-top) which we set above.
  // The fixed fallback (ta-sticky-active) also uses that var.

  var $spacer = null, headerTop = 0, headerH = 0;

  function recalc() {
    headerH   = $wrap.outerHeight();
    headerTop = ($spacer && $spacer.is(':visible')) ? $spacer.offset().top : $wrap.offset().top;
  }

  function onScrollSticky() {
    var sc = window.pageYOffset || document.documentElement.scrollTop;

    // Switch to fixed when the header reaches the bottom of the admin bar.
    if (sc > headerTop - topOffset) {
      if (!$wrap.hasClass('ta-sticky-active')) {
        headerH = $wrap.outerHeight();
        if (!$spacer) $spacer = $('<div class="ta-header-spacer" />').insertBefore($wrap).hide();
        $spacer.height(headerH).show();   // prevent layout jump
        $wrap.addClass('ta-sticky-active');
      }
    } else {
      if ($wrap.hasClass('ta-sticky-active')) {
        $wrap.removeClass('ta-sticky-active');
        if ($spacer) $spacer.hide();
      }
    }
  }

  // ── Scroll animation ─────────────────────────────────────────────────────
  var lastY = window.pageYOffset || document.documentElement.scrollTop;
  var hideThreshold = 80; // px scrolled down before hiding
  var hidden = false;

  function onScrollAnim() {
    var y    = window.pageYOffset || document.documentElement.scrollTop;
    var diff = y - lastY;

    if (diff > 0 && y > hideThreshold) {
      if (!hidden) {
        hidden = true; // Scrolling DOWN — hide header
        $wrap.addClass('ta-scroll-down ta-header-hide ta-header-hidden')
             .removeClass('ta-scroll-up ta-header-show');
      }
    } else if (diff < 0 && hidden) {
      hidden = false; // Scrolling UP — show header
      $wrap.addClass('ta-scroll-up ta-header-show')
           .removeClass('ta-scroll-down ta-header-hide ta-header-hidden');
    }

    lastY = y;
  }

  if (anim) {
    // Start fully visible
    $wrap.removeClass('ta-scroll-down ta-header-hide ta-header-hidden')
         .addClass('ta-scroll-up ta-header-show');
  }

  if (!sticky && !anim) return;

  // One passive, rAF-throttled listener: layout reads (outerHeight/offset)
  // run at most once per frame instead of on every scroll event.
  var ticking = false;
  function onFrame() {
    ticking = false;
    if (sticky) {
      recalc();
      onScrollSticky();
    }
    if (anim) onScrollAnim();
  }
  $(window).on('resize.tahefobuTop', calcTopOffset);
  function requestTick() {
    if (!ticking) {
      ticking = true;
      window.requestAnimationFrame(onFrame);
    }
  }

  var passive = false;
  try {
    window.addEventListener('tahefobuTest', null, Object.defineProperty({}, 'passive', {
      get: function () { passive = { passive: true }; return true; }
    }));
  } catch (e) {}

  window.addEventListener('scroll', requestTick, passive);
  window.addEventListener('resize', requestTick, passive);

  if (sticky) {
    recalc();
    onScrollSticky();
  }
});
