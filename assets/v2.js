(function () {
  var d = document;
  var $ = function (s, c) { return (c || d).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); };
  var BASE = (d.querySelector('link[rel=stylesheet][href*="v2.css"]') || {}).getAttribute ? d.querySelector('link[rel=stylesheet][href*="v2.css"]').getAttribute('href').split('assets/')[0] : '';
  var WA = 'https://wa.me/994508756917?text=';
  function track(ev, o) { try { (window.dataLayer = window.dataLayer || []).push(Object.assign({ event: ev }, o || {})); } catch (e) {} }
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

  // header
  var hdr = $('.hdr');
  function onScroll() { if (hdr) hdr.classList.toggle('scrolled', scrollY > 8); }
  addEventListener('scroll', onScroll, { passive: true }); onScroll();

  // mega menu
  $$('.nav .dd').forEach(function (dd) {
    var b = $('button', dd), t;
    function set(o) { dd.classList.toggle('open', o); b.setAttribute('aria-expanded', o ? 'true' : 'false'); }
    b.addEventListener('click', function () { set(!dd.classList.contains('open')); });
    dd.addEventListener('mouseenter', function () { clearTimeout(t); set(true); });
    dd.addEventListener('mouseleave', function () { t = setTimeout(function () { set(false); }, 150); });
    d.addEventListener('keydown', function (e) { if (e.key === 'Escape') set(false); });
    d.addEventListener('click', function (e) { if (!dd.contains(e.target)) set(false); });
  });

  // drawer
  var dr = $('#drawer');
  $$('[data-menu]').forEach(function (b) { b.addEventListener('click', function () { dr.hidden = false; d.body.style.overflow = 'hidden'; b.setAttribute('aria-expanded', 'true'); }); });
  function closeDr() { if (dr) { dr.hidden = true; d.body.style.overflow = ''; } }
  $$('[data-menu-close]').forEach(function (b) { b.addEventListener('click', closeDr); });

  // reveal
  var rv = $$('[data-rv]');
  if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }); }, { rootMargin: '0px 0px -8% 0px' });
    rv.forEach(function (el, i) { el.style.transitionDelay = (i % 4) * 60 + 'ms'; io.observe(el); });
  } else rv.forEach(function (el) { el.classList.add('in'); });

  // dialogs
  function open(dl) { closeDr(); if (dl.showModal) dl.showModal(); else dl.setAttribute('open', ''); }
  $$('dialog.md').forEach(function (dl) {
    $$('[data-close]', dl).forEach(function (b) { b.addEventListener('click', function () { dl.close(); }); });
    dl.addEventListener('click', function (e) { if (e.target === dl) dl.close(); });
  });

  // ---------- search ----------
  var sd = $('#dlg-search'), idx = null;
  function norm(s) { return (s || '').toLowerCase().replace(/[əƏ]/g, 'e').replace(/ı/g, 'i').replace(/İ/g, 'i').replace(/[öÖ]/g, 'o').replace(/[üÜ]/g, 'u').replace(/[şŞ]/g, 's').replace(/[çÇ]/g, 'c').replace(/[ğĞ]/g, 'g'); }
  function loadIdx() { if (idx) return Promise.resolve(idx); return fetch(BASE + 'assets/search.json').then(function (r) { return r.json(); }).then(function (j) { idx = j.map(function (x) { x.n = norm(x.t + ' ' + x.d + ' ' + x.k); x.nt = norm(x.t); return x; }); return idx; }); }
  function render(q) {
    var ul = $('.s-res', sd), words = norm(q).split(/\s+/).filter(Boolean);
    if (!words.length) { ul.innerHTML = '<li class="s-empty">Məsələn: “Meta reklam büdcəsi”, “SEO”, “Spark Ads”</li>'; return; }
    var res = idx.map(function (x) { var s = 0; for (var i = 0; i < words.length; i++) { var w = words[i]; if (x.nt.indexOf(w) > -1) s += 3; else if (x.n.indexOf(w) > -1) s += 1; else return null; } return [s, x]; }).filter(Boolean).sort(function (a, b) { return b[0] - a[0]; }).slice(0, 8);
    ul.innerHTML = res.length ? res.map(function (r, i) { var x = r[1]; return '<li><a href="' + BASE + x.u + '"' + (i === 0 ? ' class="on"' : '') + '><b><span class="ty">' + esc(x.ty) + '</span>' + esc(x.t) + '</b><small>' + esc(x.d) + '</small></a></li>'; }).join('') : '<li class="s-empty">Heç nə tapılmadı. Başqa söz yoxlayın.</li>';
  }
  function openSearch() { if (!sd) return; open(sd); var inp = $('input', sd); inp.value = ''; loadIdx().then(function () { render(''); }); setTimeout(function () { inp.focus(); }, 30); track('search_open'); }
  $$('[data-search]').forEach(function (b) { b.addEventListener('click', openSearch); });
  d.addEventListener('keydown', function (e) {
    if ((e.key === 'k' || e.key === 'K') && (e.metaKey || e.ctrlKey)) { e.preventDefault(); openSearch(); }
    else if (e.key === '/' && !/INPUT|TEXTAREA/.test((d.activeElement || {}).tagName || '')) { e.preventDefault(); openSearch(); }
  });
  if (sd) {
    var inp = $('input', sd), tm;
    inp.addEventListener('input', function () { loadIdx().then(function () { render(inp.value); }); clearTimeout(tm); tm = setTimeout(function () { if (inp.value.length > 2) track('site_search', { search_term: inp.value }); }, 800); });
    inp.addEventListener('keydown', function (e) {
      var as = $$('.s-res a', sd), i = as.findIndex(function (a) { return a.classList.contains('on'); });
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); if (!as.length) return; if (i > -1) as[i].classList.remove('on'); i = e.key === 'ArrowDown' ? Math.min(as.length - 1, i + 1) : Math.max(0, i - 1); as[i].classList.add('on'); as[i].scrollIntoView({ block: 'nearest' }); }
      else if (e.key === 'Enter' && i > -1) { e.preventDefault(); location.href = as[i].href; }
      else if (e.key === 'Escape') { e.preventDefault(); sd.close(); }
    });
  }

  // ---------- generic stepper ----------
  function stepper(dl, steps, finish) {
    var body = $('.md-b', dl), prev = $('[data-prev]', dl), next = $('[data-next]', dl), st = { i: 0, a: {} };
    function draw() {
      var s = steps[st.i];
      var prog = '<div class="prog">' + steps.map(function (_, k) { return '<i' + (k <= st.i ? ' class="on"' : '') + '></i>'; }).join('') + '</div>';
      var h = prog + '<p class="q">' + esc(s.q) + '</p>' + (s.sub ? '<p>' + esc(s.sub) + '</p>' : '');
      if (s.opts) h += '<div class="opts">' + s.opts.map(function (o, k) { var on = s.multi ? (st.a[s.id] || []).indexOf(o) > -1 : st.a[s.id] === o; return '<button type="button" class="opt" data-o="' + k + '" aria-pressed="' + on + '">' + esc(o) + '</button>'; }).join('') + '</div>';
      if (s.fields) h += s.fields.map(function (f) { return '<div class="fld"><label for="f-' + f.id + '">' + esc(f.l) + '</label>' + (f.area ? '<textarea id="f-' + f.id + '" rows="3"></textarea>' : '<input id="f-' + f.id + '" type="' + (f.type || 'text') + '" autocomplete="' + (f.ac || 'off') + '">') + '</div>'; }).join('');
      if (s.html) h += s.html(st.a);
      body.innerHTML = h;
      if (s.fields) s.fields.forEach(function (f) { var el = $('#f-' + f.id, body); el.value = st.a[f.id] || ''; el.addEventListener('input', function () { st.a[f.id] = el.value; }); });
      $$('.opt', body).forEach(function (b) { b.addEventListener('click', function () {
        var o = s.opts[+b.getAttribute('data-o')];
        if (s.multi) { var arr = st.a[s.id] || (st.a[s.id] = []), p = arr.indexOf(o); if (p > -1) arr.splice(p, 1); else arr.push(o); draw(); }
        else { st.a[s.id] = o; draw(); if (s.auto !== false && st.i < steps.length - 1) setTimeout(go, 180); }
      }); });
      prev.style.visibility = st.i ? 'visible' : 'hidden';
      next.textContent = s.cta || (st.i === steps.length - 1 ? 'Göndər' : 'Davam et');
      next.disabled = s.opts && !s.multi && !st.a[s.id] && s.req !== false;
    }
    function go() { var s = steps[st.i]; if (s.last) { finish(st.a, dl); return; } if (st.i < steps.length - 1) { st.i++; draw(); } }
    prev.addEventListener('click', function () { if (st.i) { st.i--; draw(); } });
    next.addEventListener('click', go);
    return { reset: function () { st.i = 0; st.a = {}; draw(); }, draw: draw, st: st };
  }

  // ---------- brief wizard ----------
  var bd = $('#dlg-brief');
  if (bd) {
    var BS = [
      { id: 'svc', q: 'Hansı xidmət lazımdır?', sub: 'Bir neçəsini seçə bilərsiniz.', multi: true, opts: ['Meta reklamı', 'Google Ads', 'TikTok reklamı', 'SMM', 'SEO', 'Veb sayt', 'AI marketinq', 'Hələ bilmirəm'] },
      { id: 'sec', q: 'Biznesiniz hansı sahədədir?', opts: ['Gözəllik', 'Təhsil', 'Turizm', 'Restoran və kafe', 'Tikinti', 'Onlayn mağaza', 'Avto xidmətlər', 'Digər'] },
      { id: 'goal', q: 'Əsas məqsədiniz nədir?', opts: ['Daha çox müraciət', 'Onlayn satış', 'Brendin tanınması', 'Satış sistemini qurmaq'] },
      { id: 'when', q: 'Nə vaxt başlamaq istəyirsiniz?', opts: ['Bu həftə', 'Bu ay', '1–3 ay ərzində', 'Hələlik məlumat toplayıram'] },
      { id: 'me', q: 'Sizi necə tanıyım?', sub: 'Bu məlumatlar yalnız WhatsApp mesajına əlavə olunur.', fields: [{ id: 'name', l: 'Adınız', ac: 'name' }, { id: 'biz', l: 'Biznesin adı və ya Instagram səhifəsi' }, { id: 'note', l: 'Qısa qeyd (istəyə görə)', area: true }], last: true, cta: 'WhatsApp-da göndər' }
    ];
    var bw = stepper(bd, BS, function (a, dl) {
      var lines = ['Salam Xəlil! Layihə üçün müraciət:', 'Xidmət: ' + ((a.svc || []).join(', ') || '-'), 'Sahə: ' + (a.sec || '-'), 'Məqsəd: ' + (a.goal || '-'), 'Başlama: ' + (a.when || '-')];
      if (a.name) lines.push('Ad: ' + a.name); if (a.biz) lines.push('Biznes: ' + a.biz); if (a.note) lines.push('Qeyd: ' + a.note);
      track('generate_lead', { method: 'brief_wizard', service: (a.svc || []).join(',') });
      window.open(WA + encodeURIComponent(lines.join('\n')), '_blank', 'noopener');
      dl.close();
    });
    $$('[data-brief]').forEach(function (b) { b.addEventListener('click', function () { bw.reset(); open(bd); track('brief_open'); }); });
  }

  // ---------- marketing test ----------
  var td = $('#dlg-test');
  if (td) {
    var Q = [
      ['Reklam hesablarınız (Meta, Google) biznesin adınadır?', 'Reklam hesablarını biznesin adına keçirin', 'dersler/meta-reklam-kabineti-acmaq'],
      ['Saytda və ya reklamda Pixel və konversiya ölçməsi qurulub?', 'Pixel və konversiya ölçməsini qurun', 'dersler/meta-pixel-nedir'],
      ['Ayda neçə müraciət gəldiyini və neçəsinin satışa çevrildiyini bilirsiniz?', 'Müraciət və satışı hər ay ölçün', 'dersler/ctr-cpc-cpm'],
      ['Bir müştərinin sizə neçəyə başa gəldiyini bilirsiniz?', 'Müştəri əldə etmə xərcini hesablayın', 'bloq/reklam-budcesi-nece-hesablanir'],
      ['Müraciətlərə 15 dəqiqə ərzində cavab verilir?', 'Müraciətlərə tez cavab üçün hazır cavablar qurun', 'bloq/lead-gelir-satis-yoxdur'],
      ['Müraciətlər CRM-də və ya cədvəldə qeyd olunur?', 'Müraciətləri CRM-də izləyin', 'bloq/lead-gelir-satis-yoxdur'],
      ['Google Biznes profiliniz var və müştəri rəyləri toplanır?', 'Google Biznes profilini qurun və rəy toplayın', 'bloq/google-xeriteye-biznes-elave-etmek'],
      ['Saytınız telefonda tez (3 saniyəyə qədər) açılır?', 'Saytın sürətini və mobil versiyasını yaxşılaşdırın', 'bloq/landing-page-nedir'],
      ['Ayda ən azı 8 dəfə kontent (post, Reels) paylaşırsınız?', 'Aylıq kontent planı qurun', 'bloq/smm-kontent-plani'],
      ['Reklamda müxtəlif kreativləri test edirsiniz?', 'Fərqli kreativləri test edin', 'dersler/meta-reklam-kreativi']
    ];
    var A = ['Bəli', 'Qismən', 'Xeyr'], PTS = { 'Bəli': 2, 'Qismən': 1, 'Xeyr': 0 };
    var TS = Q.map(function (q, i) { return { id: 'q' + i, q: q[0], sub: 'Sual ' + (i + 1) + ' / ' + Q.length, opts: A }; });
    TS.push({ id: 'res', q: 'Nəticəniz', last: true, cta: 'Pulsuz audit istə', html: function (a) {
      var sum = 0; Q.forEach(function (_, i) { sum += PTS[a['q' + i]] || 0; });
      var p = Math.round(sum / (Q.length * 2) * 100);
      var lvl = p >= 70 ? 'Güclü təməl: indi böyüməyə fokuslanmaq olar.' : p >= 40 ? 'Orta: təməl var, amma pul itən yerlər var.' : 'Zəif təməl: reklama pul xərcləmədən əvvəl sistemi qurmaq lazımdır.';
      var recs = Q.map(function (q, i) { return [PTS[a['q' + i]] || 0, q]; }).filter(function (x) { return x[0] < 2; }).sort(function (x, y) { return x[0] - y[0]; }).slice(0, 3);
      td._score = p;
      track('quiz_complete', { score: p });
      return '<div class="score" style="margin-top:16px"><div class="ring" style="--p:' + p + '"><b>' + p + '%</b></div><p><strong>' + esc(lvl) + '</strong></p></div>' +
        (recs.length ? '<p style="margin-top:18px;font-weight:600">İlk növbədə bunlarla başlayın:</p><ol class="recs">' + recs.map(function (r) { return '<li><a href="' + BASE + r[1][2] + '">' + esc(r[1][1]) + '</a></li>'; }).join('') + '</ol>' : '<p style="margin-top:16px">Bütün əsas addımlar qurulub. Növbəti addım: miqyası artırmaq.</p>') +
        '<p class="sum">Hesabınıza baxıb ən vacib 3 düzəlişi yazılı göndərə bilərəm. Bu pulsuzdur.</p>';
    } });
    var tw = stepper(td, TS, function (a, dl) {
      track('generate_lead', { method: 'marketing_test', score: td._score });
      window.open(WA + encodeURIComponent('Salam Xəlil! Marketinq testində ' + td._score + '% nəticə aldım. Pulsuz audit istəyirəm.'), '_blank', 'noopener');
      dl.close();
    });
    $$('[data-test]').forEach(function (b) { b.addEventListener('click', function () { tw.reset(); open(td); track('quiz_open'); }); });
  }
})();
