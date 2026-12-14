# گزارش کار — پیاده‌سازی بک‌اند «کلاس آنلاین»

تاریخ: 1405/09/23 (2026-12-14)
پروژه: `institute-backend` (EIM)
مرجع: `API_Contract.md` و پرامپت کاری
محدوده: فقط بک‌اند PHP — هیچ کد فرانت‌اند تغییر نکرد.

---

## ۱. خلاصه

قابلیت «کلاس آنلاین» کامل پیاده شد: ۱۰ اندپوینت REST، جدول دیتابیس، Migration، مدل، کنترلر، اعتبارسنجی، مستندات و تست HTTP.
جدول `online_class` روی دیتابیس محلی `institute_db` ساخته شد.
۳۷ بررسی HTTP روی هر ۱۰ اندپوینت اجرا شد و همه موفق بودند.
داده و کاربرهای آزمایشی بعد از تست حذف شدند.

---

## ۲. فایل‌های ایجادشده

| فایل | کار |
| :--- | :--- |
| `database/migrations/2026_12_14_online_class.sql` | ساخت جدول `online_class` با `CREATE TABLE IF NOT EXISTS` |
| `Models/OnlineClass.php` | همه‌ی کوئری‌ها با PDO Prepared Statement |
| `Controllers/OnlineClassController.php` | ۱۰ اندپوینت (مدرس، زبان‌آموز، ادمین) |
| `Helpers/OnlineClassInput.php` | اعتبارسنجی لینک، ساعت، تاریخ شمسی و یادداشت |
| `docs/online-class.md` | مستندات کامل قابلیت |
| `docs/online-class-report.md` | همین گزارش |

## ۳. فایل‌های تغییرکرده

| فایل | تغییر | اثر |
| :--- | :--- | :--- |
| `routes/api.php` | افزودن `use` کنترلر و ثبت ۱۰ مسیر با Middleware نقش | مسیرها در دسترس شدند |
| `database/schema.sql` | افزودن جدول `online_class` | نصب تازه جدول را هم می‌سازد |
| `Controllers/ClassController.php` | افزودن `OnlineClass::syncTeacher(...)` در Transaction ویرایش کلاس | تغییر مدرس دوره، `online_class.user_id` را همگام می‌کند |

هیچ فایل نامرتبطی تغییر نکرد. `.env` دست نخورد.

---

## ۴. دیتابیس

جدول اضافه‌شده: `online_class`

| ستون | نوع | توضیح |
| :--- | :--- | :--- |
| `oc_id` | INT UNSIGNED, PK | شناسه |
| `class_id` | INT UNSIGNED, UNIQUE, FK → `classes` | یک رکورد برای هر دوره؛ حذف دوره = حذف آبشاری |
| `user_id` | INT UNSIGNED, FK → `users` | مدرس دوره؛ همیشه از `classes.user_id` |
| `url` | VARCHAR(500) NULL | لینک کلاس |
| `s_time`, `e_time` | TIME NULL | ساعت شروع و پایان |
| `date` | DATE NULL | تاریخ میلادی |
| `note` | TEXT NULL | یادداشت |
| `status` | ENUM('active','inactive') | پیش‌فرض `inactive` |
| `create_at` | TIMESTAMP | زمان ایجاد |

Migration روی دیتابیس محلی اجرا شد. برای هاست، دستور اجرا در `docs/online-class.md` بخش ۸ آمده است. این Migration چیزی را Drop یا Reset نمی‌کند.

---

## ۵. اندپوینت‌ها

همه نیازمند `Authorization: Bearer <JWT_TOKEN>` هستند.

| نقش | متد | مسیر | وضعیت |
| :--- | :--- | :--- | :--- |
| teacher | GET | `/api/teacher/online-classes` | کار می‌کند |
| teacher | POST | `/api/teacher/online-classes/apply-link` | کار می‌کند |
| teacher | POST | `/api/teacher/online-classes/disable-all` | کار می‌کند |
| teacher | PUT | `/api/teacher/online-classes/{classId}` | کار می‌کند |
| teacher | PATCH | `/api/teacher/online-classes/{classId}/status` | کار می‌کند |
| student | GET | `/api/student/online-classes` | کار می‌کند |
| admin | GET | `/api/admin/online-classes` | کار می‌کند |
| admin | PUT | `/api/admin/online-classes/{classId}` | کار می‌کند |
| admin | PATCH | `/api/admin/online-classes/{classId}/status` | کار می‌کند |
| admin | POST | `/api/admin/online-classes/teachers/{teacherId}/disable-all` | کار می‌کند |

قواعد کلیدی:

