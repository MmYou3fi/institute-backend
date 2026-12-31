# گزارش نهایی — پشتیبانی، بکاپ‌گیری و بازگردانی (Backup & Support)

تاریخ: 2026-12-31
شاخه: `assignments`
محدوده: فقط بک‌اند PHP. فرانت‌اند، `.env` واقعی، APIهای قبلی و داده‌های دیتابیس تغییر نکردند. Commit/Push انجام نشد.

## ۱. خلاصه کار

- چهار جدول جدید در Migration و `database/schema.sql` ساخته شد (اجرا نشد).
- موتور بکاپ کامل با کشف پویا از `INFORMATION_SCHEMA`، مرتب‌سازی توپولوژیکی FK، خروجی XLSX سه‌شیتی با `ZipArchive`، Manifest امضاشده با HMAC-SHA256 و ZIP قابل دانلود پیاده شد.
- اعتبارسنجی Dry-Run و بازگردانی امن با قفل `GET_LOCK`، Rate Limit رمز، Transaction، بدون `TRUNCATE`، Safety Snapshot خصوصی و Rollback/بازیابی از Snapshot پیاده شد.
- سیستم تیکت پشتیبانی با ذخیره‌سازی خصوصی پیوست‌ها، تشخیص واقعی MIME، SMTP/TLS با پیوست و ایمیل HTML RTL/Text، و دانلود امن پیوست پیاده شد.
- ۹ مسیر جدید (۸ اندپوینت اصلی + دانلود پیوست) با Middleware ادمین ثبت شد.
- تست‌های بدون دیتابیس: `php tools/backup-support-dbless-test.php` → **Passed: 176, Failed: 0**.
- تست‌های قبلی همچنان پاس هستند: `assignments-dbless-test.php` (142/142) و `exam-dbless-test.php` (151/151).

## ۲. فایل‌های جدید

| فایل | کار |
| :--- | :--- |
| `database/migrations/2026_12_28_backup_and_support.sql` | ساخت `backup_logs`، `support_tickets`، `support_ticket_attachments`، `backup_auth_attempts` با `IF NOT EXISTS`. **اجرا نشد.** |
| `Models/Backup.php` | لیست/جزئیات تاریخچه، تولید کد ۶ رقمی، ثبت Log با تلاش مجدد در برخورد یکتا |
| `Models/SupportTicket.php` | ثبت/به‌روزرسانی/خواندن تیکت و پیوست، کد ۶ رقمی، URL دانلود |
| `Helpers/BackupService.php` | کشف پویا، Manifest/HMAC، ZIP، قفل، احراز مجدد رمز + Rate Limit، Snapshot، Validate و Restore |
| `Helpers/BackupXlsxWriter.php` | نویسنده `.xlsx` بومی با `inlineStr`، حفاظت Formula Injection و سه شیت |
| `Helpers/BackupXlsxReader.php` | خواننده امن `.xlsx` با رد DOCTYPE/ENTITY و فرمول، پشتیبانی sharedStrings |
| `Helpers/SmtpMailer.php` | SMTP فارسی با SMTPS/STARTTLS/AUTH LOGIN و پیوست |
| `Helpers/SupportInput.php` | اعتبارسنجی خالص فرم تیکت و حذف CR/LF |
| `Helpers/SupportUpload.php` | تشخیص MIME واقعی، ذخیره‌سازی خصوصی، بررسی مسیر امن، نام هدر تک‌پسوندی |
| `Controllers/BackupController.php` | ۵ اندپوینت بکاپ و تاریخچه |
| `Controllers/SupportTicketController.php` | ۴ اندپوینت تیکت (شامل دانلود پیوست) |
| `tools/backup-support-dbless-test.php` | ۱۷۶ تست بدون دیتابیس |
| `docs/backup-support.md` | مستندات کامل فیچر |
| `storage/backups/.gitkeep`, `storage/support/.gitkeep` | ریشه‌ی مسیرهای خصوصی بیرون از `public` |

## ۳. فایل‌های تغییرکرده

| فایل | تغییر |
| :--- | :--- |
| `routes/api.php` | افزودن دو `use` و ۹ مسیر جدید در انتهای فایل؛ مسیرهای قبلی دست‌نخورده؛ CRLF حفظ شد |
| `database/schema.sql` | افزودن فقط چهار جدول جدید (شماره‌های ۲۶ تا ۲۹) در انتها؛ CRLF حفظ شد |
| `Core/Cors.php` | افزودن `X-Backup-Code, X-Backup-Tables, X-Backup-Rows` به `Access-Control-Expose-Headers` |
| `.gitignore` | افزودن `storage/backups/*` و `storage/support/*` با استثنای `.gitkeep` |

