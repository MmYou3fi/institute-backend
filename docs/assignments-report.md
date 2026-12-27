# گزارش تغییرات — تکالیف (Assignments)

تاریخ: 2026-12-27
شاخه: `Online-Exam`
محدوده: فقط بک‌اند PHP. فرانت‌اند، APIهای قبلی، فایل `.env` و داده‌های دیتابیس تغییر نکردند.

---

## الف) خلاصه

فیچر تکالیف طبق `API_Contract.md`، `Database_Design.md` و تصمیم‌های تأییدشده پیاده شد:

- پنج جدول جدید در Migration و `database/schema.sql` (با `description TEXT NOT NULL`).
- هلپرهای `Helpers/AssignmentInput.php` (اعتبارسنجی خالص) و `Helpers/AssignmentUpload.php` (اعتبارسنجی و ذخیره‌سازی خصوصی فایل‌ها).
- مدل `Models/Assignment.php` برای کوئری‌ها، قفل‌ها، نسخه‌بندی، وضعیت‌ها و لینک‌های دانلود محافظت‌شده.
- کنترلر `Controllers/AssignmentController.php` با ۲۶ اندپوینت سه پنل و ۲ اندپوینت دانلود محافظت‌شده.
- ۲۸ مسیر در `routes/api.php` با `$teacherAccess`، `$studentAccess`، `$admin` و `AuthMiddleware`.
- مسیر `POST /api/admin/assignments` ساخته نشد.

## ب) فایل‌های ایجادشده

| فایل | کار |
| :--- | :--- |
| `database/migrations/2026_12_27_assignments.sql` | ساخت `assignments`، `assignment_attachments`، `assignment_student_states`، `assignment_submissions`، `assignment_submission_files` با `IF NOT EXISTS`. **روی دیتابیس اجرا نشد.** |
| `Helpers/AssignmentInput.php` | اعتبارسنجی عنوان، توضیحات الزامی، تاریخ شمسی، ساعت، وضعیت و شناسه |
| `Helpers/AssignmentUpload.php` | بررسی MIME واقعی با `finfo`، سقف حجم/تعداد، نام تصادفی، مسیر خصوصی، حذف امن |
| `Models/Assignment.php` | لیست‌ها، CRUD، پیوست‌ها، وضعیت زبان‌آموزان، نسخه‌ها، بررسی مالکیت فایل‌ها |
| `Controllers/AssignmentController.php` | ۲۸ متد عمومی (۲۶ اندپوینت تکالیف + ۲ دانلود) |
| `tools/assignments-dbless-test.php` | تست‌های بدون دیتابیس |
| `docs/assignments.md` | مستندات فیچر |
| `docs/assignments-report.md` | همین گزارش |
| `storage/assignments/.gitkeep` | ریشه‌ی ذخیره‌سازی خصوصی فایل‌ها (بیرون از `public`) |

## ج) فایل‌های تغییرکرده

| فایل | تغییر |
| :--- | :--- |
| `database/schema.sql` | فقط افزودن پنج جدول جدید در انتهای فایل (شماره‌های ۲۱ تا ۲۵)؛ هیچ جدول یا قید موجودی تغییر نکرد. |
| `routes/api.php` | افزودن `use Controllers\AssignmentController;` و ۲۸ مسیر جدید در انتهای فایل؛ مسیرهای قبلی دست‌نخورده‌اند. |
| `.gitignore` | افزودن `storage/assignments/*` و استثنای `.gitkeep`؛ قاعده‌های قبلی تغییر نکردند. |

## د) تصمیم‌های اعمال‌شده

1. **دو اندپوینت دانلود محافظت‌شده:** `GET /api/files/submissions/{fileId}` و `GET /api/files/attachments/{attachmentId}` علاوه بر ۲۶ اندپوینت اصلی اضافه شدند. هر دو فقط `AuthMiddleware` دارند و مالکیت در کنترلر بررسی می‌شود: ادمین همه، مدرس فقط دوره‌ی خودش، زبان‌آموز فقط فایل ارسال خودش و برای پیوست فقط اعضای دوره. زبان‌آموز برای تکلیف `closed` پاسخ `404` می‌گیرد. تعداد کل مسیرها ۲۸ است.
2. **`file_url` محافظت‌شده:** در همه‌ی پاسخ‌های API مقدار `file_url` مسیر اندپوینت دانلود است (`/api/files/submissions/{fileId}` یا `/api/files/attachments/{attachmentId}`). مسیر واقعی فایل فقط در ستون `file_url` دیتابیس (مسیر نسبی خصوصی) نگهداری می‌شود و هرگز در پاسخ API نمی‌آید.
3. **الزامی بودن `description`:** در ثبت و ویرایش تکلیف اعتبارسنجی می‌شود (خالی یا فقط فاصله ← `422`)، در Migration و `schema.sql` ستون `description TEXT NOT NULL` شد و در پاسخ‌ها هم برگردانده می‌شود.
4. **`reopen` تکراری:** اگر وضعیت زبان‌آموز از قبل `reopened` و `reopened_at` پرشده باشد، پاسخ `200` با پیام «از قبل فعال است» برمی‌گردد و `reopened_at` قبلی بدون تغییر می‌ماند. در `reopen` اول `reopened_at = NOW()` ثبت می‌شود و هیچ ارسالی حذف نمی‌شود.

## هـ) نکات پیاده‌سازی