- هر مدرس فقط دوره‌های خودش را می‌بیند و تغییر می‌دهد.
- زبان‌آموز فقط دوره‌های ثبت‌نام‌شده‌ی خودش را می‌بیند.
- اگر دوره `inactive` باشد، `url` برای زبان‌آموز `null` برمی‌گردد.
- فعال‌سازی بدون لینک خطای `422` می‌دهد.
- `apply-link` وضعیت، ساعت، تاریخ و یادداشت قبلی را عوض نمی‌کند و دوره را فعال نمی‌کند.
- صفحه‌بندی ادمین بر اساس کارت مدرس است؛ `per_page` حداکثر ۱۰۰ و ورودی نامعتبر باعث خطای ۵۰۰ نمی‌شود.

---

## ۶. اعتبارسنجی

- **لینک:** فقط `http` و `https`، حداکثر ۵۰۰ کاراکتر، فاصله‌های ابتدا و انتها حذف می‌شود، رشته خالی معتبر نیست.
- **ساعت:** `HH:MM` در بازه ۰۰:۰۰ تا ۲۳:۵۹؛ ارقام فارسی به لاتین تبدیل می‌شوند؛ ساعت پایان باید بعد از شروع باشد.
- **تاریخ:** شمسی معتبر `YYYY/MM/DD` با `Helpers\JalaliDate`؛ ذخیره میلادی و خروجی شمسی.
- **یادداشت:** اختیاری، حداکثر ۲۰۰۰ کاراکتر، رشته خالی به `null`.
- تمام کوئری‌ها Prepared Statement هستند. خطاهای داخلی PHP/SQL به کاربر نشان داده نمی‌شوند.

---

## ۷. تست اجراشده

روش: سرور موقت `php -S 127.0.0.1:8099`، توکن واقعی JWT با `Helpers\Token`، کاربر و دوره‌ی موقت، سپس حذف کامل آن‌ها.

نتیجه: **۳۷ بررسی، ۰ خطا.**

موارد تست‌شده:

1. درخواست بدون توکن → `401`
2. نقش اشتباه روی مسیر مدرس/زبان‌آموز/ادمین → `403`
3. مدرس دیگر روی دوره‌ی غیرخودش → `403`
4. لینک نامعتبر → `422`
5. ساعت پایان قبل از شروع و تاریخ شمسی نامعتبر → `422`
6. دوره جدید بدون تنظیمات: `oc_id`, `url`, `date`, `s_time` برابر `null` و `status` برابر `inactive`
7. اعمال لینک و حذف فاصله‌های اضافه
8. `current_url` درست بعد از اعمال لینک
9. اعمال لینک دوره را فعال نمی‌کند
10. تبدیل ارقام فارسی ساعت (`۱۶:۰۰` → `16:00`)
11. تبدیل میلادی/شمسی و بازگشت تاریخ
12. حفظ لینک هنگام ثبت و ویرایش تنظیمات
13. مخفی‌بودن لینک دوره غیرفعال از زبان‌آموز
14. نمایش `day_name` و `teacher_name` برای زبان‌آموز
15. فعال‌سازی و غیرفعال‌سازی تکی توسط مدرس
16. نمایش لینک برای زبان‌آموز بعد از فعال‌سازی
17. جستجوی ادمین با کد دوره و گروه‌بندی بر اساس مدرس
18. درستی شمارنده‌های `total_courses`, `active_courses`, `inactive_courses`
19. صفحه‌بندی نامعتبر (`page=abc`, `per_page=9999`) بدون خطا
20. ویرایش ادمین و تغییر لینک
21. فعال‌سازی توسط ادمین
22. غیرفعال‌سازی همه‌ی دوره‌های مدرس توسط ادمین و مخفی‌شدن لینک
23. مدرس ناموجود → `404`
24. همگام‌سازی `online_class.user_id` بعد از تغییر مدرس از `PUT /api/admin/classes/{id}`
25. حذف دوره → حذف آبشاری رکورد آنلاین

بعد از تست: `classes=0`، `online_class=0`، کاربر آزمایشی باقی‌مانده = ۰.

---

## ۸. بررسی نحوی

`php -l` روی `Controllers/OnlineClassController.php`، `Controllers/ClassController.php`، `Models/OnlineClass.php`، `Helpers/OnlineClassInput.php` و `routes/api.php` اجرا شد: بدون خطا.

---

## ۹. کارهای باقی‌مانده

- اجرای Migration روی دیتابیس هاست.
- تست با Postman UI انجام نشد؛ تست از طریق HTTP و curl انجام شد.
- پوشه‌های `backend/` و `EIM/` نسخه‌ی قدیمی‌اند و دست نخوردند؛ بک‌اند فعال ریشه‌ی پروژه است.
