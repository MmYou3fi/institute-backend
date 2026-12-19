# گزارش نهایی — سیستم نمره‌دهی (Score System)

تاریخ: 2026-12-18
پروژه: `institute-backend`، کد اجرایی در `backend/`
مرجع: `API_Contract.md` و پرامپت کاری
محدوده: فقط بک‌اند PHP — هیچ کدی از فرانت‌اند تغییر نکرد.

---

## الف) خلاصه پیاده‌سازی

سیستم نمره‌دهی با دو جدول `assessments` و `scors` و ۱۲ اندپوینت کامل شد:

- **پنل مدرس:** لیست دوره‌ها و ارزیابی‌ها، ثبت ارزیابی و نمرات همه‌ی زبان‌آموزان دوره، دریافت جزئیات، ویرایش ارزیابی و نمرات، ثبت نهایی، حذف ارزیابی.
- **پنل زبان‌آموز:** فقط نمرات خودش، ثبت اعتراض روی نمره‌ی `initial`، خطای `409` برای اعتراض دوباره یا روی نمره‌ی نهایی.
- **پنل ادمین:** لیست دوره‌ها با جستجو و صفحه‌بندی، جزئیات ارزیابی، ویرایش نمره و وضعیت هر زبان‌آموز با قوانین `finalized_at` / `protested_at`، حذف ارزیابی.

نکات پیاده‌سازی:

- تمام عملیات نوشتن در Transaction هستند و با خطا `rollBack` می‌شوند.
- برای جلوگیری از Race Condition از `SELECT ... FOR UPDATE` استفاده شد. ترتیب قفل: ابتدا ردیف ارزیابی، سپس ردیف‌های `scors`. در ثبت نمره ابتدا دوره، سپس `class_student`.
- میانگین و بالاترین نمره در هر ثبت/ویرایش از داده‌ی واقعی `scors` با `ROUND(AVG(score), 2)` و `MAX(score)` در همان Transaction حساب و در `assessments` ذخیره می‌شوند.
- تاریخ شمسی با `Helpers\JalaliDate` به میلادی تبدیل و در خروجی به شمسی برمی‌گردد.
- ارقام فارسی/عربی و جداکننده‌ی اعشار فارسی (`٫`) نرمال می‌شوند. نمره حداکثر دو رقم اعشار دارد.
- پاسخ زبان‌آموز هیچ آماری از میانگین، بالاترین نمره، تعداد اعتراض یا اطلاعات سایر زبان‌آموزان ندارد. `can_protest` دقیقاً `status === 'initial'` است.

---

## ب) فایل‌های ایجادشده

| فایل | کار |
| :--- | :--- |
| `backend/database/migrations/2026_12_16_scores.sql` | ساخت جداول `assessments` و `scors` با `IF NOT EXISTS` |
| `backend/Helpers/ScoreInput.php` | نرمال‌سازی و اعتبارسنجی عنوان، تاریخ شمسی، حداکثر نمره، نمره، یادداشت، متن اعتراض و وضعیت |
| `backend/Models/Score.php` | کوئری‌ها، قفل‌گذاری، محاسبه‌ی میانگین و بالاترین نمره، وضعیت‌ها، لیست‌های سه پنل |
| `backend/Controllers/ScoreController.php` | ۱۲ متد اندپوینت، کنترل مالکیت و Transaction |
| `backend/Helpers/JalaliDate.php` | بازگردانی از شاخه‌ی `Online-class` (در نسخه‌ی فعلی غایب بود) |
| `docs/score-report.md` | همین گزارش |

فایل‌های `OnlineClass*` از ریشه‌ی مخزن به `backend/` کپی شدند، چون مسیرهای `routes/api.php` به آن‌ها نیاز داشتند و در `backend/` موجود نبودند. این کار فقط وضعیت قبلی را بازگرداند.

---

## ج) فایل‌های تغییرکرده

| فایل | تغییر | دلیل |
| :--- | :--- | :--- |
| `backend/routes/api.php` | ثبت ۱۲ مسیر جدید با `$teacherAccess`، `$studentAccess` و `$admin` | دسترسی نقش‌محور |
| `backend/Core/Router.php` | افزودن `Router::patch()` | مسیر `PATCH .../finalize` نیاز به متد PATCH داشت |
| `backend/database/schema.sql` | افزودن جدول‌های `assessments` و `scors` | نصب تازه جدول‌ها را می‌سازد |

همچنین نشانگرهای conflict merge قبلی در `backend/routes/api.php`، `backend/Controllers/ClassController.php` و `backend/database/schema.sql` برطرف شد، چون فایل‌های PHP به‌خاطر آن‌ها Parse Error داشتند و بک‌اند اجرا نمی‌شد.

`.env` تغییر نکرد. برای اجرای تست، همان `.env` در `backend/.env` کپی شد (این فایل در `.gitignore` است). پوشه‌ی `vendor/` هم برای اجرا به `backend/vendor` کپی شد.

---

## د) دیتابیس

### `assessments`

