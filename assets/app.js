(function () {
  var d = document, root = d.documentElement;
  var $ = function (s, c) { return (c || d).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); };

  var L = (document.documentElement.lang || 'az').slice(0, 2);
  var T = {
    az: { copied: 'Kopyalandı', sel: 'Mətni seçib kopyalayın', link: 'Link kopyalandı', name: 'Adınızı yazın', hi: 'Salam Xəlil! Mən ', biz: 'Biznes: ', want: 'Maraqlandığım: ', budget: 'Büdcə: ', phone: 'Telefon: ', msg: 'Mesaj kopyalandı' },
    en: { copied: 'Copied', sel: 'Select the text and copy it', link: 'Link copied', name: 'Please enter your name', hi: 'Hi Khalil! I am ', biz: 'Business: ', want: 'Interested in: ', budget: 'Budget: ', phone: 'Phone: ', msg: 'Message copied' },
    ru: { copied: 'Скопировано', sel: 'Выделите текст и скопируйте', link: 'Ссылка скопирована', name: 'Укажите ваше имя', hi: 'Здравствуйте, Халил! Меня зовут ', biz: 'Бизнес: ', want: 'Интересует: ', budget: 'Бюджет: ', phone: 'Телефон: ', msg: 'Сообщение скопировано' },
    tr: { copied: 'Kopyalandı', sel: 'Metni seçip kopyalayın', link: 'Bağlantı kopyalandı', name: 'Lütfen adınızı yazın', hi: 'Merhaba Khalil! Ben ', biz: 'İşletme: ', want: 'İlgilendiğim: ', budget: 'Bütçe: ', phone: 'Telefon: ', msg: 'Mesaj kopyalandı' },
    de: { copied: 'Kopiert', sel: 'Text markieren und kopieren', link: 'Link kopiert', name: 'Bitte geben Sie Ihren Namen ein', hi: 'Hallo Khalil! Ich bin ', biz: 'Unternehmen: ', want: 'Interesse an: ', budget: 'Budget: ', phone: 'Telefon: ', msg: 'Nachricht kopiert' }
  }[L] || null;
  if (!T) T = { copied: 'Kopyalandı', sel: 'Mətni seçib kopyalayın', link: 'Link kopyalandı', name: 'Adınızı yazın', hi: 'Salam Xəlil! Mən ', biz: 'Biznes: ', want: 'Maraqlandığım: ', budget: 'Büdcə: ', phone: 'Telefon: ', msg: 'Mesaj kopyalandı' };
  // theme toggle (kept per visitor)
  function stored() { try { return localStorage.getItem('xb-theme'); } catch (e) { return null; } }
  root.removeAttribute('data-theme');
  $$('[data-theme-toggle]').forEach(function (b) {
    b.addEventListener('click', function () {
      var cur = root.getAttribute('data-theme') || 'light';
      var nx = cur === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', nx);
      try { localStorage.setItem('xb-theme', nx); } catch (e) {}
    });
  });

  // mobile drawer
  var drawer = $('#drawer');
  var opener = $('[data-menu-open]');
  function closeDrawer() { if (!drawer || drawer.hidden) return; drawer.hidden = true; d.body.style.overflow = ''; if (opener) { opener.setAttribute('aria-expanded', 'false'); opener.focus(); } }
  $$('[data-menu-open]').forEach(function (b) { b.addEventListener('click', function () { drawer.hidden = false; d.body.style.overflow = 'hidden'; b.setAttribute('aria-expanded', 'true'); var c = $('[data-menu-close]', drawer); if (c) c.focus(); }); });
  $$('[data-menu-close]').forEach(function (b) { b.addEventListener('click', closeDrawer); });
  d.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeDrawer(); });

  // toast
  var toastEl;
  function toast(msg) {
    if (!toastEl) { toastEl = d.createElement('div'); toastEl.className = 'toast'; toastEl.setAttribute('role', 'status'); d.body.appendChild(toastEl); }
    toastEl.textContent = msg; toastEl.classList.add('show');
    clearTimeout(toastEl._t); toastEl._t = setTimeout(function () { toastEl.classList.remove('show'); }, 2200);
  }
  function copy(text, okMsg) {
    try {
      navigator.clipboard.writeText(text).then(function () { toast(okMsg || T.copied); }, function () { toast(T.sel); });
    } catch (e) { toast(T.sel); }
  }
  $$('[data-copy]').forEach(function (b) { b.addEventListener('click', function () { copy(b.getAttribute('data-copy')); }); });
  $$('[data-copy-url]').forEach(function (b) { b.addEventListener('click', function () { copy(b.getAttribute('data-copy-url'), T.link); }); });

  // filters (blog, portfolio, lessons)
  // "acar soz" yazanda da "Açar söz" tapılsın
  function norm(x) { return String(x).replace(/[İIı]/g, 'i').toLowerCase().replace(/ə/g, 'e').normalize('NFD').replace(/[\u0300-\u036f]/g, ''); }
  $$('[data-filter-group]').forEach(function (g) {
    var target = $(g.getAttribute('data-filter-group'));
    var items = $$('[data-cat]', target);
    var search = $('input[type=search]', g);
    var empty = $('[data-empty]', target.parentNode);
    var cat = 'all';
    items.forEach(function (it) { it._n = norm(it.textContent); });
    function apply() {
      var q = norm(search && search.value || '').trim().split(/\s+/), shown = 0;
      items.forEach(function (it) {
        var ok = (cat === 'all' || it.getAttribute('data-cat') === cat) && q.every(function (w) { return !w || it._n.indexOf(w) > -1; });
        it.hidden = !ok; if (ok) shown++;
      });
      if (empty) empty.hidden = shown > 0;
    }
    $$('.chip', g).forEach(function (c) {
      c.addEventListener('click', function () {
        $$('.chip', g).forEach(function (x) { x.setAttribute('aria-pressed', 'false'); });
        c.setAttribute('aria-pressed', 'true'); cat = c.getAttribute('data-val'); apply();
      });
    });
    if (search) search.addEventListener('input', apply);
  });

  // calculator
  var calc = $('#calc');
  if (calc) {
    var nf = function (n, dgt) { var s = (+n).toFixed(dgt || 0).split('.'); s[0] = s[0].replace(/\B(?=(\d{3})+(?!\d))/g, ' '); return s.join(','); };
    var run = function () {
      var b = +$('#c-b').value, cpl = +$('#c-cpl').value, cr = +$('#c-cr').value, ch = +$('#c-ch').value;
      $('#o-b').textContent = nf(b) + ' ₼'; $('#o-cpl').textContent = nf(cpl, 1) + ' ₼'; $('#o-cr').textContent = cr + '%'; $('#o-ch').textContent = nf(ch) + ' ₼';
      var leads = b / cpl, sales = leads * cr / 100, rev = sales * ch;
      $('#r-l').textContent = nf(Math.round(leads)); $('#r-s').textContent = nf(Math.round(sales));
      $('#r-r').textContent = nf(Math.round(rev)) + ' ₼'; $('#r-o').textContent = nf(rev / b, 1) + 'x';
    };
    $$('input', calc).forEach(function (i) { i.addEventListener('input', run); }); run();
  }

  // contact form -> ready WhatsApp message
  var fm = $('#contact-form');
  if (fm) {
    fm.addEventListener('submit', function (e) {
      e.preventDefault();
      var name = $('#f-name'), phone = $('#f-phone');
      if (!name.value.trim()) { name.focus(); name.setCustomValidity(T.name); name.reportValidity(); name.setCustomValidity(''); return; }
      var msg = T.hi + name.value.trim() + '.' +
        ($('#f-biz').value.trim() ? '\n' + T.biz + $('#f-biz').value.trim() : '') +
        '\n' + T.want + $('#f-svc').value +
        ($('#f-budget').value ? '\n' + T.budget + $('#f-budget').value : '') +
        (phone.value.trim() ? '\n' + T.phone + phone.value.trim() : '') +
        ($('#f-msg').value.trim() ? '\n\n' + $('#f-msg').value.trim() : '');
      var out = $('#f-out'); out.hidden = false;
      $('pre', out).textContent = msg;
      $('#f-wa').href = 'https://wa.me/' + fm.getAttribute('data-wa') + '?text=' + encodeURIComponent(msg);
      $('#f-copy').onclick = function () { copy(msg, T.msg); };
      out.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });
  }

  // scroll progress (whole page) + toc highlight + header state
  var bar = d.createElement('div'); bar.className = 'progress'; bar.setAttribute('aria-hidden','true'); d.body.appendChild(bar);
  var top = $('.top'), waf = $('.wa-float'), foot = $('.site-foot');
  var links = $$('.toc a'), heads = links.map(function (a) { return d.getElementById(a.getAttribute('href').slice(1)); });
  var art = $('.prose[data-article]');
  var me = $('.arch img');
  var ticking = false;
  function onScroll() {
    ticking = false;
    var y = scrollY, H = d.documentElement.scrollHeight - innerHeight;
    if (art) { var r = art.getBoundingClientRect(), h = r.height - innerHeight; bar.style.transform = 'scaleX(' + Math.max(0, Math.min(1, -r.top / (h > 0 ? h : 1))) + ')'; }
    else bar.style.transform = 'scaleX(' + (H > 0 ? y / H : 0) + ')';
    if (top) top.classList.toggle('scrolled', y > 8);
    if (waf) waf.classList.toggle('hide', y < 420 || (foot && foot.getBoundingClientRect().top < innerHeight - 40));
    if (links.length) { var cur = -1; heads.forEach(function (h2, i) { if (h2 && h2.getBoundingClientRect().top < 150) cur = i; }); links.forEach(function (a, i) { a.classList.toggle('on', i === cur); }); }
    if (me && y < innerHeight * 1.2) me.style.setProperty('--py', (y * 0.08).toFixed(1) + 'px');
  }
  addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } }, { passive: true });
  onScroll();

  var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  var hasIO = 'IntersectionObserver' in window;

  // reveal on scroll
  var rv = $$('[data-reveal]');
  if (hasIO && !reduce) {
    var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }); }, { rootMargin: '0px 0px -10% 0px' });
    rv.forEach(function (el) { io.observe(el); });
  } else rv.forEach(function (el) { el.classList.add('in'); });

  // count-up numbers
  var nums = $$('[data-count]');
  function countUp(el) {
    var to = +el.getAttribute('data-count'), t0 = null, dur = 1400;
    function step(t) { if (!t0) t0 = t; var p = Math.min(1, (t - t0) / dur); el.textContent = String(Math.round(to * (1 - Math.pow(1 - p, 3)))).replace(/\B(?=(\d{3})+(?!\d))/g, '\u00a0'); if (p < 1) requestAnimationFrame(step); }
    requestAnimationFrame(step);
  }
  var heroNums = $$('.receipt [data-count]');
  if (!reduce) { heroNums.forEach(function (n) { n.textContent = '0'; }); setTimeout(function () { heroNums.forEach(countUp); }, 900); }
  nums = nums.filter(function (n) { return heroNums.indexOf(n) < 0; });
  if (hasIO && !reduce) {
    var io2 = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { countUp(e.target); io2.unobserve(e.target); } }); }, { threshold: .6 });
    nums.forEach(function (n) { n.textContent = '0'; io2.observe(n); });
  }

  // funnel story: active step switches phone screen
  var fsteps = $$('.fstep'), screens = $$('.stick .screen');
  fsteps.forEach(function (st, i) {
    if (!screens[i]) return;
    var mp = d.createElement('div'); mp.className = 'mini-phone'; mp.setAttribute('aria-hidden', 'true');
    var cl = screens[i].cloneNode(true); cl.classList.add('on'); $$('img', cl).forEach(function (im) { im.loading = 'lazy'; });
    mp.appendChild(cl); st.insertBefore(mp, st.firstChild);
  });
  if (fsteps.length && screens.length) {
    function setStep(i) { fsteps.forEach(function (s, k) { s.classList.toggle('on', k === i); }); screens.forEach(function (s, k) { s.classList.toggle('on', k === i); }); }
    setStep(0);
    if (hasIO) {
      var io3 = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) setStep(fsteps.indexOf(e.target)); }); }, { rootMargin: '-45% 0px -45% 0px' });
      fsteps.forEach(function (s) { io3.observe(s); });
    }
  }

  // analytics events -> GTM dataLayer
  window.dataLayer = window.dataLayer || [];
  d.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href]'); if (!a) return;
    var h = a.getAttribute('href') || '', ev = null;
    if (h.indexOf('wa.me') > -1) ev = 'whatsapp_click';
    else if (h.indexOf('tel:') === 0) ev = 'phone_click';
    else if (h.indexOf('mailto:') === 0) ev = 'email_click';
    else if (/instagram\.com|linkedin\.com|youtube\.com|tiktok\.com/.test(h)) ev = 'social_click';
    if (ev) dataLayer.push({ event: ev, link_url: h, link_text: (a.textContent || '').trim().slice(0, 80), page_path: location.pathname });
  });
  var cf = $('#contact-form');
  if (cf) cf.addEventListener('submit', function () { dataLayer.push({ event: 'generate_lead', form_id: 'contact-form', page_path: location.pathname }); });

  // dərs yolları: keçilən dərslər (yalnız bu brauzerdə)
  (function () {
    var KEY = 'xb-done';
    function get() { try { return JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (e) { return []; } }
    function put(a) { try { localStorage.setItem(KEY, JSON.stringify(a)); } catch (e) {} }
    function paint() {
      var done = get();
      $$('[data-slug]').forEach(function (a) { a.classList.toggle('done', done.indexOf(a.getAttribute('data-slug')) > -1); });
      $$('.lesson-row').forEach(function (r) { var sl = (r.getAttribute('href') || '').split('/').pop(); r.classList.toggle('done', done.indexOf(sl) > -1); });
      $$('[data-done]').forEach(function (b) { b.setAttribute('aria-pressed', done.indexOf(b.getAttribute('data-done')) > -1 ? 'true' : 'false'); });
      $$('.lpath').forEach(function (t) {
        var links = $$('.tr-list [data-slug]', t), c = 0, next = null;
        links.forEach(function (a) { if (done.indexOf(a.getAttribute('data-slug')) > -1) c++; else if (!next) next = a; });
        var pr = $('[data-prog]', t); if (pr) pr.textContent = c;
        var bar = $('.tr-bar i', t); if (bar) bar.style.setProperty('--p', Math.round(c / (links.length || 1) * 100) + '%');
        var go = $('[data-go]', t);
        if (go) { if (c === links.length && links.length) { go.textContent = { en: 'Path completed ✓', ru: 'Путь пройден ✓', tr: 'Yol tamamlandı ✓', de: 'Pfad abgeschlossen ✓' }[L] || 'Yol tamamlandı ✓'; go.setAttribute('href', links[0].getAttribute('href')); }
          else if (c > 0 && next) { go.textContent = { en: 'Continue', ru: 'Продолжить', tr: 'Devam et', de: 'Weiter' }[L] || 'Davam et'; go.setAttribute('href', next.getAttribute('href')); } }
      });
    }
    $$('[data-done]').forEach(function (b) {
      b.addEventListener('click', function () {
        var sl = b.getAttribute('data-done'), done = get(), i = done.indexOf(sl);
        if (i > -1) done.splice(i, 1); else done.push(sl);
        put(done); paint();
        if (i < 0 && window.dataLayer) dataLayer.push({ event: 'lesson_done', lesson: sl });
      });
    });
    paint();
  })();
})();
