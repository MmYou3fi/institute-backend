# آزمون آنلاین — نسخه ۱.۱ (Online Exam v1.1)

این سند تغییرات نسخه ۱.۱ آزمون آنلاین را توضیح می‌دهد: **نسخه‌بندی تلاش‌ها** (حفظ تلاش‌های قبلی و پاسخ‌هایشان) و **مشاهده پاسخ‌های زبان‌آموز** توسط مدرس و ادمین.

مرجع اصلی: `API_Contract_Update.md` و `Database_Update.md`. قرارداد پایه: `API_Contract.md` و `Database_Design.md`.

## ۱. تغییرات دیتابیس

هیچ جدول جدیدی ساخته نمی‌شود. فقط جدول `exam_attempts` تغییر می‌کند.

| ستون جدید | نوع | پیش‌فرض | کار |
| :--- | :--- | :--- | :--- |
| `attempt_no` | `SMALLINT UNSIGNED` | `1` | شماره نسخه تلاش |
| `is_latest` | `TINYINT(1)` | `1` | فقط آخرین تلاش `1` است |
| `retake_allowed` | `TINYINT(1)` | `0` | مجوز شروع تلاش جدید |
| `reopened_at` | `DATETIME NULL` | `NULL` | زمان فعال‌سازی مجدد |

قید و ایندکس‌ها:

- قید یکتا `uq_exam_attempts_exam_enrollment (exam_id, c_id)` حذف و `uq_exam_attempts_exam_cid_no (exam_id, c_id, attempt_no)` اضافه می‌شود.
- ایندکس `idx_exam_attempts_exam_cid_latest (exam_id, c_id, is_latest)` اضافه می‌شود.
- قید `chk_exam_attempts_no CHECK (attempt_no >= 1)` اضافه می‌شود.

فایل‌ها:

- `database/migrations/2026_12_29_online_exam_attempt_versions.sql` — **ساخته شد و اجرا نشد.**
- `database/schema.sql` — فقط تعریف `exam_attempts` هماهنگ شد. `exams`، `exam_questions`، `exam_options`، `exam_answers` تغییر نکردند.

## ۲. منطق نسخه‌بندی تلاش‌ها

### شروع آزمون توسط زبان‌آموز (`POST /api/student/exams/{examId}/start`)

همه مراحل در یک Transaction و با قفل `exams` (`FOR UPDATE`) و قفل آخرین تلاش انجام می‌شود:

1. هیچ تلاشی نیست ← تلاش جدید با `attempt_no = 1`, `is_latest = 1`, `status = 'in_progress'`.
2. آخرین تلاش `in_progress` است ← همان تلاش ادامه می‌یابد و پاسخ‌ها حفظ می‌شوند.
3. آخرین تلاش `completed` یا `exited` است و `retake_allowed = 1` ← تلاش قبلی `is_latest = 0, retake_allowed = 0` می‌شود و تلاش جدید با `attempt_no = attempt_no قبلی + 1`, `is_latest = 1`, `status = 'in_progress'` ساخته می‌شود. تلاش قبلی و `exam_answers` آن دست‌نخورده می‌مانند.
4. آخرین تلاش `completed` یا `exited` است و `retake_allowed = 0` ← خطای `403`.

قید یکتای `(exam_id, c_id, attempt_no)` و قفل ردیف آزمون از ساخت نسخه تکراری جلوگیری می‌کنند. خطای Unique Constraint (SQLSTATE `23000`) به `409` تبدیل می‌شود.

خروجی `start` مثل قبل است و هیچ `is_correct` یا `correct_option_id` ندارد.

### فهرست آزمون‌های زبان‌آموز (`GET /api/student/exams`)

فقط آخرین تلاش (`is_latest = 1`) خوانده می‌شود. اگر آخرین تلاش `completed` یا `exited` باشد و `retake_allowed = 1`، مقدار `can_enter` برابر `true` و `button_label` برابر «شرکت مجدد در آزمون» است.

### فعال‌سازی مجدد (`POST /api/{teacher|admin}/exams/{examId}/attempts/{attemptId}/reactivate`)

1. اگر آزمون `closed` باشد ← `409`.
2. تلاش باید آخرین تلاش (`is_latest = 1`) و وضعیت آن `completed` یا `exited` باشد؛ در غیر این صورت `409`.
3. فقط `retake_allowed = 1` و `reopened_at = NOW()` ثبت می‌شود.
4. `status`، `auto_score`، `final_score`، `started_at`، `submitted_at` و تمام `exam_answers` تغییر نمی‌کنند.
5. درخواست تکراری وقتی `retake_allowed` از قبل `1` است، `200` می‌دهد و `reopened_at` قبلی را بدون تغییر برمی‌گرداند.

پاسخ موفق:

```json
{
  "success": true,
  "message": "آزمون مجدد با حفظ کامل نتیجه و پاسخ‌های تلاش قبلی فعال شد",
  "data": {
    "attempt_id": 7009,
    "attempt_no": 2,
    "retake_allowed": true,
    "reopened_at": "2026-12-28T18:30:00+03:30"
  }
}
```

پارامتر قدیمی `extend_minutes` دیگر در این عملیات اثر ندارد. تابع `Exam::reactivatedStart` و `ExamInput::extendMinutes` برای سازگاری در کد مانده‌اند.

