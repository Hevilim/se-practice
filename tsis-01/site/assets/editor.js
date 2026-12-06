/*
 * editor.js - admin/edit.php: language tabs and live preview (FR-07, NFR-02, AC-04).
 *
 * The preview is rendered in the browser on every input event, with no server call.
 * It uses the SAME allow-list as inc/Sanitizer.php: the server prints Sanitizer::rules()
 * as JSON into #sanitizer-rules, and the date settings from the language file into #date-config.
 * Untrusted HTML is parsed with DOMParser (inert: no scripts run, no images load) and the
 * preview is rebuilt node by node with createElement / createTextNode - never innerHTML.
 * The server still cleans the HTML again on save and on display.
 */
(function () {
  'use strict';

  function readJson(id) {
    var el = document.getElementById(id);
    if (!el) { return null; }
    try { return JSON.parse(el.textContent); } catch (e) { return null; }
  }

  function has(list, value) {
    return list.indexOf(value) !== -1;
  }

  /* Same rules as Sanitizer::cleanUrl() in PHP. */
  function cleanUrl(value, schemes) {
    var url = value.replace(/[\u0000-\u001F\u007F]+/g, '').replace(/^ +| +$/g, '');
    var match = /^([a-z][a-z0-9+.\-]*):/i.exec(url);
    if (!match) { return null; }
    var scheme = match[1].toLowerCase();
    if (!has(schemes, scheme)) { return null; }
    if ((scheme === 'http' || scheme === 'https') && !/^https?:\/\/[^\/ ]/i.test(url)) { return null; }
    return url;
  }

  /* Same walk as Sanitizer::children() in PHP. */
  function cleanChildren(rules, source, target, depth) {
    if (depth > rules.maxDepth) { return; }
    for (var node = source.firstChild; node; node = node.nextSibling) {
      if (node.nodeType === 3) { // text
        target.appendChild(document.createTextNode(node.nodeValue));
        continue;
      }
      if (node.nodeType !== 1) { continue; } // comments etc.

      var tag = node.nodeName.toLowerCase();
      if (has(rules.dropWithContent, tag)) { continue; }
      if (!has(rules.tags, tag)) {
        cleanChildren(rules, node, target, depth + 1); // unwrap
        continue;
      }

      var element = document.createElement(tag);
      var allowed = rules.attributes[tag] || {};
      for (var name in allowed) {
        if (!Object.prototype.hasOwnProperty.call(allowed, name) || !node.hasAttribute(name)) { continue; }
        var value = node.getAttribute(name);
        if (allowed[name] !== null) {
          value = cleanUrl(value, allowed[name]);
          if (value === null) { continue; }
        }
        element.setAttribute(name, value);
      }
      var required = rules.required[tag];
      if (required && !element.hasAttribute(required)) { continue; }
      var defaults = rules.defaults[tag] || {};
      for (var attr in defaults) {
        if (Object.prototype.hasOwnProperty.call(defaults, attr) && !element.hasAttribute(attr)) {
          element.setAttribute(attr, defaults[attr]);
        }
      }
      if (!has(rules.void, tag)) {
        cleanChildren(rules, node, element, depth + 1);
      }
      target.appendChild(element);
    }
  }

  function sanitize(rules, html) {
    var fragment = document.createDocumentFragment();
    if (html.replace(/\s+/g, '') === '') { return fragment; }
    var doc = new DOMParser().parseFromString(
      '<!DOCTYPE html><html><head></head><body>' + html.replace(/\u0000/g, '') + '</body></html>',
      'text/html'
    );
    cleanChildren(rules, doc.body, fragment, 0);
    return fragment;
  }

  function englishOrdinal(day) {
    if (day % 100 >= 11 && day % 100 <= 13) { return 'th'; }
    return { 1: 'st', 2: 'nd', 3: 'rd' }[day % 10] || 'th';
  }

  function pad(n) { return (n < 10 ? '0' : '') + n; }

  /* Same tokens as DateFormatter::format() in PHP. The input value is already Almaty time. */
  function formatDate(value, cfg) {
    var m = /^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})/.exec(value || '');
    if (!m || !cfg) { return ''; }
    var year = +m[1], month = +m[2], day = +m[3], hour = +m[4], minute = m[5];
    var check = new Date(Date.UTC(year, month - 1, day));
    if (check.getUTCMonth() !== month - 1) { return ''; }
    var hour12 = hour % 12 === 0 ? 12 : hour % 12;
    var tokens = {
      weekday: cfg.weekdays[check.getUTCDay()] || '',
      day: String(day),
      dayOrdinal: day + englishOrdinal(day),
      month: cfg.months[month - 1] || '',
      year: String(year),
      time24: pad(hour) + ':' + minute,
      time12: hour12 + ':' + minute + (hour < 12 ? cfg.am : cfg.pm)
    };
    return cfg.format.replace(/\{(\w+)\}/g, function (all, key) {
      return Object.prototype.hasOwnProperty.call(tokens, key) ? tokens[key] : all;
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('post-form');
    var rules = readJson('sanitizer-rules');
    var dateConfig = readJson('date-config');
    if (!form || !rules) { return; }

    var dateInput = document.getElementById('published_at');
    var previewDate = document.getElementById('preview-date');
    var previewTitle = document.getElementById('preview-title');
    var previewBody = document.getElementById('preview-body');
    var previewEmpty = document.getElementById('preview-empty');
    var tablist = form.querySelector('[role="tablist"]');
    var tabs = Array.prototype.slice.call(form.querySelectorAll('[role="tab"]'));
    var panels = tabs.map(function (tab) { return document.getElementById(tab.getAttribute('aria-controls')); });
    var active = form.getAttribute('data-active-lang') || (tabs[0] && tabs[0].getAttribute('data-lang'));
    var scheduled = false;

    function render() {
      scheduled = false;
      var title = document.getElementById('title_' + active);
      var body = document.getElementById('body_' + active);
      if (!title || !body) { return; }
      previewDate.textContent = formatDate(dateInput ? dateInput.value : '', dateConfig);
      previewTitle.textContent = title.value.trim();
      previewTitle.setAttribute('lang', active);
      previewBody.setAttribute('lang', active);
      while (previewBody.firstChild) { previewBody.removeChild(previewBody.firstChild); }
      previewBody.appendChild(sanitize(rules, body.value));
      previewEmpty.hidden = title.value.trim() !== '' || body.value.trim() !== '';
    }

    /* At most one render per frame: well under the 1 second of NFR-02. */
    function schedule() {
      if (scheduled) { return; }
      scheduled = true;
      (window.requestAnimationFrame || function (fn) { return setTimeout(fn, 16); })(render);
    }

    function activate(lang, moveFocus) {
      tabs.forEach(function (tab, i) {
        var on = tab.getAttribute('data-lang') === lang;
        tab.setAttribute('aria-selected', on ? 'true' : 'false');
        tab.tabIndex = on ? 0 : -1;
        panels[i].hidden = !on;
        if (on && moveFocus) { tab.focus(); }
      });
      active = lang;
      render();
    }

    if (tablist && tabs.length) {
      panels.forEach(function (panel, i) {
        panel.setAttribute('role', 'tabpanel');
        panel.setAttribute('aria-labelledby', tabs[i].id);
      });
      tablist.hidden = false;
      tabs.forEach(function (tab, i) {
        tab.addEventListener('click', function () { activate(tab.getAttribute('data-lang'), false); });
        tab.addEventListener('keydown', function (event) {
          var next = null;
          if (event.key === 'ArrowRight') { next = (i + 1) % tabs.length; }
          if (event.key === 'ArrowLeft') { next = (i - 1 + tabs.length) % tabs.length; }
          if (event.key === 'Home') { next = 0; }
          if (event.key === 'End') { next = tabs.length - 1; }
          if (next !== null) {
            event.preventDefault();
            activate(tabs[next].getAttribute('data-lang'), true);
          }
        });
      });
      activate(active, false);
    } else {
      render();
    }

    form.addEventListener('input', function (event) {
      var panel = event.target.closest ? event.target.closest('.lang-panel') : null;
      if (panel && panel.getAttribute('data-lang') !== active) {
        activate(panel.getAttribute('data-lang'), false);
        return;
      }
      schedule();
    });
    form.addEventListener('change', schedule);

    /* Links in the error summary open the right language tab and focus the field. */
    var summary = document.getElementById('error-summary');
    if (summary) {
      summary.addEventListener('click', function (event) {
        var link = event.target.closest ? event.target.closest('a[href^="#"]') : null;
        if (!link) { return; }
        var field = document.getElementById(link.getAttribute('href').slice(1));
        if (!field) { return; }
        event.preventDefault();
        var panel = field.closest('.lang-panel');
        if (panel && tabs.length) { activate(panel.getAttribute('data-lang'), false); }
        field.focus();
      });
    }
  });
})();
