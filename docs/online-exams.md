# آزمون آنلاین (Online Exam)

پیاده‌سازی بک‌اند فیچر «آزمون آنلاین» بر پایه `API_Contract.md` و `Database_Design.md`.

- ساختار پروژه در ریشه است (`Controllers/`، `Models/`، `Helpers/`، `routes/`).
- همه‌ی پاسخ‌ها با `Core\Response` و خطاها با `Core\HttpException` برگردانده می‌شوند.
- دسترسی‌ها با `AuthMiddleware` و `RoleMiddleware` اعمال می‌شود (`teacher`، `student`، `admin`).

## فایل‌ها

| فایل | کار |
| :--- | :--- |
| `database/migrations/2026_12_20_online_exams.sql` | ساخت پنج جدول جدید با `CREATE TABLE IF NOT EXISTS` (اجرا نشده) |
| `database/schema.sql` | افزودن همان پنج جدول در انتهای فایل (بدون تغییر جدول‌های قبلی) |
| `Helpers/ExamInput.php` | اعتبارسنجی ورودی آزمون، سؤال‌ها، گزینه‌ها، پاسخ و `extend_minutes` |
| `Models/Exam.php` | کوئری‌ها، قفل `FOR UPDATE`، محاسبه‌ی تایمر، همگام‌سازی سؤال‌ها، انتقال نمره‌ها |
| `Controllers/ExamController.php` | ۲۶ اندپوینت سه پنل |
| `routes/api.php` | ثبت ۲۶ مسیر جدید |
| `tools/exam-dbless-test.php` | تست‌های بدون دیتابیس |

## جدول‌ها

- `exams`: آزمون هر دوره (`class_id`، `score_id` یکتا و nullable، `duration_minutes`، `total_score`، `start_at`، `end_at`، `status`).
- `exam_questions`: سؤال‌ها (`multiple_choice` / `true_false`، `score`، `sort_order`).
- `exam_options`: گزینه‌ها (`option_text`، `is_correct`، `sort_order`).
- `exam_attempts`: تلاش هر زبان‌آموز، یکتا روی `(exam_id, c_id)`، وضعیت `in_progress|completed|exited`.
- `exam_answers`: پاسخ هر سؤال در هر تلاش، یکتا روی `(attempt_id, question_id)`.

## قوانین کلیدی

- `date` در API شمسی `YYYY/MM/DD` و ساعت `HH:MM` است. ذخیره‌سازی در `DATETIME` با زمان تهران است.
- نمره‌ها با حداکثر دو رقم اعشار ذخیره و برگردانده می‌شوند.
- مجموع نمره‌ی سؤال‌ها باید **دقیقاً** برابر `total_score` باشد؛ در غیر این صورت خطای `422`.
- هر سؤال `multiple_choice` دقیقاً ۴ گزینه و هر سؤال `true_false` دقیقاً ۲ گزینه دارد و دقیقاً یک گزینه صحیح است.
- تایمر فقط سمت سرور است:
  `remaining_seconds = MAX(0, MIN(started_at + duration_minutes, end_at) - NOW())`
  با محاسبه‌ی زمان تهران در PHP (مستقل از منطقه‌ی زمانی MySQL).
- `is_correct` و `earned_score` هرگز در پاسخ زبان‌آموز نمی‌آیند. نمره در سرور از `exam_options.is_correct` و `exam_questions.score` محاسبه می‌شود.
- `auto_score` پس از هر پاسخ از مجموع `exam_answers.earned_score` دوباره محاسبه می‌شود.
- اگر زمان باقی‌مانده صفر باشد، پاسخ جدید ذخیره نمی‌شود و تلاش به‌صورت خودکار `completed` می‌شود.
- اگر تلاش `completed` یا `exited` باشد، `start` خطای `403` می‌دهد و `answers` هم پاسخ نمی‌پذیرد.

## اندپوینت‌ها

### مدرس

