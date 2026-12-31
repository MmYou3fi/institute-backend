# پشتیبانی، بکاپ‌گیری و بازگردانی (Backup & Support)

فیچر فقط بک‌اند PHP برای پنل ادمین. مرجع: `API_Contract.md` (قرارداد بکاپ و پشتیبانی).
همه‌ی مسیرها با `AuthMiddleware` و `RoleMiddleware::allow('admin')` محافظت می‌شوند.

## ۱. معماری

| فایل | نقش |
| :--- | :--- |
| `Controllers/BackupController.php` | ۵ اندپوینت بکاپ و تاریخچه |
| `Controllers/SupportTicketController.php` | ۴ اندپوینت تیکت (شامل دانلود محافظت‌شده پیوست) |
| `Models/Backup.php` | کوئری تاریخچه، تولید کد ۶ رقمی، ثبت `backup_logs` با تلاش مجدد |
| `Models/SupportTicket.php` | ثبت/به‌روزرسانی/خواندن تیکت و پیوست‌ها |
| `Helpers/BackupService.php` | موتور بکاپ و بازگردانی (کشف پویا، Manifest، HMAC، قفل، Snapshot، Transaction) |
| `Helpers/BackupXlsxWriter.php` | ساخت `.xlsx` سه‌شیتی با `ZipArchive` و XML خالص |
| `Helpers/BackupXlsxReader.php` | خواندن امن `.xlsx` با `XMLReader`/`DOMDocument` |
| `Helpers/SmtpMailer.php` | ارسال SMTP/TLS با پیوست و MIME فارسی |
| `Helpers/SupportInput.php` | اعتبارسنجی خالص فرم تیکت |
| `Helpers/SupportUpload.php` | تشخیص واقعی MIME، ذخیره‌سازی خصوصی و مسیر امن پیوست‌ها |

فایل‌های تغییرکرده: `routes/api.php` (۹ مسیر جدید در انتها)، `database/schema.sql` (۴ جدول جدید در انتها)، `Core/Cors.php` (افزودن `X-Backup-*` به `Access-Control-Expose-Headers`)، `.gitignore` (نادیده‌گرفتن `storage/backups/*` و `storage/support/*`).

مسیرهای خصوصی (خارج از `public`):
- `storage/backups/tmp/` فایل‌های موقت ZIP و استخراج (در `finally` پاک می‌شوند)
- `storage/backups/snapshots/` Safety Snapshot قبل از Restore
- `storage/support/{ticketId}/` فایل‌های پیوست تیکت

## ۲. ساختار دیتابیس

Migration: `database/migrations/2026_12_28_backup_and_support.sql` (فقط ساخته شد؛ **اجرا نشده**).
`database/schema.sql` چهار جدول ۲۶ تا ۲۹ را در انتها دارد. همه InnoDB با `utf8mb4_unicode_ci` هستند.

| جدول | کاربرد |
| :--- | :--- |
| `backup_logs` | تاریخچه بکاپ/بازگردانی؛ `backup_code` یکتای ۶ رقمی، FK به `users(user_id)` با `ON DELETE RESTRICT`، قید `chk_backup_code_6digits` |
| `support_tickets` | تیکت‌ها؛ `ticket_code` یکتا، وضعیت `pending/sent/failed`، `smtp_error` و `sent_at` |
| `support_ticket_attachments` | پیوست‌ها؛ FK به `support_tickets` با `ON DELETE CASCADE` |
| `backup_auth_attempts` | تلاش‌های تأیید رمز ادمین؛ FK به `users` با `ON DELETE CASCADE`، ایندکس `(admin_user_id, attempted_at)` |

`file_url` پیوست تیکت مثل فیچر تکالیف، مسیر نسبی خصوصی روی دیسک را نگه می‌دارد و در پاسخ API همیشه مسیر دانلود محافظت‌شده برگردانده می‌شود.

## ۳. Endpointها