## ۴. جداول جدید

`backup_logs`، `support_tickets`، `support_ticket_attachments`، `backup_auth_attempts` — مطابق SQL سند و سازگار با `users(user_id) INT UNSIGNED` پروژه. همه InnoDB و `utf8mb4_unicode_ci` و با `CREATE TABLE IF NOT EXISTS`.

## ۵. Endpointهای ایجادشده

۱. `GET /api/admin/backup/logs`
۲. `GET /api/admin/backup/logs/{backupCode}`
۳. `POST /api/admin/backup/export`
۴. `POST /api/admin/backup/restore/validate`
۵. `POST /api/admin/backup/restore`
۶. `POST /api/admin/support/tickets`
۷. `GET /api/admin/support/tickets`
۸. `GET /api/admin/support/tickets/{ticketCode}`
۹. `GET /api/admin/support/tickets/{ticketCode}/attachments/{attachmentId}` (تکمیلی، محافظت‌شده با احراز هویت ادمین)

## ۶. امنیت بکاپ

- تأیید مجدد رمز ادمین با `password_verify` و ثبت در `backup_auth_attempts` (رمز هرگز لاگ نمی‌شود).
- Rate Limit: ۵ تلاش ناموفق در ۱۵ دقیقه برای همان ادمین یا IP → `429`.
- قفل همزمانی `GET_LOCK('eim_backup_restore_lock', 0)` روی همان اتصال PDO → `409` و آزادسازی در `finally`.
- خروجی‌ها در `storage/backups/tmp` خصوصی ساخته می‌شوند و در `finally` پاک می‌شوند.
- Manifest با HMAC-SHA256 و `hash_equals`؛ نبود یا کوتاه بودن `BACKUP_HMAC_SECRET` (کمتر از ۳۲ کاراکتر) بکاپ را متوقف می‌کند.
- XLSX: همه سلول‌ها `inlineStr`، بدون فرمول، صفرهای ابتدایی و اعداد طولانی سالم، NULL و رشته خالی متمایز، محافظت در برابر Formula Injection.
- `restorable: false` برای `backup_logs`، `backup_auth_attempts`، `support_tickets` و `support_ticket_attachments`.

## ۷. امنیت Restore

