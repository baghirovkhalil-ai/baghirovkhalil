/* AI köməkçi pəncərəsi. v2.js düyməyə basılanda yükləyir: window.BK_CHAT.open() */
(function () {
  if (window.BK_CHAT) return;
  var d = document, LG = (d.documentElement.lang || 'az').slice(0, 2), P = LG === 'az' ? '/' : '/' + LG + '/';
  var T = {
    az: { n: 'AI köməkçi', s: 'Marketinq, xidmət və kurs haqqında soruşun', hi: 'Salam! Mən Xəlilin AI köməkçisiyəm. Reklam, SMM, SEO, sayt və ya kurslar haqqında nə bilmək istəyirsiniz?', ph: 'Sualınızı yazın', send: 'Göndər', close: 'Bağla', wa: 'WhatsApp-da yaz', note: 'Cavabları AI yazır və səhv edə bilər. Söhbət saxlanılır. Şifrə və kart nömrəsi yazmayın.', pv: 'Məxfilik', ft: 'Xəlil sizinlə əlaqə saxlasın', nm: 'Adınız', tl: 'Telefon (WhatsApp)', fb: 'Göndər', ok: 'Təşəkkürlər! Müraciətiniz Xəlilə çatdı. İş saatlarında (B.e – Cümə, 10:00–19:00) sizə yazacaq.', bad: 'Telefon nömrəsini tam yazın', err: 'Cavab gəlmədi. Bir az sonra yenidən yazın və ya WhatsApp-dan soruşun.', lim: 'Çox mesaj göndərdiniz. Bir az sonra davam edin və ya WhatsApp-dan yazın.', wt: 'Salam Xəlil! Saytdakı söhbətdən yazıram.', log: 'Söhbət',
      q: { d: ['Mənim biznesimə hansı reklam uyğundur?', 'Qiymət nədən asılıdır?', 'Pulsuz auditdə nə yoxlanılır?'], w: ['Sayt neçə günə hazır olur?', 'Sayt üçün məndən nə lazımdır?', 'Qiymət nədən asılıdır?'], k: ['Sıfırdan haradan başlayım?', 'Hansı kurs mənə uyğundur?', 'Pulsuz dərslər var?'], b: ['Bu yazını qısa izah et', 'Bunu öz biznesimə necə tətbiq edim?', 'Pulsuz audit istəyirəm'], r: ['Bu sahədə hansı kanal yaxşı işləyir?', 'Reklama nədən başlamalıyam?', 'Qiymət nədən asılıdır?'] } },
    en: { n: 'AI assistant', s: 'Ask about marketing, services and courses', hi: 'Hi! I’m Khalil’s AI assistant. What would you like to know about ads, SMM, SEO, websites or courses?', ph: 'Type your question', send: 'Send', close: 'Close', wa: 'Message on WhatsApp', note: 'Answers are written by AI and can be wrong. The chat is stored. Don’t share passwords or card numbers.', pv: 'Privacy', ft: 'Have Khalil contact you', nm: 'Your name', tl: 'Phone (WhatsApp)', fb: 'Send', ok: 'Thank you! Khalil has your request and will write to you during working hours (Mon–Fri, 10:00–19:00 Baku time).', bad: 'Enter the full phone number', err: 'No answer came through. Try again shortly or ask on WhatsApp.', lim: 'That’s a lot of messages. Continue a bit later or write on WhatsApp.', wt: 'Hi Khalil! I’m writing from the chat on your website.', log: 'Chat',
      q: { d: ['Which ads suit my business?', 'What does the price depend on?', 'What does the free audit cover?'], w: ['How long does a website take?', 'What do you need from me for a website?', 'What does the price depend on?'], k: ['Where should a beginner start?', 'Which course suits me?', 'Are there free lessons?'], b: ['Summarise this article', 'How do I apply this to my business?', 'I’d like a free audit'], r: ['Which channel works best in this industry?', 'How should I start advertising?', 'What does the price depend on?'] } },
    ru: { n: 'AI-помощник', s: 'Спросите о маркетинге, услугах и курсах', hi: 'Здравствуйте! Я AI-помощник Халила. Что вы хотите узнать о рекламе, SMM, SEO, сайтах или курсах?', ph: 'Напишите вопрос', send: 'Отправить', close: 'Закрыть', wa: 'Написать в WhatsApp', note: 'Ответы пишет AI, он может ошибаться. Переписка сохраняется. Не пишите пароли и номера карт.', pv: 'Конфиденциальность', ft: 'Пусть Халил свяжется с вами', nm: 'Ваше имя', tl: 'Телефон (WhatsApp)', fb: 'Отправить', ok: 'Спасибо! Халил получил вашу заявку и напишет в рабочее время (Пн–Пт, 10:00–19:00 по Баку).', bad: 'Укажите номер полностью', err: 'Ответ не пришёл. Попробуйте чуть позже или напишите в WhatsApp.', lim: 'Слишком много сообщений. Продолжите чуть позже или напишите в WhatsApp.', wt: 'Здравствуйте, Халил! Пишу из чата на сайте.', log: 'Чат',
      q: { d: ['Какая реклама подойдёт моему бизнесу?', 'От чего зависит цена?', 'Что входит в бесплатный аудит?'], w: ['За сколько делается сайт?', 'Что нужно от меня для сайта?', 'От чего зависит цена?'], k: ['С чего начать с нуля?', 'Какой курс мне подойдёт?', 'Есть бесплатные уроки?'], b: ['Кратко объясни эту статью', 'Как применить это в моём бизнесе?', 'Хочу бесплатный аудит'], r: ['Какой канал лучше работает в этой сфере?', 'С чего начать рекламу?', 'От чего зависит цена?'] } },
    tr: { n: 'Yapay zekâ asistanı', s: 'Pazarlama, hizmet ve kursları sorun', hi: 'Merhaba! Ben Khalil’in yapay zekâ asistanıyım. Reklam, SMM, SEO, web sitesi veya kurslar hakkında ne öğrenmek istersiniz?', ph: 'Sorunuzu yazın', send: 'Gönder', close: 'Kapat', wa: 'WhatsApp’tan yaz', note: 'Yanıtları yapay zekâ yazar, hata yapabilir. Sohbet kaydedilir. Şifre ve kart numarası yazmayın.', pv: 'Gizlilik', ft: 'Khalil sizinle iletişime geçsin', nm: 'Adınız', tl: 'Telefon (WhatsApp)', fb: 'Gönder', ok: 'Teşekkürler! Talebiniz Khalil’e ulaştı. Mesai saatlerinde (Pzt–Cum, Bakü saatiyle 10:00–19:00) size yazacak.', bad: 'Telefon numarasını eksiksiz yazın', err: 'Yanıt gelmedi. Biraz sonra tekrar deneyin veya WhatsApp’tan sorun.', lim: 'Çok fazla mesaj gönderdiniz. Biraz sonra devam edin veya WhatsApp’tan yazın.', wt: 'Merhaba Khalil! Sitedeki sohbetten yazıyorum.', log: 'Sohbet',
      q: { d: ['İşletmeme hangi reklam uygun?', 'Fiyat neye bağlı?', 'Ücretsiz denetim neleri kapsar?'], w: ['Web sitesi kaç günde hazır olur?', 'Site için benden ne gerekiyor?', 'Fiyat neye bağlı?'], k: ['Sıfırdan nereden başlamalıyım?', 'Hangi kurs bana uygun?', 'Ücretsiz ders var mı?'], b: ['Bu yazıyı kısaca açıkla', 'Bunu işletmeme nasıl uygularım?', 'Ücretsiz denetim istiyorum'], r: ['Bu sektörde hangi kanal iyi çalışır?', 'Reklama nereden başlamalıyım?', 'Fiyat neye bağlı?'] } },
    de: { n: 'KI-Assistent', s: 'Fragen zu Marketing, Leistungen und Kursen', hi: 'Hallo! Ich bin der KI-Assistent von Khalil. Was möchten Sie über Werbung, Social Media, SEO, Websites oder Kurse wissen?', ph: 'Ihre Frage', send: 'Senden', close: 'Schließen', wa: 'Auf WhatsApp schreiben', note: 'Die Antworten sind automatisch erstellt und können Fehler enthalten. Der Chat wird gespeichert. Bitte keine Passwörter oder Kartennummern senden.', pv: 'Datenschutz', ft: 'Khalil soll sich bei Ihnen melden', nm: 'Ihr Name', tl: 'Telefon (WhatsApp)', fb: 'Senden', ok: 'Vielen Dank! Khalil hat Ihre Anfrage und schreibt Ihnen zu den Arbeitszeiten (Mo–Fr, 10:00–19:00 Uhr, Baku).', bad: 'Bitte die vollständige Telefonnummer eingeben', err: 'Es kam keine Antwort. Versuchen Sie es gleich noch einmal oder fragen Sie auf WhatsApp.', lim: 'Zu viele Nachrichten. Bitte später fortfahren oder auf WhatsApp schreiben.', wt: 'Hallo Khalil! Ich schreibe aus dem Chat auf Ihrer Website.', log: 'Chat',
      q: { d: ['Welche Werbung passt zu meinem Unternehmen?', 'Wovon hängt der Preis ab?', 'Was umfasst das kostenlose Audit?'], w: ['Wie lange dauert eine Website?', 'Was brauchen Sie von mir für die Website?', 'Wovon hängt der Preis ab?'], k: ['Wo fange ich als Einsteiger an?', 'Welcher Kurs passt zu mir?', 'Gibt es kostenlose Lektionen?'], b: ['Fassen Sie diesen Artikel zusammen', 'Wie setze ich das in meinem Unternehmen um?', 'Ich möchte ein kostenloses Audit'], r: ['Welcher Kanal funktioniert in dieser Branche?', 'Wie starte ich mit Werbung?', 'Wovon hängt der Preis ab?'] } }
  }[LG] || null;
  if (!T) return;
  var SS = 'bk_chat', st = { sid: '', m: [], lead: false }, busy = false, last = null;
  try { st = Object.assign(st, JSON.parse(sessionStorage.getItem(SS) || '{}')); } catch (e) {}
  function save() { try { st.m = st.m.slice(-40); sessionStorage.setItem(SS, JSON.stringify(st)); } catch (e) {} }
  function track(ev, o) { try { (window.dataLayer = window.dataLayer || []).push(Object.assign({ event: ev }, o || {})); } catch (e) {} }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function inline(s) {
    return esc(s).replace(/\*\*([^*\n]+)\*\*/g, '<strong>$1</strong>').replace(/(^|[^*])\*([^*\n]+)\*(?!\*)/g, '$1$2')
      .replace(/\[([^\]]+)\]\((\/[^)\s"']*|https:\/\/wa\.me\/994508756917[^)\s"']*)\)/g, function (_, a, u) { return '<a href="' + u + '"' + (u[0] === '/' && u[1] !== '/' ? '' : ' target="_blank" rel="noopener"') + '>' + a + '</a>'; });
  }
  function md(s) {
    var out = [], li = null, tag = '';
    function flush() { if (li) { out.push('<' + tag + '>' + li.join('') + '</' + tag + '>'); li = null; } }
    String(s).split(/\n+/).forEach(function (l) {
      l = l.trim().replace(/^#+\s*/, ''); if (!l) return;
      var b = /^[-*•]\s+(.*)/.exec(l), n = /^\d+[.)]\s+(.*)/.exec(l), t = b ? 'ul' : n ? 'ol' : '';
      if (t) { if (li && tag !== t) flush(); if (!li) { li = []; tag = t; } li.push('<li>' + inline((b || n)[1]) + '</li>'); }
      else { flush(); out.push('<p>' + inline(l) + '</p>'); }
    });
    flush(); return out.join('');
  }
  // Pulsuz AI planı Aİ, Böyük Britaniya və İsveçrədə işlədilə bilməz: orada server hazır cavab verir
  var EU = (function () { try { var z = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; return /^(Europe\/(?!Istanbul|Moscow|Kaliningrad|Samara|Saratov|Volgograd|Astrakhan|Ulyanovsk|Kirov|Simferopol|Minsk|Kiev|Kyiv|Uzhgorod|Zaporozhye|Chisinau|Tiraspol|Tirane|Belgrade|Sarajevo|Skopje|Podgorica)|Atlantic\/(Reykjavik|Azores|Madeira|Canary)|Asia\/(Nicosia|Famagusta)|Arctic\/)/.test(z) ? 1 : 0; } catch (e) { return 0; } })();
  var path = location.pathname.replace(/^\/|\/$/g, '') || 'index', rel = path.replace(/^(en|ru|tr|de)(\/|$)/, '');
  var set = /^xidmetler\/veb-sayt/.test(rel) ? 'w' : /^(kurslar|dersler$)/.test(rel) ? 'k' : /^(bloq|dersler)\//.test(rel) ? 'b' : /^reklam\//.test(rel) ? 'r' : 'd';
  var X = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">';
  var box = d.createElement('section'); box.className = 'bkc'; box.hidden = true; box.setAttribute('role', 'dialog'); box.setAttribute('aria-label', T.n);
  box.innerHTML = '<div class="bkc-h"><i class="bkc-m"></i><span><b>' + esc(T.n) + '</b><small>' + esc(T.s) + '</small></span>' +
    '<a href="https://wa.me/994508756917?text=' + encodeURIComponent(T.wt) + '" target="_blank" rel="noopener" aria-label="' + esc(T.wa) + '" title="WhatsApp"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"></svg></a>' +
    '<button type="button" data-x aria-label="' + esc(T.close) + '">' + X + '<path d="M6 6l12 12M18 6 6 18"/></svg></button></div>' +
    '<div class="bkc-l" role="log" aria-live="polite" aria-label="' + esc(T.log) + '" tabindex="0"></div>' +
    '<form class="bkc-i"><textarea rows="1" maxlength="800" placeholder="' + esc(T.ph) + '" aria-label="' + esc(T.ph) + '"></textarea><button type="submit" aria-label="' + esc(T.send) + '" disabled>' + X + '<path d="M5 12h14M13 6l6 6-6 6"/></svg></button></form>';
  d.body.appendChild(box);
  var logo = d.querySelector('.brand svg, .hdr svg'), wa = d.querySelector('.wa-fab svg');
  if (logo) box.querySelector('.bkc-m').appendChild(logo.cloneNode(true));
  if (wa) box.querySelector('.bkc-h a svg').innerHTML = wa.innerHTML;
  var L = box.querySelector('.bkc-l'), ta = box.querySelector('textarea'), sb = box.querySelector('.bkc-i button');
  function end(el) { L.scrollTop = el && el.offsetHeight > L.clientHeight - 60 ? el.offsetTop - L.offsetTop - 12 : L.scrollHeight; }
  function bub(r, t) { var b = d.createElement('div'); b.className = 'bkc-b' + (r === 'u' ? ' u' : ''); if (r === 'u') b.textContent = t; else b.innerHTML = md(t); L.appendChild(b); end(b); return b; }
  function say(r, t) { st.m.push([r, t]); save(); return bub(r, t); }
  function form() {
    if (st.lead || L.querySelector('.bkc-f')) return;
    var f = d.createElement('form'); f.className = 'bkc-f';
    f.innerHTML = '<b>' + esc(T.ft) + '</b><label for="bkc-n">' + esc(T.nm) + '</label><input id="bkc-n" autocomplete="name" maxlength="100"><label for="bkc-p">' + esc(T.tl) + '</label><input id="bkc-p" type="tel" inputmode="tel" autocomplete="tel" maxlength="30" required><input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true"><button type="submit">' + esc(T.fb) + '</button>';
    f.addEventListener('submit', function (e) {
      e.preventDefault(); var p = f.querySelector('#bkc-p'), b = f.querySelector('button');
      if ((p.value.match(/\d/g) || []).length < 9) { p.setCustomValidity(T.bad); p.reportValidity(); p.oninput = function () { p.setCustomValidity(''); }; return; }
      b.disabled = true;
      call({ lead: { name: f.querySelector('#bkc-n').value.trim(), phone: p.value.trim(), website: f.querySelector('.hp').value } }).then(function (j) {
        f.remove(); done(); say('b', T.ok); }).catch(function (er) { b.disabled = false; bub('b', er === 429 ? T.lim : T.err); });
    });
    L.appendChild(f); end(f);
  }
  function done() { if (st.lead) return; st.lead = true; save(); track('generate_lead', { method: 'ai_chat' }); }
  function call(o) {
    var src = {}; try { src = JSON.parse(localStorage.getItem('bk_src') || '{}') || {}; } catch (e) {}
    var c = window.AbortController ? new AbortController() : null, tm = c && setTimeout(function () { c.abort(); }, 32000);
    return fetch('/api/chat', { method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin', signal: c ? c.signal : undefined, body: JSON.stringify(Object.assign({ sid: st.sid, lang: LG, page: path, eu: EU, src: src }, o)) })
      .then(function (r) { clearTimeout(tm); if (!r.ok) throw r.status; return r.json(); }).then(function (j) { if (!j.ok) throw 0; if (j.sid) { st.sid = j.sid; save(); } return j; });
  }
  function ask(t) {
    t = t.trim(); if (!t || busy) return;
    busy = true; sb.disabled = true; var c = L.querySelector('.bkc-q'); if (c) c.remove();
    say('u', t); track('chat_message', { n: st.m.length });
    var w = d.createElement('div'); w.className = 'bkc-b bkc-t'; w.innerHTML = '<i></i><i></i><i></i>'; L.appendChild(w); end(w);
    call({ text: t }).then(function (j) { w.remove(); say('b', j.text); if (j.lead) done(); if (j.form) form(); })
      .catch(function (e) { w.remove(); bub('b', (e === 429 ? T.lim : T.err) + '\n[' + T.wa + '](https://wa.me/994508756917)'); })
      .then(function () { busy = false; sb.disabled = !ta.value.trim(); });
  }
  box.querySelector('.bkc-i').addEventListener('submit', function (e) { e.preventDefault(); if (busy) return; var v = ta.value; ta.value = ''; size(); ask(v); });
  function size() { ta.style.height = 'auto'; ta.style.height = Math.min(120, Math.max(46, ta.scrollHeight + 2)) + 'px'; sb.disabled = busy || !ta.value.trim(); }
  ta.addEventListener('input', size);
  ta.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); if (!busy) { var v = ta.value; ta.value = ''; size(); ask(v); } } });
  function close() { box.hidden = true; d.documentElement.classList.remove('bkc-on'); setTimeout(function () { var f = last && last !== d.body ? last : d.querySelector('.ai-fab'); if (f) f.focus(); }, 60); }
  box.querySelector('[data-x]').addEventListener('click', close);
  box.addEventListener('keydown', function (e) { if (e.key === 'Escape') { e.stopPropagation(); close(); } });
  // Mobil klaviatura açılanda pəncərə görünən hissəyə sığsın
  if (window.visualViewport) visualViewport.addEventListener('resize', function () { if (innerWidth <= 560 && !box.hidden) { box.style.height = visualViewport.height + 'px'; end(L.lastElementChild); } else box.style.height = ''; });
  var note = d.createElement('p'); note.className = 'bkc-n'; note.innerHTML = esc(T.note) + ' <a href="' + P + 'mexfilik">' + esc(T.pv) + '</a>'; L.appendChild(note);
  bub('b', T.hi);
  if (st.m.length) st.m.forEach(function (x) { bub(x[0], x[1]); });
  else { var qs = d.createElement('div'); qs.className = 'bkc-q'; T.q[set].forEach(function (t) { var b = d.createElement('button'); b.type = 'button'; b.textContent = t; b.addEventListener('click', function () { ask(t); ta.focus(); }); qs.appendChild(b); }); L.appendChild(qs); }
  window.BK_CHAT = { open: function (from) { last = d.activeElement; box.hidden = false; d.documentElement.classList.add('bkc-on'); track('chat_open', { page: path }); end(L.lastElementChild); if (!st.m.length) L.scrollTop = 0; if (innerWidth > 560) ta.focus(); else box.querySelector('[data-x]').focus(); }, ask: ask };
})();
