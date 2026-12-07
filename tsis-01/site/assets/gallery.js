/*
 * gallery.js - photo.php and admin/photos.php (plain ES5, no dependencies).
 * - photo.php: the ← and → keys, the ‹ › arrows and a swipe open the previous / next photo
 *   (the arrows are plain links and work without JavaScript). The photo follows the finger,
 *   slides out to the side and the next photo slides in from the other side.
 * - admin/photos.php: the copy buttons copy the <img> code of a photo; the drop zone takes a dragged photo
 *   and shows the name of the chosen file; the place field is filled from the GPS point in the photo's EXIF
 *   (read here in the browser) with a place name from OpenStreetMap (Nominatim). It can be changed.
 */
(function () {
  'use strict';

  function isTyping(target) {
    var tag = target && target.nodeName ? target.nodeName.toLowerCase() : '';
    return tag === 'input' || tag === 'textarea' || tag === 'select' || (target && target.isContentEditable);
  }

  function linkFor(key) {
    return document.querySelector('a[data-key="' + key + '"]');
  }

  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var ENTER_KEY = 'photo-enter';
  var leaving = false;

  function setSlide(el, x, opacity, ms) {
    el.style.transition = ms ? 'transform ' + ms + 'ms ease, opacity ' + ms + 'ms ease' : 'none';
    el.style.transform = x ? 'translateX(' + x + ')' : '';
    el.style.opacity = opacity === 1 ? '' : String(opacity);
  }

  /* Slide the photo out (ArrowRight = to the left), then open the other page. */
  function go(key) {
    var link = linkFor(key);
    if (!link || leaving) { return; }
    var photo = document.querySelector('.photo-full');
    if (reduceMotion || !photo) { window.location.href = link.href; return; }
    leaving = true;
    try { sessionStorage.setItem(ENTER_KEY, key); } catch (e) { /* private mode: no slide in */ }
    setSlide(photo, key === 'ArrowRight' ? '-110%' : '110%', 0, 220);
    setTimeout(function () { window.location.href = link.href; }, 200);
  }

  /* The new photo slides in from the side it came from. */
  function enter(photo) {
    var key = null;
    try { key = sessionStorage.getItem(ENTER_KEY); sessionStorage.removeItem(ENTER_KEY); } catch (e) { key = null; }
    if (!key || reduceMotion || !photo) { return; }
    setSlide(photo, key === 'ArrowRight' ? '40%' : '-40%', 0, 0);
    photo.getBoundingClientRect(); // apply the start position before the transition
    setSlide(photo, '', 1, 260);
  }

  function copyText(input, button) {
    function done() {
      /* the icon turns into a tick for a moment; the label says "Copied" for screen readers */
      var label = button.getAttribute('data-label') || button.getAttribute('aria-label');
      button.setAttribute('data-label', label);
      button.setAttribute('aria-label', button.getAttribute('data-copied') || label);
      button.classList.add('is-copied');
      setTimeout(function () {
        button.setAttribute('aria-label', label);
        button.classList.remove('is-copied');
      }, 1500);
    }
    function oldWay() {
      input.focus();
      input.select();
      try { if (document.execCommand('copy')) { done(); } } catch (e) { /* the text stays selected */ }
    }
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(input.value).then(done, oldWay); // e.g. no permission: the old way
      return;
    }
    oldWay();
  }

  /* ---- GPS from EXIF (JPEG APP1 or the WebP "EXIF" chunk), read in the browser ------------------- */
  function gpsFromTiff(view, start) {
    var little = view.getUint16(start) === 0x4949;
    function u16(o) { return view.getUint16(start + o, little); }
    function u32(o) { return view.getUint32(start + o, little); }
    function findTag(ifd, tag) {
      var count = u16(ifd);
      for (var i = 0; i < count; i++) {
        var entry = ifd + 2 + i * 12;
        if (u16(entry) === tag) { return entry; }
      }
      return -1;
    }
    function degrees(entry) { // three RATIONAL values: degrees, minutes, seconds
      var at = u32(entry + 8);
      var parts = [];
      for (var i = 0; i < 3; i++) {
        var den = u32(at + i * 8 + 4);
        parts.push(den ? u32(at + i * 8) / den : 0);
      }
      return parts[0] + parts[1] / 60 + parts[2] / 3600;
    }
    var gpsEntry = findTag(u32(4), 0x8825);
    if (gpsEntry < 0) { return null; }
    var gps = u32(gpsEntry + 8);
    var latRef = findTag(gps, 1), lat = findTag(gps, 2), lonRef = findTag(gps, 3), lon = findTag(gps, 4);
    if (lat < 0 || lon < 0) { return null; }
    var la = degrees(lat), lo = degrees(lon);
    if (latRef >= 0 && String.fromCharCode(view.getUint8(start + latRef + 8)) === 'S') { la = -la; }
    if (lonRef >= 0 && String.fromCharCode(view.getUint8(start + lonRef + 8)) === 'W') { lo = -lo; }
    if (!isFinite(la) || !isFinite(lo) || (la === 0 && lo === 0)) { return null; }
    return { lat: la, lon: lo };
  }

  function readGps(buffer) {
    var view = new DataView(buffer);
    try {
      if (view.getUint16(0) === 0xFFD8) { // JPEG: look for APP1 "Exif"
        var pos = 2;
        while (pos + 4 < view.byteLength) {
          var marker = view.getUint16(pos);
          var size = view.getUint16(pos + 2);
          if (marker === 0xFFE1 && view.getUint32(pos + 4) === 0x45786966) { return gpsFromTiff(view, pos + 10); }
          if ((marker & 0xFF00) !== 0xFF00 || marker === 0xFFDA) { break; }
          pos += 2 + size;
        }
      } else if (view.getUint32(0) === 0x52494646 && view.getUint32(8) === 0x57454250) { // RIFF....WEBP
        var at = 12;
        while (at + 8 < view.byteLength) {
          var id = view.getUint32(at);
          var len = view.getUint32(at + 4, true);
          if (id === 0x45584946) { // "EXIF"
            var tiff = at + 8;
            if (view.getUint32(tiff) === 0x45786966) { tiff += 6; } // optional "Exif\0\0"
            return gpsFromTiff(view, tiff);
          }
          at += 8 + len + (len % 2);
        }
      }
    } catch (e) { /* broken or cut EXIF: no GPS */ }
    return null;
  }

  /* Place name for a GPS point from OpenStreetMap, in the language of the admin page. */
  function placeName(point, lang, done) {
    var url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=10&addressdetails=1'
      + '&lat=' + point.lat.toFixed(5) + '&lon=' + point.lon.toFixed(5) + '&accept-language=' + encodeURIComponent(lang);
    if (!window.fetch) { done(''); return; }
    fetch(url, { referrerPolicy: 'origin', credentials: 'omit' }).then(function (r) {
      return r.ok ? r.json() : null;
    }).then(function (data) {
      var a = data && data.address ? data.address : {};
      var city = a.city || a.town || a.village || a.hamlet || a.municipality || a.county || a.state || '';
      done([city, a.country || ''].filter(function (x) { return x; }).join(', '));
    }, function () { done(''); });
  }

  function fillPlace(fileObj) {
    var place = document.getElementById('place');
    var status = document.getElementById('place-status');
    if (!place || !status || !fileObj || !window.FileReader) { return; }
    function say(key) { status.textContent = status.getAttribute('data-' + key) || ''; }
    var reader = new FileReader();
    reader.onload = function () {
      var point = readGps(reader.result);
      if (!point) { say('none'); return; }
      say('finding');
      placeName(point, document.documentElement.lang || 'en', function (name) {
        /* the owner's own text is never replaced, only an empty field or one filled here before */
        if (name && (place.value === '' || place.getAttribute('data-auto') === place.value)) {
          place.value = name;
          place.setAttribute('data-auto', name);
          say('found');
        } else if (!name) {
          say('failed');
        } else {
          status.textContent = '';
        }
      });
    };
    reader.readAsArrayBuffer(fileObj.slice(0, 512 * 1024)); // EXIF is at the start of the file
  }

  document.addEventListener('DOMContentLoaded', function () {
    if (linkFor('ArrowLeft') || linkFor('ArrowRight')) {
      document.addEventListener('keydown', function (event) {
        if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey || isTyping(event.target)) { return; }
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
          event.preventDefault();
          go(event.key);
        }
      });

      var stage = document.querySelector('.photo-stage');
      var photo = document.querySelector('.photo-full');
      enter(photo);

      /* Back / forward cache: a page shown again must not stay slid out. */
      window.addEventListener('pageshow', function (event) {
        if (event.persisted && photo) { leaving = false; setSlide(photo, '', 1, 0); }
      });

      Array.prototype.forEach.call(document.querySelectorAll('a.photo-arrow[data-key]'), function (arrow) {
        arrow.addEventListener('click', function (event) {
          if (event.button !== 0 || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) { return; }
          event.preventDefault();
          go(arrow.getAttribute('data-key'));
        });
      });

      var startX = null;
      var startY = null;
      var dx = 0;
      var dragging = false;
      if (stage && photo) {
        stage.addEventListener('touchstart', function (event) {
          if (event.touches.length !== 1 || leaving) { startX = null; return; }
          startX = event.touches[0].clientX;
          startY = event.touches[0].clientY;
          dx = 0;
          dragging = false;
        }, { passive: true });
        stage.addEventListener('touchmove', function (event) {
          if (startX === null) { return; }
          dx = event.touches[0].clientX - startX;
          var dy = event.touches[0].clientY - startY;
          if (!dragging && Math.abs(dx) > 10 && Math.abs(dx) > Math.abs(dy)) { dragging = true; }
          if (dragging && !reduceMotion) {
            /* no photo on that side: the photo moves only a little, like a rubber band */
            var key = dx > 0 ? 'ArrowLeft' : 'ArrowRight';
            var x = linkFor(key) ? dx : dx / 4;
            setSlide(photo, x + 'px', 1 - Math.min(Math.abs(x) / 600, 0.4), 0);
          }
        }, { passive: true });
        stage.addEventListener('touchend', function () {
          if (startX === null) { return; }
          startX = null;
          var key = dx > 0 ? 'ArrowLeft' : 'ArrowRight'; // swipe right = previous photo
          if (dragging && Math.abs(dx) > 60 && linkFor(key)) {
            go(key);
          } else if (dragging) {
            setSlide(photo, '', 1, 200); // back to the middle
          }
        });
        stage.addEventListener('touchcancel', function () {
          startX = null;
          if (dragging) { setSlide(photo, '', 1, 200); }
        });
        /* After a swipe the browser also sends a click: do not open the full-size file then. */
        photo.addEventListener('click', function (event) {
          if (dragging) { event.preventDefault(); dragging = false; }
        });
      }
    }

    var zone = document.querySelector('.dropzone');
    var file = zone ? zone.querySelector('input[type="file"]') : null;
    if (zone && file) {
      var nameBox = zone.querySelector('.dropzone-file');
      var showName = function () {
        var f = file.files && file.files[0];
        nameBox.textContent = f ? (zone.getAttribute('data-chosen') || '{name}').replace('{name}', f.name) : '';
        zone.classList.toggle('has-file', !!f);
        if (f) { fillPlace(f); }
      };
      file.addEventListener('change', showName);
      ['dragenter', 'dragover'].forEach(function (type) {
        zone.addEventListener(type, function (event) {
          event.preventDefault();
          zone.classList.add('is-over');
        });
      });
      ['dragleave', 'dragend'].forEach(function (type) {
        zone.addEventListener(type, function () { zone.classList.remove('is-over'); });
      });
      zone.addEventListener('drop', function (event) {
        event.preventDefault();
        zone.classList.remove('is-over');
        if (event.dataTransfer && event.dataTransfer.files && event.dataTransfer.files.length) {
          file.files = event.dataTransfer.files;
          showName();
        }
      });
    }

    var buttons = document.querySelectorAll('button[data-copy]');
    Array.prototype.forEach.call(buttons, function (button) {
      button.addEventListener('click', function () {
        var input = document.getElementById(button.getAttribute('data-copy'));
        if (input) { copyText(input, button); }
      });
    });
  });
})();
