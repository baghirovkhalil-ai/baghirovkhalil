(function () {
  var d = document;
  var $ = function (s, c) { return (c || d).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); };
  var csrf = ($('meta[name=csrf]') || {}).content || (($('input[name=_csrf]') || {}).value) || '';

  // Silmə və s. üçün təsdiq
  $$('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) { if (!confirm(el.getAttribute('data-confirm'))) e.preventDefault(); });
  });
  // Filtr seçimi dəyişəndə formu göndər
  $$('form.filters select').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });

  function upload(file) {
    var fd = new FormData(); fd.append('image', file); fd.append('_csrf', csrf);
    return fetch('/admin/upload', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
      if (!j.ok) throw new Error(j.error || 'Yükləmə alınmadı');
      return j.url;
    });
  }

  // Şəkil sahəsi: <div data-img-field> içində input[type=text] + input[type=file] + img
  $$('[data-img-field]').forEach(function (w) {
    var txt = $('input[type=text]', w), file = $('input[type=file]', w), img = $('img', w);
    function show() { if (img) { img.src = txt.value || ''; img.style.visibility = txt.value ? 'visible' : 'hidden'; } }
    txt.addEventListener('input', show); show();
    file.addEventListener('change', function () {
      if (!file.files[0]) return;
      w.classList.add('busy');
      upload(file.files[0]).then(function (u) { txt.value = u; show(); }).catch(function (e) { alert(e.message); }).finally(function () { w.classList.remove('busy'); file.value = ''; });
    });
  });

  // Simvol sayğacı
  $$('[data-count]').forEach(function (el) {
    var max = +el.getAttribute('data-count'), lab = d.querySelector('label[for="' + el.id + '"]');
    if (!lab) return;
    var c = d.createElement('span'); c.className = 'count'; lab.appendChild(c);
    function upd() { var n = el.value.length; c.textContent = n + ' / ' + max; c.classList.toggle('bad', n > max || (max > 100 && n < 70)); }
    el.addEventListener('input', upd); upd();
  });

  // Başlıqdan slug
  var title = $('#f-title'), slug = $('#f-slug');
  if (title && slug) {
    var touched = !!slug.value;
    slug.addEventListener('input', function () { touched = true; });
    title.addEventListener('input', function () {
      if (touched) return;
      var m = { 'ə': 'e', 'ı': 'i', 'ö': 'o', 'ü': 'u', 'ş': 's', 'ç': 'c', 'ğ': 'g', 'і': 'i' };
      var r = 'абвгдеёжзийклмнопрстуфхцчшщъыьэюя'.split(''), l = 'a b v g d e e zh z i y k l m n o p r s t u f h ts ch sh sch  y  e yu ya'.split(' ');
      var s = title.value.toLowerCase().replace(/./g, function (ch) { var i = r.indexOf(ch); return m[ch] || (i > -1 ? l[i] : ch); });
      slug.value = s.normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 80);
    });
  }

  // ---------- Mətn redaktoru ----------
  var wrap = $('.ed-wrap');
  if (wrap) {
    var ed = $('.ed', wrap), src = $('.src', wrap), hidden = $('#f-content'), mode = 'wys';
    ed.innerHTML = hidden.value;
    function sync() { hidden.value = mode === 'wys' ? ed.innerHTML : src.value; }
    function cmd(c, v) { ed.focus(); d.execCommand(c, false, v || null); sync(); }
    var acts = {
      b: function () { cmd('bold'); }, i: function () { cmd('italic'); },
      h2: function () { cmd('formatBlock', 'h2'); }, h3: function () { cmd('formatBlock', 'h3'); }, p: function () { cmd('formatBlock', 'p'); },
      ul: function () { cmd('insertUnorderedList'); }, ol: function () { cmd('insertOrderedList'); },
      q: function () { cmd('formatBlock', 'blockquote'); },
      link: function () { var u = prompt('Link ünvanı (https://...)'); if (u) cmd('createLink', u); },
      unlink: function () { cmd('unlink'); },
      tldr: function () { cmd('insertHTML', '<div class="tldr"><b>Qısa cavab</b><ul><li>Əsas fikir 1</li><li>Əsas fikir 2</li></ul></div><p><br></p>'); },
      img: function () {
        var f = d.createElement('input'); f.type = 'file'; f.accept = 'image/*';
        f.onchange = function () { if (!f.files[0]) return; upload(f.files[0]).then(function (u) { var alt = prompt('Şəklin qısa təsviri (SEO üçün)') || ''; cmd('insertHTML', '<figure><img src="' + u + '" alt="' + alt.replace(/"/g, '&quot;') + '" loading="lazy"></figure><p><br></p>'); }).catch(function (e) { alert(e.message); }); };
        f.click();
      },
      clear: function () { cmd('removeFormat'); },
      html: function (btn) {
        if (mode === 'wys') { src.value = ed.innerHTML; ed.hidden = true; src.hidden = false; mode = 'src'; btn.textContent = 'Vizual'; }
        else { ed.innerHTML = src.value; src.hidden = true; ed.hidden = false; mode = 'wys'; btn.textContent = 'HTML'; }
        sync();
      }
    };
    $$('.tb button', wrap).forEach(function (b) { b.addEventListener('mousedown', function (e) { e.preventDefault(); }); b.addEventListener('click', function () { acts[b.getAttribute('data-a')](b); }); });
    ed.addEventListener('input', sync); src.addEventListener('input', sync);
    // Kənardan yapışdırılan mətni təmizlə (Word/Google Docs üslubları)
    ed.addEventListener('paste', function (e) {
      var html = (e.clipboardData || window.clipboardData).getData('text/html');
      if (!html) return;
      e.preventDefault();
      var t = d.createElement('div'); t.innerHTML = html;
      $$('*', t).forEach(function (n) { ['style', 'class', 'id', 'dir', 'lang'].forEach(function (a) { n.removeAttribute(a); }); if (/^(SPAN|FONT|O:P)$/.test(n.tagName)) { n.replaceWith.apply(n, Array.prototype.slice.call(n.childNodes)); } });
      $$('script,style,meta,link', t).forEach(function (n) { n.remove(); });
      d.execCommand('insertHTML', false, t.innerHTML); sync();
    });
    ed.closest('form').addEventListener('submit', sync);
    // Oxuma vaxtı
    var rm = $('#f-read');
    if (rm) { var btn = $('#calc-read'); if (btn) btn.addEventListener('click', function () { sync(); var w = (hidden.value.replace(/<[^>]+>/g, ' ').match(/\S+/g) || []).length; rm.value = Math.max(1, Math.round(w / 200)); }); }
    // Yadda saxlanmamış dəyişiklik xəbərdarlığı
    var dirty = false, form = ed.closest('form');
    form.addEventListener('input', function () { dirty = true; });
    form.addEventListener('submit', function () { dirty = false; });
    addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  }
})();
