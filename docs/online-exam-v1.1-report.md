# گزارش پیاده‌سازی آپدیت آزمون آنلاین (Online Exam v1.1)

## ۱. خلاصه تغییرات

- چهار ستون `attempt_no`، `is_latest`، `retake_allowed` و `reopened_at` به `exam_attempts` اضافه شد.
- قید یکتا از `(exam_id, c_id)` به `(exam_id, c_id, attempt_no)` تغییر کرد و ایندکس `(exam_id, c_id, is_latest)` و قید `attempt_no >= 1` اضافه شد.
- `reactivate` دیگر وضعیت تلاش را بازنویسی نمی‌کند. فقط `retake_allowed = 1` و `reopened_at = NOW()` ثبت می‌شود.
- `studentStart` در صورت `retake_allowed = 1` تلاش قبلی را آرشیو (`is_latest = 0`) و تلاش جدید با `attempt_no + 1` می‌سازد.
- دو Endpoint مشاهده پاسخ‌ها برای مدرس و ادمین اضافه شد.
- `status` فیلدهای نسخه‌بندی و فلگ‌ها را برمی‌گرداند و میانگین فقط از آخرین تلاش `completed` حساب می‌شود.
- `close` فقط آخرین تلاش را به `assessments` و `scors` منتقل می‌کند.
- Migration ساخته شد و **اجرا نشد**.

## ۲. فایل‌های جدید

- `database/migrations/2026_12_29_online_exam_attempt_versions.sql`
- `docs/online-exam-v1.1.md`
- `docs/online-exam-v1.1-report.md`

## ۳. فایل‌های ویرایش‌شده

- `routes/api.php` — دو مسیر جدید (۲ مسیر اضافه شد).
- `database/schema.sql` — فقط تعریف `exam_attempts`.
- `Models/Exam.php` — متدهای جدید و اصلاح کوئری‌ها.
- `Controllers/ExamController.php` — `studentStart`، `reactivate`، `showStudentAttempts`، `includeExited`.
- `tools/exam-dbless-test.php` — تست‌های v1.1 (تعداد مسیرها ۲۶ به ۲۸ اصلاح شد).

`exams`، `exam_questions`، `exam_options`، `exam_answers`، `Models\Score`، `Controllers\ScoreController`، `Helpers\Upload.php` و فایل‌های فیچر تکالیف تغییر نکردند.

## ۴. ستون‌های جدید `exam_attempts`

| ستون | نوع | پیش‌فرض | کار |
| :--- | :--- | :--- | :--- |
| `attempt_no` | `SMALLINT UNSIGNED NOT NULL` | `1` | شماره نسخه تلاش |
| `is_latest` | `TINYINT(1) NOT NULL` | `1` | آخرین تلاش |
| `retake_allowed` | `TINYINT(1) NOT NULL` | `0` | مجوز شروع تلاش جدید |
| `reopened_at` | `DATETIME NULL` | `NULL` | زمان فعال‌سازی مجدد |

## ۵. تغییر قید Unique

- نام قید قدیمی در `schema.sql` و Migration اصلی: `uq_exam_attempts_exam_enrollment (exam_id, c_id)`.
- در Migration: ابتدا ایندکس `idx_exam_attempts_exam_cid_latest (exam_id, c_id, is_latest)` اضافه می‌شود، سپس قید قدیمی حذف و `uq_exam_attempts_exam_cid_no (exam_id, c_id, attempt_no)` اضافه می‌شود.
- قید `chk_exam_attempts_no CHECK (attempt_no >= 1)` اضافه شد.
- ردیف‌های قبلی با پیش‌فرض‌ها معتبر می‌مانند (`attempt_no = 1`, `is_latest = 1`, `retake_allowed = 0`, `reopened_at = NULL`).

## ۶. دو Endpoint جدید

| نقش | متد | مسیر |
| :--- | :--- | :--- |
| `teacher` | `GET` | `/api/teacher/exams/{examId}/students/{cId}/attempts` |
| `admin` | `GET` | `/api/admin/exams/{examId}/students/{cId}/attempts` |