## ۳. Endpointهای جدید (۲ مورد)

| نقش | متد | مسیر |
| :--- | :--- | :--- |
| `teacher` | `GET` | `/api/teacher/exams/{examId}/students/{cId}/attempts` |
| `admin` | `GET` | `/api/admin/exams/{examId}/students/{cId}/attempts` |

- پارامتر اختیاری `include_exited`: `0` (پیش‌فرض) فقط تلاش‌های `completed`، `1` تلاش‌های `completed` و `exited`. مقدار دیگر ← `422`.
- مدرس فقط آزمون دوره خودش را می‌بیند (`403` در غیر این صورت). `cId` باید عضو همان دوره آزمون باشد؛ وگرنه `404`.
- اگر تلاشی نباشد، پاسخ `200` با `attempts: []` است.
- خروجی: `exam`، `student` و `attempts`. هر تلاش شامل `attempt_id`، `attempt_no`، `is_latest`، `status`، `started_at`، `submitted_at`، `auto_score`، `final_score`، `summary` (`total_questions`، `correct_count`، `wrong_count`، `unanswered_count`) و `answers` است.
- هر پاسخ شامل `question_id`، `sort_order`، `question_type`، `question_text`، `question_score`، `selected_option_id`، `correct_option_id`، `result_status` (`correct|wrong|unanswered`)، `is_correct`، `earned_score` و `options` (`option_id`، `option_text`، `is_correct`، `is_selected`) است.
- سؤال بدون پاسخ با `selected_option_id: null`، `result_status: "unanswered"`، `is_correct: false` و `earned_score: 0` برمی‌گردد.
- پاسخ‌ها فقط از `exam_answers` همان `attempt_id` خوانده می‌شوند. سؤالات و گزینه‌ها یک بار خوانده می‌شوند (بدون N+1).
- این Endpointها فقط برای `teacher` و `admin` ثبت شده‌اند؛ زبان‌آموز دسترسی ندارد.

## ۴. Endpointهای به‌روزرسانی‌شده

### `GET /api/{teacher|admin}/exams/{examId}/status`

هر ردیف `students[]` از آخرین تلاش ساخته می‌شود و این فیلدها اضافه شدند:

- `latest_attempt_id`، `latest_attempt_no`
- `attempts_count`، `completed_attempts_count`
- `retake_allowed`، `reopened_at`
- `can_view_answers` = `completed_attempts_count > 0`
- `can_reactivate` = آزمون `closed` نباشد و وضعیت آخرین تلاش `completed` یا `exited` باشد و `retake_allowed = 0`

فیلد قدیمی `attempt_id` حفظ شد و برابر `latest_attempt_id` است. میانگین (`average_score`) فقط از آخرین تلاش‌های `completed` حساب می‌شود تا یک زبان‌آموز با چند تلاش چند بار شمرده نشود. `participants_count` مثل قبل تعداد زبان‌آموزانی است که تلاش دارند.

### `POST /api/{teacher|admin}/exams/{examId}/close`

- هنگام اتمام، فقط تلاش‌های `in_progress` که `is_latest = 1` هستند تکمیل می‌شوند.
- انتقال نمرات به `assessments` و `scors` فقط از آخرین تلاش (`ea.is_latest = 1`) انجام می‌شود.
- تلاش‌های قبلی و پاسخ‌هایشان حذف نمی‌شوند.
- رفتار `409` برای آزمون بسته‌شده مثل قبل است.

## ۵. تعداد مسیرها

۲۸ مسیر آزمون آنلاین: ۱۲ مدرس، ۵ زبان‌آموز، 11 ادمین. `POST /api/admin/exams` وجود ندارد.

## ۶. فایل‌های تغییرکرده

| فایل | تغییر |
| :--- | :--- |
| `database/migrations/2026_12_29_online_exam_attempt_versions.sql` | Migration جدید (اجرا نشد) |
| `database/schema.sql` | تعریف `exam_attempts` هماهنگ شد |
| `Models/Exam.php` | متدهای نسخه‌بندی، تاریخچه پاسخ‌ها، آمار جدید |
| `Controllers/ExamController.php` | `studentStart`، `reactivate`، دو Endpoint جدید، `include_exited` |
| `routes/api.php` | دو مسیر جدید |
| `tools/exam-dbless-test.php` | تست‌های نسخه ۱.۱ |
| `docs/online-exam-v1.1.md`، `docs/online-exam-v1.1-report.md` | مستندات |

## ۷. تست

```bash
php -l Controllers/ExamController.php
php -l Models/Exam.php
php -l routes/api.php
php -l tools/exam-dbless-test.php
php tools/exam-dbless-test.php
php tools/assignments-dbless-test.php
```

## ۸. سقف‌ها و نکات

- زمان‌ها با `Models\Score::iso()` و آفست تهران (`+03:30`) برمی‌گردند.
- Migration روی دیتابیس اجرا نشده است. تست‌های وابسته به دیتابیس (شروع و ادامه تلاش، `reactivate`، تاریخچه پاسخ‌ها، `close` و انتقال نمره) اجرا نشده‌اند چون MySQL محلی خاموش است.
