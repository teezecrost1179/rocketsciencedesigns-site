/* Work page: filtering, URL state and the detail dialog. No dependencies. */
(function () {
  'use strict';

  var dataEl = document.getElementById('work-data');
  var dialog = document.getElementById('work-dialog');
  if (!dataEl || !dialog || typeof dialog.showModal !== 'function') return;

  var data = JSON.parse(dataEl.textContent);
  var cards = Array.prototype.slice.call(document.querySelectorAll('.work-card'));
  var buttons = Array.prototype.slice.call(document.querySelectorAll('.work-filters button'));
  var emptyMsg = document.querySelector('.work-empty');
  var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  var current = null;   // slug shown in the dialog
  var opener = null;    // card link that gets focus back

  function track(name, params) {
    if (typeof window.gtag === 'function') window.gtag('event', name, params);
  }

  function setUrl(type, slug) {
    var url = new URL(window.location.href);
    if (type !== undefined) {
      if (type === 'all') url.searchParams.delete('type');
      else url.searchParams.set('type', type);
    }
    if (slug !== undefined) url.hash = slug || '';
    history.replaceState(null, '', url);
  }

  /* ---------- filtering ---------- */

  function applyFilter(type) {
    var visible = 0;
    cards.forEach(function (card) {
      var show = type === 'all' || card.dataset.type.split(' ').indexOf(type) !== -1;
      card.hidden = !show;
      if (show) visible++;
    });
    buttons.forEach(function (b) {
      b.setAttribute('aria-pressed', b.dataset.filter === type ? 'true' : 'false');
    });
    emptyMsg.hidden = visible > 0;
  }

  function filterWithTransition(type) {
    if (!document.startViewTransition || reducedMotion.matches) {
      applyFilter(type);
      return;
    }
    cards.forEach(function (c) { c.style.viewTransitionName = 'w-' + c.id; });
    var done = function () { cards.forEach(function (c) { c.style.viewTransitionName = ''; }); };
    document.startViewTransition(function () { applyFilter(type); }).finished.then(done, done);
  }

  buttons.forEach(function (button) {
    button.addEventListener('click', function () {
      var type = button.dataset.filter;
      filterWithTransition(type);
      setUrl(type);
      track('work_filter', { type: type });
    });
  });

  /* ---------- detail dialog ---------- */

  function el(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text) node.textContent = text;
    return node;
  }

  function mediaNode(m, title) {
    if (m.type === 'video') {
      if (window.RSDLightbox) return window.RSDLightbox.playableVideo(m.src, m.poster, title);
      var video = el('video');
      video.controls = true;
      video.playsInline = true;
      video.preload = 'none';
      if (m.poster) video.poster = m.poster;
      video.src = m.src;
      return video;
    }
    if (m.type === 'image') {
      var fig = el('figure');
      var link = el('a', 'work-dialog__zoom');
      link.href = m.src;
      link.dataset.lightbox = 'image';
      link.dataset.caption = m.caption || '';
      link.setAttribute('aria-label', 'View larger: ' + (m.caption || m.alt));
      var img = el('img');
      img.src = m.src;
      img.alt = m.alt;
      link.appendChild(img);
      fig.appendChild(link);
      if (m.caption) fig.appendChild(el('figcaption', '', m.caption));
      return fig;
    }
    var box = el('div', 'work-dialog__missing', 'Image coming soon: ' + m.name);
    box.setAttribute('role', 'img');
    box.setAttribute('aria-label', m.alt);
    return box;
  }

  function clearMedia() {
    var holder = dialog.querySelector('.work-dialog__media');
    holder.querySelectorAll('video').forEach(function (v) {
      v.pause();
      v.removeAttribute('src');
      v.load();
    });
    holder.textContent = '';
  }

  function visibleSlugs() {
    return cards.filter(function (c) { return !c.hidden; }).map(function (c) { return c.id; });
  }

  function render(slug) {
    var item = data[slug];
    var list = visibleSlugs();
    current = slug;

    dialog.querySelector('.work-dialog__title').textContent = item.title;
    dialog.querySelector('.work-dialog__client').textContent = item.client;
    dialog.querySelector('.work-dialog__desc').innerHTML = item.desc; // authored by the site owner

    var tags = dialog.querySelector('.work-dialog__tags');
    tags.textContent = '';
    item.tags.forEach(function (t) { tags.appendChild(el('span', 'work-tag', t)); });

    clearMedia();
    var holder = dialog.querySelector('.work-dialog__media');
    item.media.forEach(function (m) { holder.appendChild(mediaNode(m, item.title)); });

    var caseWrap = dialog.querySelector('.work-dialog__case');
    var caseLink = caseWrap.querySelector('a');
    caseWrap.hidden = !item['case'];
    if (item['case']) {
      caseLink.href = item['case'].url;
      caseLink.dataset['case'] = item['case'].key;
      caseLink.textContent = 'See the full ' + item['case'].short + ' project →';
    }

    dialog.querySelector('.work-dialog__count').textContent = (list.indexOf(slug) + 1) + ' / ' + list.length;
    dialog.scrollTop = 0;
  }

  function open(slug) {
    if (!Object.prototype.hasOwnProperty.call(data, slug)) return;
    var card = document.getElementById(slug);
    if (card.hidden) {
      applyFilter('all');
      setUrl('all');
    }
    opener = card.querySelector('.work-card__link');
    render(slug);
    if (!dialog.open) dialog.showModal();
    setUrl(undefined, slug);
    track('work_open', { slug: slug });
  }

  function step(direction) {
    var list = visibleSlugs();
    var next = list[(list.indexOf(current) + direction + list.length) % list.length];
    opener = document.getElementById(next).querySelector('.work-card__link');
    render(next);
    setUrl(undefined, next);
    track('work_open', { slug: next });
  }

  dialog.addEventListener('close', function () {
    clearMedia();
    current = null;
    setUrl(undefined, '');
    if (opener) opener.focus();
  });

  cards.forEach(function (card) {
    card.querySelector('.work-card__link').addEventListener('click', function (e) {
      // Leave modified clicks (open in new tab, etc.) to the browser.
      if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      e.preventDefault();
      open(card.id);
    });
  });

  dialog.querySelector('[data-action="prev"]').addEventListener('click', function () { step(-1); });
  dialog.querySelector('[data-action="next"]').addEventListener('click', function () { step(1); });
  dialog.querySelector('[data-action="close"]').addEventListener('click', function () { dialog.close(); });

  // On the document, not the dialog: after opening from a shared link, focus can sit on <body>.
  document.addEventListener('keydown', function (e) {
    if (!dialog.open || e.altKey || e.ctrlKey || e.metaKey) return;
    if (window.RSDLightbox && window.RSDLightbox.isOpen()) return; // the viewer on top has its own arrows
    if (e.target.tagName === 'VIDEO') return; // arrows seek the video
    if (e.key === 'ArrowLeft') { e.preventDefault(); step(-1); }
    if (e.key === 'ArrowRight') { e.preventDefault(); step(1); }
  });

  // Backdrop click closes. Require the press to start there too, so a drag doesn't close it.
  var pressedBackdrop = false;
  dialog.addEventListener('pointerdown', function (e) { pressedBackdrop = e.target === dialog; });
  dialog.addEventListener('click', function (e) {
    if (pressedBackdrop && e.target === dialog) dialog.close();
  });

  document.addEventListener('click', function (e) {
    var link = e.target.closest('a[data-from]');
    if (link) track('case_study_click', { key: link.dataset['case'], from: link.dataset.from });
  });

  /* ---------- shared links ---------- */

  function syncToHash() {
    var slug = decodeURIComponent(window.location.hash.slice(1));
    if (slug && Object.prototype.hasOwnProperty.call(data, slug)) {
      if (slug !== current) open(slug);
    } else if (dialog.open) {
      dialog.close();
    }
  }

  window.addEventListener('hashchange', syncToHash);
  syncToHash();
})();
