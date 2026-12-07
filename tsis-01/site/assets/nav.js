/*
 * nav.js - loaded in <head> on every page (tiny, no dependencies).
 * - adds class "js" to <html> so CSS can collapse the menu on phones (NFR-01)
 * - menu button opens / closes the main menu, Escape closes it
 * - the language dropdown closes on Escape, on a click outside it and when the menu opens
 * - forms with data-confirm ask before submitting (delete message)
 * - moves focus to an error summary so screen readers announce it
 * - login page: the eye button shows / hides the password
 * - links with data-dialog open a pop-up <dialog> (HTML help in the editor)
 * - editor post list: "Select all" and "Delete selected" (enabled only when something is ticked)
 * - notices with data-toast become toasts at the bottom right: they stay 1 second,
 *   a tap closes them and they can be swiped to the right
 */
(function () {
  'use strict';

  document.documentElement.className += ' js';

  /* InfinityFree's bot check reloads the first page with "?i=1". Remove it from the address bar. */
  if (window.history && history.replaceState && /[?&]i=\d+(&|$)/.test(location.search)) {
    var query = location.search.replace(/^\?/, '').split('&').filter(function (part) {
      return !/^i=\d+$/.test(part);
    }).join('&');
    history.replaceState(null, '', location.pathname + (query ? '?' + query : '') + location.hash);
  }

  function setOpen(button, nav, open) {
    button.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) {
      nav.classList.add('is-open');
    } else {
      nav.classList.remove('is-open');
    }
  }

  /* ---- Toasts: success messages at the bottom right ---------------------------------- */
  var TOAST_MS = 1000;

  function hideToast(toast, toRight) {
    if (toast.getAttribute('data-gone')) { return; }
    toast.setAttribute('data-gone', '1');
    if (toRight) { toast.style.transform = 'translateX(120%)'; }
    toast.className += ' is-out';
    setTimeout(function () {
      if (toast.parentNode) { toast.parentNode.removeChild(toast); }
    }, 300);
  }

  function makeToast(toast) {
    var timer = null;
    var startX = null;
    var dx = 0;
    var moved = false;

    function arm() {
      clearTimeout(timer);
      timer = setTimeout(function () { hideToast(toast, false); }, TOAST_MS);
    }

    toast.addEventListener('mouseenter', function () { clearTimeout(timer); });
    toast.addEventListener('mouseleave', function () { if (startX === null) { arm(); } });
    toast.addEventListener('pointerdown', function (event) {
      clearTimeout(timer);
      startX = event.clientX;
      dx = 0;
      moved = false;
      toast.style.transition = 'none';
      if (toast.setPointerCapture) { toast.setPointerCapture(event.pointerId); }
    });
    toast.addEventListener('pointermove', function (event) {
      if (startX === null) { return; }
      dx = Math.max(0, event.clientX - startX); // only to the right
      if (dx > 4) { moved = true; }
      toast.style.transform = dx ? 'translateX(' + dx + 'px)' : '';
      toast.style.opacity = String(Math.max(0.2, 1 - dx / 240));
    });
    function end() {
      if (startX === null) { return; }
      startX = null;
      toast.style.transition = '';
      if (!moved || dx > 60) {
        hideToast(toast, true); // a tap or a swipe to the right closes it
      } else {
        toast.style.transform = '';
        toast.style.opacity = '';
        arm();
      }
    }
    toast.addEventListener('pointerup', end);
    toast.addEventListener('pointercancel', function () { moved = true; dx = 0; end(); });
    arm();
  }

  function showToasts() {
    var notices = document.querySelectorAll('.notice[data-toast]');
    if (!notices.length) { return; }
    /* reloading the page must not show the same message again */
    if (window.history && history.replaceState && /[?&](done|saved|n)=/.test(location.search)) {
      var query = location.search.replace(/^\?/, '').split('&').filter(function (part) {
        return !/^(done|saved|n)=/.test(part);
      }).join('&');
      history.replaceState(null, '', location.pathname + (query ? '?' + query : '') + location.hash);
    }
    var stack = document.createElement('div');
    stack.className = 'toast-stack';
    stack.setAttribute('role', 'status'); // screen readers read the text when it is added
    document.body.appendChild(stack);
    Array.prototype.forEach.call(notices, function (notice) {
      notice.removeAttribute('role');
      notice.className += ' toast';
      notice.setAttribute('title', notice.textContent.replace(/\s+/g, ' ').trim());
      setTimeout(function () {
        stack.appendChild(notice);
        notice.getBoundingClientRect(); // start position before the slide in
        notice.className += ' is-in';
        makeToast(notice);
      }, 60);
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    var button = document.querySelector('.menu-toggle');
    var nav = document.getElementById('site-nav');

    var langMenu = document.querySelector('.lang-menu');
    function closeLang() {
      if (langMenu && langMenu.open) {
        langMenu.open = false;
      }
    }
    if (langMenu) {
      document.addEventListener('click', function (event) {
        if (!langMenu.contains(event.target)) {
          closeLang();
        }
      });
      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && langMenu.open) {
          closeLang();
          langMenu.querySelector('summary').focus();
        }
      });
      langMenu.addEventListener('toggle', function () {
        if (langMenu.open && button && nav) {
          setOpen(button, nav, false);
        }
      });
    }

    if (button && nav) {
      button.addEventListener('click', function () {
        closeLang();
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

    var toggle = document.querySelector('.password-toggle');
    var password = document.getElementById('password');
    if (toggle && password) {
      toggle.hidden = false;
      toggle.addEventListener('click', function () {
        var show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
        toggle.setAttribute('aria-label', toggle.getAttribute(show ? 'data-hide' : 'data-show'));
        password.focus();
      });
      /* never send the form with the password shown as text in the field history */
      password.form.addEventListener('submit', function () { password.type = 'password'; });
    }

    showToasts();

    /* Pop-ups: a link with data-dialog="id" opens <dialog id>; the close button, Escape or a click
       outside closes it and focus goes back to the link. */
    Array.prototype.forEach.call(document.querySelectorAll('a[data-dialog]'), function (link) {
      var dialog = document.getElementById(link.getAttribute('data-dialog'));
      if (!dialog || typeof dialog.showModal !== 'function') { return; }
      link.addEventListener('click', function (event) {
        event.preventDefault();
        dialog.showModal();
      });
      dialog.addEventListener('close', function () { link.focus(); });
      dialog.addEventListener('click', function (event) {
        if (event.target === dialog || (event.target.closest && event.target.closest('[data-close]'))) {
          dialog.close();
        }
      });
    });

    /* Post list under the editor: select all / delete selected. */
    var selectAll = document.getElementById('select-all');
    var deleteSelected = document.getElementById('delete-selected');
    var boxes = document.querySelectorAll('input[name="ids[]"]');
    function syncSelection() {
      var ticked = 0;
      Array.prototype.forEach.call(boxes, function (box) { if (box.checked) { ticked++; } });
      if (deleteSelected) { deleteSelected.disabled = ticked === 0; }
      if (selectAll) {
        selectAll.checked = ticked > 0 && ticked === boxes.length;
        selectAll.indeterminate = ticked > 0 && ticked < boxes.length;
      }
    }
    if (boxes.length) {
      Array.prototype.forEach.call(boxes, function (box) { box.addEventListener('change', syncSelection); });
      if (selectAll) {
        selectAll.addEventListener('change', function () {
          Array.prototype.forEach.call(boxes, function (box) { box.checked = selectAll.checked; });
          syncSelection();
        });
      }
      syncSelection();
    }

    var summary = document.getElementById('error-summary');
    if (summary) {
      summary.focus();
    }
  });
})();