| متد | مسیر | کاربرد |
| :--- | :--- | :--- |
| GET | `/api/admin/backup/logs` | لیست تاریخچه (`page`, `per_page`, `type`, `status`) |
| GET | `/api/admin/backup/logs/{backupCode}` | جزئیات یک رکورد ۶ رقمی |
| POST | `/api/admin/backup/export` | بکاپ کامل (JSON: `password`) و دانلود ZIP |
| POST | `/api/admin/backup/restore/validate` | Dry-Run فایل بکاپ (multipart: `password`, `file`, `mode`) |
| POST | `/api/admin/backup/restore` | بازگردانی (multipart: `password`, `file`, `mode`) |
| POST | `/api/admin/support/tickets` | ثبت تیکت و ارسال ایمیل (multipart) |
| GET | `/api/admin/support/tickets` | لیست تیکت‌ها (`page`, `per_page`, `status`) |
| GET | `/api/admin/support/tickets/{ticketCode}` | جزئیات تیکت و پیوست‌ها |
| GET | `/api/admin/support/tickets/{ticketCode}/attachments/{attachmentId}` | دانلود امن پیوست (اندپوینت نهم تکمیلی) |

همه‌ی مسیرها به‌صورت `$admin` ثبت شده‌اند و مسیرهای ثابت قبل از پارامتری قرار دارند.

### نمونه درخواست و پاسخ

**بکاپ**
```http
POST /api/admin/backup/export
Authorization: Bearer <JWT>
Content-Type: application/json

{ "password": "AdminStrongPassword123" }
```
پاسخ موفق: `200` باینری `application/zip` با هدرهای
`Content-Disposition: attachment; filename="eim-backup-482913-20261228-1900.zip"`، `X-Backup-Code`، `X-Backup-Tables`، `X-Backup-Rows`، `Cache-Control: no-store`.

**اعتبارسنجی قبل از بازگردانی**
```http
POST /api/admin/backup/restore/validate
Authorization: Bearer <JWT>
Content-Type: multipart/form-data

password=AdminStrongPassword123&mode=strict&file=@eim-backup-482913.zip
```
پاسخ موفق `200`:
```json
{
  "success": true,
  "message": "فایل بکاپ معتبر و آماده بازگردانی است",
  "data": {
    "source_backup_code": "482913",
    "exported_at_jalali": "1405/10/07 19:00",
    "mode": "strict",
    "signature_valid": true,
    "tables_found": 27,
    "tables_to_restore": 24,
    "empty_tables": ["scors"],
    "skipped_system_tables": ["backup_auth_attempts", "backup_logs", "support_ticket_attachments", "support_tickets"],
    "total_rows_to_restore": 3830,
    "warnings": [],
    "errors": []
  }
}
```
`skipped_system_tables` نام جدول‌های `restorable: false` حاضر در Manifest را برمی‌گرداند (`backup_logs`، `backup_auth_attempts`، `support_tickets`، `support_ticket_attachments`).

خطای اعتبارسنجی `422`:
```json
{
  "success": false,
  "message": "فایل بکاپ معتبر نیست",
  "errors": {
    "mode": "strict",
    "issues": [
      { "table": "scors", "file": "14_scors.xlsx", "row": 5, "column": "score", "value": "بیست", "reason": "مقدار عددی اعشاری معتبر نیست" }
    ]
  }
}
```

**بازگردانی** پاسخ موفق `200` شامل `backup_code` (کد رکورد جدید)، `source_backup_code`، `type: "restore"`، `status: "success"`، `tables_restored`، `empty_tables_cleared`، `total_rows_restored`، `warnings`، `created_at` و `created_at_jalali` است. خطاهای `400/413/415/422` (از جمله خطای اعتبارسنجی و شکست ساختاری) یک رکورد `failed` در `backup_logs` می‌سازند و `backup_code` را در `errors` برمی‌گردانند.

