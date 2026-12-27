# تکالیف (Assignments)

پیاده‌سازی بک‌اند فیچر «تکالیف» بر پایه `API_Contract.md` و `Database_Design.md`.

- ساختار پروژه در ریشه است (`Controllers/`، `Models/`، `Helpers/`، `routes/`).
- همه‌ی پاسخ‌ها با `Core\Response` و خطاها با `Core\HttpException` برگردانده می‌شوند.
- دسترسی‌ها با `AuthMiddleware` و `RoleMiddleware` اعمال می‌شود (`teacher`، `student`، `admin`).

## فایل‌ها

| فایل | کار |
| :--- | :--- |
| `database/migrations/2026_12_27_assignments.sql` | ساخت پنج جدول جدید با `CREATE TABLE IF NOT EXISTS` (اجرا نشده) |
| `database/schema.sql` | افزودن همان پنج جدول در انتهای فایل (بدون تغییر جدول‌های قبلی) |
| `Helpers/AssignmentInput.php` | اعتبارسنجی خالص عنوان، توضیحات، تاریخ شمسی، ساعت و وضعیت |
| `Helpers/AssignmentUpload.php` | اعتبارسنجی نوع/حجم/تعداد فایل، ذخیره‌سازی خصوصی و پاک‌سازی امن |
| `Models/Assignment.php` | کوئری‌ها، قفل `FOR UPDATE`، نسخه‌بندی، وضعیت زبان‌آموزان، `file_url` محافظت‌شده |
| `Controllers/AssignmentController.php` | ۲۶ اندپوینت سه پنل + ۲ اندپوینت دانلود محافظت‌شده |
| `routes/api.php` | ثبت ۲۸ مسیر جدید |
| `storage/assignments/` | ریشه‌ی ذخیره‌سازی خصوصی فایل‌ها (بیرون از `public`) |
| `tools/assignments-dbless-test.php` | تست‌های بدون دیتابیس |

## جدول‌ها

- `assignments`: تکلیف هر دوره (`class_id`، `title`، `description` الزامی، `due_at`، `status`، `closed_at`). وابسته به `classes` با `ON DELETE RESTRICT`.
- `assignment_attachments`: تصاویر پیوست مدرس (`file_url`، `file_name`، `mime_type`، `file_size`، `sort_order`).
- `assignment_student_states`: وضعیت مستقل هر زبان‌آموز، یکتا روی `(assignment_id, c_id)`، وضعیت `pending|submitted|reopened` و `reopened_at`.
- `assignment_submissions`: نسخه‌های ارسال، یکتا روی `(assignment_id, c_id, version_num)`.
- `assignment_submission_files`: فایل‌های هر نسخه.

## قوانین کلیدی

- `due_date` شمسی `YYYY/MM/DD` و `due_time` ساعت ۲۴ ساعته `HH:MM` است. ذخیره‌سازی در `due_at` میلادی با زمان تهران است.
- `title` و `description` الزامی‌اند. `description` در API و دیتابیس اجباری است (`TEXT NOT NULL`).
- برچسب‌های زمانی سیستمی (`due_at`, `created_at`, `closed_at`, `submitted_at`, `reopened_at`, `last_submitted_at`) به‌صورت ISO 8601 با آفست تهران برمی‌گردند.
- وضعیت تکلیف: `active`، `inactive`، `closed`.
- تکلیف `closed` در API زبان‌آموز برگردانده نمی‌شود و درخواست زبان‌آموز روی آن `404` می‌گیرد.
- عملیات مدیریتی (ویرایش، تغییر وضعیت، افزودن/حذف پیوست، اتمام مجدد، بازگشایی، حذف) روی تکلیف `closed` خطای `409` می‌دهد.
- فلگ‌های مدیریتی `can_edit`، `can_toggle_status`، `can_close`، `can_delete` فقط برای تکلیف غیر `closed` برابر `true` هستند؛ `can_view_status` همیشه `true` است.
- خروجی زبان‌آموز شامل `is_expired`، `my_status`، `versions_count`، `can_submit` و `can_view_my_submissions` است. `closed` هرگز در لیست زبان‌آموز نیست.
- `my_status` پیش‌فرض `pending` است، حتی اگر ردیفی در `assignment_student_states` نباشد.

## فایل‌ها و ذخیره‌سازی

- همه‌ی فایل‌ها (پیوست‌های تکلیف و ارسال زبان‌آموز) در `storage/assignments/` بیرون از `public` ذخیره می‌شوند:
  - پیوست‌ها: `storage/assignments/attachments/{assignmentId}/{random}.{ext}`
  - ارسال‌ها: `storage/assignments/submissions/{assignmentId}/{random}.{ext}`