| متد | مسیر | کار |
| :--- | :--- | :--- |
| `GET` | `/api/teacher/exams` | لیست دوره‌ها و آزمون‌های مدرس (`search` اختیاری) |
| `POST` | `/api/teacher/exams` | ثبت آزمون با سؤال‌ها و گزینه‌ها در یک Transaction (`201`) |
| `GET` | `/api/teacher/exams/{examId}` | اطلاعات پایه‌ی آزمون |
| `PUT` | `/api/teacher/exams/{examId}` | ویرایش اطلاعات پایه |
| `GET` | `/api/teacher/exams/{examId}/questions` | سؤال‌ها و گزینه‌ها همراه `is_correct` |
| `PUT` | `/api/teacher/exams/{examId}/questions` | همگام‌سازی کامل سؤال‌ها و گزینه‌ها |
| `PATCH` | `/api/teacher/exams/{examId}/status` | تغییر وضعیت بین `draft` و `published` |
| `POST` | `/api/teacher/exams/{examId}/close` | اتمام آزمون و انتقال نمره‌ها به `assessments` و `scors` |
| `GET` | `/api/teacher/exams/{examId}/status` | وضعیت آزمون و لیست زبان‌آموزان دوره |
| `POST` | `/api/teacher/exams/{examId}/attempts/{attemptId}/reactivate` | فعال‌سازی مجدد تلاش |
| `DELETE` | `/api/teacher/exams/{examId}` | حذف آزمون |

### زبان‌آموز

| متد | مسیر | کار |
| :--- | :--- | :--- |
| `GET` | `/api/student/exams` | لیست آزمون‌های منتشرشده و تمام‌شده‌ی دوره‌های زبان‌آموز |
| `POST` | `/api/student/exams/{examId}/start` | شروع یا ادامه‌ی آزمون + سؤال‌ها بدون `is_correct` |
| `PUT` | `/api/student/exams/{examId}/answers` | ذخیره‌ی خودکار پاسخ یک سؤال |
| `POST` | `/api/student/exams/{examId}/exit` | ثبت خروج ناخواسته |
| `POST` | `/api/student/exams/{examId}/submit` | ثبت نهایی و اتمام آزمون |

### ادمین

همان عملیات‌های مدرس روی همه‌ی آزمون‌ها، با این تفاوت‌ها:

- `GET /api/admin/exams` با `page`، `per_page`، `search` و فیلدهای `teacher_id` و `teacher_name`.
- `POST /api/admin/exams` وجود ندارد.
- مسیرها: `GET/PUT/DELETE /api/admin/exams/{examId}`، `GET/PUT /api/admin/exams/{examId}/questions`، `PATCH /api/admin/exams/{examId}/status`، `POST /api/admin/exams/{examId}/close`، `GET /api/admin/exams/{examId}/status`، `POST /api/admin/exams/{examId}/attempts/{attemptId}/reactivate`.

## وضعیت‌ها و خطاها

- `draft`: قابل مشاهده برای زبان‌آموز نیست. فعال‌سازی `published` بدون سؤال → `422`.
- `published`: زبان‌آموز عضو دوره در بازه‌ی `start_at..end_at` می‌تواند وارد شود.
- `closed`: تغییر وضعیت (`409`)، ویرایش سؤال‌ها (`409`)، فعال‌سازی مجدد (`409`) و اتمام دوباره (`409`) ممنوع است. حذف آزمون مجاز است.
- در آزمون `closed` تغییر `class_id` یا `total_score` → `409`؛ سایر فیلدهای پایه قابل ویرایش‌اند.
- تغییر `total_score` در هر وضعیتی باید با مجموع نمره‌ی سؤال‌های فعلی برابر باشد، وگرنه `422`.
- `close`: قفل `FOR UPDATE` روی آزمون؛ تکمیل تلاش‌های `in_progress`؛ ساخت `assessments` با عنوان آزمون، تاریخ `DATE(start_at)`، `max_score = total_score` و یادداشت خودکار؛ ثبت ردیف `scors` با `status = 'initial'` برای **همه‌ی** اعضای فعلی `class_student` (غایب = `0.00`) با سقف `total_score`؛ محاسبه‌ی `average` و `highest_score`؛ ذخیره‌ی `status = 'closed'` و `score_id`.
- حذف رکورد `assessments` توسط بخش نمرات، `exams.score_id` را `NULL` می‌کند (`ON DELETE SET NULL`) و آزمون همچنان `closed` می‌ماند؛ اتمام دوباره با `409` رد می‌شود زیرا `status = 'closed'` است.