**تیکت**
```http
POST /api/admin/support/tickets
Authorization: Bearer <JWT>
Content-Type: multipart/form-data

subject=...&full_name=...&institute_name=...&email=...&message=...&attachments[]=@file.png
```
پاسخ موفق `201`:
```json
{
  "success": true,
  "message": "تیکت پشتیبانی با موفقیت ارسال شد",
  "data": {
    "ticket_code": "604829",
    "subject": "...",
    "status": "sent",
    "attachments_count": 1,
    "created_at": "2026-12-28T19:20:10+03:30",
    "created_at_jalali": "1405/10/07 · 19:20"
  }
}
```
اگر SMTP خطا داد: تیکت با وضعیت `failed` و `smtp_error` حفظ می‌شود و پاسخ `502` با `errors.ticket_code` و `errors.mail` برمی‌گردد. `SUPPORT_TO_EMAIL` هرگز در پاسخ‌ها نمی‌آید.

**دانلود پیوست** فقط برای ادمین؛ مالکیت پیوست نسبت به `ticketCode` بررسی می‌شود، مسیر واقعی از دیتابیس می‌آید و `realpath` بیرون از `storage/support` را رد می‌کند. پاسخ باینری با `Content-Type` ذخیره‌شده، `Content-Disposition: attachment` و `X-Content-Type-Options: nosniff`.

## ۴. ساختار فایل ZIP و XLSX

```
eim-backup-482913-20261228-1900.zip
├── manifest.json
├── 01_users.xlsx
├── 02_...
```
نام فایل هر جدول `{order:02d}_{table}.xlsx` است و ترتیب با کشف پویا از `INFORMATION_SCHEMA` و `sortTables` (توپولوژی FK، والد قبل از فرزند، پایدار و مقاوم به چرخه) تعیین می‌شود.

هر `.xlsx` سه شیت دارد:
1. `data` (نمایان، RTL، Freeze Pane روی `A3`، AutoFilter، هدر قرمز `#cc1120` با متن سفید بولد، ردیف ۲ صورتی `#fff1f2` با جهت LTR، عرض ستون محاسبه‌شده):
   - ردیف ۱ عنوان فارسی ستون، ردیف ۲ نام فنی ستون، ردیف ۳ به بعد داده‌ها.
   - همه‌ی سلول‌ها `inlineStr` هستند؛ هیچ فرمولی نوشته نمی‌شود؛ مقادیر شروع‌شده با `= + - @ Tab CR` به‌صورت رشته‌ی خالص می‌مانند؛ صفرهای ابتدایی و اعداد طولانی حفظ می‌شوند.
   - `NULL` یک سلول واقعاً خالی (`<c r=".. "/>`) است و رشته‌ی خالی یک `inlineStr` با متن خالی؛ خواننده بین این دو فرق می‌گذارد.
2. `_schema` (مخفی): `column_name, data_type, column_type, is_nullable, column_key, extra, character_maximum_length`.
3. `راهنما`: نام جدول، کد بکاپ، تاریخ شمسی، تعداد ردیف‌ها و هشدار «برای بازگردانی سالم، ردیف ۲ (نام فنی ستون‌ها) را تغییر ندهید.»

جداول خالی هم فایل معتبر با ردیف‌های ۱ و ۲ دارند.

## ۵. Manifest و امضا

کلیدهای `manifest.json`: `format` (`kooch-eim-backup`)، `format_version` (`1.0`)، `backup_code`، `app_name`، `db_engine`، `db_charset`، `exported_at`، `exported_at_jalali`، `exported_by_user_id`، `tables` (`order`, `table`, `file`, `row_count`, `columns`, `sha256`, `restorable`)، `totals` و `signature_hmac_sha256`.