## ۷. Endpointهای به‌روزرسانی‌شده

| نقش | متد | مسیر | تغییر |
| :--- | :--- | :--- | :--- |
| `teacher`/`admin` | `GET` | `/api/{teacher|admin}/exams/{examId}/status` | فیلدهای نسخه‌بندی، فلگ‌ها، میانگین بر اساس آخرین تلاش |
| `teacher`/`admin` | `POST` | `/api/{teacher|admin}/exams/{examId}/attempts/{attemptId}/reactivate` | فقط `retake_allowed = 1` و `reopened_at` |
| `student` | `POST` | `/api/student/exams/{examId}/start` | تلاش جدید با `attempt_no + 1` پس از `retake_allowed` |
| `teacher`/`admin` | `POST` | `/api/{teacher|admin}/exams/{examId}/close` | انتقال نمره فقط از `is_latest = 1` |
| `student` | `GET` | `/api/student/exams` | خواندن آخرین تلاش و `can_enter` برای شرکت مجدد |

مجموع مسیرهای آزمون آنلاین: **۲۸** (۱۲ مدرس، ۵ زبان‌آموز، 11 ادمین). هیچ مسیری حذف نشد.

## ۸. منطق نسخه‌بندی تلاش‌ها

- `studentStart` در Transaction با قفل `exams` (`FOR UPDATE`) اجرا می‌شود.
- تلاش فعلی با `Exam::attemptForUpdate` (فیلتر `is_latest = 1`) قفل می‌شود.
- حالت‌ها:
  - بدون تلاش ← `createAttempt(..., 1)`.
  - `in_progress` ← ادامه همان تلاش. اگر زمان تمام شده باشد، تلاش `completed` می‌شود و `403` برمی‌گردد (مثل قبل).
  - `completed`/`exited` با `retake_allowed = 1` ← `archiveAttempt` تلاش قبلی را `is_latest = 0, retake_allowed = 0` می‌کند و تلاش جدید با `attempt_no = قبلی + 1` ساخته می‌شود.
  - `completed`/`exited` با `retake_allowed = 0` ← `403`.
- خطای Unique Constraint (SQLSTATE `23000`) در `studentStart` به `409` با پیام «درخواست هم‌زمان» تبدیل می‌شود.
- تلاش‌های قبلی و `exam_answers` آن‌ها هیچ‌گاه حذف یا تغییر نمی‌کنند.

## ۹. منطق reactivate

- آزمون `closed` ← `409`.
- تلاش ناموجود ← `404`.
- تلاش غیرآخر (`is_latest = 0`) یا وضعیت غیر از `completed`/`exited` ← `409`.
- در غیر این صورت فقط `UPDATE exam_attempts SET retake_allowed = 1, reopened_at = :now`.
- `status`، `auto_score`، `final_score`، `started_at`، `submitted_at` و پاسخ‌ها تغییر نمی‌کنند. تلاش جدیدی ساخته نمی‌شود.
- درخواست تکراری وقتی `retake_allowed` از قبل `1` است: `200` با `reopened_at` قبلی و بدون تغییر دیتابیس.

## ۱۰. منطق مشاهده پاسخ‌ها

- بررسی مالکیت: مدرس با `assertOwned` (دوره آزمون باید متعلق به او باشد)؛ ادمین همه آزمون‌ها.
- `cId` با `Exam::enrollmentRow` خوانده می‌شود؛ اگر نبود یا `class_id` با آزمون یکی نبود ← `404`.
- `include_exited`: `0` پیش‌فرض، `1` برای نمایش `exited`، مقدار نامعتبر ← `422`.
- سؤالات و گزینه‌ها یک بار با `questionsWithOptions` خوانده می‌شوند و پاسخ‌های همه تلاش‌ها با یک کوئری `IN (...)`.
- `Exam::shapeAttemptHistory` (تابع خالص) هر تلاش را می‌سازد:
  - `selected_option_id` از `exam_answers` همان `attempt_id`.
  - `correct_option_id` از گزینه `is_correct = 1`.
  - بدون پاسخ یا `selected_option_id = null` ← `unanswered`, `is_correct = false`, `earned_score = 0`.
  - پاسخ درست ← `correct`؛ پاسخ غلط ← `wrong`, `earned_score = 0`.