| ستون | نوع | نکته |
| :--- | :--- | :--- |
| `assessment_id` | INT UNSIGNED PK | شناسه |
| `class_id` | INT UNSIGNED FK → `classes` | `ON DELETE CASCADE`، `ON UPDATE CASCADE` |
| `title` | VARCHAR(150) | عنوان |
| `max_score` | DECIMAL(6,2) | پیش‌فرض 20.00، `CHECK (max_score > 0)` |
| `date` | DATE | میلادی |
| `note` | TEXT NULL | یادداشت |
| `average` | DECIMAL(6,2) | پیش‌فرض 0.00 |
| `highest_score` | DECIMAL(6,2) | پیش‌فرض 0.00 |
| `finalized_at` | TIMESTAMP NULL | زمان نهایی شدن کل ارزیابی |
| `created_at` / `updated_at` | TIMESTAMP | با `ON UPDATE CURRENT_TIMESTAMP` |

Index: `idx_assessments_class_date (class_id, date)`.

### `scors` (نام دقیقاً `scors`)

| ستون | نوع | نکته |
| :--- | :--- | :--- |
| `score_id` | BIGINT UNSIGNED PK | شناسه |
| `assessment_id` | INT UNSIGNED FK → `assessments` | `ON DELETE CASCADE` |
| `class_id` | INT UNSIGNED FK → `classes` | `ON DELETE CASCADE`؛ همیشه برابر `assessments.class_id` |
| `user_id` | INT UNSIGNED FK → `users` | `ON DELETE CASCADE` |
| `score` | DECIMAL(6,2) | `CHECK (score >= 0)` |
| `status` | ENUM(`initial`, `protested`, `finalized`) | پیش‌فرض `initial` |
| `protest` | TEXT NULL | متن اعتراض |
| `protested_at` | TIMESTAMP NULL | زمان اعتراض |
| `finalized_at` | TIMESTAMP NULL | زمان نهایی شدن نمره |
| `created_at` / `updated_at` | TIMESTAMP | |

Indexها: `UNIQUE (assessment_id, user_id)`، `(class_id, user_id)`، `(user_id)`، `(status)`.

قید `score <= max_score` به‌خاطر قرار داشتن `max_score` در جدول پدر در PHP و درون Transaction اعمال می‌شود.

**وضعیت Migration:** روی دیتابیس محلی `institute_db` اجرا شد و هر دو جدول ساخته شدند. Migration هیچ جدول یا داده‌ای را حذف نمی‌کند.

---

## هـ) APIها

| نقش | متد | مسیر | وضعیت | نتیجه تست |
| :--- | :--- | :--- | :--- | :--- |
| teacher | GET | `/api/teacher/scores` | پیاده‌شده | موفق |
| teacher | POST | `/api/teacher/scores` | پیاده‌شده | موفق |
| teacher | GET | `/api/teacher/scores/assessments/{assessmentId}` | پیاده‌شده | موفق |
| teacher | PUT | `/api/teacher/scores/assessments/{assessmentId}` | پیاده‌شده | موفق |
| teacher | PATCH | `/api/teacher/scores/assessments/{assessmentId}/finalize` | پیاده‌شده | موفق |
| teacher | DELETE | `/api/teacher/scores/assessments/{assessmentId}` | پیاده‌شده | موفق |
| student | GET | `/api/student/scores` | پیاده‌شده | موفق |
| student | POST | `/api/student/scores/{scoreId}/protest` | پیاده‌شده | موفق |
| admin | GET | `/api/admin/scores` | پیاده‌شده | موفق |
| admin | GET | `/api/admin/scores/assessments/{assessmentId}` | پیاده‌شده | موفق |
| admin | PUT | `/api/admin/scores/assessments/{assessmentId}` | پیاده‌شده | موفق |
| admin | DELETE | `/api/admin/scores/assessments/{assessmentId}` | پیاده‌شده | موفق |

---

## و) تست‌ها

روش: سرور موقت `php -S 127.0.0.1:8099`، توکن واقعی JWT، داده‌ی موقت (۲ مدرس، ۳ زبان‌آموز، ۲ دوره) و حذف کامل داده‌ها در پایان. اسکریپت تست موقت بعد از اجرا حذف شد.

**نتیجه: ۱۰۳ بررسی، ۱۰۳ موفق، ۰ ناموفق.**

موارد تست‌شده:

1. بدون توکن → `401`؛ نقش اشتباه روی مسیر هر پنل → `403`.
2. لیست مدرس: فقط دوره‌های خودش، زبان‌آموزان، ارزیابی‌ها.
3. ثبت نمره: مالکیت (`403`)، دوره‌ی ناموجود (`404`)، عنوان خالی، تاریخ نامعتبر، `max_score` صفر و بیش از ۱۰۰۰، نمره‌ی منفی، نمره بیشتر از حداکثر، نمره با ۳ رقم اعشار، زبان‌آموز غیرعضو، حذف یک زبان‌آموز، زبان‌آموز تکراری، آرایه‌ی خالی → همه `422`.
4. ثبت معتبر با ارقام فارسی و `۱۴۰۵/۰۹/۲۵` → `201`؛ تاریخ شمسی، میانگین `19`، بالاترین `19.5`، یادداشت خالی `null`.
5. جزئیات ارزیابی: مدرس غیرمالک `403`، ارزیابی ناموجود `404`.
6. زبان‌آموز: فقط نمرات خودش؛ نبود `average`، `highest_score`، `protest_count` و اطلاعات زبان‌آموز دیگر در JSON خام؛ `can_protest` درست.
7. اعتراض: نمره‌ی زبان‌آموز دیگر `403`، نمره‌ی ناموجود `404`، متن خالی/کوتاه/بلند `422`، اعتراض معتبر `201`، اعتراض دوباره `409` با `errors.status`، اعتراض روی نمره‌ی نهایی `409`.
8. ویرایش مدرس: `score_id` مربوط به ارزیابی دیگر `422`، `user_id` ناهماهنگ `422`، نمره بیشتر از حداکثر `422`، ویرایش فقط یادداشت حفظ نمرات، محاسبه‌ی مجدد میانگین و بالاترین نمره.
9. Rollback: ردیف اول معتبر و ردیف دوم نامعتبر → نه عنوان و نه نمره‌ی اول ذخیره نشد.
10. ثبت نهایی: مدرس غیرمالک `403`، ناموجود `404`، موفق `200` با `status_summary=finalized`، `finalized_at` و `affected_rows=2`؛ متن اعتراض و `protested_at` حفظ شد.
11. ادمین: لیست، جستجو با عنوان دوره، `class_num` و نام مدرس؛ صفحه‌بندی `per_page=1`؛ ورودی نامعتبر `page=abc&per_page=9999` → `page=1, per_page=100`؛ جزئیات و `404`.
12. ویرایش ادمین: نهایی کردن همه → `finalized_at` روی همه؛ برگشت یک ردیف به `initial` → `finalized_at` آن ردیف و ارزیابی `NULL`؛ ردیف دیگر زمانش حفظ شد؛ وضعیت `protested` → `protested_at` ثبت شد؛ `score_id` ارزیابی دیگر، `user_id` ناهماهنگ، وضعیت نامعتبر و نمره بیشتر از حداکثر → `422`.
13. حذف مدرس و ادمین: `403` برای مدرس غیرمالک، `404` برای ناموجود، حذف آبشاری `scors`.
14. هم‌زمانی: درخواست اعتراض زبان‌آموز و ثبت نهایی مدرس هم‌زمان ارسال شد؛ پاسخ‌ها فقط `201`/`409` برای اعتراض و `200` برای ثبت نهایی بودند، بدون `500`؛ وضعیت نهایی `finalized` و اگر اعتراض برده بود متنش حفظ شده بود.
15. بعد از تست: `users` آزمایشی = ۰، `classes` آزمایشی = ۰، `assessments` = ۰، `scors` = ۰.

`php -l` روی همه‌ی فایل‌های PHP ایجادشده و تغییرکرده بدون خطاست.

تست‌های اجرانشده:
- تست بار و هم‌زمانی با تعداد بالا (فقط یک اجرای هم‌زمان دو درخواستی انجام شد).
- تست از طریق Postman UI.

---

## ز) مشکلات و ابهام‌ها

1. **کد موفقیت اعتراض:** بند ۱.۳ قرارداد برای «ثبت اعتراض جدید» کد `201 Created` گفته، ولی نمونه‌ی بند ۵.۲ کد `200 OK` نوشته. مطابق بند ۱.۳ کد `201` پیاده شد. اگر فرانت‌اند `200` انتظار دارد، تغییر یک عدد در `ScoreController::studentProtest` کافی است.
2. **وضعیت مخزن:** مخزن در میانه‌ی یک merge ناتمام بود و `backend/` فایل‌های `OnlineClass*` و `JalaliDate.php` را نداشت. conflictها برطرف و این فایل‌ها به `backend/` اضافه شدند. فایل‌های اضافه‌ی ریشه‌ی مخزن (`Controllers/`، `Models/`، `Helpers/` در ریشه) دست نخوردند.
3. **`backend/.env` و `backend/vendor/`:** برای اجرا و تست کپی شدند و در `.gitignore` هستند.
4. **فایل‌های `OnlineClass*`:** در `backend/routes/api.php` سه `use` برای `StatisticController`، `TeacherCourseController` و `UploadController` وجود داشت که فایل کنترلرشان در پروژه نبود. در رفع conflict حذف شدند.

---

## ح) وضعیت نهایی

هر ۱۲ اندپوینت پیاده‌سازی و با HTTP تست شده‌اند و آماده‌ی اتصال به فرانت‌اند هستند. Migration روی دیتابیس هاست باید یک بار اجرا شود (فایل `backend/database/migrations/2026_12_16_scores.sql`). تست Postman UI و تست بار انجام نشده است.