امضا: `HMAC-SHA256` با کلید `BACKUP_HMAC_SECRET` (حداقل ۳۲ کاراکتر) روی JSON کانونیکال Manifest (حذف فیلد امضا، مرتب‌سازی بازگشتی کلیدها، حفظ ترتیب لیست‌ها). بررسی با `hash_equals`. اگر کلید تنظیم نباشد، بکاپ/بازگردانی با خطای `500` متوقف می‌شود. هیچ کلید یا رمزی در Manifest، Log یا پاسخ API قرار نمی‌گیرد.

سیاست `restorable`: `backup_logs`، `backup_auth_attempts`، `support_tickets` و `support_ticket_attachments` در بکاپ **ذخیره** می‌شوند ولی در Restore **بازنویسی نمی‌شوند** (`restorable: false`). دلیل: حفظ تاریخچه‌ی ممیزی و تیکت‌های پشتیبانی. ارجاع‌های FK از این جداول حفظ‌شده به جداول بازگردانی‌شده (مثل `backup_logs.admin_user_id → users`) قبل از تغییر دیتابیس اعتبارسنجی می‌شوند تا رکورد یتیم ایجاد نشود.

## ۶. منطق بازگردانی

1. تأیید رمز ادمین: `password` غیرخالی (`422`)، Rate Limit (۵ تلاش ناموفق در ۱۵ دقیقه برای همان ادمین یا IP، `429`)، سپس `password_verify` و ثبت موفق/ناموفق در `backup_auth_attempts`. رمز هرگز ذخیره یا لاگ نمی‌شود.
2. قفل `GET_LOCK('eim_backup_restore_lock', 0)` روی همان اتصال PDO؛ اشغال بودن `409`؛ آزادسازی در `finally`.
3. اعتبارسنجی فایل ZIP: magic bytes (`415`)، حجم بیش از ۵۰MB (`413`)، تعداد بیش از ۱۵۰ فایل (`413`)، حجم بازشده بیش از ۲۵۰MB (`413`)، نسبت فشرده‌سازی بیش از ۱۰۰:۱ برای فایل‌های بزرگ‌تر از ۲۵۶KB (`413`)، رد `..`، `/`، `\`، مسیر مطلق، کاراکتر کنترلی، Symlink و پسوند غیرمجاز (`400`). فقط `manifest.json` و `*.xlsx` در ریشه مجاز است.
4. استخراج کنترل‌شده فایل‌ها در پوشه‌ی موقت خصوصی؛ خواندن XLSX با اسکن DOCTYPE/ENTITY (رد با `422`)، `LIBXML_NONET` و فایل‌های XML موقت به‌جای بارگذاری در حافظه. فرمول‌ها در سلول‌ها رد می‌شوند.
5. اعتبارسنجی کامل قبل از هر `DELETE` و جمع‌آوری حداکثر ۵۰ خطا به‌شکل `{table, file, row, column, value, reason}`:
   - امضا و SHA-256 و ستون‌ها و تعداد ردیف مطابق Manifest (در `allow_modified` این موارد هشدار می‌شوند، ولی اعتبارسنجی داده‌ها اجباری می‌ماند)
   - وجود جدول در دیتابیس (جدول ناشناخته هرگز اجرا نمی‌شود و هشدار می‌گیرد)، ستون‌های اضافی (در `strict` خطا، در `allow_modified` نادیده با هشدار)، ستون‌های اجباری جاافتاده
   - نوع داده (اعداد صحیح با محدوده و unsigned، اعشار با دقت/مقیاس، طول رشته/متن، ENUM/SET، DATE/DATETIME/TIME، JSON، BIT)، NULL در ستون غیرقابل‌خالی
   - تکراری‌بودن کلید اصلی و کلیدهای یکتا (تک‌ستونی و ترکیبی)
   - کلید خارجی: هر مقدار غیر NULL فرزند باید در داده‌ی والد بازگردانی‌شده (یا والد دست‌نخورده در دیتابیس) وجود داشته باشد؛ ارجاع جداول حفظ‌شده به والد بازگردانی‌شده هم بررسی می‌شود
   - وجود حداقل یک کاربر `role = 'admin'` در فایل `users` (در `allow_partial_tables` که فایل `users` نیست، در دیتابیس فعلی)
   - `allow_partial_tables`: نبودن فایل یک جدول خطا نیست؛ آن جدول دست‌نخورده می‌ماند. سایر بررسی‌ها مثل `strict` سخت‌گیرانه است.
6. **Safety Snapshot**: قبل از هر تغییر، یک بکاپ کامل داخلی به `storage/backups/snapshots/` ساخته می‌شود.
7. اجرای Restore در یک Transaction: `SET FOREIGN_KEY_CHECKS = 0`، `DELETE` جداول بازگردانی‌شده به ترتیب معکوس FK، درج ردیف‌ها به ترتیب مستقیم FK (بدون `TRUNCATE` چون Commit خودکار می‌سازد)، `COMMIT` یا `RollBack`؛ فعال‌سازی مجدد `FOREIGN_KEY_CHECKS = 1` در `finally` و آزادسازی قفل و پاک‌سازی فایل‌های موقت.
8. اگر `RollBack` ناموفق باشد (سناریوی غیرمنتظره مثل قطع اتصال)، سیستم تلاش می‌کند داده‌ها را از Safety Snapshot بازگردانی کند. در صورت موفقیت Snapshot پاک می‌شود؛ در غیر این صورت Snapshot در مسیر خصوصی نگه داشته می‌شود و نام آن در `details_json.snapshot_file` ثبت می‌گردد تا بازگردانی دستی ممکن باشد. در حالت عادی (RollBack موفق) یا موفقیت کامل، Snapshot پاک می‌شود.
9. هر بکاپ و هر Restore موفق یا ناموفق در `backup_logs` ثبت می‌شود (کد ۶ رقمی با `random_int` و تلاش مجدد تا ۵ بار در برخورد `SQLSTATE 23000`). `details_json` شامل `tables_summary`، `warnings` و `errors` است.
10. `restore/validate` خشک است و دیتابیس را تغییر نمی‌دهد؛ قفل نمی‌گیرد و در `backup_logs` ثبت نمی‌شود.

## ۷. منطق SMTP و تیکت

- تنظیمات از `.env`: `SMTP_HOST`, `SMTP_PORT`, `SMTP_ENCRYPTION` (`ssl` برای ۴۶۵ یا `tls` برای STARTTLS/۵۸۷ یا خالی برای ۲۵), `SMTP_USERNAME`, `SMTP_PASSWORD`, `SMTP_FROM_EMAIL`, `SMTP_FROM_NAME`, `SUPPORT_TO_EMAIL`, `BACKUP_HMAC_SECRET`.
- `SMTPS/465` با `ssl://...` و بررسی گواهی؛ `587` با `STARTTLS` و `STREAM_CRYPTO_METHOD_TLS_CLIENT`؛ `AUTH LOGIN` در صورت وجود نام کاربری.
- هدر `From` فقط از `SMTP_FROM_EMAIL` (هرگز ایمیل کاربر)؛ `Reply-To` ایمیل ادمین؛ `Subject` به‌صورت `[EIM Support #{ticket_code}] {subject}` با `UTF-8 Base64`؛ بدنه `multipart/mixed` شامل `multipart/alternative` (text/plain و HTML RTL) و پیوست‌های Base64 با نام امن RFC 2231.
- مقادیر HTML با `htmlspecialchars(ENT_QUOTES, 'UTF-8')` Escape می‌شوند؛ CR/LF از `subject`، `full_name` و `institute_name` حذف می‌شود.
- پیوست‌ها: حداقل مجاز `pdf, jpg, jpeg, png, webp, zip, txt, xlsx, docx`؛ تشخیص نوع فقط با `finfo_file` و بررسی محتوای ZIP برای xlsx/docx/zip؛ حداکثر ۳ فایل و هر فایل ۱۰MB. نام اصلی فقط متادیتا است و روی دیسک نام تصادفی با پسوند تشخیص‌داده‌شده ذخیره می‌شود.
- اگر SMTP تنظیم نباشد یا خطا بدهد، تیکت با `status=failed` و `smtp_error` حفظ می‌شود و پاسخ `502` برمی‌گردد.

