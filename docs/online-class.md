# مستندات بک‌اند «کلاس آنلاین»

## ۱. معرفی

قابلیت «کلاس آنلاین» به هر دوره یک لینک جلسه (مثلاً Google Meet)، ساعت شروع و پایان، تاریخ شمسی و یادداشت اضافه می‌کند. مدرس تنظیمات دوره‌های خودش را می‌بیند و تغییر می‌دهد، زبان‌آموز فقط دوره‌های ثبت‌نام‌شده‌ی خودش را می‌بیند و لینک دوره‌ی غیرفعال برای او مخفی است، و ادمین همه‌ی دوره‌ها را گروه‌بندی‌شده بر اساس مدرس مدیریت می‌کند.

- قرارداد مرجع: `API_Contract.md`
- تاریخ در ورودی/خروجی: شمسی `YYYY/MM/DD` — در دیتابیس: میلادی `DATE`
- ساعت: ۲۴ ساعته `HH:MM`
- پاسخ موفق: `{"success": true, "message": "...", "data": {...}}`
- پاسخ خطا: `{"success": false, "message": "...", "errors": {...}}`

## ۲. ساختار جدول دیتابیس

جدول `online_class` (یک رکورد برای هر دوره):

| ستون | نوع | توضیح |
| :--- | :--- | :--- |
| `oc_id` | INT UNSIGNED, PK | شناسه تنظیمات |
| `class_id` | INT UNSIGNED, UNIQUE, FK → `classes` | دوره (حذف دوره = حذف رکورد با CASCADE) |
| `user_id` | INT UNSIGNED, FK → `users` | مدرس دوره (از `classes.user_id`) |
| `url` | VARCHAR(500) NULL | لینک کلاس |
| `s_time`, `e_time` | TIME NULL | ساعت شروع و پایان |
| `date` | DATE NULL | تاریخ به میلادی |
| `note` | TEXT NULL | یادداشت مدرس |
| `status` | ENUM('active','inactive') | پیش‌فرض `inactive` |
| `create_at` | TIMESTAMP | زمان ایجاد |

`user_id` همیشه از `classes.user_id` خوانده می‌شود، نه از ورودی کاربر. با تغییر مدرس دوره، `online_class.user_id` هم در همان Transaction به‌روز می‌شود.

## ۳. فایل‌ها

فایل‌های جدید:

- `database/migrations/2026_12_14_online_class.sql` — ساخت جدول
- `Models/OnlineClass.php` — تمام کوئری‌ها
- `Controllers/OnlineClassController.php` — ۱۰ اندپوینت
- `Helpers/OnlineClassInput.php` — اعتبارسنجی لینک، ساعت، تاریخ و یادداشت
- `docs/online-class.md` — همین مستند

فایل‌های تغییرکرده:

- `routes/api.php` — ثبت ۱۰ مسیر با Middleware نقش
- `database/schema.sql` — افزودن جدول `online_class`
- `Controllers/ClassController.php` — همگام‌سازی `user_id` هنگام تغییر مدرس دوره

## ۴. اندپوینت‌ها

همه نیازمند هدر `Authorization: Bearer <JWT_TOKEN>` هستند.

| نقش | متد | مسیر | کار |
| :--- | :--- | :--- | :--- |
| teacher | GET | `/api/teacher/online-classes` | لیست دوره‌های مدرس + `current_url` |
| teacher | POST | `/api/teacher/online-classes/apply-link` | اعمال لینک روی همه‌ی دوره‌های مدرس |
| teacher | POST | `/api/teacher/online-classes/disable-all` | غیرفعال‌سازی همه‌ی دوره‌های مدرس |
| teacher | PUT | `/api/teacher/online-classes/{classId}` | ثبت/ویرایش تنظیمات یک دوره |
| teacher | PATCH | `/api/teacher/online-classes/{classId}/status` | فعال/غیرفعال کردن یک دوره |
| student | GET | `/api/student/online-classes` | کلاس‌های آنلاین زبان‌آموز |
| admin | GET | `/api/admin/online-classes` | فهرست گروه‌بندی‌شده بر اساس مدرس |
| admin | PUT | `/api/admin/online-classes/{classId}` | ویرایش تنظیمات توسط ادمین |
| admin | PATCH | `/api/admin/online-classes/{classId}/status` | تغییر وضعیت توسط ادمین |
| admin | POST | `/api/admin/online-classes/teachers/{teacherId}/disable-all` | غیرفعال‌سازی دوره‌های یک مدرس |

پارامترهای اختیاری `GET /api/admin/online-classes`: `page` (پیش‌فرض ۱)، `per_page` (پیش‌فرض ۱۰، حداکثر ۱۰۰)، `search` (نام مدرس، عنوان دوره یا کد دوره). صفحه‌بندی بر اساس کارت مدرس است. مقدار نامعتبر باعث خطا نمی‌شود و مقدار امن جایگزین می‌شود.

## ۵. نمونه درخواست‌ها

اعمال لینک:

```json
POST /api/teacher/online-classes/apply-link
{"url": "https://meet.google.com/kch-rzma-vyx"}
```

