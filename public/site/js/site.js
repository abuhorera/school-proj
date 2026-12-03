/* IDPS Bachhol — site interactions (no dependencies) */
(function () {
  'use strict';
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* Preloader */
  window.addEventListener('load', () => { const p = $('.preloader'); if (p) setTimeout(() => p.classList.add('done'), 250); });
  setTimeout(() => { const p = $('.preloader'); if (p) p.classList.add('done'); }, 3000);

  /* Sticky header + back to top progress */
  const header = $('.header'), toTop = $('.to-top'), ring = toTop && $('circle', toTop);
  const onScroll = () => {
    const y = window.scrollY;
    header && header.classList.toggle('scrolled', y > 40);
    if (toTop) {
      toTop.classList.toggle('show', y > 500);
      const h = document.documentElement.scrollHeight - innerHeight;
      if (ring) ring.style.strokeDashoffset = 151 - (151 * (h > 0 ? y / h : 0));
    }
  };
  addEventListener('scroll', onScroll, { passive: true }); onScroll();
  toTop && toTop.addEventListener('click', () => scrollTo({ top: 0, behavior: 'smooth' }));

  /* Mobile drawer */
  const openDrawer = () => document.body.classList.add('drawer-open');
  const closeDrawer = () => document.body.classList.remove('drawer-open');
  $$('[data-drawer-open]').forEach(b => b.addEventListener('click', openDrawer));
  $$('[data-drawer-close]').forEach(b => b.addEventListener('click', closeDrawer));
  addEventListener('keydown', e => { if (e.key === 'Escape') { closeDrawer(); closeLightbox(); } });
  $$('.m-nav > li').forEach(li => {
    const btn = $('button.m-link', li), sub = $('.m-sub', li);
    if (!btn || !sub) return;
    btn.addEventListener('click', () => {
      const open = li.classList.toggle('open');
      sub.style.maxHeight = open ? sub.scrollHeight + 'px' : 0;
    });
  });
  $$('.m-sub a').forEach(a => a.addEventListener('click', closeDrawer));

  /* Scroll reveal */
  const reveals = $$('[data-reveal]');
  if ('IntersectionObserver' in window && !reduce) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach(en => { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    reveals.forEach(el => io.observe(el));
  } else reveals.forEach(el => el.classList.add('in'));

  /* Counters (numeric values only; placeholder text is left alone) */
  const counters = $$('[data-count]');
  const runCounter = el => {
    const target = parseFloat(el.dataset.count);
    if (isNaN(target)) return;
    const dur = 1800, start = performance.now();
    const step = now => {
      const p = Math.min((now - start) / dur, 1), eased = 1 - Math.pow(1 - p, 3);
      el.textContent = Math.round(target * eased).toLocaleString('en-IN');
      if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  };
  if ('IntersectionObserver' in window) {
    const co = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { runCounter(e.target); co.unobserve(e.target); } }), { threshold: .5 });
    counters.forEach(c => co.observe(c));
  }

  /* Hero slider */
  const hero = $('.hero');
  if (hero) {
    const slides = $$('.slide', hero), dotsWrap = $('.hero-dots', hero), bar = $('.hero-progress', hero);
    const DURATION = 6500; let i = 0, timer, t0;
    slides.forEach((_, n) => {
      const b = document.createElement('button');
      b.setAttribute('aria-label', 'Go to slide ' + (n + 1));
      b.addEventListener('click', () => go(n));
      dotsWrap && dotsWrap.appendChild(b);
    });
    const dots = dotsWrap ? $$('button', dotsWrap) : [];
    const animateBar = () => {
      if (!bar) return;
      const tick = now => {
        const p = Math.min((now - t0) / DURATION, 1);
        bar.style.width = (p * 100) + '%';
        if (p < 1 && !hero.dataset.paused) bar._raf = requestAnimationFrame(tick);
      };
      cancelAnimationFrame(bar._raf); bar._raf = requestAnimationFrame(tick);
    };
    function go(n) {
      slides[i].classList.remove('active'); dots[i] && dots[i].classList.remove('active');
      i = (n + slides.length) % slides.length;
      slides[i].classList.add('active'); dots[i] && dots[i].classList.add('active');
      restart();
    }
    function restart() {
      clearTimeout(timer); t0 = performance.now(); animateBar();
      if (slides.length > 1 && !reduce) timer = setTimeout(() => go(i + 1), DURATION);
    }
    $('[data-hero-prev]', hero)?.addEventListener('click', () => go(i - 1));
    $('[data-hero-next]', hero)?.addEventListener('click', () => go(i + 1));
    let sx = null;
    hero.addEventListener('touchstart', e => sx = e.touches[0].clientX, { passive: true });
    hero.addEventListener('touchend', e => { if (sx === null) return; const dx = e.changedTouches[0].clientX - sx; if (Math.abs(dx) > 50) go(i + (dx < 0 ? 1 : -1)); sx = null; });
    dots[0] && dots[0].classList.add('active');
    restart();
    // parallax shapes
    if (!reduce) hero.addEventListener('mousemove', e => {
      const r = hero.getBoundingClientRect(), x = (e.clientX - r.width / 2) / r.width, y = (e.clientY - r.height / 2) / r.height;
      $$('.hero-shape', hero).forEach((s, k) => s.style.translate = `${x * (k + 1) * 24}px ${y * (k + 1) * 24}px`);
    });
  }

  /* Horizontal scrollers */
  $$('[data-hscroll]').forEach(wrap => {
    const track = $('.hscroll', wrap);
    const by = () => track.firstElementChild ? track.firstElementChild.getBoundingClientRect().width + 24 : 300;
    $('[data-prev]', wrap)?.addEventListener('click', () => track.scrollBy({ left: -by() }));
    $('[data-next]', wrap)?.addEventListener('click', () => {
      if (track.scrollLeft + track.clientWidth >= track.scrollWidth - 5) track.scrollTo({ left: 0 });
      else track.scrollBy({ left: by() });
    });
  });

  /* Testimonials carousel */
  $$('.testi').forEach(t => {
    const track = $('.testi-track', t), slides = $$('.testi-slide', t), dotsWrap = $('.testi-dots', t);
    if (!slides.length) return;
    let i = 0, timer;
    slides.forEach((_, n) => { const b = document.createElement('button'); b.setAttribute('aria-label', 'Testimonial ' + (n + 1)); b.onclick = () => go(n); dotsWrap.appendChild(b); });
    const dots = $$('button', dotsWrap);
    function go(n) { i = (n + slides.length) % slides.length; track.style.transform = `translateX(-${i * 100}%)`; dots.forEach((d, k) => d.classList.toggle('active', k === i)); auto(); }
    function auto() { clearTimeout(timer); if (!reduce) timer = setTimeout(() => go(i + 1), 6000); }
    t.addEventListener('mouseenter', () => clearTimeout(timer)); t.addEventListener('mouseleave', auto);
    let sx = null;
    t.addEventListener('touchstart', e => sx = e.touches[0].clientX, { passive: true });
    t.addEventListener('touchend', e => { if (sx === null) return; const dx = e.changedTouches[0].clientX - sx; if (Math.abs(dx) > 40) go(i + (dx < 0 ? 1 : -1)); sx = null; });
    go(0);
  });

  /* Gallery filters */
  $$('[data-filter-group]').forEach(group => {
    const target = $(group.dataset.filterGroup);
    $$('button', group).forEach(btn => btn.addEventListener('click', () => {
      $$('button', group).forEach(b => b.classList.toggle('active', b === btn));
      const f = btn.dataset.filter;
      $$('.g-item', target).forEach(it => {
        const show = f === 'all' || it.dataset.cat === f;
        it.classList.toggle('hide', !show);
        if (show && !reduce) it.animate([{ opacity: 0, transform: 'scale(.92)' }, { opacity: 1, transform: 'none' }], { duration: 450, easing: 'ease-out' });
      });
    }));
  });

  /* Lightbox (images + YouTube) */
  const lb = $('.lightbox');
  let lbItems = [], lbIndex = 0;
  function renderLb() {
    const it = lbItems[lbIndex], fig = $('figure', lb);
    if (it.dataset.youtube) {
      fig.innerHTML = `<iframe src="https://www.youtube-nocookie.com/embed/${encodeURIComponent(it.dataset.youtube)}?autoplay=1" allow="autoplay; encrypted-media" allowfullscreen title="Video"></iframe><figcaption></figcaption>`;
    } else {
      fig.innerHTML = '<img alt=""><figcaption></figcaption>';
      $('img', fig).src = it.getAttribute('href');
      $('img', fig).alt = it.dataset.title || '';
    }
    $('figcaption', fig).textContent = it.dataset.title || '';
  }
  function openLightbox(items, idx) { if (!lb) return; lbItems = items; lbIndex = idx; renderLb(); lb.classList.add('open'); document.body.style.overflow = 'hidden'; }
  function closeLightbox() { if (!lb || !lb.classList.contains('open')) return; lb.classList.remove('open'); document.body.style.overflow = ''; setTimeout(() => $('figure', lb).innerHTML = '', 350); }
  window.closeLightbox = closeLightbox;
  $$('[data-lightbox]').forEach(el => el.addEventListener('click', e => {
    if (el.dataset.youtube === '') return; // no video configured yet
    e.preventDefault();
    const group = $$(`[data-lightbox="${el.dataset.lightbox}"]`).filter(x => !x.classList.contains('hide') && x.dataset.youtube !== '');
    openLightbox(group, group.indexOf(el));
  }));
  if (lb) {
    $('.lb-close', lb).onclick = closeLightbox;
    $('.lb-prev', lb).onclick = () => { lbIndex = (lbIndex - 1 + lbItems.length) % lbItems.length; renderLb(); };
    $('.lb-next', lb).onclick = () => { lbIndex = (lbIndex + 1) % lbItems.length; renderLb(); };
    lb.addEventListener('click', e => { if (e.target === lb) closeLightbox(); });
    addEventListener('keydown', e => { if (!lb.classList.contains('open')) return; if (e.key === 'ArrowRight') $('.lb-next', lb).click(); if (e.key === 'ArrowLeft') $('.lb-prev', lb).click(); });
  }

  /* Tabs */
  $$('[data-tabs]').forEach(tabs => {
    const btns = $$('[data-tab]', tabs), panes = $$('.tab-pane', tabs);
    const show = id => { btns.forEach(b => b.classList.toggle('active', b.dataset.tab === id)); panes.forEach(p => p.classList.toggle('active', p.id === id)); };
    btns.forEach(b => b.addEventListener('click', () => show(b.dataset.tab)));
    const fromHash = () => {
      const h = location.hash.slice(1);
      if (panes.some(p => p.id === h)) { show(h); setTimeout(() => tabs.scrollIntoView({ behavior: 'smooth' }), 50); }
    };
    addEventListener('hashchange', fromHash); fromHash();
  });

  /* Accordion */
  $$('.acc-item').forEach(item => {
    const btn = $('.acc-btn', item), body = $('.acc-body', item);
    btn.addEventListener('click', () => {
      const open = item.classList.toggle('open');
      btn.setAttribute('aria-expanded', open);
      body.style.maxHeight = open ? body.scrollHeight + 'px' : 0;
    });
    if (item.classList.contains('open')) body.style.maxHeight = body.scrollHeight + 'px';
  });

  /* In-page sub-nav scrollspy */
  const subnav = $('.subnav');
  if (subnav && 'IntersectionObserver' in window) {
    const links = $$('a[href^="#"]', subnav);
    const map = new Map(links.map(a => [a.getAttribute('href').slice(1), a]));
    const so = new IntersectionObserver(es => es.forEach(e => {
      if (e.isIntersecting) {
        links.forEach(l => l.classList.remove('active'));
        const a = map.get(e.target.id);
        if (a) { a.classList.add('active'); a.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' }); }
      }
    }), { rootMargin: '-45% 0px -50% 0px' });
    map.forEach((_, id) => { const s = document.getElementById(id); s && so.observe(s); });
  }

  /* Disclosure side-nav scrollspy */
  const dnav = $('.disc-nav');
  if (dnav && 'IntersectionObserver' in window) {
    const links = $$('a', dnav);
    const io2 = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) links.forEach(l => l.classList.toggle('active', l.getAttribute('href') === '#' + e.target.id)); }), { rootMargin: '-40% 0px -55% 0px' });
    links.forEach(l => { const s = $(l.getAttribute('href')); s && io2.observe(s); });
  }

  /* Forms: light client validation + submit state */
  $$('form[data-validate]').forEach(form => {
    form.addEventListener('submit', e => {
      let ok = true;
      $$('[required]', form).forEach(inp => {
        const f = inp.closest('.field'); const bad = !inp.value.trim() || (inp.type === 'email' && inp.value && !/^\S+@\S+\.\S+$/.test(inp.value));
        if (f) f.classList.toggle('invalid', bad);
        if (bad) ok = false;
      });
      const tel = $('input[type="tel"]', form);
      if (tel && tel.value && !/^[0-9+\-\s()]{7,20}$/.test(tel.value)) { tel.closest('.field').classList.add('invalid'); ok = false; }
      if (!ok) { e.preventDefault(); const first = $('.field.invalid input, .field.invalid select', form); first && first.focus(); return; }
      const btn = $('button[type="submit"]', form);
      if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Sending…'; }
    });
    $$('input, select, textarea', form).forEach(inp => inp.addEventListener('input', () => inp.closest('.field')?.classList.remove('invalid')));
  });

  /* After a server-side validation error, bring the first invalid field into view */
  const firstBad = $('.field.invalid');
  if (firstBad) setTimeout(() => { firstBad.scrollIntoView({ block: 'center' }); $('input, select, textarea', firstBad)?.focus({ preventScroll: true }); }, 400);

  /* Footer year */
  $$('[data-year]').forEach(el => el.textContent = new Date().getFullYear());
})();