- نام واقعی روی دیسک `bin2hex(random_bytes(16))` به‌همراه پسوند امن است. نام اصلی پاک‌سازی‌شده فقط در `file_name` ذخیره می‌شود.
- `mime_type` فقط با `finfo_file(FILEINFO_MIME_TYPE)` تشخیص داده می‌شود؛ به هدر یا پسوند ارسالی کلاینت اعتماد نمی‌شود.
- در دیتابیس فقط متادیتا و مسیر خصوصی نسبی ذخیره می‌شود. **در پاسخ API مقدار `file_url` همیشه مسیر اندپوینت محافظت‌شده است، نه مسیر دیسک:**
  - پیوست: `/api/files/attachments/{attachmentId}`
  - فایل ارسال: `/api/files/submissions/{fileId}`
- اندپوینت‌های دانلود فقط با `AuthMiddleware` محافظت می‌شوند و مالکیت را در کنترلر بررسی می‌کنند:
  - `admin`: همه‌ی فایل‌ها
  - `teacher`: فقط فایل‌های دوره‌ی خودش
  - `student`: فقط فایل ارسال خودش؛ برای پیوست باید عضو دوره باشد. زبان‌آموز برای تکلیف `closed` پاسخ `404` می‌گیرد.
- هنگام دانلود، نام فایل در هدر `Content-Disposition` به نسخه‌ی ASCII امن تبدیل می‌شود.

### محدودیت‌ها

| بخش | فرمت مجاز (`mime_type`) | سقف تعداد | سقف هر فایل |
| :--- | :--- | :---: | :--- |
| `attachments[]` | `image/jpeg`, `image/png`, `image/webp` | ۱۰ در هر تکلیف | ۵ مگابایت |
| `files[]` | `application/pdf`, `image/jpeg`, `image/png`, `image/webp`, `video/mp4`, `video/webm`, `video/quicktime` | ۵ در هر ارسال | تصویر ۵، PDF ۱۵، ویدیو ۵۰ مگابایت |

- نوع فایل غیرمجاز ← `415`، حجم بیشتر از حد ← `413`، تعداد بیشتر از حد یا نبود فایل ← `422`.
- خطای `UPLOAD_ERR_INI_SIZE` یا `UPLOAD_ERR_FORM_SIZE` ← `413`.
- در صورت خطا در ذخیره‌سازی دیتابیس، فایل‌های تازه‌آپلودشده پاک می‌شوند.

## نسخه‌بندی ارسال و بازگشایی

- ارسال زبان‌آموز در یک Transaction با `SELECT ... FOR UPDATE` روی تکلیف انجام می‌شود:
  - تکلیف `closed` ← `404`؛ غیرعضو ← `403`؛ `inactive` یا `NOW() > due_at` ← `403`؛ وضعیت `submitted` ← `403`.
  - شماره نسخه `COALESCE(MAX(version_num), 0) + 1` است.
  - نسخه‌های قبلی و فایل‌های آن‌ها هرگز حذف یا تغییر نمی‌کنند.
  - وضعیت زبان‌آموز با `INSERT ... ON DUPLICATE KEY UPDATE` به `submitted` برمی‌گردد.
- `reopen`:
  - تکلیف `closed` ← `409`؛ `c_id` غیرمتعلق به دوره ← `404`؛ زبان‌آموز بدون ارسال قبلی ← `409`.
  - فقط `status = 'reopened'` و `reopened_at` ثبت می‌شود و هیچ ارسالی حذف نمی‌شود.
  - درخواست تکراری `reopen` پاسخ `200` می‌دهد و `reopened_at` قبلی بدون تغییر برمی‌گردد.
- `close`: وضعیت `closed` و `closed_at` ثبت می‌شود؛ اتمام دوباره `409` است.
- حذف تکلیف (`DELETE`) در `closed` خطای `409` می‌دهد. در غیر این صورت رکورد و وابسته‌ها (`ON DELETE CASCADE`) حذف و فایل‌های مرتبط از `storage/assignments` پاک می‌شوند.
- ویرایش تکلیف: اگر `class_id` تغییر کند و قبلاً ارسالی برای تکلیف ثبت شده باشد ← `409`. تغییر دوره‌ی زبان‌آموز برای تکلیف بدون ارسال مجاز است.

## اندپوینت‌ها

### مدرس (۱۲)

