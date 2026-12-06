/*
 * editor.js - admin/edit.php: live preview of the post text (FR-07, NFR-02, AC-04).
 *
 * The preview is rendered in the browser on every input event, with no server call.
 * It uses the SAME allow-list as inc/Sanitizer.php: the server prints Sanitizer::rules()
 * as JSON into #sanitizer-rules.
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

  document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('post-form');
    var body = document.getElementById('body');
    var rules = readJson('sanitizer-rules');
    var previewBody = document.getElementById('preview-body');
    var previewEmpty = document.getElementById('preview-empty');
    if (!form || !body || !rules || !previewBody) { return; }
    var scheduled = false;

    function render() {
      scheduled = false;
      while (previewBody.firstChild) { previewBody.removeChild(previewBody.firstChild); }
      previewBody.appendChild(sanitize(rules, body.value));
      if (previewEmpty) { previewEmpty.hidden = body.value.trim() !== ''; }
    }

    /* At most one render per frame: well under the 1 second of NFR-02. */
    function schedule() {
      if (scheduled) { return; }
      scheduled = true;
      (window.requestAnimationFrame || function (fn) { return setTimeout(fn, 16); })(render);
    }

    body.addEventListener('input', schedule);
    render();
  });
})();
