/* Full-screen media viewer for case study pages and the Work dialog. No dependencies.
 *
 *  - Any <a data-lightbox="image|video"> opens it. Its neighbours on the page become prev/next.
 *  - Images: click (or the zoom button) toggles fit / zoomed at the point clicked.
 *    Zoomed, the picture pans with scroll, touch or mouse drag. Pinch-zoom is never blocked.
 *  - Videos show their poster with a play button; a click anywhere on the video starts it.
 *  - Page scroll is locked by CSS (html:has(dialog[open])) while any dialog is open.
 */
(function () {
  'use strict';

  var box = null, stage, caption, count, zoomBtn, prevBtn, nextBtn;
  var items = [], index = 0, opener = null, zoomed = false;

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
    zoomBtn.addEventListener('click', function () { setZoom(!zoomed); });

    box.addEventListener('close', function () {
      stopMedia();
      stage.textContent = '';
      if (opener && document.contains(opener)) opener.focus();
    });

    box.addEventListener('keydown', function (e) {
      if (e.altKey || e.ctrlKey || e.metaKey || e.target.tagName === 'VIDEO') return;
      if (e.key === 'ArrowLeft' && !zoomed) { e.preventDefault(); show(index - 1); }
      if (e.key === 'ArrowRight' && !zoomed) { e.preventDefault(); show(index + 1); }
      if (e.key === '+' || e.key === '=') { e.preventDefault(); setZoom(true); }
      if (e.key === '-') { e.preventDefault(); setZoom(false); }
    });

    bindPointer();
  }

  function button(className, text, label) {
    var b = el('button', className, text);
    b.type = 'button';
    b.setAttribute('aria-label', label);
    return b;
  }

  function currentImg() { return stage.querySelector('img'); }

  /* Zoom to the image's full size (at least twice the fitted size), keeping the point (x, y) in place. */
  function setZoom(on, x, y) {
    var img = currentImg();
    if (!img || on === zoomed) return;
    var before = img.getBoundingClientRect();
    var rect = stage.getBoundingClientRect();
    var fx = x === undefined ? 0.5 : (x - before.left) / before.width;
    var fy = y === undefined ? 0.5 : (y - before.top) / before.height;
    zoomed = on;
    stage.classList.toggle('is-zoomed', on);
    if (on) {
      var w = Math.max(img.naturalWidth, before.width * 2);
      img.style.width = w + 'px';
      var h = w * img.naturalHeight / img.naturalWidth;
      var px = x === undefined ? rect.width / 2 : x - rect.left;
      var py = y === undefined ? rect.height / 2 : y - rect.top;
      stage.scrollLeft = fx * w - px + Math.max(0, (rect.width - w) / 2);
      stage.scrollTop = fy * h - py + Math.max(0, (rect.height - h) / 2);
    } else {
      img.style.width = '';
      stage.scrollLeft = stage.scrollTop = 0;
    }
    zoomBtn.textContent = on ? '−' : '+';
    zoomBtn.setAttribute('aria-label', on ? 'Zoom out' : 'Zoom in');
  }

  /* Mouse drag pans a zoomed image; a click without a drag toggles zoom; a sideways
     swipe on an unzoomed picture moves to the next one. Touch scrolling and pinch stay native. */
  function bindPointer() {
    var down = null, moved = false;
    stage.addEventListener('pointerdown', function (e) {
      if (e.button !== 0) return;
      down = { x: e.clientX, y: e.clientY, sl: stage.scrollLeft, st: stage.scrollTop, type: e.pointerType };
      moved = false;
    });
    stage.addEventListener('pointermove', function (e) {
      if (!down) return;
      var dx = e.clientX - down.x, dy = e.clientY - down.y;
      if (Math.abs(dx) > 5 || Math.abs(dy) > 5) moved = true;
      if (zoomed && down.type === 'mouse' && moved) {
        stage.classList.add('is-dragging');
        stage.scrollLeft = down.sl - dx;
        stage.scrollTop = down.st - dy;
      }
    });
    stage.addEventListener('pointerup', function (e) {
      if (!down) return;
      var dx = e.clientX - down.x, dy = e.clientY - down.y;
      if (!zoomed && down.type !== 'mouse' && Math.abs(dx) > 60 && Math.abs(dy) < 50 && items.length > 1) {
        show(index + (dx < 0 ? 1 : -1));
        moved = true;
      }
      down = null;
      stage.classList.remove('is-dragging');
    });
    stage.addEventListener('pointercancel', function () { down = null; stage.classList.remove('is-dragging'); });
    stage.addEventListener('click', function (e) {
      if (moved) { moved = false; return; }
      if (e.target.tagName === 'IMG') setZoom(!zoomed, e.clientX, e.clientY);
      else if (e.target === stage && !zoomed) box.close(); // the dark area around the picture
    });
  }

  function show(i) {
    index = (i + items.length) % items.length;
    var item = items[index];
    stopMedia();
    stage.textContent = '';
    zoomed = false;
    stage.classList.remove('is-zoomed');
    stage.scrollLeft = stage.scrollTop = 0;

    if (item.type === 'video') {
      stage.appendChild(playableVideo(item.src, item.poster, item.caption));
    } else {
      var img = el('img');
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
    var img = a.querySelector('img');
    return {
      type: a.dataset.lightbox,
      src: a.getAttribute('href'),
      poster: a.dataset.poster || '',
      caption: a.dataset.caption || '',
      alt: img ? img.alt : ''
    };
  }

  // Case study pages: every viewer link in the article is one set.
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
