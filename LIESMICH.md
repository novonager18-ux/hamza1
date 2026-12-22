# AtlasBrücke – دليل الرفع على Hostinger

هذا الملف للاستعمال الداخلي فقط. لا يظهر في الموقع، لأن ملف `.htaccess` يمنع عرضه.

---

## 1. البيانات الوحيدة المطلوب استبدالها: البريد الإلكتروني

قبل الرفع، نفّذ عملية "بحث واستبدال" في ملفين:

| ابحث عن | استبدلها بـ | الملفات وعدد المواضع |
|---|---|---|
| `kontakt@atlasbruecke.de` | بريدك الاحترافي، مثلاً `kontakt@domainkum.de` | `index.html` (5 مواضع) · `anfrage.php` (موضعان، في السطرين 2 و3) |

**تنبيه مهم:** يجب أن يكون هذا البريد منشأً فعلاً في Hostinger على نطاقك، من لوحة hPanel ← Emails. بدون ذلك لن تُرسَل الطلبات.

السطر 4 في `anfrage.php`:
- `$BESTAETIGUNG = true;` ← تصل الشركة رسالة تأكيد تلقائية برقم الطلب.
- اجعله `false` إذا لم ترد إرسال هذه الرسالة.

---

## 2. خطوات الرفع على Hostinger

1. ادخل إلى **hPanel**، ثم **Websites**، ثم **Manage** للموقع، ثم **File Manager**.
2. افتح مجلد `public_html`، واحذف ملف `default.php` إن وُجد.
3. اضغط **Upload** وارفع ملف الـ zip، ثم اضغط عليه بالزر الأيمن واختر **Extract**.
4. **مهم:** يجب أن تكون الملفات مباشرة داخل `public_html`، وليس داخل مجلد فرعي اسمه `atlasbruecke`. إن ظهر هذا المجلد، فادخل إليه، وحدّد كل محتواه، واستعمل **Move** لنقله إلى `public_html`.
   - الملف `.htaccess` مخفي، فلا تنسَ نقله. فعّل خيار إظهار الملفات المخفية إن لم تره.
5. من **Security**، ثم **SSL**، فعّل شهادة SSL المجانية. الموقع يحوّل الزوار تلقائياً إلى https.
6. افتح موقعك، وأرسل طلباً تجريبياً كاملاً من نموذج الطلب، ثم تأكد من وصول:
   - الطلب إلى بريدك، ومعه المرفق إن أضفت ملفاً.
   - رسالة التأكيد إلى البريد الذي كتبته في النموذج.

**الصفحات القانونية:** روابط أسفل الصفحة ورابط الموافقة في النموذج تنتظر ملفين بهذين الاسمين بالضبط في `public_html`:
- `impressum.html`
- `datenschutz.html`

---

## 3. محتوى الحزمة

| الملف | الدور |
|---|---|
| `index.html` | الموقع كاملاً: الواجهة، والخدمات، والمراحل، والمجالات، والأسئلة، ونموذج الطلب |
| `anfrage.php` | يستقبل الطلبات ويرسلها بالبريد، مع رقم طلب وإمكانية إرفاق ملف |
| `style.css` | التنسيق المشترك |
| `.htaccess` | يفرض HTTPS، ويضيف ترويسات الأمان، ويضغط الملفات ويخزنها مؤقتاً، ويحمي هذا الدليل من الظهور |
| `404.html` | صفحة احترافية تظهر عند فتح رابط غير موجود |
| `robots.txt` | تعليمات لمحركات البحث |
| `fonts/` | خط Manrope محفوظ محلياً (ترخيص OFL) |
| `img/` | الصورتان، والشعار، والأيقونات، والرسوم الاحتياطية، وصورة المشاركة |

---

## 4. الصور الحقيقية عبر Gemini

**الحالة الحالية:** الصورتان مُدرجتان في الحزمة (`foto-hero.webp` و`foto-sprachkurs.webp`)، وصورة المشاركة `og-image.jpg` مبنية من صورة الواجهة.

لتغيير أي صورة لاحقاً، ضع صورة جديدة في `img/` بالاسم نفسه، فتظهر تلقائياً دون تعديل أي سطر في الكود. وإذا حُذفت الصورة، يظهر الرسم الاحتياطي مكانها.

| اسم الملف المطلوب | مكانه في الموقع | النسبة المطلوبة |
|---|---|---|
| `img/foto-hero.webp` | الواجهة الرئيسية | 4:3 أفقية |
| `img/foto-sprachkurs.webp` | قسم "Warum Marokko" | 7:6 تقريباً (شبه مربعة) |

### البرومبت 1: الواجهة الرئيسية (`foto-hero`)

```
Professional editorial photograph, 4:3 landscape. A young apprentice in clean navy work clothes
in a bright, modern German workshop, seen from the side and slightly from behind, face not
recognizable, carefully working on an electrical panel. Soft natural daylight from large windows,
shallow depth of field, calm and confident mood. Subtle color palette of deep petrol blue and
warm coral accents. No text, no logos, no watermarks. Photorealistic, high resolution.
```

### البرومبت 2: قسم Warum Marokko (`foto-sprachkurs`)

```
Professional editorial photograph, nearly square (7:6). A modern language classroom in Morocco,
young adult students seen from behind attentively following a German lesson, a softly blurred
whiteboard in the background. Warm afternoon light through a window with a subtle Moroccan zellige
tile pattern on the wall. Calm, focused, optimistic atmosphere. Petrol blue and sand tones with a
touch of coral. No readable text, no logos. Photorealistic, high resolution.
```

**ملاحظات:**
- الوجوه في البرومبتين غير واضحة عمداً. الهدف ألا تُفهم الصور على أنها لمرشحين حقيقيين.
- إذا خرجت الصورة بنص مقروء أو بشعار، فأعد توليدها.

### ما تفعله بعد التوليد (اختر أحد الطريقين)

- **الطريق الأسهل:** أرسل لي الصورتين هنا كما هما، وأنا أتولى ضبط المقاس والتحويل إلى WebP والضغط وإدراجهما في الحزمة.
- **إن أردت فعلها بنفسك:**
  1. افتح [squoosh.app](https://squoosh.app)، فهو يعالج الصورة داخل متصفحك دون رفعها.
  2. اختر WebP بجودة 78، وعرض 1600 بكسل.
  3. احفظ الملف بالاسم المطلوب حرفياً داخل `img/`.
