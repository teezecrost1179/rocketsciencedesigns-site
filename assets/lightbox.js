/* Full-screen media viewer for case study pages and the Work dialog. No dependencies.
 *
 *  - Any <a data-lightbox="image|video"> opens it. Its neighbours on the page become prev/next.
 *  - Images zoom inside the viewer, never the page (the viewer owns its touch gestures,
 *    the way PhotoSwipe and similar viewers do; the page itself stays pinch-zoomable):
 *      tap/click: toggle zoom at that point     pinch / trackpad pinch: zoom
 *      drag (finger or mouse): pan when zoomed   swipe sideways: next/previous when not zoomed
 *      + / - keys, the zoom button; arrow keys pan when zoomed
 *  - Videos show their poster and a play button; a click anywhere on the video starts it.
 *  - Page scroll is locked by CSS (html:has(dialog[open])) while any dialog is open.
 */
(function () {
  'use strict';

  var box = null, stage, caption, count, zoomBtn, prevBtn, nextBtn;
  var items = [], index = 0, opener = null;
  var img = null, scale = 1, tx = 0, ty = 0;   // current image and its zoom/pan

  function el(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text) node.textContent = text;
    return node;
  }

  /* A video that shows its poster and a play button, and starts on any click. */
  function playableVideo(src, poster, label) {
    var wrap = el('div', 'rsd-video');
    var video = el('video');
    video.playsInline = true;
    video.preload = 'metadata';
    if (poster) video.poster = poster;
    video.src = src;
    var play = el('button', 'rsd-video__play');
    play.type = 'button';
    play.setAttribute('aria-label', 'Play video' + (label ? ': ' + label : ''));

    function start() {
      if (video.controls) return; // after the first play the browser's own controls take over
      video.controls = true;
      wrap.classList.add('is-started');
      var p = video.play();
      if (p && p.catch) p.catch(function () {});
      video.focus();
    }
    play.addEventListener('click', start);
    video.addEventListener('click', function (e) {
      if (!video.controls) { e.preventDefault(); start(); }
    });
    wrap.appendChild(video);
    wrap.appendChild(play);
    return wrap;
  }

  function stopMedia() {
    if (!stage) return;
    stage.querySelectorAll('video').forEach(function (v) {
      v.pause();
      v.removeAttribute('src');
      v.load();
    });
  }

  function button(className, text, label) {
    var b = el('button', className, text);
    b.type = 'button';
    b.setAttribute('aria-label', label);
    return b;
  }

  function build() {
    box = el('dialog', 'lightbox');
    box.setAttribute('aria-label', 'Media viewer');
    var bar = el('div', 'lightbox__bar');
    count = el('span', 'lightbox__count');
    count.setAttribute('aria-live', 'polite');
    prevBtn = button('lightbox__btn', '←', 'Previous');
    nextBtn = button('lightbox__btn', '→', 'Next');
    zoomBtn = button('lightbox__btn lightbox__zoom', '+', 'Zoom in');
    var close = button('lightbox__btn lightbox__close', '×', 'Close');
    [prevBtn, count, nextBtn, zoomBtn, close].forEach(function (n) { bar.appendChild(n); });
    stage = el('div', 'lightbox__stage');
    caption = el('p', 'lightbox__caption');
    box.appendChild(bar);
    box.appendChild(stage);
    box.appendChild(caption);
    document.body.appendChild(box);

    prevBtn.addEventListener('click', function () { show(index - 1); });
    nextBtn.addEventListener('click', function () { show(index + 1); });
    close.addEventListener('click', function () { box.close(); });
    zoomBtn.addEventListener('click', function () { toggleZoom(); });

    box.addEventListener('close', function () {
      stopMedia();
      stage.textContent = '';
      img = null;
      if (opener && document.contains(opener)) opener.focus();
    });

    box.addEventListener('keydown', function (e) {
      if (e.altKey || e.ctrlKey || e.metaKey || e.target.tagName === 'VIDEO') return;
      var k = e.key, zoomed = scale > 1;
      if (zoomed && /^Arrow/.test(k)) {
        e.preventDefault();
        var d = 60;
        setTransform(scale, tx + (k === 'ArrowLeft' ? d : k === 'ArrowRight' ? -d : 0),
                            ty + (k === 'ArrowUp' ? d : k === 'ArrowDown' ? -d : 0), true);
        return;
      }
      if (k === 'ArrowLeft') { e.preventDefault(); show(index - 1); }
      if (k === 'ArrowRight') { e.preventDefault(); show(index + 1); }
      if (k === '+' || k === '=') { e.preventDefault(); zoomAt(maxScale() > 2.5 ? 2.5 : maxScale()); }
      if (k === '-') { e.preventDefault(); setTransform(1, 0, 0, true); }
    });

    bindGestures();
  }

  /* ---------- zoom and pan (CSS transform on the image) ---------- */

  function maxScale() {
    if (!img || !img.clientWidth) return 4;
    return Math.max(4, img.naturalWidth / img.clientWidth);
  }

  // Centre of the image's untransformed box, in viewport coordinates.
  function centre() {
    var r = stage.getBoundingClientRect();
    return { x: r.left + img.offsetLeft + img.offsetWidth / 2, y: r.top + img.offsetTop + img.offsetHeight / 2 };
  }

  function clampPan(s, x, y) {
    var bx = Math.max(0, (img.offsetWidth * s - stage.clientWidth) / 2);
    var by = Math.max(0, (img.offsetHeight * s - stage.clientHeight) / 2);
    return { x: Math.min(bx, Math.max(-bx, x)), y: Math.min(by, Math.max(-by, y)) };
  }

  function setTransform(s, x, y, animate) {
    if (!img) return;
    s = Math.min(maxScale(), Math.max(1, s));
    var p = clampPan(s, x, y);
    scale = s; tx = p.x; ty = p.y;
    img.classList.toggle('is-animating', !!animate);
    img.style.transform = scale === 1 ? '' : 'translate(' + tx + 'px,' + ty + 'px) scale(' + scale + ')';
    stage.classList.toggle('is-zoomed', scale > 1);
    zoomBtn.textContent = scale > 1 ? '−' : '+';
    zoomBtn.setAttribute('aria-label', scale > 1 ? 'Zoom out' : 'Zoom in');
  }

  // Zoom to scale s, keeping the viewport point (px, py) still (default: the centre).
  function zoomAt(s, px, py, animate) {
    if (!img) return;
    var c = centre();
    if (px === undefined) { px = c.x; py = c.y; }
    var qx = (px - c.x - tx) / scale, qy = (py - c.y - ty) / scale;   // image point under (px, py)
    s = Math.min(maxScale(), Math.max(1, s));
    setTransform(s, px - c.x - qx * s, py - c.y - qy * s, animate !== false);
  }

  function toggleZoom(px, py) {
    if (scale > 1) setTransform(1, 0, 0, true);
    else zoomAt(Math.min(2.5, maxScale()), px, py);
  }

  function bindGestures() {
    var pts = {};          // active pointers: id -> {x, y}
    var start = null;      // gesture start state
    var moved = false;

    function list() { return Object.keys(pts).map(function (k) { return pts[k]; }); }
    function mid(a, b) { return { x: (a.x + b.x) / 2, y: (a.y + b.y) / 2 }; }
    function dist(a, b) { return Math.hypot(a.x - b.x, a.y - b.y); }

    function begin() {
      var p = list();
      if (p.length === 2) {
        var m = mid(p[0], p[1]), c = centre();
        start = { pinch: true, d: dist(p[0], p[1]) || 1, s: scale,
                  qx: (m.x - c.x - tx) / scale, qy: (m.y - c.y - ty) / scale };
      } else if (p.length === 1) {
        start = { pinch: false, x: p[0].x, y: p[0].y, tx: tx, ty: ty, t: Date.now() };
      }
    }

    stage.addEventListener('pointerdown', function (e) {
      if (!img || (e.pointerType === 'mouse' && e.button !== 0)) return;
      if (e.target !== img && e.target !== stage) return;   // leave video controls alone
      stage.setPointerCapture(e.pointerId);
      pts[e.pointerId] = { x: e.clientX, y: e.clientY };
      if (list().length === 1) moved = false;
      begin();
    });

    stage.addEventListener('pointermove', function (e) {
      if (!pts[e.pointerId] || !start) return;
      pts[e.pointerId] = { x: e.clientX, y: e.clientY };
      var p = list();
      if (start.pinch && p.length === 2) {
        moved = true;
        var m = mid(p[0], p[1]), c = centre();
        var s = Math.min(maxScale(), Math.max(1, start.s * dist(p[0], p[1]) / start.d));
        setTransform(s, m.x - c.x - start.qx * s, m.y - c.y - start.qy * s, false);
      } else if (!start.pinch && p.length === 1) {
        var dx = p[0].x - start.x, dy = p[0].y - start.y;
        if (Math.abs(dx) > 6 || Math.abs(dy) > 6) moved = true;
        if (moved && scale > 1) {
          stage.classList.add('is-dragging');
          setTransform(scale, start.tx + dx, start.ty + dy, false);
        }
      }
    });

    function end(e) {
      if (!pts[e.pointerId]) return;
      var p = pts[e.pointerId];
      delete pts[e.pointerId];
      stage.classList.remove('is-dragging');
      if (e.type === 'pointerup' && start && !start.pinch && list().length === 0) {
        var dx = p.x - start.x, dy = p.y - start.y;
        if (!moved) {
          if (e.target === img || e.target === stage) {
            if (img && isOnImage(p.x, p.y)) toggleZoom(p.x, p.y);
            else if (scale === 1) box.close();   // the dark area around the picture
          }
        } else if (scale === 1 && e.pointerType !== 'mouse' && Math.abs(dx) > 60 && Math.abs(dy) < 60 && items.length > 1) {
          show(index + (dx < 0 ? 1 : -1));
        }
      }
      if (scale < 1.05 && scale !== 1) setTransform(1, 0, 0, true);  // snap back from a tiny pinch
      begin();   // a pinch that drops to one finger carries on as a pan
    }
    stage.addEventListener('pointerup', end);
    stage.addEventListener('pointercancel', end);

    // Trackpad pinch arrives as ctrl+wheel; plain wheel pans a zoomed picture.
    stage.addEventListener('wheel', function (e) {
      if (!img) return;
      if (e.ctrlKey) {
        e.preventDefault();
        zoomAt(scale * Math.exp(-e.deltaY * 0.01), e.clientX, e.clientY, false);
      } else if (scale > 1) {
        e.preventDefault();
        setTransform(scale, tx - e.deltaX, ty - e.deltaY, false);
      }
    }, { passive: false });
  }

  function isOnImage(x, y) {
    var r = img.getBoundingClientRect();
    return x >= r.left && x <= r.right && y >= r.top && y <= r.bottom;
  }

  /* ---------- items ---------- */

  function show(i) {
    index = (i + items.length) % items.length;
    var item = items[index];
    stopMedia();
    stage.textContent = '';
    img = null;
    scale = 1; tx = ty = 0;
    stage.classList.remove('is-zoomed');

    if (item.type === 'video') {
      stage.appendChild(playableVideo(item.src, item.poster, item.caption));
    } else {
      img = el('img');
      img.alt = item.alt || item.caption || '';
      img.src = item.src;
      img.draggable = false;
      stage.appendChild(img);
    }
    caption.textContent = item.caption || '';
    caption.hidden = !item.caption;
    zoomBtn.hidden = item.type !== 'image';
    zoomBtn.textContent = '+';
    zoomBtn.setAttribute('aria-label', 'Zoom in');
    var many = items.length > 1;
    prevBtn.hidden = nextBtn.hidden = count.hidden = !many;
    count.textContent = (index + 1) + ' / ' + items.length;
  }

  function open(list, start, from) {
    if (!list.length) return;
    if (!box) build();
    items = list;
    opener = from || document.activeElement;
    show(start || 0);
    if (!box.open) box.showModal();
  }

  function itemFromLink(a) {
    var pic = a.querySelector('img');
    return {
      type: a.dataset.lightbox,
      src: a.getAttribute('href'),
      poster: a.dataset.poster || '',
      caption: a.dataset.caption || '',
      alt: pic ? pic.alt : ''
    };
  }

  // Viewer links: the nearest [data-lightbox-group] (or the whole page) is one set.
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[data-lightbox]');
    if (!a || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    e.preventDefault();
    var scope = a.closest('[data-lightbox-group]') || document;
    var links = Array.prototype.slice.call(scope.querySelectorAll('a[data-lightbox]'));
    open(links.map(itemFromLink), links.indexOf(a), a);
  });

  window.RSDLightbox = {
    open: open,
    playableVideo: playableVideo,
    isOpen: function () { return !!(box && box.open); }
  };
})();