- Dry-Run کامل بدون تغییر دیتابیس؛ در Validate هیچ `DELETE`/`INSERT` اجرا نمی‌شود.
- بررسی Zip Slip (رد `..`، مسیر مطلق، `/`، `\`، کاراکتر کنترلی، Symlink، پسوند غیرمجاز) و Zip Bomb (حجم ۵۰MB، ۱۵۰ فایل، ۲۵۰MB بازشده، نسبت ۱۰۰:۱ برای فایل‌های بزرگ‌تر از ۲۵۶KB).
- XXE: اسکن DOCTYPE/ENTITY پیش از Parse، `LIBXML_NONET`، استخراج XML به فایل موقت؛ فرمول در سلول رد می‌شود.
- اعتبارسنجی کامل ستون‌ها، نوع داده‌ها، طول‌ها، ENUM/SET، تاریخ‌ها، JSON، PK/Unique درون‌فایلی، FK بین‌جدولی، وجود ادمین و ارجاع‌های جداول حفظ‌شده، پیش از نخستین `DELETE`؛ حداکثر ۵۰ خطا با ساختار `{table, file, row, column, value, reason}`.
- حالت‌های `strict`، `allow_modified` (هشدار امضا/هش/ستون اضافی، ولی اعتبارسنجی داده اجباری) و `allow_partial_tables` (فقط جداول موجود؛ بقیه دست‌نخورده).
- استفاده از `DELETE` + `INSERT` داخل Transaction؛ **هیچ `TRUNCATE`، `DROP TABLE` یا `DROP DATABASE` در کد اجرایی نیست** (با grep بررسی شد).
- `SET FOREIGN_KEY_CHECKS = 0` و بازگشت به `1` در `finally`؛ آزادسازی قفل در `finally`.
- Safety Snapshot پیش از تغییر در مسیر خصوصی؛ پاک‌سازی در موفقیت یا Rollback موفق؛ تلاش برای بازیابی خودکار در صورت شکست Rollback و نگه‌داشتن Snapshot با ثبت نام آن در Log در صورت شکست بازیابی خودکار.

## ۸. امنیت تیکت

- ورودی‌ها: طول‌ها و فرمت طبق سند؛ حذف CR/LF از `subject`، `full_name`، `institute_name` (ضد Header Injection).
- فایل‌ها: حداکثر ۳ فایل ۱۰MB؛ تشخیص نوع فقط با `finfo_file` و بررسی محتوای ZIP برای xlsx/docx/zip؛ پسوند از نوع واقعی؛ نام روی دیسک تصادفی؛ ذخیره در `storage/support/{ticketId}/`.
- دانلود پیوست فقط با نقش ادمین؛ بررسی مالکیت نسبت به `ticketCode`؛ جلوگیری از Path Traversal با `realpath` و محدودسازی به ریشه‌ی خصوصی؛ هدر `X-Content-Type-Options: nosniff`.
- پاسخ `502` در خطای SMTP با حفظ تیکت و `smtp_error`؛ `SUPPORT_TO_EMAIL` در پاسخ‌ها نمایش داده نمی‌شود.
- Escape کامل HTML ایمیل با `htmlspecialchars(ENT_QUOTES, 'UTF-8')`.

## ۹. وضعیت SMTP

کلاس `Helpers/SmtpMailer.php` کامل پیاده شد: `ssl://` برای ۴۶۵، `STARTTLS` برای ۵۸۷، `AUTH LOGIN`، UTF-8/Base64، `multipart/mixed` و `multipart/alternative`، پیوست Base64 با نام RFC 2231، هدر `From` از سرور و `Reply-To` ادمین. ساخت پیام با تست بدون شبکه بررسی شد؛ **ارسال واقعی از طریق SMTP تست نشد** چون تنظیمات واقعی SMTP در اختیار نبود و `.env` تغییر نکرد.

## ۱۰. نتایج تست‌ها

- `php tools/backup-support-dbless-test.php` → **Passed: 176, Failed: 0** (خروجی نهایی: `TEST_EXIT=0`).
  پوشش: نوشتن/خواندن XLSX (صفر ابتدایی، اعداد طولانی، فارسی، NULL در برابر رشته خالی، مقدار شبیه فرمول، جدول خالی، sharedStrings)، ساختار ZIP و خواص سه شیت، رد فرمول/DOCTYPE/ENTITY، امضای HMAC و کانونیکال‌سازی، اعتبارسنجی نوع داده‌ها، ترتیب توپولوژیکی FK، سیاست `restorable`، امنیت ZIP (traversal/امتداد/تعداد/نسبت فشرده‌سازی/نبود Manifest)، Parse Manifest و حالت‌ها، اعتبارسنجی فرم تیکت و حذف CR/LF، تشخیص MIME واقعی پیوست‌ها (pdf/png/jpg/txt/xlsx/docx/zip/php)، مسیر امن، ساخت پیام SMTP، فرمت تاریخ شمسی.
- `php tools/assignments-dbless-test.php` → **Passed: 142, Failed: 0**.
- `php tools/exam-dbless-test.php` → **Passed: 151, Failed: 0**.
- `php -l` روی همه‌ی فایل‌های جدید/تغییرکرده بدون خطا؛ `git diff --check` بدون خطا.
- جست‌وجوی `TRUNCATE|DROP TABLE|DROP DATABASE` در کد اجرایی بکاپ: فقط در توضیحات متنی، بدون دستور واقعی.

## ۱۱. تست‌های انجام‌نشده

به‌دلیل **خاموش بودن MySQL محلی (پورت 3306 Connection refused)** این موارد اجرا نشدند و باید روی دیتابیس آزمایشی اجرا شوند:
- بکاپ واقعی روی دیتابیس، کشف پویا و ترتیب واقعی FKها، تولید و دانلود ZIP، ثبت `backup_logs`، آزادسازی قفل و حذف فایل‌های موقت.
- تست‌های Validate و Restore روی دیتابیس آزمایشی (حالت‌های سه‌گانه، حفظ جداول non-restorable، Rollback، بازیابی از Snapshot، FK Checks).
- آپلود فایل در `restore/validate` و `restore` (تابع `is_uploaded_file` در CLI قابل تست نیست).
- ارسال واقعی ایمیل با SMTP آزمایشی، ثبت تیکت و دانلود پیوست از طریق HTTP.
- Rate Limit ۵ تلاش ناموفق و `409` قفل همزمانی.

## ۱۲. محدودیت‌های سرور

- سقف‌های فعلی PHP: `upload_max_filesize=2M`، `post_max_size=8M`، `memory_limit=128M`. برای بکاپ ZIP تا ۵۰MB و پیوست تا ۱۰MB باید `php.ini` افزایش یابد (مثلاً `upload_max_filesize=64M`، `post_max_size=64M`، `memory_limit=256M`).
- الزامات Extension: `zip`، `xml`/`simplexml`/`dom`، `fileinfo`، `pdo_mysql`، `openssl`، `mbstring` — همه فعال هستند (بررسی شد).
- رمزگشایی ایمیل تیکت با پیوست‌های بزرگ در حافظه انجام می‌شود؛ با `memory_limit=128M` سه فایل ۱۰MB می‌تواند به سقف حافظه نزدیک شود.
- تیکت‌ها در دو فیلد `attachments` و `file` پشتیبانی می‌شوند؛ مجموع فایل‌ها حداکثر ۳ است.

## ۱۳. تنظیمات موردنیاز `.env`

این متغیرها را در `.env` سرور اضافه کنید (مقادیر واقعی را این‌جا یا در Git قرار ندهید؛ `.env.example` تغییر نکرد):

```env
BACKUP_HMAC_SECRET=<حداقل ۳۲ کاراکتر تصادفی>
SMTP_HOST=
SMTP_PORT=
SMTP_ENCRYPTION=tls        # tls برای 587 | ssl برای 465 | خالی برای 25
SMTP_USERNAME=
SMTP_PASSWORD=
SMTP_FROM_EMAIL=
SMTP_FROM_NAME=
SUPPORT_TO_EMAIL=
```

## ۱۴. مشکلات باقی‌مانده و مغایرت‌ها

1. **کلید امضا:** سند در نمونه از `APP_KEY` نام برده و پرامپت `BACKUP_HMAC_SECRET` را الزامی کرده؛ `BACKUP_HMAC_SECRET` پیاده شد.
2. **تعداد اندپوینت:** سند در یک جا «۷ اندپوینت» و در جدول خلاصه «۸ اندپوینت» دارد؛ ۸ اصلی + دانلود پیوست (۹ مسیر) پیاده شد.
3. **اتمیک‌بودن Restore:** برای InnoDB با Transaction و بدون DDL تضمین می‌شود. اگر اتصال در میانه‌ی Commit قطع شود یا Rollback شکست بخورد، بازیابی خودکار از Safety Snapshot تلاش می‌شود؛ اگر آن هم ممکن نباشد Snapshot در `storage/backups/snapshots/` با نام ثبت‌شده در `details_json.snapshot_file` باقی می‌ماند و بازگردانی آن باید به‌صورت دستی (از همان فایل با اندپوینت Restore) انجام شود.
4. **قفل همزمانی:** `GET_LOCK` مخصوص MySQL است؛ روی MariaDB/MySQL 8 کار می‌کند و به همان اتصال PDO وابسته است. `validate` (Dry-Run) قفل نمی‌گیرد و در `backup_logs` ثبت نمی‌شود.
5. **`Helpers/AssignmentUpload::headerFilename`** برای نام‌های پسونددار پسوند را دوبار اضافه می‌کرد؛ برای جلوگیری از تغییر رفتار APIهای قبلی، این متد تغییر نکرد و نسخه‌ی درست در `Helpers/SupportUpload::headerFilename` اضافه شد.
6. **تیکت‌های ارسال‌نشده:** تیکتی که ایمیلش خطا خورده (`failed`) امکان «ارسال مجدد» ندارد؛ طبق سند فقط حفظ و گزارش می‌شود.
7. **بازیابی خودکار Snapshot** در سناریوی قطع کامل اتصال PDO قابل تضمین نیست (اتصال Singleton پروژه است)؛ در این حالت فایل Snapshot برای بازیابی دستی نگه داشته می‌شود.
8. **تست‌های دیتابیسی و SMTP واقعی** اجرا نشده‌اند (بند ۱۱).

## ۱۵. وضعیت Migration

- فایل `database/migrations/2026_12_28_backup_and_support.sql` ساخته شد و **اجرا نشد**.
- جدول‌های جدید فقط به انتهای `database/schema.sql` اضافه شدند؛ هیچ جدول یا قید موجودی تغییر نکرد و `schema.sql` هم اجرا نشد.
- برای فعال‌سازی فیچر، پس از تأیید شما، Migration را اجرا کنید و سپس متغیرهای `.env` را تنظیم کنید.