| متد | مسیر | کار |
| :--- | :--- | :--- |
| `GET` | `/api/teacher/assignments` | لیست دوره‌ها و تکالیف مدرس (`class_id`، `search` اختیاری) |
| `POST` | `/api/teacher/assignments` | ثبت تکلیف جدید (`multipart/form-data`، `attachments[]` اختیاری) — `201` |
| `GET` | `/api/teacher/assignments/{assignmentId}` | جزئیات تکلیف و پیوست‌ها |
| `PUT` | `/api/teacher/assignments/{assignmentId}` | ویرایش متادیتا (`application/json`) |
| `POST` | `/api/teacher/assignments/{assignmentId}/attachments` | افزودن تصویر پیوست — `201` |
| `DELETE` | `/api/teacher/assignments/{assignmentId}/attachments/{attachmentId}` | حذف تصویر پیوست |
| `PATCH` | `/api/teacher/assignments/{assignmentId}/status` | تغییر وضعیت بین `active` و `inactive` |
| `POST` | `/api/teacher/assignments/{assignmentId}/close` | اتمام تکلیف |
| `GET` | `/api/teacher/assignments/{assignmentId}/status` | آمار و وضعیت ارسال زبان‌آموزان دوره |
| `GET` | `/api/teacher/assignments/{assignmentId}/students/{cId}/submissions` | همه‌ی نسخه‌های حفظ‌شده‌ی یک زبان‌آموز |
| `POST` | `/api/teacher/assignments/{assignmentId}/students/{cId}/reopen` | فعال‌سازی مجدد ارسال بدون حذف نسخه‌ها |
| `DELETE` | `/api/teacher/assignments/{assignmentId}` | حذف تکلیف |

### زبان‌آموز (۳)

| متد | مسیر | کار |
| :--- | :--- | :--- |
| `GET` | `/api/student/assignments` | لیست تکالیف دوره‌های ثبت‌نام‌شده (بدون `closed`؛ `class_id`، `search` اختیاری) |
| `POST` | `/api/student/assignments/{assignmentId}/submissions` | ارسال یا ارسال مجدد (`multipart/form-data`، `files[]`) — `201` |
| `GET` | `/api/student/assignments/{assignmentId}/submissions` | نسخه‌های ارسالی خود زبان‌آموز |

### ادمین (۱۱)

همان عملیات مدیریتی مدرس روی همه‌ی تکالیف، به‌جز ثبت تکلیف (`POST /api/admin/assignments` وجود ندارد):

`GET /api/admin/assignments` (با `teacher_id` و `teacher_name`؛ جستجو در عنوان تکلیف، نام دوره و نام مدرس)، `GET/PUT/DELETE /api/admin/assignments/{assignmentId}`، `POST /api/admin/assignments/{assignmentId}/attachments`، `DELETE /api/admin/assignments/{assignmentId}/attachments/{attachmentId}`، `PATCH /api/admin/assignments/{assignmentId}/status`، `POST /api/admin/assignments/{assignmentId}/close`، `GET /api/admin/assignments/{assignmentId}/status`، `GET /api/admin/assignments/{assignmentId}/students/{cId}/submissions`، `POST /api/admin/assignments/{assignmentId}/students/{cId}/reopen`.

### دانلود فایل (۲، برای هر نقش احراز هویت‌شده)

| متد | مسیر | کار |
| :--- | :--- | :--- |
| `GET` | `/api/files/submissions/{fileId}` | دانلود فایل ارسالی با بررسی مالکیت |
| `GET` | `/api/files/attachments/{attachmentId}` | دانلود تصویر پیوست با بررسی عضویت/مالکیت |

مجموع مسیرها: **۲۸** (۲۶ قرارداد + ۲ دانلود محافظت‌شده).

## نکات پیاده‌سازی

- `attachments_count`، `total_students`، `submitted_students_count` و `reopened_students_count` در لیست مدیریتی محاسبه می‌شوند.
- در `statusView`، `submitted_count` تعداد زبان‌آموزان با وضعیت `submitted`، `reopened_count` تعداد زبان‌آموزان با وضعیت `reopened` و `pending_count` باقی‌مانده‌ی اعضای دوره است. `can_view_submission` بر اساس `versions_count > 0` و `can_reopen` فقط برای وضعیت `submitted` و تکلیف غیر `closed` برابر `true` است.
- `Helpers/Upload.php` قدیمی تغییر نکرد؛ `AssignmentUpload` جداست.
- سقف‌های PHP سرور (`upload_max_filesize`، `post_max_size`، `max_file_uploads`) باید دست‌کم با سقف‌های قرارداد هماهنگ شوند؛ در غیر این صورت فایل‌های بزرگ‌تر در خود PHP رد می‌شوند (و در `Request::body()` خطای `413` برمی‌گردد).

## تست‌ها

- تست‌های بدون دیتابیس: `php tools/assignments-dbless-test.php` (۱۴۲ تست موفق).
- تست‌های وابسته به دیتابیس (CRUD واقعی، Transactionها، نسخه‌بندی، `reopen`، `close` و دانلود فایل) اجرا نشده‌اند چون MySQL محلی خاموش است.
