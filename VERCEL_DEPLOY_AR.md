# WASLAMOASTA — دليل النشر على Vercel

## 1. ما تم تجهيزه في المستودع

- `Dockerfile.vercel` — صورة FrankenPHP مع PHP 8.4 وإضافات PDO MySQL وGD وMbstring وFileinfo وOpenSSL وIntl وZip.
- `Caddyfile` — يخدم جذر المشروع ويحجب المسارات الخاصة (`app`, `config`, `database`, `docs`, `lang`, `storage`, `tests`, `tools`, `vendor`, `.env`).
- `.dockerignore` و`.gitignore` — لمنع أسرار التطوير والملفات المؤقتة من الصورة/Mستودع.
- `.env.vercel.example` — أسماء متغيرات البيئة المطلوبة، بدون قيم حقيقية.
- `tools/install-hosted.php` — مثبّت CLI لتطبيق الهجرات وإنشاء أول مدير تقني على قاعدة مُدارة.
- دعم متغيرات البيئة في `app/bootstrap.php` و`app/Core/InstallLock.php` حتى يعمل التطبيق بدون `config/config.php`.
- مسار صحي `?r=health` يُرجع `{"status":"ok"}`.

> ملاحظة: وفق دليل Vercel، وجود `Dockerfile.vercel` في جذر المشروع يجعل Vercel يختار تلقائياً Container preset، ولا حاجة إلى `vercel.json`.

## 2. إنشاء مستودع GitHub

المستودع المطلوب: **public** باسم `waslamoasta`.

```bash
git init
git add .
git commit -m "WASLAMOASTA: clean XAMPP project with Vercel container config"
git branch -M main
git remote add origin https://github.com/<YOUR_GITHUB_USERNAME>/waslamoasta.git
git push -u origin main
```

استبدل `<YOUR_GITHUB_USERNAME>` باسم حسابك على GitHub. لم يتم تضمين أي token في الملفات.

## 3. استيراد المشروع في Vercel

1. افتح https://vercel.com/new واستورد مستودع `waslamoasta`.
2. اترك Framework على **Container** (أو سيُكتشف تلقائياً من `Dockerfile.vercel`).
3. أضف متغيرات البيئة من `.env.vercel.example` إلى **Settings → Environment Variables**.
4. انشر Preview أولاً، ثم Production بعد نجاح الفحص.

## 4. المتغيرات المطلوبة

| المتغير | الوصف |
|---|---|
| `POSTGRES_HOST` | مضيف MySQL مُدار |
| `POSTGRES_PORT` | المنفذ، غالباً `3306` |
| `POSTGRES_DATABASE` | اسم قاعدة البيانات |
| `POSTGRES_USER` | مستخدم قاعدة البيانات |
| `POSTGRES_PASSWORD` | كلمة مرور قاعدة البيانات |
| `WASLA_INSTALLED=1` | يعني أن قاعدة البيانات جاهزة |
| `WASLA_STORAGE` | مسار مؤقت للسجلات/المرفقات، الافتراضي `/tmp/waslamoasta-storage` |
| `APP_ENV=prod` | بيئة التشغيل |
| `ADMIN_EMAIL` | بريد أول مدير تقني، يُستخدم مرة واحدة |
| `ADMIN_PASSWORD` | كلمة مرور المدير، 12 حرفاً على الأقل |

لا تضع `config/config.php` ولا قيم الأسرار في Git.

## 5. تجهيز قاعدة البيانات المُدارة

بعد توفر `POSTGRES_*`، شغّل محلياً:

```bash
# PowerShell
$env:POSTGRES_HOST="..."; $env:POSTGRES_DATABASE="..."; $env:POSTGRES_USER="..."; $env:POSTGRES_PASSWORD="..."
$env:ADMIN_EMAIL="admin@your-domain"; $env:ADMIN_PASSWORD="strong-password"
php tools/install-hosted.php (يقرأ POSTGRES_URL تلقائياً من .env.local)
```

الأداة تطبّق `001`, `002`, `004`, `005` فقط، ولا تحمل بيانات تجريبية.

## 6. التحقق بعد النشر

- `https://<deployment>/?r=health` → `{"status":"ok"}`
- `https://<deployment>/?r=home` → الصفحة الرئيسية
- `https://<deployment>/?r=complaint/submit` → معالج الشكاية
- `https://<deployment>/assets/css/app.css` → ملف CSS
- تحقق أن `/config/config.php` يُرجع 404.

## 7. قبل استخدام بيانات حقيقية

النشر الحالي جاهز تقنياً لكنه غير مكتمل للإنتاج الفعلي لأن Vercel بلا تخزين محلي دائم:

1. انقل المرفقات والوثائق إلى Vercel Blob أو Cloudflare R2.
2. انقل جلسات PHP إلى Redis أو قاعدة بيانات مشتركة.
3. انقل النسخ الاحتياطية إلى تخزين خارج الحاوية.
4. فعّل TLS (Vercel يوفره تلقائياً) وتأكد من أن `Secure` cookie يعمل.
5. راجع الإعدادات المؤقتة (`retention.*`, `statistics.min_group_size`) مع الجهة المعنية.

هذه ليست مطلوبة لإنشاء المستودع أو نشر Preview، لكنها مطلوبة قبل استقبال بيانات مواطنين حقيقية.
