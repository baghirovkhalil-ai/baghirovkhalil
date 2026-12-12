/* Dərs oyun testi: dərs səhifəsində suallar bir-bir, yollarda 10 suallıq yekun test. Nəticə yalnız bu brauzerdə saxlanır. */
(function () {
  'use strict';
  var WA = '994508756917';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  function load(k, d) { try { return JSON.parse(localStorage.getItem(k) || '') || d; } catch (e) { return d; } }
  function save(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  function shuffle(a) { a = a.slice(); for (var i = a.length - 1; i > 0; i--) { var j = Math.floor(Math.random() * (i + 1)); var t = a[i]; a[i] = a[j]; a[j] = t; } return a; }
  function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) e.className = cls; if (txt != null) e.textContent = txt; return e; }
  function track(ev, data) { if (window.dataLayer) { data = data || {}; data.event = ev; window.dataLayer.push(data); } }

  var css = '.qz{border:1px solid var(--line,#e6e3ee);border-radius:var(--r-l,22px);padding:clamp(18px,3vw,28px);margin:18px 0 26px;background:linear-gradient(160deg,#fff 0%,#fff7f0 100%);box-shadow:0 10px 30px rgba(25,26,46,.07);position:relative;overflow:hidden}' +
    '.qz:before{content:"";position:absolute;inset:0 0 auto;height:4px;background:linear-gradient(90deg,var(--nar,#D51D35),var(--saffron,#FFC23D))}' +
    '.qz-top{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:14px;font-size:14px;color:#5b5c70}' +
    '.qz-top b{color:var(--night,#191A2E)}.qz-pts{font-weight:700;color:var(--nar,#D51D35)}' +
    '.qz-bar{height:6px;border-radius:9px;background:#eee9f2;margin-bottom:18px;overflow:hidden}.qz-bar i{display:block;height:100%;width:0;background:linear-gradient(90deg,var(--nar,#D51D35),var(--saffron,#FFC23D));transition:width .35s}' +
    '.qz-q{font-size:clamp(17px,2.2vw,20px);font-weight:700;line-height:1.35;margin:0 0 14px;color:var(--night,#191A2E)}' +
    '.qz-opts{display:grid;gap:10px}.qz-opt{display:flex;gap:12px;align-items:center;text-align:left;width:100%;padding:13px 15px;border:1.5px solid #e2dfe9;border-radius:14px;background:#fff;font:inherit;font-size:16px;cursor:pointer;transition:border-color .15s,transform .15s,background .15s;color:inherit}' +
    '.qz-opt:hover:not([disabled]){border-color:var(--nar,#D51D35);transform:translateY(-1px)}.qz-opt:focus-visible{outline:3px solid var(--saffron,#FFC23D);outline-offset:2px}' +
    '.qz-opt .k{flex:none;width:28px;height:28px;border-radius:50%;display:grid;place-items:center;background:#f3f0f7;font-weight:700;font-size:14px}' +
    '.qz-opt.ok{border-color:#1f9d55;background:#ecfaf1}.qz-opt.ok .k{background:#1f9d55;color:#fff}.qz-opt.no{border-color:var(--nar,#D51D35);background:#fff0f2}.qz-opt.no .k{background:var(--nar,#D51D35);color:#fff}.qz-opt[disabled]{cursor:default}' +
    '.qz-fb{margin-top:14px;padding:12px 14px;border-radius:12px;background:#f6f4fa;font-size:15px;line-height:1.5}.qz-fb b{display:block;margin-bottom:2px}' +
    '.qz-act{display:flex;flex-wrap:wrap;gap:10px;margin-top:16px}.qz .btn{cursor:pointer}' +
    '.qz-res{text-align:center;padding:6px 0}.qz-stars{font-size:40px;letter-spacing:6px;line-height:1;margin:4px 0 10px}.qz-stars .off{opacity:.2;filter:grayscale(1)}' +
    '.qz-res h3{margin:0 0 6px;font-size:22px}.qz-res p{margin:0 auto 4px;max-width:46ch;color:#5b5c70}.qz-res .qz-act{justify-content:center}' +
    '.qz-pop{animation:qzpop .35s ease}@keyframes qzpop{0%{transform:scale(.97);opacity:.4}100%{transform:none;opacity:1}}' +
    '.qz-streak{display:inline-block;margin-left:6px;font-size:13px;color:#b7791f}' +
    '.tr-quiz{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:12px}.tr-badge{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:99px;background:#fff6dc;color:#8a5a00;font-size:13px;font-weight:700}' +
    '.qz-modal{position:fixed;inset:0;z-index:200;background:rgba(25,26,46,.55);display:flex;align-items:center;justify-content:center;padding:16px}.qz-modal .qz{width:min(640px,100%);max-height:calc(100vh - 32px);overflow:auto;margin:0}' +
    '.qz-modal .qz-top{padding-right:40px}.qz-x{position:absolute;top:12px;right:12px;width:34px;height:34px;border-radius:50%;border:0;background:#f3f0f7;font-size:20px;cursor:pointer;line-height:1}' +
    '@media (prefers-reduced-motion:reduce){.qz *{transition:none!important;animation:none!important}}';
  var st = el('style'); st.textContent = css; document.head.appendChild(st);

  /* Bir oyun: suallar [{q,o:[],a,w}], seçimlər: {title,onEnd(score,total),endHtml(score,total,box)} */
  function game(box, qs, opt) {
    var i = 0, score = 0, streak = 0, pts = 0;
    qs = qs.map(function (q) {
      var idx = shuffle([0, 1, 2].slice(0, q.o.length));
      return { q: q.q, o: idx.map(function (k) { return q.o[k]; }), a: idx.indexOf(q.a), w: q.w, src: q.src };
    });
    function head() {
      var top = el('div', 'qz-top');
      var l = el('span'); l.appendChild(el('b', '', opt.title)); l.appendChild(document.createTextNode(' · Sual ' + (i + 1) + ' / ' + qs.length));
      var r = el('span', 'qz-pts', pts + ' xal'); if (streak > 1) r.appendChild(el('span', 'qz-streak', streak + ' ardıcıl 🔥'));
      top.appendChild(l); top.appendChild(r);
      var bar = el('div', 'qz-bar'); var bi = el('i'); bi.style.width = Math.round(i / qs.length * 100) + '%'; bar.appendChild(bi);
      return [top, bar];
    }
    function ask() {
      box.innerHTML = ''; if (opt.close) box.appendChild(opt.close);
      var q = qs[i];
      head().forEach(function (n) { box.appendChild(n); });
      var h = el('p', 'qz-q', q.q); h.setAttribute('role', 'heading'); h.setAttribute('aria-level', '3'); box.appendChild(h);
      var list = el('div', 'qz-opts'); list.setAttribute('role', 'group');
      q.o.forEach(function (t, k) {
        var b = el('button', 'qz-opt'); b.type = 'button';
        b.appendChild(el('span', 'k', 'ABC'.charAt(k))); b.appendChild(el('span', '', t));
        b.addEventListener('click', function () { answer(k, list); });
        list.appendChild(b);
      });
      box.appendChild(list); box.classList.remove('qz-pop'); void box.offsetWidth; box.classList.add('qz-pop');
    }
    function answer(k, list) {
      var q = qs[i], ok = k === q.a, bs = $$('.qz-opt', list);
      bs.forEach(function (b, n) { b.disabled = true; if (n === q.a) b.classList.add('ok'); else if (n === k) b.classList.add('no'); });
      if (ok) { score++; streak++; pts += 10 + (streak > 1 ? 5 : 0); } else streak = 0;
      var fb = el('div', 'qz-fb'); fb.setAttribute('role', 'status');
      fb.appendChild(el('b', '', ok ? (streak > 2 ? 'Əla, ardıcıl ' + streak + ' düz cavab!' : 'Düzdür!') : 'Bu dəfə yox. Düzgün cavab: ' + 'ABC'.charAt(q.a) + '.'));
      fb.appendChild(document.createTextNode(q.w || ''));
      if (q.src && !ok) { var a = el('a', '', ' Dərsə bax →'); a.href = q.src.href; fb.appendChild(a); }
      box.appendChild(fb);
      var act = el('div', 'qz-act'); var nx = el('button', 'btn btn-accent', i + 1 < qs.length ? 'Növbəti sual' : 'Nəticəni gör'); nx.type = 'button';
      nx.addEventListener('click', function () { i++; if (i < qs.length) ask(); else end(); });
      act.appendChild(nx); box.appendChild(act); nx.focus({ preventScroll: true });
    }
    function end() {
      box.innerHTML = ''; if (opt.close) box.appendChild(opt.close);
      var r = el('div', 'qz-res'); var pct = score / qs.length;
      var n = pct === 1 ? 3 : pct >= .6 ? 2 : pct > 0 ? 1 : 0;
      var stars = el('div', 'qz-stars'); stars.setAttribute('aria-label', n + ' ulduz');
      for (var s = 0; s < 3; s++) stars.appendChild(el('span', s < n ? '' : 'off', '⭐'));
      r.appendChild(stars);
      r.appendChild(el('h3', '', score + ' / ' + qs.length + ' düz cavab · ' + pts + ' xal'));
      opt.endHtml(score, qs.length, r);
      box.appendChild(r); box.classList.remove('qz-pop'); void box.offsetWidth; box.classList.add('qz-pop');
      opt.onEnd(score, qs.length, pts);
    }
    ask();
    return { restart: function () { game(box, qs, opt); } };
  }
  function waLink(text) { return 'https://wa.me/?text=' + encodeURIComponent(text); }
  function abtn(cls, txt, href, ext) { var a = el('a', cls, txt); a.href = href; if (ext) { a.target = '_blank'; a.rel = 'noopener'; } return a; }

  /* 1) Dərs səhifəsi */
  var hd = document.getElementById('ozunuzu-yoxlayin');
  var mini = hd && hd.parentNode && (function () { var n = hd.nextElementSibling; while (n && !(n.classList && n.classList.contains('faq-mini'))) n = n.nextElementSibling; return n; })();
  if (hd && mini) {
    var qs = $$('details', mini).map(function (d) {
      var sm = d.querySelector('summary'), ans = d.querySelector('p b');
      var m = ans && /([A-C])\./.exec(ans.textContent);
      var why = ans ? ans.parentNode.textContent.replace(ans.textContent, '').trim() : '';
      return { q: (sm ? sm.textContent : '').replace(/^\s*\d+\.\s*/, '').trim(), o: $$('li', d).map(function (li) { return li.textContent.trim(); }), a: m ? 'ABC'.indexOf(m[1]) : 0, w: why };
    }).filter(function (q) { return q.q && q.o.length >= 2; });
    if (qs.length) {
      var slug = (location.pathname.split('/').pop() || '').replace(/\.html$/, '');
      var titleEl = document.querySelector('h1');
      var ltitle = titleEl ? titleEl.textContent.trim() : document.title;
      var nextA = document.querySelector('.pager .nx');
      var box = el('div', 'qz'); box.setAttribute('aria-live', 'polite');
      var intro = hd.nextElementSibling; if (intro && intro.tagName === 'P') intro.textContent = 'Dərsi nə qədər mənimsədiyinizi oyunla yoxlayın: hər sual üçün 10 xal, ardıcıl düz cavaba bonus. Hamısını düz tapsanız, dərs avtomatik keçilmiş sayılır.';
      mini.parentNode.insertBefore(box, mini); mini.hidden = true; mini.style.display = 'none';
      var best = load('xb-quiz', {});
      var start = function () {
        game(box, qs, {
          title: 'Dərs testi',
          onEnd: function (s, t, p) {
            var b = load('xb-quiz', {}); if (!b[slug] || s > b[slug].s) { b[slug] = { s: s, t: t }; save('xb-quiz', b); }
            track('quiz_complete', { lesson: slug, score: s, total: t });
            if (s === t) { var done = load('xb-done', []); if (done.indexOf(slug) < 0) { var db = document.querySelector('[data-done="' + slug + '"]'); if (db) db.click(); else { done.push(slug); save('xb-done', done); } } }
          },
          endHtml: function (s, t, r) {
            r.appendChild(el('p', '', s === t ? 'Mükəmməl! Dərs keçilmiş kimi qeyd olundu.' : s >= t - 1 ? 'Çox yaxşı. Səhv etdiyiniz sualın izahını bir də oxuyun və yenidən yoxlayın.' : 'Dərsin əsas hissələrinə bir də baxın, sonra yenidən sınayın.'));
            var act = el('div', 'qz-act');
            var again = el('button', 'btn btn-line', 'Yenidən oyna'); again.type = 'button'; again.addEventListener('click', start); act.appendChild(again);
            if (nextA) act.appendChild(abtn('btn btn-accent', 'Növbəti dərs →', nextA.getAttribute('href')));
            act.appendChild(abtn('btn btn-line', 'WhatsApp-da paylaş', waLink('"' + ltitle + '" testində ' + s + '/' + t + ' topladım. Sən də yoxla: ' + location.origin + location.pathname), true));
            r.appendChild(act);
          }
        });
      };
      var bs = best[slug];
      box.appendChild(el('p', 'qz-q', qs.length + ' sual · təxminən 1 dəqiqə'));
      if (bs) box.appendChild(el('p', '', 'Ən yaxşı nəticəniz: ' + bs.s + ' / ' + bs.t));
      var go = el('button', 'btn btn-accent', bs ? 'Yenidən oyna' : 'Testə başla'); go.type = 'button'; go.addEventListener('click', start);
      var a0 = el('div', 'qz-act'); a0.appendChild(go); box.appendChild(a0);
    }
  }

  /* 2) Dərslər səhifəsi: hər yol üçün yekun test */
  var paths = $$('.lpath[data-track]');
  if (paths.length) {
    var src = document.querySelector('script[src*="quiz.js"]');
    var base = src ? src.getAttribute('src').replace(/quiz\.js.*$/, '') : 'assets/';
    var dataP = null;
    var getData = function () { if (!dataP) dataP = fetch(base + 'quiz.json', { credentials: 'same-origin' }).then(function (r) { return r.json(); }); return dataP; };
    var badges = load('xb-badge', {});
    var paint = function (t) {
      var id = t.getAttribute('data-track'), w = $('.tr-quiz', t), b = badges[id];
      var old = $('.tr-badge', w); if (old) old.remove();
      if (b && b.s / b.t >= .7) { var bd = el('span', 'tr-badge', '🏅 Yol sertifikatı: ' + b.s + '/' + b.t); w.insertBefore(bd, w.firstChild); }
    };
    paths.forEach(function (t) {
      var id = t.getAttribute('data-track');
      var name = ($('h3', t) || {}).textContent || 'Yol';
      var wrap = el('div', 'tr-quiz');
      var btn = el('button', 'btn btn-line', 'Yekun test (10 sual)'); btn.type = 'button';
      wrap.appendChild(btn);
      var go = $('[data-go]', t); if (go && go.nextSibling) t.insertBefore(wrap, go.nextSibling); else t.appendChild(wrap);
      paint(t);
      btn.addEventListener('click', function () {
        btn.disabled = true;
        getData().then(function (data) {
          btn.disabled = false;
          var pool = [];
          $$('.tr-list [data-slug]', t).forEach(function (a) {
            var d = data[a.getAttribute('data-slug')]; if (!d) return;
            d.q.forEach(function (q) { pool.push({ q: q.q, o: q.o, a: q.a, w: q.w, src: a }); });
          });
          if (!pool.length) return;
          var qs = shuffle(pool).slice(0, 10);
          var modal = el('div', 'qz-modal'); modal.setAttribute('role', 'dialog'); modal.setAttribute('aria-modal', 'true'); modal.setAttribute('aria-label', name + ': yekun test');
          var box = el('div', 'qz');
          var x = el('button', 'qz-x', '×'); x.type = 'button'; x.setAttribute('aria-label', 'Bağla');
          var close = function () { modal.remove(); document.removeEventListener('keydown', esc); btn.focus(); };
          var esc = function (e) { if (e.key === 'Escape') close(); };
          x.addEventListener('click', close); modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
          document.addEventListener('keydown', esc);
          modal.appendChild(box); document.body.appendChild(modal);
          var ck = $('[data-checklist]', t);
          var run = function () {
            game(box, shuffle(pool).slice(0, 10), {
              title: name, close: x,
              onEnd: function (s, tot) {
                var b = load('xb-badge', {}); if (!b[id] || s > b[id].s) { b[id] = { s: s, t: tot }; save('xb-badge', b); badges = b; }
                paint(t); track('path_quiz_complete', { track: id, score: s, total: tot });
              },
              endHtml: function (s, tot, r) {
                var pass = s / tot >= .7;
                r.appendChild(el('p', '', pass ? 'Təbriklər! ' + name + ' üzrə yol sertifikatını qazandınız. Nişan bu səhifədə görünəcək.' : 'Sertifikat üçün ən azı 7 düz cavab lazımdır. Səhv etdiyiniz suallardakı dərslərə baxıb yenidən sınayın.'));
                var act = el('div', 'qz-act');
                var again = el('button', 'btn btn-line', 'Yenidən oyna'); again.type = 'button'; again.addEventListener('click', run); act.appendChild(again);
                if (pass && ck) act.appendChild(abtn('btn btn-accent', 'Pulsuz çeklisti WhatsApp-da al', ck.getAttribute('href'), true));
                else if (pass) act.appendChild(abtn('btn btn-accent', 'Pulsuz audit istə', 'https://wa.me/' + WA + '?text=' + encodeURIComponent('Salam Xəlil! ' + name + ' testini keçdim, pulsuz audit istəyirəm.'), true));
                act.appendChild(abtn('btn btn-line', 'WhatsApp-da paylaş', waLink(name + ' yekun testində ' + s + '/' + tot + ' topladım. Sən də yoxla: ' + location.origin + location.pathname.replace(/[^/]*$/, '') + 'dersler'), true));
                r.appendChild(act);
              }
            });
          };
          run();
        }).catch(function () { btn.disabled = false; });
      });
    });
  }
})();
