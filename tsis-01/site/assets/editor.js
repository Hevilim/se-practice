/*
 * editor.js - admin/edit.php: live preview of the post text (FR-07, NFR-02, AC-04).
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

  /* Same rules as Sanitizer::cleanUrl() in PHP. "local" = a photo from the gallery (/uploads/...). */
  function cleanUrl(value, schemes, localImage) {
    var url = value.replace(/[\u0000-\u001F\u007F]+/g, '').replace(/^ +| +$/g, '');
    if (has(schemes, 'local') && localImage && localImage.test(url)) { return url; }
    var match = /^([a-z][a-z0-9+.\-]*):/i.exec(url);
    if (!match) { return null; }
    var scheme = match[1].toLowerCase();
    if (scheme === 'local' || !has(schemes, scheme)) { return null; } // "local" is not a real scheme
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
          value = cleanUrl(value, allowed[name], rules.localImageRe);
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
    // same no-break space before the time as PHP
    return cfg.format.replace(/, (\{time(?:12|24)\})/, ',\u00A0$1').replace(/\{(\w+)\}/g, function (all, key) {
      return Object.prototype.hasOwnProperty.call(tokens, key) ? tokens[key] : all;
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('post-form');
    var body = document.getElementById('body');
    var rules = readJson('sanitizer-rules');
    var previewBody = document.getElementById('preview-body');
    var previewEmpty = document.getElementById('preview-empty');
    var dateInput = document.getElementById('published_at');
    var previewDate = document.getElementById('preview-date');
    var dateConfig = readJson('date-config');
    if (!form || !body || !rules || !previewBody) { return; }
    try { rules.localImageRe = rules.localImage ? new RegExp(rules.localImage) : null; } catch (e) { rules.localImageRe = null; }
    var scheduled = false;

    function render() {
      scheduled = false;
      while (previewBody.firstChild) { previewBody.removeChild(previewBody.firstChild); }
      previewBody.appendChild(sanitize(rules, body.value));
      if (previewEmpty) { previewEmpty.hidden = body.value.trim() !== ''; }
      if (dateInput && previewDate) {
        var line = formatDate(dateInput.value, dateConfig);
        if (line !== '') { previewDate.textContent = line; }
      }
    }

    /* At most one render per frame: well under the 1 second of NFR-02. */
    function schedule() {
      if (scheduled) { return; }
      scheduled = true;
      (window.requestAnimationFrame || function (fn) { return setTimeout(fn, 16); })(render);
    }

    /* The text field grows with the text (the box next to it, the preview, grows the same way). */
    function fit() {
      body.style.height = 'auto';
      body.style.height = body.scrollHeight + 'px';
    }
    body.addEventListener('input', fit);
    window.addEventListener('resize', fit);
    fit();

    body.addEventListener('input', schedule);
    if (dateInput) { dateInput.addEventListener('input', schedule); dateInput.addEventListener('change', schedule); }
    render();
  });
})();
