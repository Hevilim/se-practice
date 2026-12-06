/*
 * nav.js - loaded in <head> on every page (tiny, no dependencies).
 * - adds class "js" to <html> so CSS can collapse the menu on phones (NFR-01)
 * - menu button opens / closes the main menu, Escape closes it
 * - forms with data-confirm ask before submitting (delete message)
 * - moves focus to an error summary so screen readers announce it
 */
(function () {
  'use strict';

  document.documentElement.className += ' js';

  function setOpen(button, nav, open) {
    button.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) {
      nav.classList.add('is-open');
    } else {
      nav.classList.remove('is-open');
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    var button = document.querySelector('.menu-toggle');
    var nav = document.getElementById('site-nav');

    if (button && nav) {
      button.addEventListener('click', function () {
        setOpen(button, nav, button.getAttribute('aria-expanded') !== 'true');
      });
      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && button.getAttribute('aria-expanded') === 'true') {
          setOpen(button, nav, false);
          button.focus();
        }
      });
    }

    var forms = document.querySelectorAll('form[data-confirm]');
    Array.prototype.forEach.call(forms, function (form) {
      form.addEventListener('submit', function (event) {
        if (!window.confirm(form.getAttribute('data-confirm'))) {
          event.preventDefault();
        }
      });
    });

    var summary = document.getElementById('error-summary');
    if (summary) {
      summary.focus();
    }
  });
})();