## ۸. کدهای HTTP

| کد | کاربرد |
| :--- | :--- |
| 200 | لیست/جزئیات، دانلود ZIP، Validate و Restore موفق |
| 201 | ثبت و ارسال موفق تیکت |
| 400 | ZIP خراب، ورودی غیرمجاز داخل ZIP، DOCTYPE/ENTITY |
| 401 | JWT نامعتبر یا رمز ادمین اشتباه |
| 403 | نقش غیرمجاز (Middleware) |
| 404 | رکورد بکاپ یا تیکت یا پیوست پیدا نشد |
| 409 | قفل عملیات اشغال است |
| 413 | حجم فایل، حجم بازشده، تعداد فایل یا نسبت فشرده‌سازی بیش از حد |
| 415 | MIME یا magic bytes غیرمجاز (ZIP بکاپ یا پیوست) |
| 422 | خطای اعتبارسنجی فرم/فایل، عدم تطابق Manifest/XLSX/داده‌ها |
| 429 | بیش از ۵ تلاش ناموفق رمز در ۱۵ دقیقه |
| 502 | خطای SMTP |
| 500 | خطای داخلی/تنظیمات ناقص سرور (مثلاً نبود `BACKUP_HMAC_SECRET`) |

## ۹. مغایرت‌ها و تصمیم‌ها

