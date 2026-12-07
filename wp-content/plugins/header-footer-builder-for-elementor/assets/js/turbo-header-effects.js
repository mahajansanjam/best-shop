/**
 * Header Effects - Transparent to Solid on Scroll
 *
 * Reads the Elementor section/container `data-settings` object (populated by
 * the "Header Effects" controls with frontend_available => true) and applies
 * the solid background + shadow once the page scrolls past the configured
 * distance. Mirrors the approach used by Sticky Header Effects for Elementor.
 */
jQuery(function ($) {
  'use strict';

  var tahefobuEffectsReady = false;
  var tahefobuEffects = []; // collected elements + settings

  function tahefobuCollectHeaderEffects() {
    tahefobuEffects = [];

    // Scope to the header wrapper; only elements carrying the Header Effects
    // settings are processed.
    var $scope = $('#tahefobu-header').length
      ? $('#tahefobu-header')
      : $('.turbo-header-template').first();

    if (!$scope.length) {
      return;
    }

    $scope.find('.elementor-element').each(function () {
      var $el = $(this);
      var settings = $el.data('settings');

      if (!settings || settings.tahefobu_header_effects !== 'yes') {
        return;
      }

      var scrollDistance = 200;
      if (
        settings.tahefobu_effects_scroll_distance &&
        settings.tahefobu_effects_scroll_distance.size !== undefined
      ) {
        scrollDistance = parseFloat(settings.tahefobu_effects_scroll_distance.size) || 200;
      }

      tahefobuEffects.push({
        $el: $el,
        settings: settings,
        scrollDistance: scrollDistance
      });
    });
  }

  // The transparent class is kept in BOTH states: it also carries
  // `position:absolute`, and removing it on scroll used to drop the section
  // back into normal flow, shifting page content down by the header height.
  // The solid colour is applied as an inline `!important` declaration so it
  // beats the transparent rule's `background-color: transparent !important`.
  function tahefobuApplySolid(entry) {
    var el = entry.$el[0];
    var s = entry.settings;
    entry.$el.addClass('tahefobu-effects-solid');
    if (s.tahefobu_effects_background) {
      el.style.setProperty('background-color', s.tahefobu_effects_background, 'important');
    }
    if (s.tahefobu_effects_shadow === 'yes') {
      entry.$el.addClass('tahefobu-effects-solid-shadow');
    }
  }

  function tahefobuApplyTransparent(entry) {
    var el = entry.$el[0];
    var s = entry.settings;
    if (s.tahefobu_transparent_header === 'yes') {
      entry.$el.addClass('tahefobu-effects-transparent-yes');
    }
    el.style.removeProperty('background-color');
    entry.$el.removeClass('tahefobu-effects-solid tahefobu-effects-solid-shadow');
  }

  function tahefobuUpdateEffects() {
    var y = window.pageYOffset || document.documentElement.scrollTop;
    $.each(tahefobuEffects, function (i, entry) {
      var solid = y >= entry.scrollDistance;
      // Touch the DOM only when this element's state actually changes.
      if (entry.solid === solid) {
        return;
      }
      entry.solid = solid;
      if (solid) {
        tahefobuApplySolid(entry);
      } else {
        tahefobuApplyTransparent(entry);
      }
    });
  }

  var tahefobuTicking = false;
  function tahefobuRequestUpdate() {
    if (tahefobuTicking) {
      return;
    }
    tahefobuTicking = true;
    window.requestAnimationFrame(function () {
      tahefobuTicking = false;
      tahefobuUpdateEffects();
    });
  }

  function tahefobuInitHeaderEffects() {
    tahefobuCollectHeaderEffects();
    tahefobuUpdateEffects();

    if (tahefobuEffectsReady) {
      return;
    }

    // Single passive, rAF-throttled window handler — bind once.
    window.addEventListener('scroll', tahefobuRequestUpdate, { passive: true });
    window.addEventListener('resize', tahefobuRequestUpdate, { passive: true });
    tahefobuEffectsReady = true;
  }

  tahefobuInitHeaderEffects();

  // Re-evaluate once images/scripts finish loading so heights are final and
  // any lazily-rendered Elementor sections have their data-settings in place.
  // tahefobuEffectsReady guards against re-binding the scroll handler, so only
  // the element collection and an immediate state update run on this second call.
  $(window).on('load', function () {
    tahefobuInitHeaderEffects();
  });
});
