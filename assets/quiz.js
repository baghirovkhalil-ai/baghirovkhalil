/* Dərs oyun testi: dərs səhifəsində suallar bir-bir, yollarda 10 suallıq yekun test. Nəticə yalnız bu brauzerdə saxlanır. */
(function () {
  'use strict';
  var WA = '994508756917';
  var LANG = (document.documentElement.lang || 'az').slice(0, 2);
  var I18N = {"az": {"q": "Sual", "pts": "xal", "streak": "ardıcıl", "great": "Əla, ardıcıl {n} düz cavab!", "ok": "Düzdür!", "no": "Bu dəfə yox. Düzgün cavab: ", "see": " Dərsə bax →", "next": "Növbəti sual", "res": "Nəticəni gör", "stars": "ulduz", "correct": "düz cavab", "perfect": "Mükəmməl! Dərs keçilmiş kimi qeyd olundu.", "good": "Çox yaxşı. Səhv etdiyiniz sualın izahını bir də oxuyun və yenidən yoxlayın.", "more": "Dərsin əsas hissələrinə bir də baxın, sonra yenidən sınayın.", "again": "Yenidən oyna", "nextl": "Növbəti dərs →", "share": "WhatsApp-da paylaş", "shareL": "\"{t}\" testində {s}/{n} topladım. Sən də yoxla: ", "intro": "Dərsi nə qədər mənimsədiyinizi oyunla yoxlayın: hər sual üçün 10 xal, ardıcıl düz cavaba bonus. Hamısını düz tapsanız, dərs avtomatik keçilmiş sayılır.", "lt": "Dərs testi", "cnt": "{n} sual · təxminən 1 dəqiqə", "best": "Ən yaxşı nəticəniz: ", "start": "Testə başla", "badge": "Yol sertifikatı", "path": "Yol", "final": "Yekun test (10 sual)", "finalA": ": yekun test", "close": "Bağla", "pas": "Təbriklər! {t} üzrə yol sertifikatını qazandınız. Nişan bu səhifədə görünəcək.", "fail": "Sertifikat üçün ən azı 7 düz cavab lazımdır. Səhv etdiyiniz suallardakı dərslərə baxıb yenidən sınayın.", "ck": "Pulsuz çeklisti WhatsApp-da al", "audit": "Pulsuz audit istə", "auditMsg": "Salam Xəlil! {t} testini keçdim, pulsuz audit istəyirəm.", "shareP": "{t} yekun testində {s}/{n} topladım. Sən də yoxla: "}, "en": {"q": "Question", "pts": "pts", "streak": "in a row", "great": "Great, {n} correct in a row!", "ok": "Correct!", "no": "Not this time. Correct answer: ", "see": " See the lesson →", "next": "Next question", "res": "See results", "stars": "stars", "correct": "correct", "perfect": "Perfect! The lesson is marked as completed.", "good": "Very good. Reread the explanation for the question you missed and try again.", "more": "Have another look at the main parts of the lesson, then try again.", "again": "Play again", "nextl": "Next lesson →", "share": "Share on WhatsApp", "shareL": "I scored {s}/{n} on the \"{t}\" quiz. Try it yourself: ", "intro": "Check how well you learned the lesson with a quick game: 10 points per question and a bonus for correct answers in a row. Get them all right and the lesson is marked as completed.", "lt": "Lesson quiz", "cnt": "{n} questions · about 1 minute", "best": "Your best score: ", "start": "Start the quiz", "badge": "Track certificate", "path": "Track", "final": "Final quiz (10 questions)", "finalA": ": final quiz", "close": "Close", "pas": "Congratulations! You earned the {t} track certificate. The badge will show on this page.", "fail": "You need at least 7 correct answers for the certificate. Review the lessons behind the questions you missed and try again.", "ck": "Get the free checklist on WhatsApp", "audit": "Request a free review", "auditMsg": "Hi Khalil! I passed the {t} quiz and would like a free review.", "shareP": "I scored {s}/{n} on the {t} final quiz. Try it yourself: "}, "ru": {"q": "Вопрос", "pts": "баллов", "streak": "подряд", "great": "Отлично, {n} правильных подряд!", "ok": "Верно!", "no": "Не в этот раз. Правильный ответ: ", "see": " Смотреть урок →", "next": "Следующий вопрос", "res": "Посмотреть результат", "stars": "звезды", "correct": "правильных", "perfect": "Отлично! Урок отмечен как пройденный.", "good": "Очень хорошо. Перечитайте объяснение к вопросу с ошибкой и попробуйте снова.", "more": "Вернитесь к основным частям урока и попробуйте ещё раз.", "again": "Пройти снова", "nextl": "Следующий урок →", "share": "Поделиться в WhatsApp", "shareL": "Мой результат в тесте «{t}»: {s}/{n}. Попробуй и ты: ", "intro": "Проверьте в игровой форме, как вы усвоили урок: 10 баллов за вопрос и бонус за правильные ответы подряд. Ответите на всё верно, и урок будет отмечен как пройденный.", "lt": "Тест по уроку", "cnt": "Вопросов: {n} · около 1 минуты", "best": "Ваш лучший результат: ", "start": "Начать тест", "badge": "Сертификат трека", "path": "Трек", "final": "Итоговый тест (10 вопросов)", "finalA": ": итоговый тест", "close": "Закрыть", "pas": "Поздравляем! Вы получили сертификат трека «{t}». Значок появится на этой странице.", "fail": "Для сертификата нужно не меньше 7 правильных ответов. Повторите уроки по вопросам с ошибками и попробуйте снова.", "ck": "Получить чек-лист в WhatsApp", "audit": "Запросить бесплатный аудит", "auditMsg": "Здравствуйте, Халил! Я прошёл тест «{t}» и хочу бесплатный аудит.", "shareP": "Мой результат в итоговом тесте «{t}»: {s}/{n}. Попробуй и ты: "}, "tr": {"q": "Soru", "pts": "puan", "streak": "üst üste", "great": "Harika, üst üste {n} doğru!", "ok": "Doğru!", "no": "Bu sefer olmadı. Doğru cevap: ", "see": " Derse git →", "next": "Sonraki soru", "res": "Sonucu gör", "stars": "yıldız", "correct": "doğru", "perfect": "Mükemmel! Ders tamamlandı olarak işaretlendi.", "good": "Çok iyi. Yanlış yaptığınız sorunun açıklamasını tekrar okuyup yeniden deneyin.", "more": "Dersin ana bölümlerine tekrar göz atın, sonra yeniden deneyin.", "again": "Tekrar oyna", "nextl": "Sonraki ders →", "share": "WhatsApp'ta paylaş", "shareL": "\"{t}\" testinde {s}/{n} yaptım. Sen de dene: ", "intro": "Dersi ne kadar öğrendiğinizi oyunla test edin: her soru 10 puan, üst üste doğrulara bonus. Hepsini doğru bilirseniz ders otomatik olarak tamamlanmış sayılır.", "lt": "Ders testi", "cnt": "{n} soru · yaklaşık 1 dakika", "best": "En iyi sonucunuz: ", "start": "Teste başla", "badge": "Yol sertifikası", "path": "Yol", "final": "Final testi (10 soru)", "finalA": ": final testi", "close": "Kapat", "pas": "Tebrikler! {t} yolunun sertifikasını kazandınız. Rozet bu sayfada görünecek.", "fail": "Sertifika için en az 7 doğru cevap gerekiyor. Yanlış yaptığınız soruların derslerine bakıp yeniden deneyin.", "ck": "Ücretsiz kontrol listesini WhatsApp'tan al", "audit": "Ücretsiz analiz iste", "auditMsg": "Merhaba Khalil! {t} testini geçtim, ücretsiz analiz istiyorum.", "shareP": "{t} final testinde {s}/{n} yaptım. Sen de dene: "}, "de": {"q": "Frage", "pts": "Punkte", "streak": "in Folge", "great": "Super, {n} richtige in Folge!", "ok": "Richtig!", "no": "Diesmal nicht. Richtige Antwort: ", "see": " Zur Lektion →", "next": "Nächste Frage", "res": "Ergebnis ansehen", "stars": "Sterne", "correct": "richtig", "perfect": "Perfekt! Die Lektion ist als abgeschlossen markiert.", "good": "Sehr gut. Lesen Sie die Erklärung zur falsch beantworteten Frage noch einmal und versuchen Sie es erneut.", "more": "Sehen Sie sich die wichtigsten Teile der Lektion noch einmal an und versuchen Sie es erneut.", "again": "Nochmal spielen", "nextl": "Nächste Lektion →", "share": "Auf WhatsApp teilen", "shareL": "Ich habe im Quiz „{t}“ {s}/{n} erreicht. Probier es selbst: ", "intro": "Prüfen Sie spielerisch, wie gut Sie die Lektion verstanden haben: 10 Punkte pro Frage und ein Bonus für richtige Antworten in Folge. Alles richtig, und die Lektion gilt automatisch als abgeschlossen.", "lt": "Lektionsquiz", "cnt": "{n} Fragen · etwa 1 Minute", "best": "Ihr bestes Ergebnis: ", "start": "Quiz starten", "badge": "Lernpfad-Zertifikat", "path": "Lernpfad", "final": "Abschlussquiz (10 Fragen)", "finalA": ": Abschlussquiz", "close": "Schließen", "pas": "Glückwunsch! Sie haben das Zertifikat für den Lernpfad {t} erhalten. Das Abzeichen erscheint auf dieser Seite.", "fail": "Für das Zertifikat brauchen Sie mindestens 7 richtige Antworten. Wiederholen Sie die Lektionen zu den falsch beantworteten Fragen und versuchen Sie es erneut.", "ck": "Kostenlose Checkliste per WhatsApp", "audit": "Kostenlose Analyse anfragen", "auditMsg": "Hallo Khalil! Ich habe das Quiz {t} bestanden und möchte eine kostenlose Analyse.", "shareP": "Ich habe im Abschlussquiz {t} {s}/{n} erreicht. Probier es selbst: "}};
  var T = I18N[LANG] || I18N.az;
  function f(s, o) { return s.replace(/\{(\w)\}/g, function (m, k) { return o[k]; }); }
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
      var l = el('span'); l.appendChild(el('b', '', opt.title)); l.appendChild(document.createTextNode(' · ' + T.q + ' ' + (i + 1) + ' / ' + qs.length));
      var r = el('span', 'qz-pts', pts + ' ' + T.pts); if (streak > 1) r.appendChild(el('span', 'qz-streak', streak + ' ' + T.streak + ' 🔥'));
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
      fb.appendChild(el('b', '', ok ? (streak > 2 ? f(T.great, { n: streak }) : T.ok) : T.no + 'ABC'.charAt(q.a) + '.'));
      fb.appendChild(document.createTextNode(q.w || ''));
      if (q.src && !ok) { var a = el('a', '', T.see); a.href = q.src.href; fb.appendChild(a); }
      box.appendChild(fb);
      var act = el('div', 'qz-act'); var nx = el('button', 'btn btn-accent', i + 1 < qs.length ? T.next : T.res); nx.type = 'button';
      nx.addEventListener('click', function () { i++; if (i < qs.length) ask(); else end(); });
      act.appendChild(nx); box.appendChild(act); nx.focus({ preventScroll: true });
    }
    function end() {
      box.innerHTML = ''; if (opt.close) box.appendChild(opt.close);
      var r = el('div', 'qz-res'); var pct = score / qs.length;
      var n = pct === 1 ? 3 : pct >= .6 ? 2 : pct > 0 ? 1 : 0;
      var stars = el('div', 'qz-stars'); stars.setAttribute('aria-label', n + ' ' + T.stars);
      for (var s = 0; s < 3; s++) stars.appendChild(el('span', s < n ? '' : 'off', '⭐'));
      r.appendChild(stars);
      r.appendChild(el('h3', '', score + ' / ' + qs.length + ' ' + T.correct + ' · ' + pts + ' ' + T.pts));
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
      var intro = hd.nextElementSibling; if (intro && intro.tagName === 'P') intro.textContent = T.intro;
      mini.parentNode.insertBefore(box, mini); mini.hidden = true; mini.style.display = 'none';
      var best = load('xb-quiz', {});
      var start = function () {
        game(box, qs, {
          title: T.lt,
          onEnd: function (s, t, p) {
            var b = load('xb-quiz', {}); if (!b[slug] || s > b[slug].s) { b[slug] = { s: s, t: t }; save('xb-quiz', b); }
            track('quiz_complete', { lesson: slug, score: s, total: t });
            if (s === t) { var done = load('xb-done', []); if (done.indexOf(slug) < 0) { var db = document.querySelector('[data-done="' + slug + '"]'); if (db) db.click(); else { done.push(slug); save('xb-done', done); } } }
          },
          endHtml: function (s, t, r) {
            r.appendChild(el('p', '', s === t ? T.perfect : s >= t - 1 ? T.good : T.more));
            var act = el('div', 'qz-act');
            var again = el('button', 'btn btn-line', T.again); again.type = 'button'; again.addEventListener('click', start); act.appendChild(again);
            if (nextA) act.appendChild(abtn('btn btn-accent', T.nextl, nextA.getAttribute('href')));
            act.appendChild(abtn('btn btn-line', T.share, waLink(f(T.shareL, { t: ltitle, s: s, n: t }) + location.origin + location.pathname), true));
            r.appendChild(act);
          }
        });
      };
      var bs = best[slug];
      box.appendChild(el('p', 'qz-q', f(T.cnt, { n: qs.length })));
      if (bs) box.appendChild(el('p', '', T.best + bs.s + ' / ' + bs.t));
      var go = el('button', 'btn btn-accent', bs ? T.again : T.start); go.type = 'button'; go.addEventListener('click', start);
      var a0 = el('div', 'qz-act'); a0.appendChild(go); box.appendChild(a0);
    }
  }

  /* 2) Dərslər səhifəsi: hər yol üçün yekun test */
  var paths = $$('.lpath[data-track]');
  if (paths.length) {
    var src = document.querySelector('script[src*="quiz.js"]');
    var base = src ? src.getAttribute('src').replace(/quiz\.js.*$/, '') : 'assets/';
    var dataP = null;
    var getData = function () { if (!dataP) dataP = fetch(base + (LANG === 'az' ? 'quiz.json' : 'quiz-' + LANG + '.json'), { credentials: 'same-origin' }).then(function (r) { return r.json(); }); return dataP; };
    var badges = load('xb-badge', {});
    var paint = function (t) {
      var id = t.getAttribute('data-track'), w = $('.tr-quiz', t), b = badges[id];
      var old = $('.tr-badge', w); if (old) old.remove();
      if (b && b.s / b.t >= .7) { var bd = el('span', 'tr-badge', '🏅 ' + T.badge + ': ' + b.s + '/' + b.t); w.insertBefore(bd, w.firstChild); }
    };
    paths.forEach(function (t) {
      var id = t.getAttribute('data-track');
      var name = ($('h3', t) || {}).textContent || T.path;
      var wrap = el('div', 'tr-quiz');
      var btn = el('button', 'btn btn-line', T.final); btn.type = 'button';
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
          var modal = el('div', 'qz-modal'); modal.setAttribute('role', 'dialog'); modal.setAttribute('aria-modal', 'true'); modal.setAttribute('aria-label', name + T.finalA);
          var box = el('div', 'qz');
          var x = el('button', 'qz-x', '×'); x.type = 'button'; x.setAttribute('aria-label', T.close);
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
                r.appendChild(el('p', '', pass ? f(T.pas, { t: name }) : T.fail));
                var act = el('div', 'qz-act');
                var again = el('button', 'btn btn-line', T.again); again.type = 'button'; again.addEventListener('click', run); act.appendChild(again);
                if (pass && ck) act.appendChild(abtn('btn btn-accent', T.ck, ck.getAttribute('href'), true));
                else if (pass) act.appendChild(abtn('btn btn-accent', T.audit, 'https://wa.me/' + WA + '?text=' + encodeURIComponent(f(T.auditMsg, { t: name })), true));
                act.appendChild(abtn('btn btn-line', T.share, waLink(f(T.shareP, { t: name, s: s, n: tot }) + location.origin + location.pathname.replace(/[^/]*$/, '') + 'dersler'), true));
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