1. **کلید امضا:** سند در نمونه Manifest از `APP_KEY` نام برده، اما پرامپت و بند ۷ سند `BACKUP_HMAC_SECRET` را تعیین کرده‌اند. از `BACKUP_HMAC_SECRET` (حداقل ۳۲ کاراکتر) استفاده شد.
2. **تعداد اندپوینت:** سند در یک بخش «۷ اندپوینت» و در جدول خلاصه «۸ اندپوینت» گفته است. ۸ اندپوینت اصلی + اندپوینت نهم دانلود پیوست پیاده شد.
3. **Rate Limit:** روی جدول `backup_auth_attempts` و روی ترکیب «همان ادمین یا همان IP» در بازه ۱۵ دقیقه اعمال شد. `validate` هم مثل `restore` با `action='restore'` ثبت می‌شود.
4. **نسبت فشرده‌سازی:** بررسی ۱۰۰:۱ فقط برای ورودی‌های بزرگ‌تر از ۲۵۶ کیلوبایت اعمال می‌شود؛ فایل‌های کوچک XLSX به‌طور طبیعی نسبت بالایی دارند و این استثنا از رد بکاپ‌های سالم جلوگیری می‌کند.
5. **`file_url` پیوست تیکت:** در دیتابیس مسیر نسبی خصوصی و در API مسیر `/api/admin/support/tickets/{ticketCode}/attachments/{attachmentId}` برگردانده می‌شود (هم‌راستا با فیچر تکالیف).
6. **نام فایل هدر دانلود:** `Helpers/AssignmentUpload::headerFilename` برای نام‌های دارای پسوند، پسوند را دوبار اضافه می‌کرد؛ برای این فیچر از `Helpers\SupportUpload::headerFilename` استفاده شد و فایل قبلی تغییر نکرد.
7. **بقیه‌ی فایل‌های موجود:** `.env`، فرانت‌اند، APIهای قبلی و داده‌های دیتابیس تغییر نکردند. `Core/Request.php` و `Core/Response.php` هم دست نخوردند.
8. **پوشش تست:** تست‌های دیتابیسی (Export/Restore واقعی، SMTP واقعی، آپلود HTTP) به‌دلیل خاموش بودن MySQL محلی اجرا نشدند.
