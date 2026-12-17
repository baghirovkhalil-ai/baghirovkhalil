"""Şəkilləri Openverse-in rəsmi API-sindən yalnız CC0 / ictimai mülkiyyət (pulsuz kommersiya istifadəsi,
müəllif göstərmək tələb olunmur) lisenziyası ilə yükləyir.
manifest.json-dakı hər element üçün:
  ph/<name>.webp  1058x638 örtük şəkli (cover=true olanda)
  c/<name>.jpg    1200x630 sosial şəbəkə şəkli (og=true olanda), saytın mövcud üslubunda
Mənbə və müəllif məlumatı credits.json-a yazılır."""
import io, json, os, time, urllib.parse, urllib.request
from PIL import Image, ImageDraw, ImageFont, ImageOps

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
IMG = os.path.join(ROOT, 'assets', 'img')
MAN = os.path.join(ROOT, '.github', 'images', 'manifest.json')
CRED = os.path.join(ROOT, '.github', 'images', 'credits.json')
FONT = os.path.join(ROOT, 'assets', 'fonts')
UA = {'User-Agent': 'baghirovkhalil-site-image-fetch/1.0 (+https://baghirovkhalil.com)'}


def get(url):
    with urllib.request.urlopen(urllib.request.Request(url, headers=UA), timeout=40) as r:
        return r.read()


def search(q, used):
    # Əvvəl müasir stok fotolar (StockSnap, CC0), sonra bütün CC0 / ictimai mülkiyyət mənbələri
    for extra in ({'source': 'stocksnap'}, {}):
        hit = _search(q, used, extra)
        if hit:
            return hit
        time.sleep(1.5)
    return None


def _search(q, used, extra):
    params = {'q': q, 'license': 'cc0,pdm', 'aspect_ratio': 'wide', 'mature': 'false', 'page_size': 20}
    params.update(extra)
    u = 'https://api.openverse.org/v1/images/?' + urllib.parse.urlencode(params)
    for p in json.loads(get(u)).get('results', []):
        if p['id'] in used or (p.get('width') or 0) < 1100:
            continue
        return {'id': p['id'], 'src': p['url'], 'author': p.get('creator') or '', 'page': p.get('foreign_landing_url') or '',
                'license': (p.get('license') or '').upper(), 'source': p.get('source') or '', 'desc': p.get('title') or ''}
    return None


def fit(im, W, H):
    return ImageOps.fit(im.convert('RGB'), (W, H), Image.LANCZOS, centering=(0.5, 0.45))


def og(photo, title, eyebrow, out):
    S = 2
    W, H = 1200 * S, 630 * S
    im = Image.new('RGB', (W, H), (25, 26, 46))
    d = ImageDraw.Draw(im)
    pw, ph = 340 * S, 520 * S
    px, py = W - pw - 60 * S, 120 * S
    mask = Image.new('L', (pw, ph), 0)
    ImageDraw.Draw(mask).rounded_rectangle([0, 0, pw, ph + 200 * S], pw // 2, fill=255)
    im.paste(fit(photo, pw, ph), (px, py), mask)
    f8 = lambda s: ImageFont.truetype(os.path.join(FONT, 'bricolage-800.woff2'), s)
    f7 = lambda s: ImageFont.truetype(os.path.join(FONT, 'bricolage-700.woff2'), s)
    d.line([72 * S, 79 * S, 94 * S, 79 * S], fill=(213, 29, 53), width=3 * S)
    d.text((106 * S, 79 * S), eyebrow, font=f7(20 * S), fill=(245, 184, 61), anchor='lm')
    maxw = px - 122 * S
    for sz in (56, 50, 44, 40, 36):
        f = f8(sz * S)
        lines, cur = [], ''
        for wd in title.split():
            t = (cur + ' ' + wd).strip()
            if d.textlength(t, font=f) <= maxw:
                cur = t
            else:
                lines.append(cur); cur = wd
        lines.append(cur)
        if len(lines) <= 4:
            break
    lh = int(sz * 1.18 * S)
    y0 = int(H / 2 - len(lines) * lh / 2) - 10 * S
    for i, ln in enumerate(lines):
        d.text((72 * S, y0 + i * lh), ln, font=f, fill=(255, 255, 255))
    logo = Image.open(os.path.join(IMG, 'c', 'bloq-seo-nedir.jpg')).convert('RGB').crop((66, 530, 104, 584))
    im.paste(logo.resize((logo.width * S, logo.height * S), Image.LANCZOS), (66 * S, 530 * S))
    d.text((118 * S, 558 * S), 'baghirovkhalil.com', font=f7(20 * S), fill=(225, 226, 236), anchor='lm')
    im.resize((1200, 630), Image.LANCZOS).save(out, 'JPEG', quality=85, optimize=True, progressive=True)


def main():
    man = json.load(open(MAN, encoding='utf-8'))
    cred = json.load(open(CRED, encoding='utf-8')) if os.path.exists(CRED) else {}
    used = {v['id'] for v in cred.values()}
    fails = []
    for e in man:
        name = e['name']
        ph_path = os.path.join(IMG, 'ph', name + '.webp')
        c_path = os.path.join(IMG, 'c', name + '.jpg')
        need_ph = e.get('cover', True) and not os.path.exists(ph_path)
        need_c = e.get('og', True) and not os.path.exists(c_path)
        if not (need_ph or need_c):
            continue
        hit = photo = None
        qs = [e['query']] + e.get('alt', [])
        # əvvəl bütün sorğular üzrə yalnız StockSnap (keyfiyyətli müasir foto), sonra digər mənbələr
        tries = [(q, {'source': 'stocksnap'}) for q in qs] + [(q, {}) for q in qs]
        for q, extra in tries:
            try:
                hit = _search(q, used, extra)
                if hit:
                    photo = Image.open(io.BytesIO(get(hit['src']))); photo.load()
                    break
            except Exception as ex:
                print('  xəta', name, q, ex); hit = None
            time.sleep(2)
        if not hit or photo is None:
            fails.append(name); print('TAPILMADI', name); continue
        if need_ph:
            fit(photo, 1058, 638).save(ph_path, 'WEBP', quality=80, method=6)
        if need_c:
            og(photo, e['title'], e.get('eyebrow', 'Bloq'), c_path)
        used.add(hit['id'])
        cred[name] = {k: hit[k] for k in ('id', 'author', 'page', 'license', 'source', 'desc')}
        print('OK', name, hit['license'], hit['source'], hit['page'])
        time.sleep(2)
    json.dump(cred, open(CRED, 'w', encoding='utf-8'), ensure_ascii=False, indent=1, sort_keys=True)
    print('Alınmayan:', fails)


if __name__ == '__main__':
    main()
