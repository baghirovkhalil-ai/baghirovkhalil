# baghirovkhalil.com

Xəlil Bağırovun şəxsi saytı: rəqəmsal marketinq xidmətləri, kurslar, dərslər, bloq və portfolio.

Statik HTML/CSS/JS saytdır, build tələb etmir. Kök qovluq birbaşa hostinqə (Vercel, Netlify, GitHub Pages) qoyula bilər.

> Portfolio real layihələrdən ibarətdir. Uydurma rəylər, brendlər və keyslər çıxarılıb.

## Admin panel və backend (PHP + MySQL, Hostinger)

- `/admin` — müraciətlər (CRM), kurs qeydiyyatları, bloq/dərs redaktoru, sayt mətnləri, portfolio, ayarlar.
- İlk dəfə `/admin/install` açılır: Hostinger-də yaradılmış MySQL bazasının məlumatları və admin e-poçt/şifrəsi yazılır.
- Konfiqurasiya və yüklənən şəkillər veb qovluğundan kənarda saxlanır: `../bk-data/` (deploy zamanı silinmir).
- Bütün səhifələr `render.php`-dən keçir: statik HTML oxunur, paneldəki dəyişikliklər tətbiq olunur. Baza işləməsə, statik fayl olduğu kimi göstərilir.
- Formalar müraciəti `POST /api/lead`-ə göndərir, sonra WhatsApp açılır. Yeni müraciət `info@baghirovkhalil.com`-a bildiriş kimi gəlir.
- Redaktə olunan mətnlər HTML-də `<!--cms:açar-->...<!--/cms:açar-->` markerləri ilə işarələnib.
- Paneldə yaradılan yazıların sitemap-i: `/sitemap-posts.xml`.