ثبت تنظیمات (مدرس) — لینک تغییر نمی‌کند:

```json
PUT /api/teacher/online-classes/12
{"s_time": "16:00", "e_time": "17:30", "date": "1405/09/22", "note": "کتاب Unit 4 همراه باشد."}
```

ویرایش ادمین (لینک اختیاری است؛ خالی کردن لینک دوره‌ی فعال ممنوع است):

```json
PUT /api/admin/online-classes/12
{"url": "https://meet.google.com/kch-rzma-vyx", "s_time": "16:00", "e_time": "17:30", "date": "1405/09/22", "note": "یادداشت"}
```

تغییر وضعیت:

```json
PATCH /api/teacher/online-classes/12/status
{"status": "active"}
```

## ۶. نمونه پاسخ‌ها

```json
{
  "success": true,
  "message": "تنظیمات کلاس آنلاین ثبت شد",
  "data": {
    "class_id": 12, "oc_id": 5,
    "title": "مکالمه کاربردی بزرگسالان — سطح B1",
    "url": "https://meet.google.com/kch-rzma-vyx",
    "s_time": "16:00", "e_time": "17:30",
    "date": "1405/09/22",
    "note": "کتاب Unit 4 همراه باشد.",
    "status": "inactive"
  }
}
```

روی دوره‌ای که هنوز رکورد آنلاین ندارد، `oc_id`، `url`، `s_time`، `e_time`، `date` و `note` مقدار `null` و `status` مقدار `inactive` می‌گیرند. در خروجی زبان‌آموز، `day_name` (مثل «شنبه») هم برمی‌گردد و اگر دوره `inactive` باشد `url` همیشه `null` است.

## ۷. خطاها و اعتبارسنجی

| کد | معنی |
| :--- | :--- |
| 401 | توکن ارسال نشده یا نامعتبر |
| 403 | نقش غیرمجاز، یا دوره متعلق به مدرس دیگری است |
| 404 | دوره یا مدرس پیدا نشد |
| 422 | خطای اعتبارسنجی |
| 405 | متد اشتباه برای مسیر |

- **لینک:** الزامی در `apply-link`؛ اختیاری در ویرایش ادمین. فقط `http/https`، حداکثر ۵۰۰ کاراکتر، فاصله‌های ابتدا و انتها حذف می‌شود، رشته خالی معتبر نیست.
- **ساعت:** `HH:MM` با بازه ۰۰:۰۰ تا ۲۳:۵۹، ارقام فارسی/عربی به لاتین تبدیل می‌شوند، `e_time` باید بعد از `s_time` باشد.
- **تاریخ:** شمسی معتبر `YYYY/MM/DD` با `Helpers\JalaliDate` تبدیل و در دیتابیس میلادی ذخیره می‌شود.
- **یادداشت:** اختیاری، حداکثر ۲۰۰۰ کاراکتر، رشته خالی به `null` تبدیل می‌شود.
- **فعال‌سازی بدون لینک:** خطای 422 (`ابتدا لینک کلاس را وارد و اعمال کنید`).
- **اعمال لینک:** وضعیت، زمان، تاریخ و یادداشت قبلی را تغییر نمی‌دهد و دوره را فعال نمی‌کند.

## ۸. اجرای Migration

فایل SQL در `database/migrations/2026_12_14_online_class.sql` است و از `CREATE TABLE IF NOT EXISTS` استفاده می‌کند؛ هیچ داده یا جدول موجودی حذف نمی‌شود. یکی از روش‌ها:

```bash
# phpMyAdmin: SQL را در تب SQL روی دیتابیس اجرا کنید.
# یا از خط فرمان:
php -r 'define("BASE_PATH", getcwd()); require "app/bootstrap.php"; Core\Env::load(".env"); Core\Database::connection()->exec(file_get_contents("database/migrations/2026_12_14_online_class.sql"));'
```

اگر دیتابیس از ابتدا با `database/schema.sql` ساخته شود، جدول هم همراه آن ایجاد می‌شود.

## ۹. تست با Postman

1. با `POST /api/auth/login` توکن ادمین/مدرس/زبان‌آموز بگیرید.
2. در هر درخواست هدر `Authorization: Bearer <token>` و `Content-Type: application/json` را بگذارید.
3. ترتیب پیشنهادی: `GET /api/teacher/online-classes` → `POST .../apply-link` → `PUT .../{classId}` → `PATCH .../{classId}/status` → `GET .../disable-all` → `GET /api/student/online-classes` → `GET /api/admin/online-classes` → `PUT`/`PATCH` ادمین → `POST .../teachers/{teacherId}/disable-all`.
4. موارد منفی: بدون توکن (401)، نقش اشتباه (403)، لینک نامعتبر/ساعت پایان قبل از شروع/تاریخ نامعتبر (422)، شناسه‌ی ناموجود (404)، فعال‌سازی بدون لینک (422)، تغییر دوره‌ی مدرس دیگر (403).

تست اجراشده در این پیاده‌سازی: ۳۷ بررسی روی همه‌ی ۱۰ اندپوینت با داده آزمایشی (کاربر و دوره‌ی موقت که در پایان حذف شد)؛ همه موفق بودند.