- `summary` از شمارش پاسخ‌ها به دست می‌آید و `total_questions` تعداد سؤالات آزمون است.

## ۱۱. محاسبه میانگین و آمار

- `statusView` فقط آخرین تلاش (`is_latest = 1`) را join می‌کند.
- `attempts_count` و `completed_attempts_count` با زیرکوئری برای هر عضو دوره.
- `can_view_answers` = `completed_attempts_count > 0`.
- `can_reactivate` = آزمون `closed` نباشد و `status` در `completed`/`exited` باشد و `retake_allowed = 0`.
- `average_score` = میانگین `final_score ?? auto_score` فقط برای آخرین تلاش‌های `completed`.
- زبان‌آموز بدون تلاش: `attempt_id`، `latest_attempt_id`، `latest_attempt_no`، `auto_score`، `final_score`، `started_at`، `submitted_at` و `reopened_at` برابر `null`؛ `attempts_count = 0`، `completed_attempts_count = 0`، `status = not_started`.

## ۱۲. تغییرات close و انتقال نمرات

- `Exam::completeInProgressAttempts`: شرط `AND is_latest = 1` اضافه شد.
- `Exam::scoresForClass`: اتصال `exam_attempts` با `AND ea.is_latest = 1` تا هر زبان‌آموز یک ردیف داشته باشد و نمره تکراری در `scors` ثبت نشود.
- کل `close` مثل قبل در یک Transaction است. زبان‌آموز بدون تلاش نمره `0.00` می‌گیرد. `409` برای آزمون بسته‌شده حفظ شد.
- `Models\Score` و `Controllers\ScoreController` تغییر نکردند.

## ۱۳. نتایج تست‌ها

| بررسی | نتیجه |
| :--- | :--- |
| `php -l Controllers/ExamController.php` | بدون خطا |
| `php -l Models/Exam.php` | بدون خطا |
| `php -l routes/api.php` | بدون خطا |
| `php tools/exam-dbless-test.php` | `Passed: 151, Failed: 0` |
| `php tools/assignments-dbless-test.php` | `Passed: 142, Failed: 0` |

تست‌های جدید بدون دیتابیس:

- ساخت خروجی تاریخچه پاسخ‌ها: پاسخ درست، غلط و بدون پاسخ؛ `summary`؛ `is_latest`؛ `final_score` تهی؛ ISO با آفست تهران؛ جدا بودن پاسخ‌های تلاش‌ها.
- بررسی ایستای Migration نسخه ۱.۱: چهار ستون، قید یکتا، ایندکس، قید CHECK، نبود جدول جدید و نبود دستور مخرب.
- بررسی ایستای `schema.sql`: ستون‌ها و قیدهای جدید و حذف قید قدیمی.
- بررسی ایستای مسیرها: ۲۸ مسیر و وجود دو مسیر جدید.
- بررسی ایستای مدل: `allowRetake` فقط `retake_allowed` و `reopened_at` را عوض می‌کند؛ `archiveAttempt`؛ فیلتر `is_latest` در کوئری‌ها.
- بررسی امنیتی: بخش زبان‌آموز در کنترلر و `studentQuestions` هیچ `is_correct` یا `earned_score` ندارد.

## ۱۴. تست‌های اجرانشده

MySQL محلی خاموش است (پورت 3306 پاسخ نمی‌دهد). این تست‌ها اجرا نشدند:

- اجرای Migration و بررسی ردیف‌های `exam_attempts` پس از آن.
- اولین ورود، ادامه تلاش، و جلوگیری از ورود مجدد (`403`) با دیتابیس واقعی.
- `reactivate` واقعی و بررسی دست‌نخورده ماندن نمره و `exam_answers`.
- شروع تلاش دوم و سوم و بررسی `is_latest`.
- Endpoint مشاهده پاسخ‌ها برای مدرس و ادمین و کنترل دسترسی (`403` مدرس دیگر، `404` عضو نبودن).
- فیلتر `include_exited`، محاسبه آمار و میانگین.
- `close` و انتقال نمره به `scors`، و نبود نمره تکراری.
- درخواست‌های هم‌زمان `start`.

## ۱۵. مغایرت‌ها و تصمیم‌ها

1. **رفتار قدیمی `reactivate`:** قبلاً تلاش به `in_progress` برمی‌گشت و `submitted_at` و `final_score` پاک می‌شد و `extend_minutes` کار می‌کرد. این رفتار طبق سند v1.1 حذف شد. `extend_minutes` دیگر اثر ندارد. `Exam::reactivatedStart` و `ExamInput::extendMinutes` برای سازگاری و تست‌های قبلی باقی ماندند ولی در کنترلر استفاده نمی‌شوند.
2. **شکل خروجی `reactivate`:** طبق سند v1.1 به `attempt_id`, `attempt_no`, `retake_allowed`, `reopened_at` تغییر کرد. فیلدهای قبلی `status` و `can_reactivate` از این پاسخ حذف شدند.
3. **`reactivate` تکراری:** سند حالت آن را مشخص نکرده بود. اگر `retake_allowed` از قبل `1` باشد، پاسخ `200` با `reopened_at` قبلی برمی‌گردد و دیتابیس تغییر نمی‌کند.
4. **`include_exited` نامعتبر:** طبق قاعده اعتبارسنجی، مقدار غیر از `0` یا `1` خطای `422` می‌دهد.
5. **`participants_count`:** مثل قبل تعداد زبان‌آموزانی است که تلاش دارند. `average_score` فقط روی آخرین تلاش‌های `completed` حساب می‌شود.
6. **`attempt_id` در خروجی `status`:** برای سازگاری با نسخه قبل حفظ شد و با `latest_attempt_id` برابر است.
7. **زمان‌ها:** با `Models\Score::iso()` و منطقه زمانی `Asia/Tehran` (تنظیم‌شده در `app/bootstrap.php`) برمی‌گردند.
8. **نام قید در Migration:** نام واقعی در `schema.sql` و Migration اصلی `uq_exam_attempts_exam_enrollment` بود و همان در Migration جدید استفاده شد.

## ۱۶. وضعیت Migration

- فایل `database/migrations/2026_12_29_online_exam_attempt_versions.sql` فقط ساخته شد.
- **هیچ دستور SQL روی دیتابیس اجرا نشد.** اجرای Migration با تأیید شما انجام می‌شود.
- Migration فقط `ALTER TABLE exam_attempts` دارد؛ هیچ `DROP TABLE`، `DELETE` یا جدول جدیدی ندارد. فایل Migration قبلی `2026_12_20_online_exams.sql` تغییر نکرد.

## ۱۷. تأیید عدم شکستن APIهای قبلی

- تمام ۲۶ مسیر قبلی آزمون آنلاین سر جای خود هستند و دو مسیر اضافه شد (۲۸ مسیر).
- مسیرها و متدهای فیچرهای نمرات، تکالیف، کلاس آنلاین و احراز هویت تغییر نکردند.
- ساختار خروجی `start`، `answer`، `exit`، `submit` و `status` فقط فیلد اضافه گرفتند. `attempt_id` در `status` و `status` در خروجی‌های قبلی حفظ شد.
- تغییرات معنادار فقط در `reactivate` (طبق سند v1.1) و `close` (فیلتر `is_latest`) است.
- کد فقط در شاخه فعلی (`assignments`) ذخیره شد. هیچ Commit یا Push انجام نشد.