- فایل‌ها در `storage/assignments/` بیرون از `public` ذخیره می‌شوند؛ نام دیسک تصادفی است و نام اصلی پاک‌سازی‌شده در `file_name` می‌ماند. `mime_type` فقط با `finfo` تشخیص داده می‌شود.
- سقف‌ها: پیوست تصویری `jpg/png/webp` تا ۱۰ عدد و هر کدام ۵MB؛ ارسال `pdf/jpg/png/webp/mp4/webm/mov` تا ۵ فایل، سقف تصویر ۵MB، PDF ۱۵MB، ویدیو ۵۰MB.
- نوع غیرمجاز `415`، حجم بیش از حد `413`، تعداد بیش از حد یا نبود فایل `422`.
- ارسال زبان‌آموز در Transaction با `FOR UPDATE` روی تکلیف و وضعیت زبان‌آموز انجام می‌شود؛ نسخه‌ی جدید `MAX(version_num) + 1` است و نسخه‌های قبلی دست‌نخورده می‌مانند. در صورت خطا در دیتابیس، فایل‌های تازه‌آپلودشده پاک می‌شوند.
- ویرایش `class_id` وقتی ارسال ثبت شده باشد `409` است. همه‌ی عملیات مدیریتی روی تکلیف `closed` با `409` رد می‌شوند.
- حذف تکلیف رکوردها و وابسته‌ها را با `CASCADE` حذف و فایل‌های ذخیره‌شده را از دیسک پاک می‌کند.
- نام فایل در هدر دانلود به نسخه‌ی ASCII امن تبدیل می‌شود.
- `Helpers/Upload.php`، `Core/Request.php`، `Core/Response.php` و سایر فایل‌های موجود تغییر نکردند.

## و) تست‌ها و بررسی‌ها

### اجراشده و موفق

- `php -l` برای `Helpers/AssignmentInput.php`، `Helpers/AssignmentUpload.php`، `Models/Assignment.php`، `Controllers/AssignmentController.php`، `routes/api.php` و `tools/assignments-dbless-test.php`: بدون خطای نحوی.
- `php tools/assignments-dbless-test.php`: **۱۴۲ تست موفق از ۱۴۲**، شامل:
  - اعتبارسنجی عنوان، توضیحات الزامی، تاریخ شمسی، ساعت، ارقام فارسی، وضعیت و شناسه.
  - MIME و سقف حجم پیوست و ارسال، سقف تعداد ۱۰ و ۵، خطاهای `415`، `413` و `422`.
  - نرمال‌سازی `$_FILES` تکی و آرایه‌ای، پاک‌سازی نام فایل، نام امن هدر دانلود، رد مسیرهای خارج از ریشه‌ی خصوصی و امنیت حذف.
  - وجود پنج جدول در Migration و `schema.sql`، `description TEXT NOT NULL`، نبود دستور مخرب در Migration.
  - ۲۸ مسیر، نبود `POST /api/admin/assignments`، محافظت احراز هویت روی دو مسیر دانلود، وجود متدهای کنترلر و استفاده‌ی `file_url` از مسیر محافظت‌شده.
- `php tools/exam-dbless-test.php`: **۱۰۳ تست موفق از ۱۰۳** (بدون پس‌رفت در فیچر آزمون آنلاین).

### اجرانشده

- **اجرای Migration روی دیتابیس:** طبق دستور انجام نشد. فایل Migration فقط ساخته و با `php -l` بررسی نشده (فایل SQL است)؛ صحت نحوی آن با تست متنی بررسی شد.
- **تست‌های دیتابیسی و End-to-End:** MySQL محلی خاموش است (پورت 3306 پاسخ نمی‌دهد). در نتیجه CRUD واقعی، Transactionها، نسخه‌بندی، `reopen`، `close`، دانلود فایل با احراز هویت و آپلود واقعی چندبخشی تست نشده‌اند.
- **آپلود واقعی فایل:** چون `is_uploaded_file` در CLI قابل تست نیست، مسیر جابه‌جایی فایل در تست‌های بدون دیتابیس اجرا نشد.

## ز) محدودیت‌های باقی‌مانده

1. **تنظیمات PHP سرور:** مقادیر فعلی `upload_max_filesize=2M`، `post_max_size=8M` و `max_file_uploads=20` با سقف‌های قرارداد (تا ۵۰MB و تا ۱۰ فایل) هم‌خوان نیست. برای فایل‌های بزرگ باید این مقادیر در `php.ini` یا وب‌سرور افزایش یابد (پیشنهاد: `upload_max_filesize=52M`، `post_max_size=64M`، `max_file_uploads=20`). تا آن زمان فایل‌های بزرگ‌تر از ۲MB توسط PHP رد می‌شوند و پاسخ `413` برمی‌گردد.
2. **اجرای Migration:** باید `database/migrations/2026_12_27_assignments.sql` روی دیتابیس اجرا شود (فعلاً اجرا نشده است).
3. **تست وابسته به دیتابیس:** نیاز به روشن‌کردن MySQL و اجرای تست‌های واقعی دارد.
4. **ذخیره‌سازی ابری:** فایل‌ها روی دیسک محلی ذخیره می‌شوند؛ اتصال به Object Storage (S3/Arvan/MinIO) پیاده نشده است.
5. **پاک‌سازی فایل‌های یتیم:** اگر حذف فایل از دیسک پس از Commit شکست بخورد، فایل یتیم می‌ماند و صف پاک‌سازی پس‌زمینه وجود ندارد.
6. **اعتبارسنجی `description`:** سقف ۱۰۰۰۰ کاراکتر برای جاگیری امن در `TEXT` اعمال شده است؛ در قرارداد سقف مشخصی ذکر نشده بود.
7. **Git:** هیچ Commit یا Push انجام نشد و شاخه تغییر نکرد.
