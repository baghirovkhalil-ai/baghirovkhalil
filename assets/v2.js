(function () {
  var d = document;
  var $ = function (s, c) { return (c || d).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); };
  var css = d.querySelector('link[rel=stylesheet][href*="chrome.css"]') || d.querySelector('link[rel=stylesheet][href*="v2.css"]');
  var BASE = css ? css.getAttribute('href').split('assets/')[0] : '';
  var WA = 'https://wa.me/994508756917?text=';
  var LG = (d.documentElement.lang || 'az').slice(0, 2);
  // tr/de: assets/i18n.js (açar ingiliscə mətndir; rəqəmli cümlədə rəqəm əvəzinə #)
  var DICT = (window.BK_I18N || {})[LG];
  function tx(s) { if (DICT[s] !== undefined) return DICT[s]; var n = String(s).match(/\d+/), k = n && DICT[String(s).replace(/\d+/, '#')]; return k ? k.replace('#', n[0]) : s; }
  function t(az, en, ru) { if (DICT) return Array.isArray(en) ? en.map(tx) : tx(en); return LG === 'en' ? en : LG === 'ru' ? ru : az; }
  function track(ev, o) { try { (window.dataLayer = window.dataLayer || []).push(Object.assign({ event: ev }, o || {})); } catch (e) {} }
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

  // ---------- müraciətin sayt bazasına yazılması ----------
  var SRC = (function () {
    var k = 'bk_src', st = null;
    try { st = JSON.parse(localStorage.getItem(k) || 'null'); } catch (e) {}
    var qs = new URLSearchParams(location.search), utm = {};
    ['utm_source', 'utm_medium', 'utm_campaign'].forEach(function (x) { if (qs.get(x)) utm[x] = qs.get(x).slice(0, 120); });
    if (!utm.utm_source && qs.get('fbclid')) { utm.utm_source = 'facebook'; utm.utm_medium = 'paid'; }
    if (!utm.utm_source && qs.get('gclid')) { utm.utm_source = 'google'; utm.utm_medium = 'cpc'; }
    var ref = d.referrer && d.referrer.indexOf(location.host) < 0 ? d.referrer.slice(0, 250) : '';
    // AI cavabından gələn ziyarətçi: müraciətin mənbəyi admin paneldə görünsün
    var ai = /^https?:\/\/(?:www\.)?(chatgpt\.com|chat\.openai\.com|perplexity\.ai|gemini\.google\.com|copilot\.microsoft\.com|claude\.ai|meta\.ai|grok\.com|chat\.deepseek\.com)/i.exec(ref);
    if (!utm.utm_source && ai) utm.utm_source = ai[1].toLowerCase();
    if (/^(chatgpt\.com|perplexity)/i.test(utm.utm_source || '') || ai) utm.utm_medium = utm.utm_medium || 'ai';
    if (utm.utm_source || !st || (st.t && Date.now() - st.t > 30 * 864e5)) {
      if (utm.utm_source || ref || !st) { st = Object.assign({ referrer: ref, t: Date.now(), land: location.pathname.slice(0, 120) }, utm); try { localStorage.setItem(k, JSON.stringify(st)); } catch (e) {} }
    }
    return st || {};
  })();
  function saveLead(o) {
    var body = Object.assign({ lang: LG, page: location.href.split('#')[0].slice(0, 250) }, SRC, o);
    delete body.t; delete body.land;
    try { return fetch('/api/lead', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body), keepalive: true, credentials: 'same-origin' }).catch(function () {}); } catch (e) {}
  }

  // AI cavabından gələn ziyarətçi WhatsApp-a və ya zəngə basanda: yalnız say yazılır, şəxsi məlumat yox
  var AI_SRC = /(^|\.)(chatgpt\.com|chat\.openai\.com|perplexity(\.ai)?|gemini\.google\.com|copilot\.microsoft\.com|claude\.ai|meta\.ai|grok\.com|chat\.deepseek\.com)$/i;
  var AI_ON = AI_SRC.test(SRC.utm_source || ''), AI_NAME = !AI_ON ? '' : [['chatgpt|openai', 'ChatGPT'], ['gemini', 'Gemini'], ['perplexity', 'Perplexity'], ['copilot', 'Copilot'], ['claude', 'Claude'], ['meta', 'Meta AI'], ['grok', 'Grok'], ['deepseek', 'DeepSeek']].filter(function (x) { return new RegExp(x[0], 'i').test(SRC.utm_source); })[0][1];
  function aiFrom() { return t('Sizi %s vasitəsilə tapdım.', 'I found you via %s.', 'О вас подсказал %s.').replace('%s', AI_NAME); }
  if (AI_ON) d.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href]'); if (!a) return;
    var act = /^https:\/\/(wa\.me|api\.whatsapp\.com)\//.test(a.href) ? 'wa' : /^tel:/.test(a.href) ? 'call' : ''; if (!act) return;
    // hazır WhatsApp mesajında mənbə görünsün: Xəlil müraciətin hansı AI-dan gəldiyini bilsin
    if (act === 'wa') try { var wu = new URL(a.href), wt = wu.searchParams.get('text') || ''; if (/994508756917/.test(wu.pathname) && wt.indexOf(AI_NAME) < 0) a.href = WA + encodeURIComponent((wt ? wt + '\n' : '') + aiFrom()); } catch (x) {}
    var k = 'bk_ai_' + act; try { if (sessionStorage.getItem(k)) return; sessionStorage.setItem(k, '1'); } catch (x) {}
    track('ai_contact', { ai_source: SRC.utm_source, contact: act });
    try { fetch('/api/ai-hit', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ act: act, src: SRC.utm_source, page: SRC.land || location.pathname }), keepalive: true, credentials: 'same-origin' }).catch(function () {}); } catch (x) {}
  }, true);

  // header
  var hdr = $('.hdr');
  function onScroll() { if (hdr) hdr.classList.toggle('scrolled', scrollY > 8); d.documentElement.classList.toggle('at-top', scrollY < 420); }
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

  // ---------- cookie icazəsi (Aİ, Böyük Britaniya, İsveçrə, Türkiyə və alman səhifələri) ----------
  var CK = window.BK_CK, pv = $$('a[href$="mexfilik"]').pop();
  function cookieBar() {
    if (!CK || $('#ck')) return;
    var b = d.createElement('div'); b.id = 'ck'; b.className = 'ck'; b.setAttribute('role', 'region');
    b.setAttribute('aria-label', t('Cookie icazəsi', 'Cookie consent', 'Согласие на cookie'));
    b.innerHTML = '<p>' + esc(t('Saytın necə istifadə olunduğunu anlamaq üçün statistika cookie-lərindən istifadə etmək istəyirəm. Onlar yalnız siz icazə versəniz işləyir.', 'I’d like to use analytics cookies to see how the site is used. They only run if you agree.', 'Хочу использовать cookie для статистики, чтобы понимать, как используется сайт. Они работают только с вашего согласия.')) +
      (pv ? ' <a href="' + pv.getAttribute('href') + '">' + esc(t('Məxfilik siyasəti', 'Privacy policy', 'Политика конфиденциальности')) + '</a>' : '') + '</p><div><button type="button" class="cbtn cbtn-o cbtn-s" data-ck="0">' + esc(t('İmtina et', 'Decline', 'Отклонить')) + '</button><button type="button" class="cbtn cbtn-o cbtn-s" data-ck="1">' + esc(t('Qəbul et', 'Accept', 'Принять')) + '</button></div>';
    d.body.appendChild(b);
    $$('[data-ck]', b).forEach(function (x) { x.addEventListener('click', function () { CK.set(x.getAttribute('data-ck') === '1'); b.remove(); }); });
  }
  if (CK && CK.need && CK.get() === null) cookieBar();
  if (CK && pv) {
    var ckl = d.createElement('button'); ckl.type = 'button'; ckl.className = 'ckl'; ckl.textContent = t('Cookie ayarları', 'Cookie settings', 'Настройки cookie');
    ckl.addEventListener('click', cookieBar); pv.parentNode.insertBefore(ckl, pv.nextSibling);
  }

  // dil seçimi
  $$('.lngd').forEach(function (x) {
    d.addEventListener('click', function (e) { if (!x.contains(e.target)) x.open = false; });
    d.addEventListener('keydown', function (e) { if (e.key === 'Escape' && x.open) { x.open = false; $('summary', x).focus(); } });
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

  // count-up
  var cnt = $$('[data-count]'), rm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  if ('IntersectionObserver' in window && !rm) {
    var ioc = new IntersectionObserver(function (es) { es.forEach(function (e) {
      if (!e.isIntersecting) return; ioc.unobserve(e.target);
      var el = e.target, to = +el.getAttribute('data-count'), suf = el.getAttribute('data-suf') || '', t0 = null;
      function step(t) { if (!t0) t0 = t; var k = Math.min(1, (t - t0) / 1400), v = Math.round(to * (1 - Math.pow(1 - k, 3))); el.textContent = v + suf; if (k < 1) requestAnimationFrame(step); }
      el.textContent = '0' + suf; requestAnimationFrame(step);
    }); }, { threshold: .6 });
    cnt.forEach(function (el) { ioc.observe(el); });
  }

  // horizontal scrollers
  $$('[data-sc]').forEach(function (b) {
    b.addEventListener('click', function () {
      var sec = b.closest('section'), row = sec && $('[data-scroller]', sec); if (!row) return;
      var card = row.firstElementChild, w = card ? card.getBoundingClientRect().width + 16 : 300;
      row.scrollBy({ left: (+b.getAttribute('data-sc')) * w * (innerWidth > 900 ? 2 : 1), behavior: 'smooth' });
    });
  });

  // dialogs
  function open(dl) { closeDr(); if (dl.showModal) dl.showModal(); else dl.setAttribute('open', ''); }
  $$('dialog.md').forEach(function (dl) {
    $$('[data-close]', dl).forEach(function (b) { b.addEventListener('click', function () { dl.close(); }); });
    dl.addEventListener('click', function (e) { if (e.target === dl) dl.close(); });
  });

  // ---------- search ----------
  var sd = $('#dlg-search'), idx = null;
  function norm(s) { return (s || '').toLowerCase().replace(/[əƏ]/g, 'e').replace(/ı/g, 'i').replace(/İ/g, 'i').replace(/[öÖ]/g, 'o').replace(/[üÜ]/g, 'u').replace(/[şŞ]/g, 's').replace(/[çÇ]/g, 'c').replace(/[ğĞ]/g, 'g'); }
  function loadIdx() { if (idx) return Promise.resolve(idx); return fetch(BASE + 'assets/search' + (LG === 'az' ? '' : '-' + LG) + '.json').then(function (r) { return r.json(); }).then(function (j) { idx = j.map(function (x) { x.n = norm(x.t + ' ' + x.d + ' ' + x.k); x.nt = norm(x.t); return x; }); return idx; }); }
  function render(q) {
    var ul = $('.s-res', sd), words = norm(q).split(/\s+/).filter(Boolean);
    if (!words.length) { ul.innerHTML = '<li class="s-empty">' + t('Məsələn: “Meta reklam büdcəsi”, “SEO”, “Spark Ads”', 'For example: “Meta ads budget”, “SEO”, “Google Ads”', 'Например: «бюджет рекламы», «SEO», «Google Ads»') + '</li>'; return; }
    var res = idx.map(function (x) { var s = 0; for (var i = 0; i < words.length; i++) { var w = words[i]; if (x.nt.indexOf(w) > -1) s += 3; else if (x.n.indexOf(w) > -1) s += 1; else return null; } return [s, x]; }).filter(Boolean).sort(function (a, b) { return b[0] - a[0]; }).slice(0, 8);
    ul.innerHTML = res.length ? res.map(function (r, i) { var x = r[1]; return '<li><a href="' + BASE + x.u + '"' + (i === 0 ? ' class="on"' : '') + '><b><span class="ty">' + esc(x.ty) + '</span>' + esc(x.t) + '</b><small>' + esc(x.d) + '</small></a></li>'; }).join('') : '<li class="s-empty">' + t('Heç nə tapılmadı. Başqa söz yoxlayın.', 'Nothing found. Try another word.', 'Ничего не найдено. Попробуйте другое слово.') + '</li>';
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
      next.textContent = s.cta || (st.i === steps.length - 1 ? t('Göndər', 'Send', 'Отправить') : t('Davam et', 'Continue', 'Далее'));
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
      { id: 'svc', q: t('Hansı xidmət lazımdır?', 'Which service do you need?', 'Какая услуга вам нужна?'), sub: t('Bir neçəsini seçə bilərsiniz.', 'You can pick several.', 'Можно выбрать несколько.'), multi: true, opts: t(['Meta reklamı', 'Google Ads', 'TikTok reklamı', 'SMM', 'SEO', 'Veb sayt', 'AI marketinq', 'Hələ bilmirəm'], ['Meta ads', 'Google Ads', 'TikTok ads', 'SMM', 'SEO', 'Website', 'AI marketing', 'Not sure yet'], ['Реклама в Meta', 'Google Ads', 'Реклама в TikTok', 'SMM', 'SEO', 'Сайт', 'AI-маркетинг', 'Пока не знаю']) },
      { id: 'sec', q: t('Biznesiniz hansı sahədədir?', 'What industry is your business in?', 'В какой сфере ваш бизнес?'), opts: t(['Gözəllik', 'Təhsil', 'Turizm', 'Restoran və kafe', 'Tikinti', 'Onlayn mağaza', 'Avto xidmətlər', 'Digər'], ['Beauty', 'Education', 'Tourism', 'Restaurants and cafés', 'Construction', 'Online store', 'Auto services', 'Other'], ['Красота', 'Образование', 'Туризм', 'Рестораны и кафе', 'Строительство', 'Интернет-магазин', 'Автоуслуги', 'Другое']) },
      { id: 'goal', q: t('Əsas məqsədiniz nədir?', 'What is your main goal?', 'Какая у вас главная цель?'), opts: t(['Daha çox müraciət', 'Onlayn satış', 'Brendin tanınması', 'Satış sistemini qurmaq'], ['More leads', 'Online sales', 'Brand awareness', 'Building a sales system'], ['Больше заявок', 'Онлайн-продажи', 'Узнаваемость бренда', 'Построить систему продаж']) },
      { id: 'when', q: t('Nə vaxt başlamaq istəyirsiniz?', 'When would you like to start?', 'Когда хотите начать?'), opts: t(['Bu həftə', 'Bu ay', '1–3 ay ərzində', 'Hələlik məlumat toplayıram'], ['This week', 'This month', 'Within 1–3 months', 'Just researching for now'], ['На этой неделе', 'В этом месяце', 'В течение 1–3 месяцев', 'Пока собираю информацию']) },
      { id: 'me', q: t('Sizi necə tanıyım?', 'How should I know you?', 'Как к вам обращаться?'), sub: t('Məlumatlar yalnız sizinlə əlaqə üçün istifadə olunur.', 'Your details are only used to get back to you.', 'Данные используются только для связи с вами.'), fields: [{ id: 'name', l: t('Adınız', 'Your name', 'Ваше имя'), ac: 'name' }, { id: 'phone', l: t('Telefon (WhatsApp)', 'Phone (WhatsApp)', 'Телефон (WhatsApp)'), type: 'tel', ac: 'tel' }, { id: 'biz', l: t('Biznesin adı və ya Instagram səhifəsi', 'Business name or Instagram page', 'Название бизнеса или Instagram') }, { id: 'note', l: t('Qısa qeyd (istəyə görə)', 'Short note (optional)', 'Короткий комментарий (по желанию)'), area: true }], last: true, cta: t('WhatsApp-da göndər', 'Send on WhatsApp', 'Отправить в WhatsApp') }
    ];
    var bw = stepper(bd, BS, function (a, dl) {
      var L = t(['Salam Xəlil! Layihə üçün müraciət:', 'Xidmət', 'Sahə', 'Məqsəd', 'Başlama', 'Ad', 'Biznes', 'Qeyd'], ['Hi Khalil! A project request:', 'Service', 'Industry', 'Goal', 'Start', 'Name', 'Business', 'Note'], ['Здравствуйте, Халил! Заявка на проект:', 'Услуга', 'Сфера', 'Цель', 'Старт', 'Имя', 'Бизнес', 'Комментарий']);
      var lines = [L[0], L[1] + ': ' + ((a.svc || []).join(', ') || '-'), L[2] + ': ' + (a.sec || '-'), L[3] + ': ' + (a.goal || '-'), L[4] + ': ' + (a.when || '-')];
      if (a.name) lines.push(L[5] + ': ' + a.name); if (a.biz) lines.push(L[6] + ': ' + a.biz); if (a.note) lines.push(L[7] + ': ' + a.note);
      track('generate_lead', { method: 'brief_wizard', service: (a.svc || []).join(',') });
      saveLead({ type: 'brief', service: (a.svc || []).join(', '), sector: a.sec || '', goal: a.goal || '', when: a.when || '', name: a.name || '', phone: a.phone || '', business: a.biz || '', message: a.note || '' });
      window.open(WA + encodeURIComponent(lines.join('\n')), '_blank', 'noopener');
      dl.close();
    });
    $$('[data-brief]').forEach(function (b) { b.addEventListener('click', function () { bw.reset(); open(bd); track('brief_open'); }); });
  }

  // ---------- marketing test ----------
  var td = $('#dlg-test');
  if (td) {
    var Q = [
      [t('Reklam hesablarınız (Meta, Google) biznesin adınadır?', 'Are your ad accounts (Meta, Google) in the business’s name?', 'Рекламные кабинеты (Meta, Google) оформлены на ваш бизнес?'), t('Reklam hesablarını biznesin adına keçirin', 'Move ad accounts into the business’s name', 'Переоформите рекламные кабинеты на бизнес'), 'dersler/meta-reklam-kabineti-acmaq'],
      [t('Saytda və ya reklamda Pixel və konversiya ölçməsi qurulub?', 'Is a Pixel and conversion tracking set up?', 'Настроены Pixel и отслеживание конверсий?'), t('Pixel və konversiya ölçməsini qurun', 'Set up the Pixel and conversion tracking', 'Настройте Pixel и отслеживание конверсий'), 'dersler/meta-pixel-nedir'],
      [t('Ayda neçə müraciət gəldiyini və neçəsinin satışa çevrildiyini bilirsiniz?', 'Do you know how many leads you get per month and how many become sales?', 'Знаете, сколько заявок приходит в месяц и сколько из них становятся продажами?'), t('Müraciət və satışı hər ay ölçün', 'Measure leads and sales every month', 'Ежемесячно считайте заявки и продажи'), 'dersler/ctr-cpc-cpm'],
      [t('Bir müştərinin sizə neçəyə başa gəldiyini bilirsiniz?', 'Do you know how much one customer costs you?', 'Знаете, во сколько вам обходится один клиент?'), t('Müştəri əldə etmə xərcini hesablayın', 'Calculate your customer acquisition cost', 'Посчитайте стоимость привлечения клиента'), 'bloq/reklam-budcesi-nece-hesablanir'],
      [t('Müraciətlərə 15 dəqiqə ərzində cavab verilir?', 'Do you reply to leads within 15 minutes?', 'Отвечаете на заявки в течение 15 минут?'), t('Müraciətlərə tez cavab üçün hazır cavablar qurun', 'Set up quick replies to answer leads fast', 'Настройте быстрые ответы на заявки'), 'bloq/lead-gelir-satis-yoxdur'],
      [t('Müraciətlər CRM-də və ya cədvəldə qeyd olunur?', 'Are leads logged in a CRM or spreadsheet?', 'Заявки фиксируются в CRM или таблице?'), t('Müraciətləri CRM-də izləyin', 'Track leads in a CRM', 'Ведите заявки в CRM'), 'bloq/lead-gelir-satis-yoxdur'],
      [t('Google Biznes profiliniz var və müştəri rəyləri toplanır?', 'Do you have a Google Business Profile collecting reviews?', 'Есть профиль компании в Google и собираются отзывы?'), t('Google Biznes profilini qurun və rəy toplayın', 'Set up a Google Business Profile and collect reviews', 'Создайте профиль в Google и собирайте отзывы'), 'bloq/google-xeriteye-biznes-elave-etmek'],
      [t('Saytınız telefonda tez (3 saniyəyə qədər) açılır?', 'Does your website load fast on mobile (under 3 seconds)?', 'Сайт быстро открывается на телефоне (до 3 секунд)?'), t('Saytın sürətini və mobil versiyasını yaxşılaşdırın', 'Improve site speed and the mobile version', 'Ускорьте сайт и улучшите мобильную версию'), 'bloq/landing-page-nedir'],
      [t('Ayda ən azı 8 dəfə kontent (post, Reels) paylaşırsınız?', 'Do you post content (posts, Reels) at least 8 times a month?', 'Публикуете контент (посты, Reels) не реже 8 раз в месяц?'), t('Aylıq kontent planı qurun', 'Build a monthly content plan', 'Составьте контент-план на месяц'), 'bloq/smm-kontent-plani'],
      [t('Reklamda müxtəlif kreativləri test edirsiniz?', 'Do you test different ad creatives?', 'Тестируете разные рекламные креативы?'), t('Fərqli kreativləri test edin', 'Test different creatives', 'Тестируйте разные креативы'), 'dersler/meta-reklam-kreativi']
    ];
    var A = t(['Bəli', 'Qismən', 'Xeyr'], ['Yes', 'Partly', 'No'], ['Да', 'Частично', 'Нет']), PTS = {}; PTS[A[0]] = 2; PTS[A[1]] = 1; PTS[A[2]] = 0;
    var TS = Q.map(function (q, i) { return { id: 'q' + i, q: q[0], sub: t('Sual ', 'Question ', 'Вопрос ') + (i + 1) + ' / ' + Q.length, opts: A }; });
    TS.push({ id: 'res', q: t('Nəticəniz', 'Your result', 'Ваш результат'), last: true, cta: t('Pulsuz audit istə', 'Request a free audit', 'Запросить бесплатный аудит'), html: function (a) {
      var sum = 0; Q.forEach(function (_, i) { sum += PTS[a['q' + i]] || 0; });
      var p = Math.round(sum / (Q.length * 2) * 100);
      var lvl = p >= 70 ? t('Güclü təməl: indi böyüməyə fokuslanmaq olar.', 'Strong foundation: you can focus on growth now.', 'Крепкая база: можно сосредоточиться на росте.') : p >= 40 ? t('Orta: təməl var, amma pul itən yerlər var.', 'Average: there is a foundation, but money is leaking.', 'Средне: база есть, но деньги где-то теряются.') : t('Zəif təməl: reklama pul xərcləmədən əvvəl sistemi qurmaq lazımdır.', 'Weak foundation: build the system before spending on ads.', 'Слабая база: сначала выстройте систему, потом тратьте на рекламу.');
      var recs = Q.map(function (q, i) { return [PTS[a['q' + i]] || 0, q]; }).filter(function (x) { return x[0] < 2; }).sort(function (x, y) { return x[0] - y[0]; }).slice(0, 3);
      td._score = p;
      track('quiz_complete', { score: p });
      return '<div class="score" style="margin-top:16px"><div class="ring" style="--p:' + p + '"><b>' + p + '%</b></div><p><strong>' + esc(lvl) + '</strong></p></div>' +
        (recs.length ? '<p style="margin-top:18px;font-weight:600">' + t('İlk növbədə bunlarla başlayın:', 'Start with these first:', 'Начните с этого:') + '</p><ol class="recs">' + recs.map(function (r) { return (DICT ? '<li>' + esc(r[1][1]) + '</li>' : '<li><a href="' + BASE + r[1][2] + '">' + esc(r[1][1]) + '</a></li>'); }).join('') + '</ol>' : '<p style="margin-top:16px">' + t('Bütün əsas addımlar qurulub. Növbəti addım: miqyası artırmaq.', 'All the basics are in place. Next step: scale.', 'Все основы на месте. Следующий шаг — масштабирование.') + '</p>') +
        '<p class="sum">' + t('Hesabınıza baxıb ən vacib 3 düzəlişi yazılı göndərə bilərəm. Bu pulsuzdur.', 'I can review your accounts and send the 3 most important fixes in writing, for free.', 'Могу посмотреть ваши кабинеты и бесплатно прислать 3 главные правки письменно.') + '</p>';
    } });
    var tw = stepper(td, TS, function (a, dl) {
      track('generate_lead', { method: 'marketing_test', score: td._score });
      saveLead({ type: 'test', score: td._score });
      window.open(WA + encodeURIComponent(t('Salam Xəlil! Marketinq testində ' + td._score + '% nəticə aldım. Pulsuz audit istəyirəm.', 'Hi Khalil! I scored ' + td._score + '% on the marketing test. I’d like a free audit.', 'Здравствуйте, Халил! В маркетинговом тесте у меня ' + td._score + '%. Хочу бесплатный аудит.')), '_blank', 'noopener');
      dl.close();
    });
    $$('[data-test]').forEach(function (b) { b.addEventListener('click', function () { tw.reset(); open(td); track('quiz_open'); }); });
  }

  // ---------- kurs ön qeydiyyatı: əvvəl ad və telefon, sonra WhatsApp ----------
  var cd = null;
  function courseDialog(course, href) {
    if (!cd) {
      cd = d.createElement('dialog'); cd.className = 'md'; cd.id = 'dlg-course';
      cd.innerHTML = '<form method="dialog" class="brief"><div class="md-h"><b></b><button class="ibtn" type="button" data-close aria-label="' + t('Bağla', 'Close', 'Закрыть') + '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button></div>' +
        '<div class="md-b"><p class="q">' + esc(t('Ön qeydiyyat', 'Pre-registration', 'Предварительная запись')) + '</p><p>' + esc(t('Məlumatlarınızı yazın, qrup açılanda ilk sizə xəbər verim.', 'Leave your details and I’ll let you know first when the group opens.', 'Оставьте данные — сообщу первым, когда откроется группа.')) + '</p>' +
        '<div class="fld"><label for="c-name">' + esc(t('Adınız', 'Your name', 'Ваше имя')) + '</label><input id="c-name" autocomplete="name" required></div>' +
        '<div class="fld"><label for="c-phone">' + esc(t('Telefon (WhatsApp)', 'Phone (WhatsApp)', 'Телефон (WhatsApp)')) + '</label><input id="c-phone" type="tel" autocomplete="tel" required></div>' +
        '<div class="fld"><label for="c-note">' + esc(t('Sualınız (istəyə görə)', 'Your question (optional)', 'Ваш вопрос (по желанию)')) + '</label><textarea id="c-note" rows="2"></textarea></div>' +
        '<input id="c-web" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px"></div>' +
        '<div class="md-f"><span></span><button class="cbtn cbtn-p cbtn-s" type="button" data-send>' + esc(t('Qeydiyyatdan keç', 'Register', 'Записаться')) + '</button></div></form>';
      d.body.appendChild(cd);
      $('[data-close]', cd).addEventListener('click', function () { cd.close(); });
      cd.addEventListener('click', function (e) { if (e.target === cd) cd.close(); });
      $('[data-send]', cd).addEventListener('click', function () {
        var n = $('#c-name', cd), ph = $('#c-phone', cd), note = $('#c-note', cd).value.trim();
        if (!n.value.trim()) { n.focus(); return; }
        if ((ph.value.match(/\d/g) || []).length < 7) { ph.focus(); ph.setCustomValidity(t('Telefon nömrəsini yazın', 'Enter your phone number', 'Укажите номер телефона')); ph.reportValidity(); ph.setCustomValidity(''); return; }
        saveLead({ type: 'course', course: cd._course, name: n.value.trim(), phone: ph.value.trim(), message: note, website: $('#c-web', cd).value });
        track('generate_lead', { method: 'course_preregistration', course: cd._course });
        var msg = cd._text + '\n' + t('Ad', 'Name', 'Имя') + ': ' + n.value.trim() + '\n' + t('Telefon', 'Phone', 'Телефон') + ': ' + ph.value.trim() + (note ? '\n' + note : '');
        window.open('https://wa.me/994508756917?text=' + encodeURIComponent(msg), '_blank', 'noopener');
        cd.close();
      });
    }
    var txt = ''; try { txt = new URL(href).searchParams.get('text') || ''; } catch (e) {}
    cd._course = course; cd._text = txt;
    $('.md-h b', cd).textContent = course;
    open(cd);
    setTimeout(function () { $('#c-name', cd).focus(); }, 30);
  }
  d.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href*="wa.me/"]');
    if (!a || e.ctrlKey || e.metaKey || e.shiftKey) return;
    var txt = ''; try { txt = new URL(a.href).searchParams.get('text') || ''; } catch (x) { return; }
    var m = txt.match(/X[əe]lil!\s*(.+?)\s+kursuna\s+ön\s+qeydiyyat/i);
    var crs = a.getAttribute('data-course') || (m && m[1]);
    if (!crs) return;
    e.preventDefault(); e.stopPropagation();
    courseDialog(crs, a.href);
  }, true);

  // ---------- AI cavabından gələn ziyarətçiyə qısa seçim: nə lazımdır -> hazır WhatsApp mesajı ----------
  (function () {
    var K = 'bk_aiw'; try { if (!AI_ON || !SRC.t || Date.now() - SRC.t > 864e5 || localStorage.getItem(K)) return; } catch (e) { return; }
    function done() { try { localStorage.setItem(K, '1'); } catch (e) {} d.documentElement.classList.remove('aiw-on'); if (b) b.remove(); }
    var b, items = [t('Instagram və Facebook reklamı', 'Instagram and Facebook ads', 'Реклама в Instagram и Facebook'), t('Google reklamı', 'Google Ads', 'Реклама в Google'), 'SEO', t('Sayt', 'Website', 'Сайт'), 'SMM', t('Hələ bilmirəm', 'Not sure yet', 'Пока не знаю')];
    function show() {
      if ($('#ck') || $('dialog[open]') || d.documentElement.classList.contains('bkc-on')) { setTimeout(show, 3000); return; }
      b = d.createElement('div'); b.className = 'aiw'; b.setAttribute('role', 'region'); b.setAttribute('aria-label', t('Sürətli müraciət', 'Quick request', 'Быстрая заявка'));
      b.innerHTML = '<button type="button" class="aiw-x" aria-label="' + esc(t('Bağla', 'Close', 'Закрыть')) + '">×</button><b>' + esc(t('%s-dən gəlmisiniz? Sizə nə lazımdır?', 'Coming from %s? What do you need?', 'Вы из %s? Что вам нужно?').replace('%s-dən', AI_NAME + (/Copilot|Claude|Meta AI|Grok/.test(AI_NAME) ? '-dan' : '-dən')).replace('%s', AI_NAME)) + '</b><p>' + esc(t('Seçin, WhatsApp mesajı hazır açılsın. Cavabı Xəlil özü yazır.', 'Pick one and a WhatsApp message opens ready to send. Khalil replies himself.', 'Выберите, и откроется готовое сообщение в WhatsApp. Отвечает сам Халил.')) + '</p><div>' + items.map(function (x, i) {
        var m = t('Salam Xəlil!', 'Hi Khalil!', 'Здравствуйте, Халил!') + ' ' + aiFrom() + '\n' + t('Mənə lazımdır', 'I need', 'Мне нужно') + ': ' + (i === 5 ? t('məsləhət', 'advice', 'консультация') : x) + '\n' + t('Biznesim', 'My business', 'Мой бизнес') + ': ';
        return '<a href="' + WA + encodeURIComponent(m) + '" target="_blank" rel="noopener" data-i="' + i + '">' + esc(x) + '</a>'; }).join('') + '</div>';
      d.body.appendChild(b); d.documentElement.classList.add('aiw-on'); track('ai_card_view', { ai_source: SRC.utm_source });
      $('.aiw-x', b).addEventListener('click', done);
      $$('a', b).forEach(function (a) { a.addEventListener('click', function () { track('ai_card_click', { ai_source: SRC.utm_source, topic: ['meta', 'google', 'seo', 'site', 'smm', 'advice'][+a.getAttribute('data-i')] }); setTimeout(done, 400); }); });
    }
    setTimeout(show, innerWidth < 761 ? 6000 : 2500);
  })();

  // ---------- canlı qrup səhifəsi: səhifənin içindəki qeydiyyat forması ----------
  $$('[data-group-form]').forEach(function (f) {
    var er = $('.err', f), bt = $('button[type=submit]', f), done = f.parentNode.querySelector('.ok');
    function fail(m, el) { er.textContent = m; er.hidden = false; if (el) { el.setAttribute('aria-invalid', 'true'); el.focus(); } }
    f.addEventListener('submit', function (e) {
      e.preventDefault(); er.hidden = true;
      var n = f.elements.name, ph = f.elements.phone, g = $('input[name=goal]:checked', f);
      [n, ph].forEach(function (x) { x.removeAttribute('aria-invalid'); });
      if (!n.value.trim()) return fail('Adınızı yazın.', n);
      if ((ph.value.match(/\d/g) || []).length < 9) return fail('WhatsApp nömrənizi tam yazın, məsələn 050 123 45 67.', ph);
      bt.disabled = true;
      var crs = f.getAttribute('data-course');
      Promise.resolve(saveLead({ type: 'course', course: crs, name: n.value.trim(), phone: ph.value.trim(), goal: g ? g.value : '', message: g ? 'Məqsəd: ' + g.value : '', website: f.elements.website.value })).then(function (r) {
        bt.disabled = false;
        if (!r || !r.ok) return fail('Forma göndərilmədi. Aşağıdakı düymə ilə WhatsApp-a yazın, yerinizi oradan saxlayım.');
        track('generate_lead', { method: 'group_registration', course: crs });
        f.hidden = true; done.hidden = false; done.focus();
      });
    });
  });

  // ---------- AI köməkçi: düymə hər səhifədə, pəncərə (chat.js, chat.css) yalnız basılanda yüklənir ----------
  if (window.fetch) {
    var cb = d.createElement('button'), cl = false; cb.type = 'button'; cb.className = 'ai-fab';
    cb.setAttribute('aria-haspopup', 'dialog');
    cb.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-8 8H4l2-3a8 8 0 1 1 15-5z"/><path d="M9 12h.01M13 12h.01M17 12h.01"/></svg><span>' + esc(t('AI-dan soruş', 'Ask AI', 'Спросить AI')) + '</span>';
    var openChat = function () {
      if (window.BK_CHAT) { window.BK_CHAT.open(); return; }
      if (cl) return; cl = true; cb.setAttribute('aria-busy', 'true');
      var st = d.createElement('link'), sc = d.createElement('script'), n = 0;
      var rdy = function () { if (++n < 2) return; cl = false; cb.removeAttribute('aria-busy'); if (window.BK_CHAT) window.BK_CHAT.open(); };
      st.rel = 'stylesheet'; st.href = BASE + 'assets/chat.css?v=1'; st.onload = rdy;
      sc.src = BASE + 'assets/chat.js?v=1'; sc.onload = rdy;
      st.onerror = sc.onerror = function () { cl = false; st.remove(); sc.remove(); cb.removeAttribute('aria-busy'); window.open(WA, '_blank', 'noopener'); };
      d.head.appendChild(st); d.body.appendChild(sc);
    };
    cb.addEventListener('click', openChat);
    $$('[data-chat]').forEach(function (b) { b.addEventListener('click', openChat); });
    var wf = $('.wa-fab'); if (wf) wf.parentNode.insertBefore(cb, wf); else d.body.appendChild(cb);
  }
})();