## ویرایش سؤال‌ها

- شناسه‌های `question_id` و `option_id` موجود با `UPDATE` حفظ می‌شوند و رکوردهای `exam_answers` به آن‌ها وابسته می‌مانند.
- شناسه‌ی نامعتبر یا متعلق به آزمون/سؤال دیگر → `422`.
- حذف سؤال یا گزینه‌ای که پاسخ ثبت‌شده دارد → `409` و هیچ تغییری ذخیره نمی‌شود.
- سؤال جدید بدون `question_id` و گزینه‌ی جدید بدون `option_id` درج می‌شوند.

## فعال‌سازی مجدد و تمدید زمان

- فقط تلاش `exited` یا `completed` قابل فعال‌سازی مجدد است؛ تلاش `in_progress` → `409`.
- `exam_answers` حذف نمی‌شود. `status = 'in_progress'`، `submitted_at = NULL` و `final_score = NULL` می‌شود تا نمره‌ی نهایی پس از ادامه دوباره حساب شود.
- محاسبه‌ی تمدید در `Exam::reactivatedStart`:
  1. زمان باقی‌مانده‌ی فعلی با فرمول تایمر حساب می‌شود: `MAX(0, MIN(started_at + duration, end_at) - now)`.
  2. `extend_minutes` به زمان باقی‌مانده اضافه می‌شود و حاصل با `end_at - now` سقف می‌خورد.
  3. اگر زمان جدید از زمان باقی‌مانده‌ی فعلی بیشتر باشد، `started_at` طوری جابه‌جا می‌شود که `started_at + duration` برابر مهلت جدید شود. در غیر این صورت `started_at` تغییر نمی‌کند.
- بدون `extend_minutes`، `started_at` تغییر نمی‌کند.
- اگر `end_at` گذشته باشد، تمدید ممکن نیست و `started_at` دست‌نخورده می‌ماند.
- پس از فعال‌سازی مجدد، ورود مجدد زبان‌آموز با `start` پاسخ‌های قبلی را برمی‌گرداند.

## پاسخ‌های زبان‌آموز (بدون افشای کلید)

- `start`: فیلدهای `attempt_id`، `exam_id`، `title`، `course_title`، `duration_minutes`، `total_score`، `started_at`، `remaining_seconds` و `questions` با `selected_option_id` و گزینه‌های بدون `is_correct`.
- `answers`: `question_id`، `selected_option_id`، `remaining_seconds`.
- خروجی‌های `start`، `answers`، `exit` و `submit` هیچ‌کدام `is_correct`، `earned_score`، `auto_score` یا `final_score` ندارند.
- در `GET /api/student/exams` فقط آزمون‌های `published` و `closed` دیده می‌شوند و `can_enter` فقط برای `published` در بازه‌ی زمانی و تلاش `not_started` یا `in_progress` برابر `true` است.

## تست‌ها

- تست‌های بدون دیتابیس: `php tools/exam-dbless-test.php` (اعتبارسنجی، تایمر، تمدید زمان، بررسی مسیرها و عدم افشای کلید).
- تست‌های وابسته به دیتابیس (CRUD واقعی، Transactionها، `close`، `reactivate` با دیتابیس) تا روشن‌شدن MySQL اجرا نشده‌اند.
