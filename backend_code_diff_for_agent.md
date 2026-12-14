# دستورالعمل اعمال تغییرات بک‌اند نسخه دوم روی پروژه اول

> **این سند برای Agent کدنویسی تهیه شده است.** بخش‌های پایین شامل Diff واقعی خط‌به‌خط از دو آرشیو است؛ فقط توضیح کلی نیست.

## شناسایی نسخه‌ها و جهت اعمال

- **پروژه اول / مقصد تغییرات:** `institute-backend2.rar`، پوشه ریشه `institute-backend/`
- **پروژه دوم / مرجع تغییرات:** `htdocs.zip`، پوشه ریشه `htdocs/`
- **جهت دقیق:** کدهای نسخه دوم را با حفظ ساختار و قابلیت‌های اختصاصی نسخه اول، روی نسخه اول اعمال کن.
- مسیرهای داخل Diff نسبت به ریشه هر پروژه هستند. `OLD/` یعنی فایل پروژه اول و `NEW/` یعنی فایل متناظر پروژه دوم.

## دستورهای الزامی برای Agent

1. ابتدا کل پروژه مقصد را بررسی کن و همین فایل را به‌عنوان مشخصات تغییرات بخوان.
2. Diffها را به‌ترتیب فایل اعمال کن؛ خطوط `-` کد نسخه اول و خطوط `+` کد نسخه دوم هستند. خطوط بدون علامت، زمینه کد هستند.
3. **فایل‌های مقصد را کورکورانه با کل پوشه نسخه دوم جایگزین نکن.** تغییرات را در پروژه اول ادغام کن.
4. قابلیت‌ها، routeها، کنترلرها، مدل‌ها، helperها، middlewareها و migrationهای موجود در پروژه اول که در نسخه دوم وجود ندارند را حذف نکن، مگر اینکه حذف آن‌ها صریحاً لازم و بدون از دست رفتن قابلیت باشد.
5. فایل `.env` مقصد را هرگز جایگزین نکن و هیچ secret، رمز، JWT secret یا اطلاعات اتصال دیتابیس را در خروجی/گزارش/کد جدید افشا نکن.
6. فایل‌های جدید نسخه دوم را فقط در مسیر متناظر پروژه اول اضافه کن. قبل از اضافه کردن، بررسی کن که قابلیت مشابهی در مقصد وجود نداشته باشد.
7. برای فایل‌های قدیمیِ غایب از نسخه دوم، **حذف خودکار ممنوع است**. به‌خصوص `composer.json` و migrationهای قدیمی را حفظ کن و فقط ناسازگاری احتمالی‌شان را گزارش بده. فایل ورودی `public/index.php` را نیز فقط پس از بررسی مسیر استقرار و تست جایگزین کن.
8. اگر نسخه دوم فایل/کدی را حذف کرده ولی پروژه اول به آن وابسته است، حذف نکن؛ تعارض را گزارش بده و راه‌حل سازگار ارائه کن.
9. پس از ادغام، routeها، نام کلاس‌ها، namespaceها، وابستگی‌های Composer، نام ستون‌های دیتابیس و مسیرهای فایل را بررسی کن. اجرای migration روی دیتابیس واقعی بدون تأیید و backup ممنوع است.
10. در پایان `php -l` را برای فایل‌های PHP تغییرکرده اجرا کن؛ تست‌های موجود را اجرا کن و خلاصه فایل‌های تغییرکرده، فایل‌های افزوده‌شده، تعارض‌ها و تست‌های ناموفق را ارائه بده.
11. هیچ تغییر خارج از محدوده بک‌اند انجام نده. فایل فرانت‌اند بزرگ `app.js` عمداً در این گزارش وارد نشده است.

## خلاصه واقعی مقایسه

| مورد | تعداد |
|---|---:|
| فایل‌های قابل بررسی در نسخه اول | 79 |
| فایل‌های قابل بررسی در نسخه دوم | 61 |
| فایل‌های مشترک با محتوای تغییرکرده | 33 |
| فایل‌های مشترک بدون تغییر | 22 |
| فایل‌های جدید در نسخه دوم | 6 |
| فایل‌های موجود در نسخه اول و غایب در نسخه دوم | 24 |

**دامنه مقایسه:** فایل‌های متنی بک‌اند (`.php`، `.sql`، `.json`، `.htaccess`، `.env.example` و READMEهای مرتبط). پوشه‌های `.git`، `.git-backup`، `vendor`، `uploads` و `assets`، فایل‌های `.env` و `composer.lock` از مقایسه محتوایی کنار گذاشته شدند. فایل فرانت‌اند `app.js` نیز عمداً خارج از دامنه است.

## فایل‌های مشترکِ تغییرکرده


- `Controllers/ClassController.php`
- `Controllers/ContentController.php`
- `Controllers/DashboardController.php`
- `Controllers/ImportController.php`
- `Controllers/InfoController.php`
- `Controllers/LandingController.php`
- `Controllers/ProfessorController.php`
- `Controllers/ScheduleController.php`
- `Controllers/SlideController.php`
- `Controllers/StudentController.php`
- `Controllers/TeacherController.php`
- `Core/Cors.php`
- `Core/Request.php`
- `Core/Response.php`
- `Helpers/Account.php`
- `Helpers/ClassConflicts.php`
- `Helpers/ExcelReader.php`
- `Helpers/ExcelTemplate.php`
- `Helpers/Pagination.php`
- `Helpers/Rules.php`
- `Helpers/Schedule.php`
- `Helpers/Token.php`
- `Helpers/Upload.php`
- `Middlewares/AuthMiddleware.php`
- `Models/ClassSession.php`
- `Models/Classroom.php`
- `Models/Timetable.php`
- `Models/User.php`
- `app/bootstrap.php`
- `database/landing-defaults.json`
- `database/schema.sql`
- `database/seed.php`
- `routes/api.php`

## فایل‌های جدید نسخه دوم

- `.htaccess`
- `Controllers/UploadController.php`
- `api-entry.php`
- `database/infinityfree-import.sql`
- `database/migration-sync-fields.sql`
- `database/seed.sql`

## فایل‌های نسخه اول که در نسخه دوم وجود ندارند

> این فهرست به معنی دستور حذف نیست. موارد را بررسی کن؛ دستورهای الزامی بالا حفظ فایل‌های قدیمی را مقرر کرده‌اند.

- `.env.example`
- `EIM/README.md`
- `EIM/backend/README.md`
- `EIM/docs/README.md`
- `EIM/frontend/README.md`
- `backend/AuthController.php`
- `backend/ClassController.php`
- `backend/ContentController.php`
- `backend/DashboardController.php`
- `backend/ImportController.php`
- `backend/InfoController.php`
- `backend/LandingController.php`
- `backend/LocationController.php`
- `backend/ProfessorController.php`
- `backend/ScheduleController.php`
- `backend/SlideController.php`
- `backend/StudentController.php`
- `backend/TeacherController.php`
- `backend/TeacherPanelController.php`
- `composer.json`
- `database/migrations/2026_12_01_class_session_date_null.sql`
- `public/.htaccess`
- `public/index.php`
- `request.json`

## Diff واقعی خط‌به‌خط

> `-` = خط نسخه اول که در نسخه دوم حذف/تغییر شده است. `+` = خط نسخه دوم که باید به‌عنوان تغییر جدید بررسی و ادغام شود.


### `.env.example`

```diff
--- OLD/.env.example
+++ NEW/.env.example
@@ -1,13 +0,0 @@
-DB_HOST=localhost
-DB_PORT=3306
-DB_NAME=institute_db
-DB_USER=root
-DB_PASS=
-APP_DEBUG=true
-APP_BASE_PATH=/
-CORS_ORIGIN=*
-SEED_ADMIN_USERNAME=admin
-SEED_ADMIN_PASSWORD=
-SEED_ADMIN_FULLNAME=مدیر سیستم
-JWT_SECRET=
-JWT_TTL=28800```


### `.htaccess`

```diff
--- OLD/.htaccess
+++ NEW/.htaccess
@@ -0,0 +1,35 @@
+Options -Indexes
+
+# Block hidden files and directories (e.g. .env, .git, .htaccess)
+<IfModule mod_authz_core.c>
+  <FilesMatch "^\.">
+    Require all denied
+  </FilesMatch>
+</IfModule>
+
+<IfModule mod_headers.c>
+  Header always set X-Content-Type-Options "nosniff"
+  Header always set X-Frame-Options "SAMEORIGIN"
+  Header always set Referrer-Policy "strict-origin-when-cross-origin"
+  Header always set Permissions-Policy "camera=(), microphone=(), geolocation=()"
+
+  <FilesMatch "^index\.html$">
+    Header set Cache-Control "no-cache, no-store, must-revalidate"
+  </FilesMatch>
+</IfModule>
+
+<IfModule mod_rewrite.c>
+  RewriteEngine On
+  RewriteBase /
+
+  # Keep backend API and uploaded media paths untouched when hosted on the same domain
+  RewriteRule ^(api|uploads)(/|$) - [L]
+
+  # Serve existing files and directories directly
+  RewriteCond %{REQUEST_FILENAME} -f [OR]
+  RewriteCond %{REQUEST_FILENAME} -d
+  RewriteRule ^ - [L]
+
+  # Fall back all client-side routes (/admin, /teacher, /student, ...) to index.html
+  RewriteRule ^ index.html [L]
+</IfModule>
```


### `Controllers/ClassController.php`

```diff
--- OLD/Controllers/ClassController.php
+++ NEW/Controllers/ClassController.php
@@ -134,6 +134,14 @@
         Response::success($details, 'جزئیات کلاس');
     }
 
+    public static function sessions(Request $request, string $id): void
+    {
+        $classId = Validator::id($id);
+        self::findOrFail($classId);
+
+        Response::success(ClassSession::forClass($classId), 'جلسات کلاس');
+    }
+
         public static function destroy(Request $request, string $id): void
     {
         $classId = Validator::id($id);
```


### `Controllers/ContentController.php`

```diff
--- OLD/Controllers/ContentController.php
+++ NEW/Controllers/ContentController.php
@@ -8,8 +8,11 @@
 use Core\HttpException;
 use Core\Request;
 use Core\Response;
+use DateTimeImmutable;
+use DateTimeZone;
 use Helpers\Upload;
 use Helpers\Validator;
+use JsonException;
 use Throwable;
 
 final class ContentController
@@ -18,38 +21,57 @@
     {
         $contents = Database::connection()
             ->query(
-                'SELECT content_id, title, description, img_url, created_at
+                'SELECT content_id, slug, title, category, excerpt, excerpt_mode, description, body_json, keywords, img_url, image_alt, read_time_minutes, is_published, published_at, created_at
                  FROM new_content
-                 ORDER BY created_at DESC, content_id DESC'
+                 ORDER BY COALESCE(published_at, created_at) DESC, content_id DESC'
             )
             ->fetchAll();
 
+        foreach ($contents as &$content) {
+            $content['img_url'] = Upload::publicPath($content['img_url'] ?? null);
+            $content['is_published'] = (int) ($content['is_published'] ?? 1) === 1;
+        }
+
         Response::success($contents, 'لیست مطالب');
     }
 
     public static function store(Request $request): void
     {
-        $data = Validator::validate($request->body(), [
-            'title' => ['required', 'max:150'],
-            'description' => ['max:5000'],
-        ]);
+        $rawBody = $request->body();
+        $data = Validator::validate($rawBody, self::scalarRules());
+
+        $bodyJson = self::encodeBodyJson($rawBody);
+        $isPublished = self::toFlag($rawBody['is_published'] ?? true);
+        $publishedAt = self::parsePublishedAt($rawBody['published_at'] ?? null) ?? date('Y-m-d H:i:s');
+        $excerptMode = ($data['excerpt_mode'] ?? 'auto') === 'manual' ? 'manual' : 'auto';
 
         $file = $request->file('image');
-        $path = Upload::hasFile($file) ? Upload::image($file, 'contents') : null;
+        $uploadedPath = Upload::hasFile($file) ? Upload::image($file, 'contents') : null;
+        $path = $uploadedPath ?? Upload::normalizeUrl($data['img_url'] ?? null);
         $pdo = Database::connection();
 
         try {
             $statement = $pdo->prepare(
-                'INSERT INTO new_content (title, description, img_url)
-                 VALUES (:title, :description, :img_url)'
+                'INSERT INTO new_content (slug, title, category, excerpt, excerpt_mode, description, body_json, keywords, img_url, image_alt, read_time_minutes, is_published, published_at)
+                 VALUES (:slug, :title, :category, :excerpt, :excerpt_mode, :description, :body_json, :keywords, :img_url, :image_alt, :read_time_minutes, :is_published, :published_at)'
             );
             $statement->execute([
+                'slug' => $data['slug'] ?? null,
                 'title' => $data['title'],
+                'category' => $data['category'] ?? 'عمومی',
+                'excerpt' => $data['excerpt'] ?? null,
+                'excerpt_mode' => $excerptMode,
                 'description' => $data['description'] ?? null,
+                'body_json' => $bodyJson,
+                'keywords' => $data['keywords'] ?? null,
                 'img_url' => $path,
+                'image_alt' => $data['image_alt'] ?? null,
+                'read_time_minutes' => isset($data['read_time_minutes']) ? (int) $data['read_time_minutes'] : null,
+                'is_published' => $isPublished,
+                'published_at' => $publishedAt,
             ]);
         } catch (Throwable $exception) {
-            Upload::delete($path);
+            Upload::delete($uploadedPath);
 
             throw $exception;
         }
@@ -62,33 +84,59 @@
         $contentId = Validator::id($id);
         $content = self::find($contentId);
 
-        $data = Validator::validate($request->body(), [
-            'title' => ['required', 'max:150'],
-            'description' => ['max:5000'],
-        ]);
+        $rawBody = $request->body();
+        $data = Validator::validate($rawBody, self::scalarRules());
+
+        $bodyJson = array_key_exists('body', $rawBody) || array_key_exists('body_json', $rawBody)
+            ? self::encodeBodyJson($rawBody)
+            : ($content['body_json'] ?? null);
+        $isPublished = array_key_exists('is_published', $rawBody)
+            ? self::toFlag($rawBody['is_published'])
+            : ($content['is_published'] ? 1 : 0);
+        $publishedAt = array_key_exists('published_at', $rawBody)
+            ? (self::parsePublishedAt($rawBody['published_at']) ?? $content['published_at'])
+            : ($content['published_at'] ?? null);
+        $excerptMode = array_key_exists('excerpt_mode', $rawBody)
+            ? (($data['excerpt_mode'] ?? 'auto') === 'manual' ? 'manual' : 'auto')
+            : ($content['excerpt_mode'] ?? 'auto');
 
         $file = $request->file('image');
-        $newPath = Upload::hasFile($file) ? Upload::image($file, 'contents') : null;
+        $uploadedPath = Upload::hasFile($file) ? Upload::image($file, 'contents') : null;
+        $providedUrl = $uploadedPath === null ? Upload::normalizeUrl($data['img_url'] ?? null) : null;
+        $nextPath = $uploadedPath ?? $providedUrl ?? $content['img_url'];
 
         try {
             $statement = Database::connection()->prepare(
                 'UPDATE new_content
-                 SET title = :title, description = :description, img_url = :img_url
+                 SET slug = :slug, title = :title, category = :category, excerpt = :excerpt, excerpt_mode = :excerpt_mode,
+                     description = :description, body_json = :body_json, keywords = :keywords,
+                     img_url = :img_url, image_alt = :image_alt, read_time_minutes = :read_time_minutes,
+                     is_published = :is_published, published_at = :published_at
                  WHERE content_id = :content_id'
             );
             $statement->execute([
+                'slug' => $data['slug'] ?? $content['slug'],
                 'title' => $data['title'],
+                'category' => $data['category'] ?? $content['category'] ?? 'عمومی',
+                'excerpt' => $data['excerpt'] ?? null,
+                'excerpt_mode' => $excerptMode,
                 'description' => $data['description'] ?? null,
-                'img_url' => $newPath ?? $content['img_url'],
+                'body_json' => $bodyJson,
+                'keywords' => $data['keywords'] ?? null,
+                'img_url' => $nextPath,
+                'image_alt' => $data['image_alt'] ?? null,
+                'read_time_minutes' => isset($data['read_time_minutes']) ? (int) $data['read_time_minutes'] : null,
+                'is_published' => $isPublished,
+                'published_at' => $publishedAt,
                 'content_id' => $contentId,
             ]);
         } catch (Throwable $exception) {
-            Upload::delete($newPath);
+            Upload::delete($uploadedPath);
 
             throw $exception;
         }
 
-        if ($newPath !== null) {
+        if ($nextPath !== $content['img_url'] && ($uploadedPath !== null || $providedUrl !== null)) {
             Upload::delete($content['img_url']);
         }
 
@@ -108,10 +156,72 @@
         Response::success(null, 'مطلب حذف شد');
     }
 
+    private static function scalarRules(): array
+    {
+        return [
+            'slug' => ['max:160'],
+            'title' => ['required', 'max:150'],
+            'category' => ['max:100'],
+            'excerpt' => ['max:1000'],
+            'excerpt_mode' => ['max:10'],
+            'description' => ['max:65000'],
+            'keywords' => ['max:500'],
+            'img_url' => ['max:255'],
+            'image_alt' => ['max:200'],
+            'read_time_minutes' => ['int_between:1,500'],
+        ];
+    }
+
+    private static function encodeBodyJson(array $rawBody): ?string
+    {
+        if (isset($rawBody['body']) && is_array($rawBody['body'])) {
+            $encoded = json_encode($rawBody['body'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
+            return is_string($encoded) && strlen($encoded) <= 200_000 ? $encoded : null;
+        }
+
+        if (isset($rawBody['body_json']) && is_string($rawBody['body_json'])) {
+            $trimmed = trim($rawBody['body_json']);
+            if ($trimmed === '' || strlen($trimmed) > 200_000) {
+                return null;
+            }
+            try {
+                $decoded = json_decode($trimmed, true, 32, JSON_THROW_ON_ERROR);
+                return is_array($decoded) ? $trimmed : null;
+            } catch (JsonException) {
+                return null;
+            }
+        }
+
+        return null;
+    }
+
+    private static function parsePublishedAt(mixed $value): ?string
+    {
+        if (!is_string($value) || trim($value) === '') {
+            return null;
+        }
+
+        try {
+            $dt = new DateTimeImmutable(trim($value));
+            return $dt->setTimezone(new DateTimeZone('Asia/Tehran'))->format('Y-m-d H:i:s');
+        } catch (Throwable) {
+            return null;
+        }
+    }
+
+    private static function toFlag(mixed $value): int
+    {
+        if (is_bool($value)) {
+            return $value ? 1 : 0;
+        }
+        $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
+        return $parsed === null ? ((string) $value !== '0' ? 1 : 0) : ($parsed ? 1 : 0);
+    }
+
     private static function find(int $id): array
     {
         $statement = Database::connection()->prepare(
-            'SELECT content_id, title, description, img_url, created_at
+            'SELECT content_id, slug, title, category, excerpt, excerpt_mode, description, body_json, keywords, img_url, image_alt, read_time_minutes, is_published, published_at, created_at
              FROM new_content
              WHERE content_id = :content_id'
         );
@@ -122,6 +232,9 @@
             throw new HttpException('مطلب یافت نشد', 404);
         }
 
+        $content['img_url'] = Upload::publicPath($content['img_url'] ?? null);
+        $content['is_published'] = (int) ($content['is_published'] ?? 1) === 1;
+
         return $content;
     }
-}+}
```


### `Controllers/DashboardController.php`

```diff
--- OLD/Controllers/DashboardController.php
+++ NEW/Controllers/DashboardController.php
@@ -14,12 +14,13 @@
 {
     public static function show(Request $request): void
     {
-        $date = Schedule::dateFilter($request);
+        $countsDate = Schedule::dateFilter($request);
+        $scheduleDate = Schedule::optionalDateFilter($request);
 
         Response::success([
-            'date' => $date,
-            'counts' => Dashboard::counts($date),
-            'schedule' => Schedule::groupByDay(Timetable::forAll($date)),
+            'date' => $scheduleDate,
+            'counts' => Dashboard::counts($countsDate),
+            'schedule' => Schedule::groupByDay(Timetable::forAll($scheduleDate)),
         ], 'داشبورد');
     }
 }```


### `Controllers/ImportController.php`

```diff
--- OLD/Controllers/ImportController.php
+++ NEW/Controllers/ImportController.php
@@ -22,7 +22,7 @@
 
     private const MODES = ['strict', 'partial'];
 
-    private const HASH_COST = 10;
+    private const HASH_COST = 8;
 
     public static function template(Request $request, string $type): void
     {
```


### `Controllers/InfoController.php`

```diff
--- OLD/Controllers/InfoController.php
+++ NEW/Controllers/InfoController.php
@@ -5,60 +5,73 @@
 namespace Controllers;
 
 use Core\Database;
+use Core\HttpException;
 use Core\Request;
 use Core\Response;
+use Helpers\Normalizer;
 use Helpers\Validator;
-use RuntimeException;
 
 final class InfoController
 {
-    
-public static function update(Request $request): void
-{
-    $data = Validator::validate($request->body(), [
-        'about' => ['max:5000'],
-        'phone' => ['max:30'],
-        'email' => ['max:120', 'email'],
-        'address' => ['max:255'],
-    ]);
+    public static function update(Request $request): void
+    {
+        $rawBody = $request->body();
+        if (isset($rawBody['phone']) && is_string($rawBody['phone'])) {
+            $rawBody['phone'] = Normalizer::digits($rawBody['phone']);
+        }
 
-    if (empty($data)) {
-        throw new RuntimeException('No information provided for update.');
+        $data = Validator::validate($rawBody, [
+            'about' => ['max:5000'],
+            'phone' => ['max:30'],
+            'email' => ['max:120', 'email'],
+            'address' => ['max:255'],
+        ]);
+
+        $pdo = Database::connection();
+
+        $infoId = $pdo->query(
+            'SELECT info_id FROM info ORDER BY info_id LIMIT 1'
+        )->fetchColumn();
+
+        if ($infoId === false) {
+            $insert = $pdo->prepare(
+                'INSERT INTO info (about, phone, email, address) VALUES (:about, :phone, :email, :address)'
+            );
+            $insert->execute([
+                'about' => $data['about'] ?? null,
+                'phone' => $data['phone'] ?? null,
+                'email' => $data['email'] ?? null,
+                'address' => $data['address'] ?? null,
+            ]);
+            $infoId = $pdo->lastInsertId();
+        } else {
+            $allowedFields = ['about', 'phone', 'email', 'address'];
+            $updates = [];
+            $params = ['info_id' => $infoId];
+
+            foreach ($allowedFields as $field) {
+                if (array_key_exists($field, $rawBody)) {
+                    $updates[] = "$field = :$field";
+                    $params[$field] = $data[$field] ?? null;
+                }
+            }
+
+            if ($updates === []) {
+                throw new HttpException('اطلاعاتی برای ذخیره ارسال نشده است', 422);
+            }
+
+            $sql = 'UPDATE info SET ' . implode(', ', $updates) . ' WHERE info_id = :info_id';
+
+            $statement = $pdo->prepare($sql);
+            $statement->execute($params);
+        }
+
+        $current = $pdo->prepare(
+            'SELECT about, phone, email, address FROM info WHERE info_id = :info_id'
+        );
+
+        $current->execute(['info_id' => $infoId]);
+
+        Response::success($current->fetch(), 'اطلاعات سایت ذخیره شد');
     }
-
-    $pdo = Database::connection();
-
-    $infoId = $pdo->query(
-        'SELECT info_id FROM info ORDER BY info_id LIMIT 1'
-    )->fetchColumn();
-
-    if ($infoId === false) {
-        throw new RuntimeException('The info row is missing. Run: php database/seed.php');
-    }
-
-    $allowedFields = ['about', 'phone', 'email', 'address'];
-    $updates = [];
-    $params = ['info_id' => $infoId];
-
-    foreach ($allowedFields as $field) {
-        if (array_key_exists($field, $data)) {
-            $updates[] = "$field = :$field";
-            $params[$field] = $data[$field];
-        }
-    }
-
-    $sql = 'UPDATE info SET ' . implode(', ', $updates) . ' WHERE info_id = :info_id';
-
-    $statement = $pdo->prepare($sql);
-    $statement->execute($params);
-
-    $current = $pdo->prepare(
-        'SELECT about, phone, email, address FROM info WHERE info_id = :info_id'
-    );
-
-    $current->execute(['info_id' => $infoId]);
-
-    Response::success($current->fetch(), 'اطلاعات سایت ذخیره شد');
-}
-
 }```


### `Controllers/LandingController.php`

```diff
--- OLD/Controllers/LandingController.php
+++ NEW/Controllers/LandingController.php
@@ -6,11 +6,60 @@
 
 use Core\Database;
 use Core\Response;
+use Helpers\Upload;
 use PDO;
 
 final class LandingController
 {
     public static function show(): void
+    {
+        Response::success(self::loadPayload(true), 'اطلاعات صفحه‌ی اصلی');
+    }
+
+    public static function adminShow(): void
+    {
+        Response::success(self::loadPayload(false), 'اطلاعات کامل صفحه‌ی اصلی');
+    }
+
+    public static function sitemap(): void
+    {
+        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
+        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
+        $baseUrl = $scheme . '://' . $host;
+
+        $rows = Database::connection()
+            ->query(
+                'SELECT content_id, slug, published_at, created_at
+                 FROM new_content
+                 WHERE is_published = 1
+                 ORDER BY created_at DESC, content_id DESC
+                 LIMIT 50'
+            )
+            ->fetchAll(PDO::FETCH_ASSOC);
+
+        $latest = date('Y-m-d');
+        $urls = [
+            "  <url>\n    <loc>" . htmlspecialchars($baseUrl . '/', ENT_XML1, 'UTF-8') . "</loc>\n    <lastmod>{$latest}</lastmod>\n    <changefreq>weekly</changefreq>\n    <priority>1.0</priority>\n  </url>",
+        ];
+
+        foreach ($rows as $row) {
+            $slug = trim((string) ($row['slug'] ?? ''));
+            $rawDate = (string) ($row['published_at'] ?: $row['created_at'] ?: 'now');
+            $ts = strtotime($rawDate);
+            $lastmod = $ts !== false ? date('Y-m-d', $ts) : $latest;
+            $loc = $baseUrl . '/' . ($slug !== '' ? '?article=' . rawurlencode($slug) : '');
+            $urls[] = "  <url>\n    <loc>" . htmlspecialchars($loc, ENT_XML1, 'UTF-8') . "</loc>\n    <lastmod>{$lastmod}</lastmod>\n    <changefreq>monthly</changefreq>\n    <priority>0.7</priority>\n  </url>";
+        }
+
+        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
+            . "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n"
+            . implode("\n", $urls) . "\n"
+            . "</urlset>\n";
+
+        Response::xml($xml);
+    }
+
+    private static function loadPayload(bool $onlyPublished): array
     {
         $pdo = Database::connection();
 
@@ -18,33 +67,47 @@
             ->query('SELECT about, phone, email, address FROM info ORDER BY info_id LIMIT 1')
             ->fetch();
 
-        $slides = $pdo
-            ->query('SELECT slide_id, title, description, img_url FROM slide_shows ORDER BY slide_id')
-            ->fetchAll();
+        $slidesSql = 'SELECT slide_id, title, description, alt_text, badge, img_url, is_active FROM slide_shows'
+            . ($onlyPublished ? ' WHERE is_active = 1' : '')
+            . ' ORDER BY slide_id';
+        $slides = $pdo->query($slidesSql)->fetchAll();
 
-        $contents = $pdo
-            ->query(
-                'SELECT content_id, title, description, img_url, created_at
-                 FROM new_content
-                    ORDER BY created_at DESC, content_id DESC
-                 LIMIT 20'
-            )
-            ->fetchAll(PDO::FETCH_ASSOC);
+        foreach ($slides as &$slide) {
+            $slide['img_url'] = Upload::publicPath($slide['img_url'] ?? null);
+            $slide['is_active'] = (int) ($slide['is_active'] ?? 1) === 1;
+        }
 
-                    $professors = $pdo
-            ->query('SELECT professor_id, name, skill, about, img_url FROM professors ORDER BY professor_id')
-            ->fetchAll();
+        $contentsSql = 'SELECT content_id, slug, title, category, excerpt, excerpt_mode, description, body_json, keywords, img_url, image_alt, read_time_minutes, is_published, published_at, created_at FROM new_content'
+            . ($onlyPublished ? ' WHERE is_published = 1' : '')
+            . ' ORDER BY COALESCE(published_at, created_at) DESC, content_id DESC'
+            . ($onlyPublished ? ' LIMIT 20' : '');
+        $contents = $pdo->query($contentsSql)->fetchAll(PDO::FETCH_ASSOC);
+
+        foreach ($contents as &$content) {
+            $content['img_url'] = Upload::publicPath($content['img_url'] ?? null);
+            $content['is_published'] = (int) ($content['is_published'] ?? 1) === 1;
+        }
+
+        $professorsSql = 'SELECT professor_id, teacher_id, name, skill, about, img_url, is_active FROM professors'
+            . ($onlyPublished ? ' WHERE is_active = 1' : '')
+            . ' ORDER BY professor_id';
+        $professors = $pdo->query($professorsSql)->fetchAll();
+
+        foreach ($professors as &$professor) {
+            $professor['img_url'] = Upload::publicPath($professor['img_url'] ?? null);
+            $professor['is_active'] = (int) ($professor['is_active'] ?? 1) === 1;
+        }
 
         $statistics = $pdo
             ->query('SELECT statistic_id AS id, title, value FROM statistics ORDER BY statistic_id')
             ->fetchAll();
 
-                Response::success([
+        return [
             'info' => $info === false ? null : $info,
             'slides' => $slides,
             'contents' => $contents,
             'professors' => $professors,
             'statistics' => $statistics,
-        ], 'اطلاعات صفحه‌ی اصلی');
+        ];
     }
-}+}
```


### `Controllers/ProfessorController.php`

```diff
--- OLD/Controllers/ProfessorController.php
+++ NEW/Controllers/ProfessorController.php
@@ -15,41 +15,53 @@
 final class ProfessorController
 {
     private const RULES = [
+        'teacher_id' => ['int_between:1,4294967295'],
         'name' => ['required', 'max:100'],
         'skill' => ['max:100'],
         'about' => ['max:5000'],
+        'img_url' => ['max:255'],
     ];
 
     public static function index(): void
     {
         $items = Database::connection()
-            ->query('SELECT professor_id, name, skill, about, img_url FROM professors ORDER BY professor_id')
+            ->query('SELECT professor_id, teacher_id, name, skill, about, img_url, is_active FROM professors ORDER BY professor_id')
             ->fetchAll();
+
+        foreach ($items as &$item) {
+            $item['img_url'] = Upload::publicPath($item['img_url'] ?? null);
+            $item['is_active'] = (int) ($item['is_active'] ?? 1) === 1;
+        }
 
         Response::success(['items' => $items, 'total' => count($items)], 'لیست اساتید');
     }
 
     public static function store(Request $request): void
     {
-        $data = Validator::validate($request->body(), self::RULES);
+        $rawBody = $request->body();
+        $data = Validator::validate($rawBody, self::RULES);
 
         $file = $request->file('image');
-        $path = Upload::hasFile($file) ? Upload::image($file, 'professors') : null;
+        $uploadedPath = Upload::hasFile($file) ? Upload::image($file, 'professors') : null;
+        $path = $uploadedPath ?? Upload::normalizeUrl($data['img_url'] ?? null);
+        $isActive = self::toFlag($rawBody['is_active'] ?? true);
         $pdo = Database::connection();
 
         try {
             $statement = $pdo->prepare(
-                'INSERT INTO professors (name, skill, about, img_url)
-                 VALUES (:name, :skill, :about, :img_url)'
+                'INSERT INTO professors (teacher_id, name, skill, about, img_url, is_active)
+                 VALUES (:teacher_id, :name, :skill, :about, :img_url, :is_active)'
             );
             $statement->execute([
+                'teacher_id' => isset($data['teacher_id']) ? (int) $data['teacher_id'] : null,
                 'name' => $data['name'],
                 'skill' => $data['skill'] ?? null,
                 'about' => $data['about'] ?? null,
                 'img_url' => $path,
+                'is_active' => $isActive,
             ]);
         } catch (Throwable $exception) {
-            Upload::delete($path);
+            Upload::delete($uploadedPath);
 
             throw $exception;
         }
@@ -62,31 +74,39 @@
         $professorId = Validator::id($id);
         $professor = self::find($professorId);
 
-        $data = Validator::validate($request->body(), self::RULES);
+        $rawBody = $request->body();
+        $data = Validator::validate($rawBody, self::RULES);
 
         $file = $request->file('image');
-        $newPath = Upload::hasFile($file) ? Upload::image($file, 'professors') : null;
+        $uploadedPath = Upload::hasFile($file) ? Upload::image($file, 'professors') : null;
+        $providedUrl = $uploadedPath === null ? Upload::normalizeUrl($data['img_url'] ?? null) : null;
+        $nextPath = $uploadedPath ?? $providedUrl ?? $professor['img_url'];
+        $isActive = array_key_exists('is_active', $rawBody)
+            ? self::toFlag($rawBody['is_active'])
+            : ($professor['is_active'] ? 1 : 0);
 
         try {
             $statement = Database::connection()->prepare(
                 'UPDATE professors
-                 SET name = :name, skill = :skill, about = :about, img_url = :img_url
+                 SET teacher_id = :teacher_id, name = :name, skill = :skill, about = :about, img_url = :img_url, is_active = :is_active
                  WHERE professor_id = :professor_id'
             );
             $statement->execute([
+                'teacher_id' => isset($data['teacher_id']) ? (int) $data['teacher_id'] : null,
                 'name' => $data['name'],
                 'skill' => $data['skill'] ?? null,
                 'about' => $data['about'] ?? null,
-                'img_url' => $newPath ?? $professor['img_url'],
+                'img_url' => $nextPath,
+                'is_active' => $isActive,
                 'professor_id' => $professorId,
             ]);
         } catch (Throwable $exception) {
-            Upload::delete($newPath);
+            Upload::delete($uploadedPath);
 
             throw $exception;
         }
 
-        if ($newPath !== null) {
+        if ($nextPath !== $professor['img_url'] && ($uploadedPath !== null || $providedUrl !== null)) {
             Upload::delete($professor['img_url']);
         }
 
@@ -106,10 +126,21 @@
         Response::success(null, 'استاد حذف شد');
     }
 
+    private static function toFlag(mixed $value): int
+    {
+        if (is_bool($value)) {
+            return $value ? 1 : 0;
+        }
+        $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
+        return $parsed === null ? ((string) $value !== '0' ? 1 : 0) : ($parsed ? 1 : 0);
+    }
+
     private static function find(int $id): array
     {
         $statement = Database::connection()->prepare(
-            'SELECT professor_id, name, skill, about, img_url FROM professors WHERE professor_id = :professor_id'
+            'SELECT professor_id, teacher_id, name, skill, about, img_url, is_active
+             FROM professors
+             WHERE professor_id = :professor_id'
         );
         $statement->execute(['professor_id' => $id]);
         $professor = $statement->fetch();
@@ -118,6 +149,9 @@
             throw new HttpException('استاد یافت نشد', 404);
         }
 
+        $professor['img_url'] = Upload::publicPath($professor['img_url'] ?? null);
+        $professor['is_active'] = (int) ($professor['is_active'] ?? 1) === 1;
+
         return $professor;
     }
-}+}
```


### `Controllers/ScheduleController.php`

```diff
--- OLD/Controllers/ScheduleController.php
+++ NEW/Controllers/ScheduleController.php
@@ -14,7 +14,7 @@
 {
     public static function student(Request $request): void
     {
-        $date = Schedule::dateFilter($request);
+        $date = Schedule::optionalDateFilter($request);
         $rows = Timetable::forStudent((int) $request->user['user_id'], $date);
 
         Response::success([
@@ -32,7 +32,7 @@
 
         public static function teacher(Request $request): void
     {
-        $date = Schedule::dateFilter($request);
+        $date = Schedule::optionalDateFilter($request);
         $rows = Timetable::forTeacher((int) $request->user['user_id'], $date);
 
         Response::success([
@@ -43,7 +43,7 @@
 
         public static function admin(Request $request): void
     {
-        $date = Schedule::dateFilter($request);
+        $date = Schedule::optionalDateFilter($request);
 
         Response::success([
             'date' => $date,
```


### `Controllers/SlideController.php`

```diff
--- OLD/Controllers/SlideController.php
+++ NEW/Controllers/SlideController.php
@@ -17,42 +17,56 @@
     public static function index(): void
     {
         $slides = Database::connection()
-            ->query('SELECT slide_id, title, description, img_url FROM slide_shows ORDER BY slide_id')
+            ->query('SELECT slide_id, title, description, alt_text, badge, img_url, is_active FROM slide_shows ORDER BY slide_id')
             ->fetchAll();
+
+        foreach ($slides as &$slide) {
+            $slide['img_url'] = Upload::publicPath($slide['img_url'] ?? null);
+            $slide['is_active'] = (int) ($slide['is_active'] ?? 1) === 1;
+        }
 
         Response::success($slides, 'لیست اسلایدها');
     }
 
     public static function store(Request $request): void
     {
-        $data = Validator::validate($request->body(), [
+        $rawBody = $request->body();
+        $data = Validator::validate($rawBody, [
             'title' => ['required', 'max:150'],
             'description' => ['max:1000'],
+            'alt_text' => ['max:200'],
+            'badge' => ['max:80'],
+            'img_url' => ['max:255'],
         ]);
 
         $file = $request->file('image');
+        $uploadedPath = Upload::hasFile($file) ? Upload::image($file, 'slides') : null;
+        $providedPath = $uploadedPath ?? Upload::normalizeUrl($data['img_url'] ?? null);
 
-        if (!Upload::hasFile($file)) {
+        if ($providedPath === null) {
             throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                 'image' => 'تصویر اسلاید الزامی است',
             ]);
         }
 
-        $path = Upload::image($file, 'slides');
+        $isActive = self::toFlag($rawBody['is_active'] ?? true);
         $pdo = Database::connection();
 
         try {
             $statement = $pdo->prepare(
-                'INSERT INTO slide_shows (title, description, img_url)
-                 VALUES (:title, :description, :img_url)'
+                'INSERT INTO slide_shows (title, description, alt_text, badge, img_url, is_active)
+                 VALUES (:title, :description, :alt_text, :badge, :img_url, :is_active)'
             );
             $statement->execute([
                 'title' => $data['title'],
                 'description' => $data['description'] ?? null,
-                'img_url' => $path,
+                'alt_text' => $data['alt_text'] ?? null,
+                'badge' => $data['badge'] ?? null,
+                'img_url' => $providedPath,
+                'is_active' => $isActive,
             ]);
         } catch (Throwable $exception) {
-            Upload::delete($path);
+            Upload::delete($uploadedPath);
 
             throw $exception;
         }
@@ -65,33 +79,45 @@
         $slideId = Validator::id($id);
         $slide = self::find($slideId);
 
-        $data = Validator::validate($request->body(), [
+        $rawBody = $request->body();
+        $data = Validator::validate($rawBody, [
             'title' => ['required', 'max:150'],
             'description' => ['max:1000'],
+            'alt_text' => ['max:200'],
+            'badge' => ['max:80'],
+            'img_url' => ['max:255'],
         ]);
 
         $file = $request->file('image');
-        $newPath = Upload::hasFile($file) ? Upload::image($file, 'slides') : null;
+        $uploadedPath = Upload::hasFile($file) ? Upload::image($file, 'slides') : null;
+        $providedUrl = $uploadedPath === null ? Upload::normalizeUrl($data['img_url'] ?? null) : null;
+        $nextPath = $uploadedPath ?? $providedUrl ?? $slide['img_url'];
+        $isActive = array_key_exists('is_active', $rawBody)
+            ? self::toFlag($rawBody['is_active'])
+            : ($slide['is_active'] ? 1 : 0);
 
         try {
             $statement = Database::connection()->prepare(
                 'UPDATE slide_shows
-                 SET title = :title, description = :description, img_url = :img_url
+                 SET title = :title, description = :description, alt_text = :alt_text, badge = :badge, img_url = :img_url, is_active = :is_active
                  WHERE slide_id = :slide_id'
             );
             $statement->execute([
                 'title' => $data['title'],
                 'description' => $data['description'] ?? null,
-                'img_url' => $newPath ?? $slide['img_url'],
+                'alt_text' => $data['alt_text'] ?? null,
+                'badge' => $data['badge'] ?? null,
+                'img_url' => $nextPath,
+                'is_active' => $isActive,
                 'slide_id' => $slideId,
             ]);
         } catch (Throwable $exception) {
-            Upload::delete($newPath);
+            Upload::delete($uploadedPath);
 
             throw $exception;
         }
 
-        if ($newPath !== null) {
+        if ($nextPath !== $slide['img_url'] && ($uploadedPath !== null || $providedUrl !== null)) {
             Upload::delete($slide['img_url']);
         }
 
@@ -111,10 +137,21 @@
         Response::success(null, 'اسلاید حذف شد');
     }
 
+    private static function toFlag(mixed $value): int
+    {
+        if (is_bool($value)) {
+            return $value ? 1 : 0;
+        }
+        $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
+        return $parsed === null ? ((string) $value !== '0' ? 1 : 0) : ($parsed ? 1 : 0);
+    }
+
     private static function find(int $id): array
     {
         $statement = Database::connection()->prepare(
-            'SELECT slide_id, title, description, img_url FROM slide_shows WHERE slide_id = :slide_id'
+            'SELECT slide_id, title, description, alt_text, badge, img_url, is_active
+             FROM slide_shows
+             WHERE slide_id = :slide_id'
         );
         $statement->execute(['slide_id' => $id]);
         $slide = $statement->fetch();
@@ -123,6 +160,9 @@
             throw new HttpException('اسلاید یافت نشد', 404);
         }
 
+        $slide['img_url'] = Upload::publicPath($slide['img_url'] ?? null);
+        $slide['is_active'] = (int) ($slide['is_active'] ?? 1) === 1;
+
         return $slide;
     }
-}+}
```


### `Controllers/StudentController.php`

```diff
--- OLD/Controllers/StudentController.php
+++ NEW/Controllers/StudentController.php
@@ -13,6 +13,7 @@
 use Helpers\Validator;
 use Models\User;
 use Models\Timetable;
+use Helpers\Normalizer;
 use Helpers\Rules;
 
 final class StudentController
@@ -20,6 +21,26 @@
     private const ROLE = 'student';
 
     private const SEARCH_COLUMNS = ['fullname', 'national_code', 'phone'];
+
+    private static function normalizedInput(array $body): array
+    {
+        $input = $body;
+
+        if (isset($input['fullname']) && is_string($input['fullname'])) {
+            $input['fullname'] = Normalizer::text($input['fullname']);
+        }
+        if (isset($input['national_code']) && is_string($input['national_code'])) {
+            $input['national_code'] = Normalizer::nationalCode($input['national_code']);
+        }
+        if (isset($input['phone']) && is_string($input['phone'])) {
+            $input['phone'] = Normalizer::mobile($input['phone']);
+        }
+        if (isset($input['address']) && is_string($input['address'])) {
+            $input['address'] = Normalizer::text($input['address']);
+        }
+
+        return $input;
+    }
 
     public static function index(Request $request): void
     {
@@ -40,7 +61,7 @@
 
         public static function store(Request $request): void
     {
-        $data = Validator::validate($request->body(), Rules::STUDENT_STORE);
+        $data = Validator::validate(self::normalizedInput($request->body()), Rules::STUDENT_STORE);
 
         $nationalCode = (string) $data['national_code'];
 
@@ -59,19 +80,31 @@
         public static function update(Request $request, string $id): void
     {
         $studentId = Validator::id($id);
-        self::findOrFail($studentId);
+        $student = self::findOrFail($studentId);
 
-        $data = Validator::validate($request->body(), [
+        $data = Validator::validate(self::normalizedInput($request->body()), [
             'fullname' => ['required', 'max:100'],
+            'national_code' => ['national_code'],
             'phone' => ['required', 'mobile'],
             'address' => ['max:255'],
         ]);
 
-        User::update($studentId, self::ROLE, [
+        $fields = [
             'fullname' => $data['fullname'],
             'phone' => $data['phone'],
             'address' => $data['address'] ?? null,
-        ]);
+        ];
+
+        $nationalCode = $data['national_code'] ?? null;
+        if (is_string($nationalCode) && $nationalCode !== '') {
+            Account::assertAvailableForUpdate($nationalCode, $studentId);
+            $fields['national_code'] = $nationalCode;
+            if (($student['username'] ?? '') === '' || ($student['username'] ?? '') === ($student['national_code'] ?? '')) {
+                $fields['username'] = $nationalCode;
+            }
+        }
+
+        User::update($studentId, self::ROLE, $fields);
 
         Response::success(self::findOrFail($studentId), 'اطلاعات زبان‌آموز ویرایش شد');
     }
@@ -105,7 +138,7 @@
     {
         $studentId = Validator::id($id);
         $student = self::findOrFail($studentId);
-        $date = Schedule::dateFilter($request);
+        $date = Schedule::optionalDateFilter($request);
 
         Response::success([
             'student' => $student,
```


### `Controllers/TeacherController.php`

```diff
--- OLD/Controllers/TeacherController.php
+++ NEW/Controllers/TeacherController.php
@@ -17,6 +17,7 @@
 use PDOException;
 use Throwable;
 use Helpers\Account;
+use Helpers\Normalizer;
 use Helpers\Rules;
 
 final class TeacherController
@@ -24,6 +25,26 @@
     private const ROLE = 'teacher';
 
     private const SEARCH_COLUMNS = ['fullname', 'national_code', 'skill'];
+
+    private static function normalizedInput(array $body): array
+    {
+        $input = $body;
+
+        if (isset($input['fullname']) && is_string($input['fullname'])) {
+            $input['fullname'] = Normalizer::text($input['fullname']);
+        }
+        if (isset($input['skill']) && is_string($input['skill'])) {
+            $input['skill'] = Normalizer::text($input['skill']);
+        }
+        if (isset($input['national_code']) && is_string($input['national_code'])) {
+            $input['national_code'] = Normalizer::nationalCode($input['national_code']);
+        }
+        if (isset($input['phone']) && is_string($input['phone'])) {
+            $input['phone'] = Normalizer::mobile($input['phone']);
+        }
+
+        return $input;
+    }
 
     public static function index(Request $request): void
     {
@@ -44,7 +65,7 @@
 
         public static function store(Request $request): void
     {
-        $data = Validator::validate($request->body(), Rules::TEACHER_STORE);
+        $data = Validator::validate(self::normalizedInput($request->body()), Rules::TEACHER_STORE);
 
         $nationalCode = (string) $data['national_code'];
 
@@ -58,6 +79,7 @@
                 'national_code' => $nationalCode,
                 'fullname' => $data['fullname'],
                 'skill' => $data['skill'],
+                'phone' => $data['phone'] ?? null,
                 'img_url' => $path,
             ]);
         } catch (Throwable $exception) {
@@ -75,20 +97,34 @@
         $teacherId = Validator::id($id);
         $teacher = self::findOrFail($teacherId);
 
-        $data = Validator::validate($request->body(), [
+        $data = Validator::validate(self::normalizedInput($request->body()), [
             'fullname' => ['required', 'max:100'],
+            'national_code' => ['national_code'],
             'skill' => ['required', 'max:100'],
+            'phone' => ['mobile'],
         ]);
+
+        $fields = [
+            'fullname' => $data['fullname'],
+            'skill' => $data['skill'],
+            'phone' => $data['phone'] ?? $teacher['phone'],
+        ];
+
+        $nationalCode = $data['national_code'] ?? null;
+        if (is_string($nationalCode) && $nationalCode !== '') {
+            Account::assertAvailableForUpdate($nationalCode, $teacherId);
+            $fields['national_code'] = $nationalCode;
+            if (($teacher['username'] ?? '') === '' || ($teacher['username'] ?? '') === ($teacher['national_code'] ?? '')) {
+                $fields['username'] = $nationalCode;
+            }
+        }
 
         $file = $request->file('image');
         $newPath = Upload::hasFile($file) ? Upload::image($file, 'users') : null;
+        $fields['img_url'] = $newPath ?? $teacher['img_url'];
 
         try {
-            User::update($teacherId, self::ROLE, [
-                'fullname' => $data['fullname'],
-                'skill' => $data['skill'],
-                'img_url' => $newPath ?? $teacher['img_url'],
-            ]);
+            User::update($teacherId, self::ROLE, $fields);
         } catch (Throwable $exception) {
             Upload::delete($newPath);
 
@@ -158,7 +194,7 @@
     {
         $teacherId = Validator::id($id);
         $teacher = self::findOrFail($teacherId);
-        $date = Schedule::dateFilter($request);
+        $date = Schedule::optionalDateFilter($request);
 
         Response::success([
             'teacher' => $teacher,
```


### `Controllers/UploadController.php`

```diff
--- OLD/Controllers/UploadController.php
+++ NEW/Controllers/UploadController.php
@@ -0,0 +1,45 @@
+<?php
+
+declare(strict_types=1);
+
+namespace Controllers;
+
+use Core\HttpException;
+use Core\Request;
+use Core\Response;
+use Helpers\Upload;
+
+final class UploadController
+{
+    private const ALLOWED_FOLDERS = ['slides', 'contents', 'professors', 'users'];
+
+    public static function store(Request $request): void
+    {
+        $file = $request->file('file') ?? $request->file('image');
+
+        if (!Upload::hasFile($file)) {
+            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
+                'file' => 'فایل تصویر ارسال نشده است',
+            ]);
+        }
+
+        $folder = (string) ($request->body()['folder'] ?? 'contents');
+        if (!in_array($folder, self::ALLOWED_FOLDERS, true)) {
+            $folder = 'contents';
+        }
+
+        $path = Upload::image($file, $folder);
+        $diskPath = Upload::diskPath($path);
+        $mimeType = is_file($diskPath)
+            ? ((new \finfo(FILEINFO_MIME_TYPE))->file($diskPath) ?: (string) ($file['type'] ?? 'application/octet-stream'))
+            : (string) ($file['type'] ?? 'application/octet-stream');
+        $size = is_file($diskPath) ? (int) filesize($diskPath) : (int) ($file['size'] ?? 0);
+
+        Response::success([
+            'id' => basename($path),
+            'url' => $path,
+            'mimeType' => $mimeType,
+            'size' => $size,
+        ], 'تصویر با موفقیت بارگذاری شد', 201);
+    }
+}
```


### `Core/Cors.php`

```diff
--- OLD/Core/Cors.php
+++ NEW/Core/Cors.php
@@ -8,9 +8,26 @@
 {
     public static function handle(): void
     {
-        $origin = Env::get('CORS_ORIGIN', '*');
+        $configured = trim((string) Env::get('CORS_ORIGIN', '*'));
+        $requestOrigin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
 
-        header('Access-Control-Allow-Origin: ' . $origin);
+        if ($configured === '' || $configured === '*') {
+            if ($requestOrigin !== '') {
+                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
+                $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
+                $sameOrigin = $host !== '' && $requestOrigin === ($scheme . '://' . $host);
+                header('Access-Control-Allow-Origin: ' . ($sameOrigin ? $requestOrigin : '*'));
+                if ($sameOrigin) {
+                    header('Vary: Origin');
+                }
+            } else {
+                header('Access-Control-Allow-Origin: *');
+            }
+        } else {
+            header('Access-Control-Allow-Origin: ' . $configured);
+            header('Vary: Origin');
+        }
+
         header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
         header('Access-Control-Allow-Headers: Content-Type, Authorization');
         header('Access-Control-Expose-Headers: Content-Disposition');
@@ -20,4 +37,4 @@
             exit;
         }
     }
-}+}
```


### `Core/Request.php`

```diff
--- OLD/Core/Request.php
+++ NEW/Core/Request.php
@@ -46,6 +46,18 @@
         $header = $this->header('Authorization')
             ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
             ?? '';
+
+        if ($header === '' && function_exists('apache_request_headers')) {
+            $headers = apache_request_headers();
+            if (is_array($headers)) {
+                foreach ($headers as $key => $value) {
+                    if (strcasecmp((string) $key, 'Authorization') === 0) {
+                        $header = (string) $value;
+                        break;
+                    }
+                }
+            }
+        }
 
         if (preg_match('/^Bearer\s+(.+)$/i', $header, $matches) === 1) {
             return $matches[1];
```


### `Core/Response.php`

```diff
--- OLD/Core/Response.php
+++ NEW/Core/Response.php
@@ -3,6 +3,7 @@
 declare(strict_types=1);
 
 namespace Core;
+
 final class Response
 {
     public static function success(mixed $data = null, string $message = '', int $status = 200): never
@@ -23,9 +24,10 @@
         ], $status);
     }
 
-        public static function download(string $content, string $filename, string $contentType): never
+    public static function download(string $content, string $filename, string $contentType): never
     {
         http_response_code(200);
+        self::securityHeaders();
         header('Content-Type: ' . $contentType);
         header('Content-Disposition: attachment; filename="' . $filename . '"');
         header('Content-Length: ' . strlen($content));
@@ -34,11 +36,30 @@
         exit;
     }
 
+    public static function xml(string $xml, int $status = 200): never
+    {
+        http_response_code($status);
+        self::securityHeaders();
+        header('Content-Type: application/xml; charset=utf-8');
+        header('Cache-Control: public, max-age=300');
+        echo $xml;
+        exit;
+    }
+
     private static function send(array $payload, int $status): never
     {
         http_response_code($status);
+        self::securityHeaders();
         header('Content-Type: application/json; charset=utf-8');
+        header('Cache-Control: no-store, no-cache, must-revalidate');
         echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
         exit;
     }
+
+    private static function securityHeaders(): void
+    {
+        header('X-Content-Type-Options: nosniff');
+        header('X-Frame-Options: SAMEORIGIN');
+        header('Referrer-Policy: strict-origin-when-cross-origin');
+    }
 }
```


### `EIM/README.md`

```diff
--- OLD/EIM/README.md
+++ NEW/EIM/README.md
@@ -1,2 +0,0 @@
-# EIM
-Educational Institute Management
```


### `EIM/backend/README.md`

```diff
--- OLD/EIM/backend/README.md
+++ NEW/EIM/backend/README.md
@@ -1 +0,0 @@
-
```


### `EIM/docs/README.md`

```diff
--- OLD/EIM/docs/README.md
+++ NEW/EIM/docs/README.md
@@ -1 +0,0 @@
-
```


### `EIM/frontend/README.md`

```diff
--- OLD/EIM/frontend/README.md
+++ NEW/EIM/frontend/README.md
@@ -1 +0,0 @@
-
```


### `Helpers/Account.php`

```diff
--- OLD/Helpers/Account.php
+++ NEW/Helpers/Account.php
@@ -13,6 +13,19 @@
     public static function assertAvailable(string $nationalCode): void
     {
         if (User::findByNationalCode($nationalCode) !== null || User::findByUsername($nationalCode) !== null) {
+            throw self::duplicate();
+        }
+    }
+
+    public static function assertAvailableForUpdate(string $nationalCode, int $exceptUserId): void
+    {
+        $byCode = User::findByNationalCode($nationalCode);
+        if ($byCode !== null && (int) $byCode['user_id'] !== $exceptUserId) {
+            throw self::duplicate();
+        }
+
+        $byUsername = User::findByUsername($nationalCode);
+        if ($byUsername !== null && (int) $byUsername['user_id'] !== $exceptUserId) {
             throw self::duplicate();
         }
     }
```


### `Helpers/ClassConflicts.php`

```diff
--- OLD/Helpers/ClassConflicts.php
+++ NEW/Helpers/ClassConflicts.php
@@ -11,14 +11,15 @@
 {
     private const DAY_NAMES = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'];
 
-        public static function assertNone(array $input, int $exceptClassId): void
+    public static function assertNone(array $input, int $exceptClassId): void
     {
         $errors = self::teacher($input, $exceptClassId)
             + self::location($input, $exceptClassId)
             + self::students($input, $exceptClassId);
 
         if ($errors !== []) {
-            throw new HttpException('تداخل زمانی وجود دارد', 409, $errors);
+            $summary = implode(' | ', array_values(array_unique($errors)));
+            throw new HttpException($summary, 409, $errors);
         }
     }
 
@@ -27,10 +28,11 @@
         $errors = [];
 
         $statement = Database::connection()->prepare(
-            "SELECT c.title, c.class_num,
+            "SELECT c.title, c.class_num, u.fullname AS teacher_name,
                     TIME_FORMAT(t.s_clock, '%H:%i') AS s_clock,
                     TIME_FORMAT(t.e_clock, '%H:%i') AS e_clock
              FROM classes c
+             JOIN users u ON u.user_id = c.user_id
              JOIN class_time t ON t.class_id = c.class_id
              WHERE c.user_id = ?
                AND c.class_id <> ?
@@ -53,7 +55,7 @@
             $statement->closeCursor();
 
             if ($conflict !== false) {
-                $errors['times.' . $index] = 'مدرس در روز ' . self::dayName($time['day'])
+                $errors['times.' . $index] = 'تداخل مدرس (' . $conflict['teacher_name'] . '): در روز ' . self::dayName($time['day'])
                     . ' (' . $conflict['s_clock'] . ' تا ' . $conflict['e_clock'] . ')'
                     . ' کلاس «' . $conflict['title'] . '» (' . $conflict['class_num'] . ') دارد';
             }
@@ -65,10 +67,11 @@
     private static function location(array $input, int $exceptClassId): array
     {
         $statement = Database::connection()->prepare(
-            "SELECT c.title, c.class_num,
+            "SELECT c.title, c.class_num, l.location AS location_name,
                     TIME_FORMAT(t.s_clock, '%H:%i') AS s_clock,
                     TIME_FORMAT(t.e_clock, '%H:%i') AS e_clock
              FROM classes c
+             JOIN class_location l ON l.l_id = c.l_id
              JOIN class_time t ON t.class_id = c.class_id
              WHERE c.l_id = ?
                AND c.class_id <> ?
@@ -92,7 +95,7 @@
 
             if ($conflict !== false) {
                 return [
-                    'location_id' => 'مکان در روز ' . self::dayName($time['day'])
+                    'location_id' => 'تداخل کلاس فیزیکی (' . $conflict['location_name'] . '): در روز ' . self::dayName($time['day'])
                         . ' (' . $conflict['s_clock'] . ' تا ' . $conflict['e_clock'] . ')'
                         . ' برای کلاس «' . $conflict['title'] . '» (' . $conflict['class_num'] . ') اشغال است',
                 ];
@@ -102,7 +105,7 @@
         return [];
     }
 
-        private static function students(array $input, int $exceptClassId): array
+    private static function students(array $input, int $exceptClassId): array
     {
         if ($input['student_ids'] === []) {
             return [];
@@ -141,7 +144,7 @@
                 $key = 'student_ids.' . $positions[(int) $conflict['user_id']];
 
                 if (!isset($errors[$key])) {
-                    $errors[$key] = 'زبان‌آموز «' . $conflict['fullname'] . '» در روز ' . self::dayName($time['day'])
+                    $errors[$key] = 'تداخل زبان‌آموز (' . $conflict['fullname'] . '): در روز ' . self::dayName($time['day'])
                         . ' (' . $conflict['s_clock'] . ' تا ' . $conflict['e_clock'] . ')'
                         . ' در کلاس «' . $conflict['title'] . '» (' . $conflict['class_num'] . ') حضور دارد';
                 }
@@ -155,4 +158,4 @@
     {
         return self::DAY_NAMES[$day] ?? (string) $day;
     }
-}+}
```


### `Helpers/ExcelReader.php`

```diff
--- OLD/Helpers/ExcelReader.php
+++ NEW/Helpers/ExcelReader.php
@@ -5,10 +5,9 @@
 namespace Helpers;
 
 use Core\HttpException;
-use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
-use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
-use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
+use SimpleXMLElement;
 use Stringable;
+use ZipArchive;
 
 final class ExcelReader
 {
@@ -16,57 +15,51 @@
 
     private const MAX_SIZE = 2 * 1024 * 1024;
 
+    private const HEADER_ALIASES = [
+        'fullname' => ['نامونامخانوادگی', 'نامکامل', 'نام', 'fullname', 'name', 'firstname'],
+        'last_name' => ['نامخانوادگی', 'فامیلی', 'lastname', 'surname'],
+        'national_code' => ['کدملی', 'شمارهملی', 'کدملی۱۰رقمی', 'کدملی10رقمی', 'nationalcode', 'nationalid', 'codemelli'],
+        'phone' => ['شمارهتماس', 'شمارهموبایل', 'موبایل', 'شمارههمراه', 'تلفن', 'تلفنهمراه', 'phone', 'phonenumber', 'mobile', 'mobilenumber'],
+        'address' => ['آدرس', 'نشانی', 'address'],
+        'skill' => ['تخصص', 'مهارت', 'رشته', 'skill', 'specialty'],
+    ];
+
     public static function read(?array $file, array $spec): array
     {
-        $path = self::validateUpload($file);
-
-        $reader = new Xlsx();
-        $reader->setReadDataOnly(true);
-        $reader->setReadEmptyCells(false);
-
-        if (!$reader->canRead($path)) {
-            throw self::invalid('فایل اکسل (xlsx) معتبر نیست');
-        }
-
-        try {
-            $info = $reader->listWorksheetInfo($path);
-
-            if ((int) ($info[0]['totalRows'] ?? 0) > self::MAX_ROWS + 1) {
-                throw self::invalid('تعداد ردیف‌های فایل بیشتر از ' . self::MAX_ROWS . ' است');
-            }
-
-            $reader->setReadFilter(new class (self::MAX_ROWS + 2) implements IReadFilter {
-                public function __construct(private readonly int $lastRow)
-                {
-                }
-
-                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
-                {
-                    return $row <= $this->lastRow;
-                }
-            });
-
-            $spreadsheet = $reader->load($path);
-        } catch (SpreadsheetException) {
-            throw self::invalid('خواندن فایل اکسل ممکن نشد؛ فایل خراب یا ناسازگار است');
-        }
-
-        $data = $spreadsheet->getSheet(0)->toArray(null, false, false, false);
-        $spreadsheet->disconnectWorksheets();
-
-        self::assertHeader($data[0] ?? [], $spec['columns']);
+        [$path, $extension] = self::validateUpload($file);
+
+        $data = $extension === 'xlsx'
+            ? self::readFirstSheetRows($path)
+            : self::readDelimitedRows($path, $extension === 'tsv' ? "\t" : null);
+
+        $headerRowIndex = self::findHeaderRowIndex($data);
+        if ($headerRowIndex === null) {
+            throw self::invalid('فایل اکسل خالی است');
+        }
+
+        $columnMap = self::resolveColumns($data[$headerRowIndex], $spec);
 
         $rows = [];
 
         foreach ($data as $index => $cells) {
-            if ($index === 0) {
+            if ($index <= $headerRowIndex) {
                 continue;
             }
 
             $values = [];
 
-            foreach ($spec['columns'] as $position => $column) {
-                $values[$column['key']] = self::cellToString($cells[$position] ?? null);
+            foreach ($spec['columns'] as $column) {
+                $key = $column['key'];
+
+                if ($key === 'fullname' && isset($columnMap['last_name'])) {
+                    $first = isset($columnMap['fullname']) ? self::cellToString($cells[$columnMap['fullname']] ?? null) : '';
+                    $last = self::cellToString($cells[$columnMap['last_name']] ?? null);
+                    $values['fullname'] = trim($first . ' ' . $last);
+                    continue;
+                }
+
+                $position = $columnMap[$key] ?? null;
+                $values[$key] = $position !== null ? self::cellToString($cells[$position] ?? null) : '';
             }
 
             if (implode('', $values) === '') {
@@ -74,20 +67,265 @@
             }
 
             $rows[$index + 1] = $values;
+
+            if (count($rows) > self::MAX_ROWS) {
+                throw self::invalid('تعداد ردیف‌های فایل بیشتر از ' . self::MAX_ROWS . ' است');
+            }
         }
 
         if ($rows === []) {
             throw self::invalid('فایل هیچ ردیف داده‌ای ندارد');
         }
 
-        if (count($rows) > self::MAX_ROWS) {
-            throw self::invalid('تعداد ردیف‌های فایل بیشتر از ' . self::MAX_ROWS . ' است');
-        }
-
         return $rows;
     }
 
-    private static function validateUpload(?array $file): string
+    private static function readFirstSheetRows(string $path): array
+    {
+        if (!class_exists(ZipArchive::class)) {
+            throw self::invalid('افزونه Zip روی سرور فعال نیست');
+        }
+
+        $zip = new ZipArchive();
+        if ($zip->open($path) !== true) {
+            throw self::invalid('فایل اکسل (xlsx) معتبر نیست');
+        }
+
+        try {
+            $sharedStrings = self::parseSharedStrings($zip);
+            $sheetPath = self::resolveFirstSheetPath($zip);
+            $sheetXmlRaw = $zip->getFromName($sheetPath);
+
+            if (!is_string($sheetXmlRaw) || $sheetXmlRaw === '') {
+                throw self::invalid('خواندن برگه اول فایل اکسل ممکن نشد');
+            }
+        } finally {
+            $zip->close();
+        }
+
+        $sheetXml = self::loadXml($sheetXmlRaw);
+        if ($sheetXml === null || !isset($sheetXml->sheetData)) {
+            throw self::invalid('خواندن فایل اکسل ممکن نشد؛ فایل خراب یا ناسازگار است');
+        }
+
+        $rows = [];
+        $sequentialRow = 0;
+
+        foreach ($sheetXml->sheetData->row as $rowNode) {
+            $attrs = $rowNode->attributes();
+            $rowNumber = isset($attrs['r']) ? (int) $attrs['r'] : ($sequentialRow + 1);
+            $sequentialRow = $rowNumber;
+            $rowIndex = max(0, $rowNumber - 1);
+
+            $rowCells = [];
+            $nextCol = 0;
+
+            foreach ($rowNode->c as $cellNode) {
+                $cellAttrs = $cellNode->attributes();
+                $ref = isset($cellAttrs['r']) ? (string) $cellAttrs['r'] : '';
+                $colIndex = $ref !== '' ? self::columnIndexFromRef($ref) : $nextCol;
+                $nextCol = $colIndex + 1;
+
+                if ($colIndex < 0 || $colIndex > 50) {
+                    continue;
+                }
+
+                $rowCells[$colIndex] = self::extractCellValue($cellNode, (string) ($cellAttrs['t'] ?? ''), $sharedStrings);
+            }
+
+            if ($rowCells !== []) {
+                ksort($rowCells);
+                $rows[$rowIndex] = $rowCells;
+            }
+        }
+
+        ksort($rows);
+
+        return $rows;
+    }
+
+    private static function parseSharedStrings(ZipArchive $zip): array
+    {
+        $raw = $zip->getFromName('xl/sharedStrings.xml');
+        if (!is_string($raw) || $raw === '') {
+            return [];
+        }
+
+        $xml = self::loadXml($raw);
+        if ($xml === null) {
+            return [];
+        }
+
+        $strings = [];
+        foreach ($xml->si as $si) {
+            $strings[] = self::extractInlineText($si);
+        }
+
+        return $strings;
+    }
+
+    private static function resolveFirstSheetPath(ZipArchive $zip): string
+    {
+        $workbookRaw = $zip->getFromName('xl/workbook.xml');
+        $relsRaw = $zip->getFromName('xl/_rels/workbook.xml.rels');
+
+        if (is_string($workbookRaw) && is_string($relsRaw)) {
+            $workbook = self::loadXml($workbookRaw);
+            $rels = self::loadXml($relsRaw);
+
+            if ($workbook !== null && $rels !== null && isset($workbook->sheets->sheet[0])) {
+                $rAttrs = $workbook->sheets->sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
+                $firstRid = isset($rAttrs['id']) ? (string) $rAttrs['id'] : '';
+
+                foreach ($rels->Relationship as $rel) {
+                    $relAttrs = $rel->attributes();
+                    if ((string) ($relAttrs['Id'] ?? '') === $firstRid) {
+                        $target = ltrim((string) ($relAttrs['Target'] ?? ''), '/');
+                        if (!str_starts_with($target, 'xl/')) {
+                            $target = 'xl/' . $target;
+                        }
+                        if ($zip->locateName($target) !== false) {
+                            return $target;
+                        }
+                    }
+                }
+            }
+        }
+
+        return 'xl/worksheets/sheet1.xml';
+    }
+
+    private static function extractCellValue(SimpleXMLElement $cellNode, string $type, array $sharedStrings): string
+    {
+        if (isset($cellNode->f)) {
+            return '=' . trim((string) $cellNode->f);
+        }
+
+        if ($type === 's') {
+            $index = (int) ($cellNode->v ?? -1);
+            return trim($sharedStrings[$index] ?? '');
+        }
+
+        if ($type === 'inlineStr') {
+            return isset($cellNode->is) ? trim(self::extractInlineText($cellNode->is)) : '';
+        }
+
+        if ($type === 'b') {
+            return ((string) ($cellNode->v ?? '') === '1') ? '1' : '0';
+        }
+
+        if ($type === 'e') {
+            return '';
+        }
+
+        $raw = isset($cellNode->v) ? trim((string) $cellNode->v) : '';
+        if ($raw !== '' && ($type === '' || $type === 'n') && preg_match('/^[+-]?\d+(?:\.\d+)?[eE][+-]?\d+$/', $raw) === 1) {
+            $num = (float) $raw;
+            if (is_finite($num) && abs($num) < 1.0E+15) {
+                return sprintf('%.0f', $num);
+            }
+        }
+
+        return $raw;
+    }
+
+    private static function extractInlineText(SimpleXMLElement $node): string
+    {
+        if (isset($node->t)) {
+            return (string) $node->t;
+        }
+
+        $text = '';
+        foreach ($node->r as $run) {
+            if (isset($run->t)) {
+                $text .= (string) $run->t;
+            }
+        }
+
+        return $text;
+    }
+
+    private static function columnIndexFromRef(string $ref): int
+    {
+        if (preg_match('/^([A-Za-z]+)/', $ref, $matches) !== 1) {
+            return 0;
+        }
+
+        $letters = strtoupper($matches[1]);
+        $index = 0;
+        $length = strlen($letters);
+
+        for ($i = 0; $i < $length; $i++) {
+            $index = $index * 26 + (ord($letters[$i]) - 64);
+        }
+
+        return $index - 1;
+    }
+
+    private static function loadXml(string $raw): ?SimpleXMLElement
+    {
+        $prev = libxml_use_internal_errors(true);
+        $xml = simplexml_load_string($raw, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOERROR);
+        libxml_clear_errors();
+        libxml_use_internal_errors($prev);
+
+        return $xml instanceof SimpleXMLElement ? $xml : null;
+    }
+
+    private static function readDelimitedRows(string $path, ?string $forcedDelimiter): array
+    {
+        $raw = file_get_contents($path);
+        if (!is_string($raw) || trim($raw) === '') {
+            throw self::invalid('فایل خالی است');
+        }
+
+        if (str_starts_with($raw, "\xFF\xFE") && function_exists('mb_convert_encoding')) {
+            $raw = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16LE');
+        } elseif (str_starts_with($raw, "\xFE\xFF") && function_exists('mb_convert_encoding')) {
+            $raw = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16BE');
+        } else {
+            if (str_starts_with($raw, "\xEF\xBB\xBF")) {
+                $raw = substr($raw, 3);
+            }
+            if (!mb_check_encoding($raw, 'UTF-8') && function_exists('mb_convert_encoding')) {
+                $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1256');
+            }
+        }
+
+        $lines = preg_split("/\r\n|\n|\r/", $raw) ?: [];
+        $delimiter = $forcedDelimiter;
+
+        if ($delimiter === null) {
+            $sampleLine = '';
+            foreach ($lines as $candidate) {
+                if (trim($candidate) !== '') {
+                    $sampleLine = $candidate;
+                    break;
+                }
+            }
+            $counts = [
+                ',' => substr_count($sampleLine, ','),
+                ';' => substr_count($sampleLine, ';'),
+                "\t" => substr_count($sampleLine, "\t"),
+            ];
+            arsort($counts);
+            $top = array_key_first($counts);
+            $delimiter = ($top !== null && $counts[$top] > 0) ? $top : ',';
+        }
+
+        $rows = [];
+        foreach ($lines as $index => $line) {
+            if (trim($line) === '') {
+                continue;
+            }
+            $parsed = str_getcsv($line, $delimiter, '"', '');
+            $rows[$index] = array_map(static fn (mixed $v): string => trim((string) $v), $parsed);
+        }
+
+        return $rows;
+    }
+
+    private static function validateUpload(?array $file): array
     {
         $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
 
@@ -115,39 +353,98 @@
 
         $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
 
-        if ($extension !== 'xlsx') {
-            throw self::invalid('فقط فایل اکسل با پسوند xlsx مجاز است');
-        }
-
-        $handle = fopen($tmpName, 'rb');
-        $signature = $handle === false ? '' : (string) fread($handle, 4);
-
-        if ($handle !== false) {
-            fclose($handle);
-        }
-
-        if ($signature !== "PK\x03\x04") {
-            throw self::invalid('فایل اکسل (xlsx) معتبر نیست');
-        }
-
-        return $tmpName;
-    }
-
-    private static function assertHeader(array $header, array $columns): void
-    {
-        foreach ($columns as $position => $column) {
-            $actual = self::compact(Normalizer::text(self::cellToString($header[$position] ?? null)));
-            $expected = self::compact(Normalizer::text($column['title']));
-
-            if ($actual !== $expected) {
-                throw self::invalid('عنوان ستون‌های فایل با قالب نمونه یکسان نیست. فایل نمونه را دانلود کنید و از آن استفاده کنید');
-            }
-        }
-    }
-
-    private static function compact(string $value): string
-    {
-        return str_replace([' ', "\u{200C}"], '', $value);
+        if (!in_array($extension, ['xlsx', 'csv', 'tsv'], true)) {
+            throw self::invalid('فقط فایل با پسوند xlsx، csv یا tsv مجاز است');
+        }
+
+        if ($extension === 'xlsx') {
+            $handle = fopen($tmpName, 'rb');
+            $signature = $handle === false ? '' : (string) fread($handle, 4);
+
+            if ($handle !== false) {
+                fclose($handle);
+            }
+
+            if ($signature !== "PK\x03\x04") {
+                throw self::invalid('فایل اکسل (xlsx) معتبر نیست');
+            }
+        }
+
+        return [$tmpName, $extension];
+    }
+
+    private static function findHeaderRowIndex(array $data): ?int
+    {
+        foreach ($data as $index => $cells) {
+            if (!is_array($cells)) {
+                continue;
+            }
+            foreach ($cells as $cell) {
+                if (self::cellToString($cell) !== '') {
+                    return (int) $index;
+                }
+            }
+        }
+
+        return null;
+    }
+
+    private static function resolveColumns(array $header, array $spec): array
+    {
+        $normalizedHeaders = [];
+        foreach ($header as $position => $cell) {
+            $normalizedHeaders[$position] = self::compactHeader(self::cellToString($cell));
+        }
+
+        $map = [];
+        foreach ($spec['columns'] as $column) {
+            $key = $column['key'];
+            $aliases = self::HEADER_ALIASES[$key] ?? [self::compactHeader($column['title'])];
+            foreach ($normalizedHeaders as $position => $actual) {
+                if ($actual !== '' && in_array($actual, $aliases, true)) {
+                    $map[$key] = (int) $position;
+                    break;
+                }
+            }
+        }
+
+        if (!isset($map['fullname']) || $normalizedHeaders[$map['fullname']] === 'نام') {
+            foreach ($normalizedHeaders as $position => $actual) {
+                if ($actual !== '' && in_array($actual, self::HEADER_ALIASES['last_name'], true)) {
+                    $map['last_name'] = (int) $position;
+                    break;
+                }
+            }
+        }
+
+        $rules = $spec['rules'] ?? [];
+        foreach ($spec['columns'] as $column) {
+            $key = $column['key'];
+            $isRequired = in_array('required', $rules[$key] ?? [], true);
+            $hasFullname = $key === 'fullname' && (isset($map['fullname']) || isset($map['last_name']));
+            if ($isRequired && !isset($map[$key]) && !$hasFullname) {
+                throw self::invalid(
+                    'عنوان ستون‌های فایل کامل نیست. ستون‌های الزامی: '
+                    . implode('، ', array_column(
+                        array_filter($spec['columns'], static fn (array $col): bool => in_array('required', $rules[$col['key']] ?? [], true)),
+                        'title'
+                    ))
+                );
+            }
+        }
+
+        return $map;
+    }
+
+    private static function compactHeader(string $value): string
+    {
+        $clean = str_replace(
+            ["\u{FEFF}", '(اختیاری)', '*', ' ', "\u{200C}", '_', '-', 'ـ'],
+            '',
+            Normalizer::text(Normalizer::digits($value))
+        );
+
+        return function_exists('mb_strtolower') ? mb_strtolower($clean, 'UTF-8') : strtolower($clean);
     }
 
     private static function cellToString(mixed $value): string
@@ -186,4 +483,4 @@
     {
         return new HttpException('اطلاعات ارسالی نامعتبر است', 422, ['file' => $message]);
     }
-}+}
```


### `Helpers/ExcelTemplate.php`

```diff
--- OLD/Helpers/ExcelTemplate.php
+++ NEW/Helpers/ExcelTemplate.php
@@ -4,55 +4,175 @@
 
 namespace Helpers;
 
-use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
-use PhpOffice\PhpSpreadsheet\Cell\DataType;
-use PhpOffice\PhpSpreadsheet\Spreadsheet;
-use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
-use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
+use Core\HttpException;
+use ZipArchive;
 
 final class ExcelTemplate
 {
     public static function build(array $spec): string
     {
-        $spreadsheet = new Spreadsheet();
-        $sheet = $spreadsheet->getActiveSheet();
-        $sheet->setTitle($spec['sheet']);
-        $sheet->setRightToLeft(true);
-
-        $lastLetter = 'A';
-
-        foreach ($spec['columns'] as $index => $column) {
-            $letter = Coordinate::stringFromColumnIndex($index + 1);
-            $lastLetter = $letter;
-
-            $sheet->setCellValue($letter . '1', $column['title']);
-            $sheet->getColumnDimension($letter)->setWidth($column['width']);
-            $sheet->getStyle($letter . '2:' . $letter . (ExcelReader::MAX_ROWS + 1))
-                ->getNumberFormat()
-                ->setFormatCode(NumberFormat::FORMAT_TEXT);
-            $sheet->setCellValueExplicit($letter . '2', $column['example'], DataType::TYPE_STRING);
+        if (!class_exists(ZipArchive::class)) {
+            throw new HttpException('افزونه Zip روی سرور فعال نیست', 500);
         }
 
-        $sheet->getStyle('A1:' . $lastLetter . '1')->getFont()->setBold(true);
-        $sheet->freezePane('A2');
-
-        $guide = $spreadsheet->createSheet();
-        $guide->setTitle('راهنما');
-        $guide->setRightToLeft(true);
-        $guide->getColumnDimension('A')->setWidth(100);
-
-        foreach ($spec['guide'] as $index => $line) {
-            $guide->setCellValue('A' . ($index + 1), $line);
+        $tmpFile = tempnam(sys_get_temp_dir(), 'eim_tpl_');
+        if ($tmpFile === false) {
+            throw new HttpException('ایجاد فایل موقت ناموفق بود', 500);
         }
 
-        $spreadsheet->setActiveSheetIndex(0);
+        $zip = new ZipArchive();
+        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
+            @unlink($tmpFile);
+            throw new HttpException('ساخت فایل اکسل ناموفق بود', 500);
+        }
 
-        ob_start();
-        (new Xlsx($spreadsheet))->save('php://output');
-        $content = (string) ob_get_clean();
+        $zip->addFromString('[Content_Types].xml', self::contentTypesXml());
+        $zip->addFromString('_rels/.rels', self::rootRelsXml());
+        $zip->addFromString('xl/workbook.xml', self::workbookXml($spec['sheet']));
+        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRelsXml());
+        $zip->addFromString('xl/styles.xml', self::stylesXml());
+        $zip->addFromString('xl/worksheets/sheet1.xml', self::dataSheetXml($spec['columns']));
+        $zip->addFromString('xl/worksheets/sheet2.xml', self::guideSheetXml($spec['guide']));
+        $zip->close();
 
-        $spreadsheet->disconnectWorksheets();
+        $content = (string) file_get_contents($tmpFile);
+        @unlink($tmpFile);
 
         return $content;
     }
-}+
+    private static function xmlEsc(string $value): string
+    {
+        return htmlspecialchars($value, ENT_XML1 | ENT_COMPAT, 'UTF-8');
+    }
+
+    private static function colLetter(int $index): string
+    {
+        $letter = '';
+        $num = $index + 1;
+        while ($num > 0) {
+            $rem = ($num - 1) % 26;
+            $letter = chr(65 + $rem) . $letter;
+            $num = intdiv($num - 1, 26);
+        }
+
+        return $letter;
+    }
+
+    private static function dataSheetXml(array $columns): string
+    {
+        $colsXml = '<cols>';
+        $headerCells = '';
+        $exampleCells = '';
+
+        foreach (array_values($columns) as $i => $column) {
+            $colNum = $i + 1;
+            $letter = self::colLetter($i);
+            $width = (int) ($column['width'] ?? 20);
+            $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $width . '" customWidth="1" style="1"/>';
+
+            $headerCells .= '<c r="' . $letter . '1" t="inlineStr" s="2"><is><t>'
+                . self::xmlEsc((string) $column['title'])
+                . '</t></is></c>';
+
+            $exampleCells .= '<c r="' . $letter . '2" t="inlineStr" s="1"><is><t>'
+                . self::xmlEsc((string) ($column['example'] ?? ''))
+                . '</t></is></c>';
+        }
+        $colsXml .= '</cols>';
+
+        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
+            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
+            . '<sheetViews><sheetView rightToLeft="1" tabSelected="1" workbookViewId="0">'
+            . '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
+            . '</sheetView></sheetViews>'
+            . $colsXml
+            . '<sheetData>'
+            . '<row r="1">' . $headerCells . '</row>'
+            . '<row r="2">' . $exampleCells . '</row>'
+            . '</sheetData>'
+            . '</worksheet>';
+    }
+
+    private static function guideSheetXml(array $lines): string
+    {
+        $rows = '';
+        foreach (array_values($lines) as $i => $line) {
+            $r = $i + 1;
+            $rows .= '<row r="' . $r . '"><c r="A' . $r . '" t="inlineStr"><is><t>'
+                . self::xmlEsc((string) $line)
+                . '</t></is></c></row>';
+        }
+
+        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
+            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
+            . '<sheetViews><sheetView rightToLeft="1" workbookViewId="0"/></sheetViews>'
+            . '<cols><col min="1" max="1" width="100" customWidth="1"/></cols>'
+            . '<sheetData>' . $rows . '</sheetData>'
+            . '</worksheet>';
+    }
+
+    private static function contentTypesXml(): string
+    {
+        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
+            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
+            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
+            . '<Default Extension="xml" ContentType="application/xml"/>'
+            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
+            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
+            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
+            . '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
+            . '</Types>';
+    }
+
+    private static function rootRelsXml(): string
+    {
+        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
+            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
+            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
+            . '</Relationships>';
+    }
+
+    private static function workbookXml(string $sheetName): string
+    {
+        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
+            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
+            . '<sheets>'
+            . '<sheet name="' . self::xmlEsc($sheetName) . '" sheetId="1" r:id="rId1"/>'
+            . '<sheet name="راهنما" sheetId="2" r:id="rId2"/>'
+            . '</sheets>'
+            . '</workbook>';
+    }
+
+    private static function workbookRelsXml(): string
+    {
+        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
+            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
+            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
+            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
+            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
+            . '</Relationships>';
+    }
+
+    private static function stylesXml(): string
+    {
+        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
+            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
+            . '<fonts count="2">'
+            . '<font><sz val="11"/><name val="Calibri"/></font>'
+            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
+            . '</fonts>'
+            . '<fills count="2">'
+            . '<fill><patternFill patternType="none"/></fill>'
+            . '<fill><patternFill patternType="gray125"/></fill>'
+            . '</fills>'
+            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
+            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
+            . '<cellXfs count="3">'
+            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
+            . '<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
+            . '<xf numFmtId="49" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyNumberFormat="1"/>'
+            . '</cellXfs>'
+            . '</styleSheet>';
+    }
+}
```


### `Helpers/Pagination.php`

```diff
--- OLD/Helpers/Pagination.php
+++ NEW/Helpers/Pagination.php
@@ -9,7 +9,7 @@
 final class Pagination
 {
     private const DEFAULT_PER_PAGE = 10;
-    private const MAX_PER_PAGE = 100;
+    private const MAX_PER_PAGE = 500;
     private const MAX_PAGE = 1000000;
 
     public static function fromRequest(Request $request): array
```


### `Helpers/Rules.php`

```diff
--- OLD/Helpers/Rules.php
+++ NEW/Helpers/Rules.php
@@ -17,5 +17,6 @@
         'fullname' => ['required', 'max:100'],
         'national_code' => ['required', 'national_code'],
         'skill' => ['required', 'max:100'],
+        'phone' => ['mobile'],
     ];
 }```


### `Helpers/Schedule.php`

```diff
--- OLD/Helpers/Schedule.php
+++ NEW/Helpers/Schedule.php
@@ -113,4 +113,13 @@
 
         return (string) $validated['date'];
     }
+
+    public static function optionalDateFilter(Request $request): ?string
+    {
+        if ($request->query('date') === null) {
+            return null;
+        }
+
+        return self::dateFilter($request);
+    }
 }```


### `Helpers/Token.php`

```diff
--- OLD/Helpers/Token.php
+++ NEW/Helpers/Token.php
@@ -5,40 +5,115 @@
 namespace Helpers;
 
 use Core\Env;
-use DomainException;
-use Firebase\JWT\JWT;
-use Firebase\JWT\Key;
-use InvalidArgumentException;
+use JsonException;
 use RuntimeException;
-use UnexpectedValueException;
 
 final class Token
 {
     private const ALGORITHM = 'HS256';
+    private const ISSUER = 'kooch-eim';
+    private const VALID_ROLES = ['admin', 'teacher', 'student'];
 
     public static function generate(int $userId, string $role): string
     {
         $issuedAt = time();
+        $ttl = max(300, (int) Env::get('JWT_TTL', '28800'));
 
-        $payload = [
-            'user_id' => $userId,
-            'role' => $role,
-            'iat' => $issuedAt,
-            'exp' => $issuedAt + (int) Env::get('JWT_TTL', '28800'),
-        ];
+        $header = self::base64UrlEncode(
+            (string) json_encode(['typ' => 'JWT', 'alg' => self::ALGORITHM], JSON_UNESCAPED_SLASHES)
+        );
+        $payload = self::base64UrlEncode(
+            (string) json_encode([
+                'iss' => self::ISSUER,
+                'sub' => (string) $userId,
+                'jti' => bin2hex(random_bytes(8)),
+                'user_id' => $userId,
+                'role' => $role,
+                'iat' => $issuedAt,
+                'nbf' => $issuedAt,
+                'exp' => $issuedAt + $ttl,
+            ], JSON_UNESCAPED_SLASHES)
+        );
 
-        return JWT::encode($payload, self::secret(), self::ALGORITHM);
+        $signature = self::base64UrlEncode(
+            hash_hmac('sha256', $header . '.' . $payload, self::secret(), true)
+        );
+
+        return $header . '.' . $payload . '.' . $signature;
     }
 
     public static function verify(string $token): ?array
     {
-        try {
-            $decoded = JWT::decode($token, new Key(self::secret(), self::ALGORITHM));
-        } catch (UnexpectedValueException | DomainException | InvalidArgumentException) {
+        $parts = explode('.', $token);
+        if (count($parts) !== 3) {
             return null;
         }
 
-        return (array) $decoded;
+        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;
+        if ($encodedHeader === '' || $encodedPayload === '' || $encodedSignature === '') {
+            return null;
+        }
+
+        $headerRaw = self::base64UrlDecode($encodedHeader);
+        $payloadRaw = self::base64UrlDecode($encodedPayload);
+        $signatureRaw = self::base64UrlDecode($encodedSignature);
+
+        if ($headerRaw === null || $payloadRaw === null || $signatureRaw === null) {
+            return null;
+        }
+
+        try {
+            $header = json_decode($headerRaw, true, 16, JSON_THROW_ON_ERROR);
+            $payload = json_decode($payloadRaw, true, 32, JSON_THROW_ON_ERROR);
+        } catch (JsonException) {
+            return null;
+        }
+
+        if (!is_array($header) || !is_array($payload)) {
+            return null;
+        }
+
+        if (($header['alg'] ?? null) !== self::ALGORITHM || (($header['typ'] ?? 'JWT') !== 'JWT')) {
+            return null;
+        }
+
+        $expected = hash_hmac('sha256', $encodedHeader . '.' . $encodedPayload, self::secret(), true);
+
+        if (!hash_equals($expected, $signatureRaw)) {
+            return null;
+        }
+
+        if (
+            !isset($payload['user_id'], $payload['role'], $payload['iat'], $payload['exp'])
+            || !is_int($payload['user_id'])
+            || $payload['user_id'] <= 0
+            || !is_string($payload['role'])
+            || !in_array($payload['role'], self::VALID_ROLES, true)
+            || !is_int($payload['iat'])
+            || !is_int($payload['exp'])
+        ) {
+            return null;
+        }
+
+        if (isset($payload['iss']) && $payload['iss'] !== self::ISSUER) {
+            return null;
+        }
+
+        $now = time();
+
+        if ($payload['iat'] > ($now + 60)) {
+            return null;
+        }
+
+        if (isset($payload['nbf']) && is_int($payload['nbf']) && $payload['nbf'] > ($now + 60)) {
+            return null;
+        }
+
+        if ($payload['exp'] < $now) {
+            return null;
+        }
+
+        return $payload;
     }
 
     private static function secret(): string
@@ -51,4 +126,21 @@
 
         return $secret;
     }
-}+
+    private static function base64UrlEncode(string $data): string
+    {
+        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
+    }
+
+    private static function base64UrlDecode(string $data): ?string
+    {
+        $remainder = strlen($data) % 4;
+        if ($remainder !== 0) {
+            $data .= str_repeat('=', 4 - $remainder);
+        }
+
+        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
+
+        return $decoded === false ? null : $decoded;
+    }
+}
```


### `Helpers/Upload.php`

```diff
--- OLD/Helpers/Upload.php
+++ NEW/Helpers/Upload.php
@@ -81,7 +81,47 @@
             throw new RuntimeException('Cannot move uploaded file to: ' . $directory);
         }
 
-        return 'uploads/' . $folder . '/' . $name;
+        return '/uploads/' . $folder . '/' . $name;
+    }
+
+    public static function normalizeUrl(mixed $value): ?string
+    {
+        if (!is_string($value)) {
+            return null;
+        }
+
+        $trimmed = trim($value);
+
+        if ($trimmed === '') {
+            return null;
+        }
+
+        if (str_contains($trimmed, '..') || str_contains($trimmed, '\\')) {
+            return null;
+        }
+
+        $path = parse_url($trimmed, PHP_URL_PATH);
+
+        if (!is_string($path) || $path === '') {
+            return null;
+        }
+
+        $normalized = '/' . ltrim($path, '/');
+
+        if (preg_match('#^/uploads/(?:slides|contents|users|professors)/[a-zA-Z0-9._-]+$#', $normalized) !== 1) {
+            return null;
+        }
+
+        return $normalized;
+    }
+
+    public static function publicPath(mixed $url): ?string
+    {
+        if (!is_string($url) || trim($url) === '') {
+            return null;
+        }
+        $trimmed = trim($url);
+        return str_starts_with($trimmed, 'uploads/') ? '/' . $trimmed : $trimmed;
     }
 
     public static function delete(?string $path): void
@@ -90,8 +130,13 @@
             return;
         }
 
+        $relative = ltrim($path, '/');
+        if (!str_starts_with($relative, 'uploads/')) {
+            return;
+        }
+
         $root = realpath(self::root());
-        $file = realpath(BASE_PATH . '/public/' . $path);
+        $file = realpath(self::diskPath($relative));
 
         if ($root === false || $file === false) {
             return;
@@ -102,13 +147,29 @@
         }
 
         if (is_file($file) && !unlink($file)) {
-    throw new RuntimeException('حذف فایل ناموفق بود');
-}
+            throw new RuntimeException('حذف فایل ناموفق بود');
+        }
+    }
+
+    public static function diskPath(string $path): string
+    {
+        return self::publicBase() . '/' . ltrim($path, '/');
+    }
+
+    public static function publicBase(): string
+    {
+        if (defined('PUBLIC_PATH') && is_string(PUBLIC_PATH) && PUBLIC_PATH !== '') {
+            return rtrim(PUBLIC_PATH, '/\\');
+        }
+
+        $publicDir = BASE_PATH . '/public';
+
+        return is_dir($publicDir) ? $publicDir : BASE_PATH;
     }
 
     private static function root(): string
     {
-        return BASE_PATH . '/public/uploads';
+        return self::publicBase() . '/uploads';
     }
 
     private static function invalid(string $message): HttpException
```


### `Middlewares/AuthMiddleware.php`

```diff
--- OLD/Middlewares/AuthMiddleware.php
+++ NEW/Middlewares/AuthMiddleware.php
@@ -33,8 +33,8 @@
         $statement->execute(['user_id' => (int) $payload['user_id']]);
         $user = $statement->fetch();
 
-        if ($user === false) {
-            throw new HttpException('کاربر یافت نشد', 401);
+        if ($user === false || ($user['role'] ?? null) !== ($payload['role'] ?? null)) {
+            throw new HttpException('احراز هویت نامعتبر است', 401);
         }
 
         $request->user = $user;
```


### `Models/ClassSession.php`

```diff
--- OLD/Models/ClassSession.php
+++ NEW/Models/ClassSession.php
@@ -70,6 +70,23 @@
         self::ensureForTeacher($teacherId);
 
         return self::fetch($teacherId, $courseId, null);
+    }
+
+    public static function forClass(int $classId): array
+    {
+        $statement = Database::connection()->prepare(
+            'SELECT sessions FROM classes WHERE class_id = :class_id'
+        );
+        $statement->execute(['class_id' => $classId]);
+        $sessions = $statement->fetchColumn();
+
+        if ($sessions === false) {
+            return [];
+        }
+
+        self::sync($classId, (int) $sessions);
+
+        return self::fetch(null, $classId, null);
     }
 
     public static function findForTeacher(int $teacherId, int $courseId, int $sessionId): ?array
@@ -138,7 +155,7 @@
         }
     }
 
-    private static function fetch(int $teacherId, ?int $courseId, ?int $sessionId): array
+    private static function fetch(?int $teacherId, ?int $courseId, ?int $sessionId): array
     {
         $sql = "SELECT s.session_id, s.class_id, s.session_num, s.`date`, s.status,
                        t.day,
@@ -146,19 +163,28 @@
                        TIME_FORMAT(t.e_clock, '%H:%i') AS end_time
                 FROM class_session s
                 JOIN classes c ON c.class_id = s.class_id
-                LEFT JOIN class_time t ON t.class_id = c.class_id
-                WHERE c.user_id = :teacher_id";
-
-        $params = [':teacher_id' => $teacherId];
+                LEFT JOIN class_time t ON t.class_id = c.class_id";
+
+        $conditions = [];
+        $params = [];
+
+        if ($teacherId !== null) {
+            $conditions[] = 'c.user_id = :teacher_id';
+            $params[':teacher_id'] = $teacherId;
+        }
 
         if ($courseId !== null) {
-            $sql .= ' AND s.class_id = :class_id';
+            $conditions[] = 's.class_id = :class_id';
             $params[':class_id'] = $courseId;
         }
 
         if ($sessionId !== null) {
-            $sql .= ' AND s.session_id = :session_id';
+            $conditions[] = 's.session_id = :session_id';
             $params[':session_id'] = $sessionId;
+        }
+
+        if ($conditions !== []) {
+            $sql .= ' WHERE ' . implode(' AND ', $conditions);
         }
 
         $sql .= ' ORDER BY s.class_id, s.session_num, t.day, t.s_clock';
```


### `Models/Classroom.php`

```diff
--- OLD/Models/Classroom.php
+++ NEW/Models/Classroom.php
@@ -203,8 +203,7 @@
         $statement = $pdo->prepare(
             'SELECT c.class_id, c.class_num, c.title, c.sessions, c.s_date, c.e_date,
                     c.user_id AS teacher_id, u.fullname AS teacher_name,
-                    c.l_id AS location_id, l.location AS location,
-                    (SELECT COUNT(*) FROM class_student cs WHERE cs.class_id = c.class_id) AS student_count '
+                    c.l_id AS location_id, l.location AS location '
             . $from . $where . ' ORDER BY c.class_id DESC LIMIT :limit OFFSET :offset'
         );
 
@@ -216,7 +215,60 @@
         $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
         $statement->execute();
 
-        return ['items' => $statement->fetchAll(), 'total' => $total];
+        $items = $statement->fetchAll();
+
+        if ($items === []) {
+            return ['items' => [], 'total' => $total];
+        }
+
+        $ids = array_map(static fn (array $item): int => (int) $item['class_id'], $items);
+        $placeholders = implode(',', array_fill(0, count($ids), '?'));
+
+        $timesStmt = $pdo->prepare(
+            "SELECT class_id, day, TIME_FORMAT(s_clock, '%H:%i') AS s_clock, TIME_FORMAT(e_clock, '%H:%i') AS e_clock
+             FROM class_time
+             WHERE class_id IN ($placeholders)
+             ORDER BY day, s_clock"
+        );
+        $timesStmt->execute($ids);
+
+        $timesByClass = [];
+        foreach ($timesStmt->fetchAll() as $row) {
+            $timesByClass[(int) $row['class_id']][] = [
+                'day' => (int) $row['day'],
+                's_clock' => $row['s_clock'],
+                'e_clock' => $row['e_clock'],
+            ];
+        }
+
+        $studentsStmt = $pdo->prepare(
+            "SELECT class_id, user_id
+             FROM class_student
+             WHERE class_id IN ($placeholders)
+             ORDER BY user_id"
+        );
+        $studentsStmt->execute($ids);
+
+        $studentsByClass = [];
+        foreach ($studentsStmt->fetchAll() as $row) {
+            $studentsByClass[(int) $row['class_id']][] = (int) $row['user_id'];
+        }
+
+        $items = array_map(
+            static function (array $item) use ($timesByClass, $studentsByClass): array {
+                $classId = (int) $item['class_id'];
+                $studentIds = $studentsByClass[$classId] ?? [];
+
+                return $item + [
+                    'student_count' => count($studentIds),
+                    'times' => $timesByClass[$classId] ?? [],
+                    'student_ids' => $studentIds,
+                ];
+            },
+            $items
+        );
+
+        return ['items' => $items, 'total' => $total];
     }
 
         public static function delete(int $id): void
```


### `Models/Timetable.php`

```diff
--- OLD/Models/Timetable.php
+++ NEW/Models/Timetable.php
@@ -10,7 +10,6 @@
 {
     private const BASE_QUERY = "SELECT c.class_id, c.title, c.class_num, c.s_date, c.e_date,
             c.user_id AS teacher_id, u.fullname AS teacher_name, l.location AS location,
-            (SELECT COUNT(*) FROM class_student cc WHERE cc.class_id = c.class_id) AS student_count,
             t.day,
             TIME_FORMAT(t.s_clock, '%H:%i') AS s_clock,
             TIME_FORMAT(t.e_clock, '%H:%i') AS e_clock
@@ -52,9 +51,38 @@
             . ($conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions))
             . ' ORDER BY t.day, t.s_clock, c.class_id';
 
-        $statement = Database::connection()->prepare($sql);
+        $pdo = Database::connection();
+        $statement = $pdo->prepare($sql);
         $statement->execute($params);
 
-        return $statement->fetchAll();
+        $rows = $statement->fetchAll();
+        if ($rows === []) {
+            return [];
+        }
+
+        $classIds = array_values(array_unique(array_map(
+            static fn (array $row): int => (int) $row['class_id'],
+            $rows
+        )));
+        $placeholders = implode(',', array_fill(0, count($classIds), '?'));
+        $countsStmt = $pdo->prepare(
+            "SELECT class_id, COUNT(*) AS cnt
+             FROM class_student
+             WHERE class_id IN ($placeholders)
+             GROUP BY class_id"
+        );
+        $countsStmt->execute($classIds);
+
+        $countsByClass = [];
+        foreach ($countsStmt->fetchAll() as $countRow) {
+            $countsByClass[(int) $countRow['class_id']] = (int) $countRow['cnt'];
+        }
+
+        foreach ($rows as &$row) {
+            $row['student_count'] = $countsByClass[(int) $row['class_id']] ?? 0;
+        }
+        unset($row);
+
+        return $rows;
     }
-}+}
```


### `Models/User.php`

```diff
--- OLD/Models/User.php
+++ NEW/Models/User.php
@@ -12,7 +12,7 @@
 {
     private const PUBLIC_COLUMNS = 'user_id, username, national_code, fullname, phone, address, skill, img_url, role, created_at, updated_at';
 
-    private const EDITABLE_COLUMNS = ['fullname', 'phone', 'address', 'skill', 'img_url'];
+    private const EDITABLE_COLUMNS = ['username', 'national_code', 'fullname', 'phone', 'address', 'skill', 'img_url'];
 
     public static function find(int $id, string $role): ?array
     {
```


### `api-entry.php`

```diff
--- OLD/api-entry.php
+++ NEW/api-entry.php
@@ -0,0 +1,23 @@
+<?php
+
+declare(strict_types=1);
+
+define('BASE_PATH', __DIR__);
+define('PUBLIC_PATH', __DIR__);
+
+require BASE_PATH . '/app/bootstrap.php';
+
+use Core\Cors;
+use Core\Env;
+use Core\Router;
+
+Env::load(BASE_PATH . '/.env');
+
+Cors::handle();
+
+require_once BASE_PATH . '/routes/api.php';
+
+$uri = $_SERVER['REQUEST_URI'] ?? '/';
+$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
+
+Router::dispatch($uri, $method);
```


### `app/bootstrap.php`

```diff
--- OLD/app/bootstrap.php
+++ NEW/app/bootstrap.php
@@ -2,13 +2,9 @@
 
 declare(strict_types=1);
 
-require BASE_PATH . '/vendor/autoload.php';
+spl_autoload_register(function (string $class): void {
+    $file = BASE_PATH . '/' . str_replace('\\', '/', $class) . '.php';
 
-// اتولودر یکپارچه و استاندارد برای بارگذاری خودکار کلاس‌ها بر اساس Namespace
-spl_autoload_register(function (string $class) {
-    // تبدیل Namespace (مثل Core\Env) به مسیر فایل (با حفظ دقیق بزرگی و کوچکی حروف)
-    $file = BASE_PATH . '/' . str_replace('\\', '/', $class) . '.php';
-    
     if (file_exists($file)) {
         require_once $file;
     }
@@ -20,4 +16,4 @@
 error_reporting(E_ALL);
 
 set_exception_handler([\Core\ErrorHandler::class, 'handleException']);
-set_error_handler([\Core\ErrorHandler::class, 'handleError']);+set_error_handler([\Core\ErrorHandler::class, 'handleError']);
```


### `backend/AuthController.php`

```diff
--- OLD/backend/AuthController.php
+++ NEW/backend/AuthController.php
@@ -1,124 +0,0 @@
-<?php
-
-declare(strict_types=1);
-
-namespace Controllers;
-
-use Core\Database;
-use Core\HttpException;
-use Core\Request;
-use Core\Response;
-use Helpers\Token;
-use Helpers\Validator;
-
-final class AuthController
-{
-    public static function login(): void
-    {
-        $request = new Request();
-        $body = $request->body();
-
-        $data = Validator::validate($body, [
-            'username' => ['required', 'max:50'],
-            'password' => ['required', 'max:255'],
-        ]);
-
-        $password = (string) $body['password'];
-
-        $statement = Database::connection()->prepare(
-            'SELECT user_id, username, password, fullname, role
-             FROM users
-             WHERE username = :username'
-        );
-        $statement->execute(['username' => (string) $data['username']]);
-        $user = $statement->fetch();
-
-        $hash = $user !== false
-            ? (string) $user['password']
-            : password_hash('invalid-password', PASSWORD_DEFAULT);
-
-        $passwordMatches = password_verify($password, $hash);
-
-        if ($user === false || !$passwordMatches) {
-            throw new HttpException('نام کاربری یا رمز عبور اشتباه است', 401);
-        }
-
-        Response::success([
-            'token' => Token::generate((int) $user['user_id'], (string) $user['role']),
-            'user' => [
-                'user_id' => (int) $user['user_id'],
-                'username' => $user['username'],
-                'fullname' => $user['fullname'],
-                'role' => $user['role'],
-            ],
-        ], 'ورود با موفقیت انجام شد');
- 
- 
-    }
-
-            public static function me(Request $request): void
-    {
-        $statement = Database::connection()->prepare(
-            'SELECT user_id, username, national_code, fullname, phone, address, skill, img_url, role
-             FROM users
-             WHERE user_id = :user_id'
-        );
-        $statement->execute(['user_id' => (int) $request->user['user_id']]);
-        $profile = $statement->fetch();
-
-        if ($profile === false) {
-            throw new HttpException('کاربر یافت نشد', 404);
-        }
-
-        Response::success($profile, 'اطلاعات کاربر');
-    }
-
-    public static function changePassword(Request $request): void
-    {
-        $body = $request->body();
-
-        Validator::validate($body, [
-            'current_password' => ['required', 'max:255'],
-            'new_password' => ['required', 'min:8', 'max:255'],
-            'confirm_password' => ['required', 'max:255'],
-        ]);
-
-        $current = (string) $body['current_password'];
-        $new = (string) $body['new_password'];
-        $confirm = (string) $body['confirm_password'];
-
-        if ($new !== $confirm) {
-            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
-                'confirm_password' => 'تکرار رمز با رمز جدید یکسان نیست',
-            ]);
-        }
-
-        if ($new === $current) {
-            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
-                'new_password' => 'رمز جدید باید با رمز فعلی متفاوت باشد',
-            ]);
-        }
-
-        $userId = (int) $request->user['user_id'];
-        $pdo = Database::connection();
-
-        $statement = $pdo->prepare('SELECT password FROM users WHERE user_id = :user_id');
-        $statement->execute(['user_id' => $userId]);
-        $hash = $statement->fetchColumn();
-
-        if (!is_string($hash) || !password_verify($current, $hash)) {
-            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
-                'current_password' => 'رمز فعلی اشتباه است',
-            ]);
-        }
-
-        $update = $pdo->prepare('UPDATE users SET password = :password WHERE user_id = :user_id');
-        $update->execute([
-            'password' => password_hash($new, PASSWORD_DEFAULT),
-            'user_id' => $userId,
-        ]);
-
-        Response::success(null, 'رمز عبور با موفقیت تغییر کرد');
-    }
-    
-}
```


### `backend/ClassController.php`

```diff
--- OLD/backend/ClassController.php
+++ NEW/backend/ClassController.php
@@ -1,143 +0,0 @@
-<?php
-
-declare(strict_types=1);
-
-namespace Controllers;
-
-use Core\Database;
-use Core\HttpException;
-use Core\Request;
-use Core\Response;
-use Helpers\ClassConflicts;
-use Helpers\ClassInput;
-use Helpers\Pagination;
-use Helpers\Validator;
-use Models\Classroom;
-use Models\ClassLocation;
-use Models\User;
-use PDOException;
-use Throwable;
-
-final class ClassController
-{
-    public static function store(Request $request): void
-    {
-        $input = ClassInput::parse($request->body());
-
-        if (Classroom::numberExists($input['class_num'], 0)) {
-            throw self::duplicateNumber();
-        }
-
-        $classId = 0;
-
-        self::transaction(function () use ($input, &$classId): void {
-            ClassLocation::lock($input['location_id']);
-            User::lockByIds([$input['teacher_id'], ...$input['student_ids']]);
-
-            ClassConflicts::assertNone($input, 0);
-            
-            $classId = Classroom::insert($input);
-            Classroom::replaceStudents($classId, $input['student_ids']);
-            Classroom::replaceTimes($classId, $input['times']);
-        });
-
-        Response::success(Classroom::details($classId), 'کلاس با موفقیت ثبت شد', 201);
-    }
-
-    private static function transaction(callable $work): void
-    {
-        $pdo = Database::connection();
-        $pdo->beginTransaction();
-
-        try {
-            $work();
-            $pdo->commit();
-        } catch (Throwable $exception) {
-            if ($pdo->inTransaction()) {
-                $pdo->rollBack();
-            }
-
-            if ($exception instanceof PDOException && (int) ($exception->errorInfo[1] ?? 0) === 1062) {
-                throw self::duplicateNumber();
-            }
-
-            throw $exception;
-        }
-    }
-
-    private static function duplicateNumber(): HttpException
-    {
-        return new HttpException('شماره‌ی کلاس تکراری است', 409, [
-            'class_num' => 'این شماره‌ی کلاس قبلاً ثبت شده است',
-        ]);
-    }
-
-        public static function update(Request $request, string $id): void
-    {
-        $classId = Validator::id($id);
-        self::findOrFail($classId);
-
-        $input = ClassInput::parse($request->body());
-
-        if (Classroom::numberExists($input['class_num'], $classId)) {
-            throw self::duplicateNumber();
-        }
-
-        self::transaction(function () use ($input, $classId): void {
-            if (!Classroom::lock($classId)) {
-                throw new HttpException('کلاس یافت نشد', 404);
-            }
-
-            ClassLocation::lock($input['location_id']);
-            User::lockByIds([$input['teacher_id'], ...$input['student_ids']]);
-
-            ClassConflicts::assertNone($input, $classId);
-
-            Classroom::update($classId, $input);
-            Classroom::replaceStudents($classId, $input['student_ids']);
-            Classroom::replaceTimes($classId, $input['times']);
-        });
-
-        Response::success(Classroom::details($classId), 'کلاس با موفقیت ویرایش شد');
-    }
-
-    private static function findOrFail(int $id): array
-    {
-        return Classroom::find($id) ?? throw new HttpException('کلاس یافت نشد', 404);
-    }
-
-        public static function index(Request $request): void
-    {
-        $page = Pagination::fromRequest($request);
-
-        $search = $request->query('search');
-        $search = is_string($search) ? mb_substr(trim($search), 0, 100, 'UTF-8') : '';
-
-        $result = Classroom::paginate($search, $page['per_page'], $page['offset']);
-
-        Response::success([
-            'items' => $result['items'],
-            'total' => $result['total'],
-            'page' => $page['page'],
-            'per_page' => $page['per_page'],
-        ], 'لیست کلاس‌ها');
-    }
-
-    public static function show(Request $request, string $id): void
-    {
-        $classId = Validator::id($id);
-        $details = Classroom::details($classId) ?? throw new HttpException('کلاس یافت نشد', 404);
-
-        Response::success($details, 'جزئیات کلاس');
-    }
-
-        public static function destroy(Request $request, string $id): void
-    {
-        $classId = Validator::id($id);
-        self::findOrFail($classId);
-
-        Classroom::delete($classId);
-
-        Response::success(null, 'کلاس حذف شد');
-    }
-}```


### `backend/ContentController.php`

```diff
--- OLD/backend/ContentController.php
+++ NEW/backend/ContentController.php
@@ -1,127 +0,0 @@
-<?php
-
-declare(strict_types=1);
-
-namespace Controllers;
-
-use Core\Database;
-use Core\HttpException;
-use Core\Request;
-use Core\Response;
-use Helpers\Upload;
-use Helpers\Validator;
-use Throwable;
-
-final class ContentController
-{
-    public static function index(): void
-    {
-        $contents = Database::connection()
-            ->query(
-                'SELECT content_id, title, description, img_url, created_at
-                 FROM new_content
-                 ORDER BY created_at DESC, content_id DESC'
-            )
-            ->fetchAll();
-
-        Response::success($contents, 'لیست مطالب');
-    }
-
-    public static function store(Request $request): void
-    {
-        $data = Validator::validate($request->body(), [
-            'title' => ['required', 'max:150'],
-            'description' => ['max:5000'],
-        ]);
-
-        $file = $request->file('image');
-        $path = Upload::hasFile($file) ? Upload::image($file, 'contents') : null;
-        $pdo = Database::connection();
-
-        try {
-            $statement = $pdo->prepare(
-                'INSERT INTO new_content (title, description, img_url)
-                 VALUES (:title, :description, :img_url)'
-            );
-            $statement->execute([
-                'title' => $data['title'],
-                'description' => $data['description'] ?? null,
-                'img_url' => $path,
-            ]);
-        } catch (Throwable $exception) {
-            Upload::delete($path);
-
-            throw $exception;
-        }
-
-        Response::success(self::find((int) $pdo->lastInsertId()), 'مطلب با موفقیت اضافه شد', 201);
-    }
-
-    public static function update(Request $request, string $id): void
-    {
-        $contentId = Validator::id($id);
-        $content = self::find($contentId);
-
-        $data = Validator::validate($request->body(), [
-            'title' => ['required', 'max:150'],
-            'description' => ['max:5000'],
-        ]);
-
-        $file = $request->file('image');
-        $newPath = Upload::hasFile($file) ? Upload::image($file, 'contents') : null;
-
-        try {
-            $statement = Database::connection()->prepare(
-                'UPDATE new_content
-                 SET title = :title, description = :description, img_url = :img_url
-                 WHERE content_id = :content_id'
-            );
-            $statement->execute([
-                'title' => $data['title'],
-                'description' => $data['description'] ?? null,
-                'img_url' => $newPath ?? $content['img_url'],
-                'content_id' => $contentId,
-            ]);
-        } catch (Throwable $exception) {
-            Upload::delete($newPath);
-
-            throw $exception;
-        }
-
-        if ($newPath !== null) {
-            Upload::delete($content['img_url']);
-        }
-
-        Response::success(self::find($contentId), 'مطلب با موفقیت ویرایش شد');
-    }
-
-    public static function destroy(Request $request, string $id): void
-    {
-        $contentId = Validator::id($id);
-        $content = self::find($contentId);
-
-        $statement = Database::connection()->prepare('DELETE FROM new_content WHERE content_id = :content_id');
-        $statement->execute(['content_id' => $contentId]);
-
-        Upload::delete($content['img_url']);
-
-        Response::success(null, 'مطلب حذف شد');
-    }
-
-    private static function find(int $id): array
-    {
-        $statement = Database::connection()->prepare(
-            'SELECT content_id, title, description, img_url, created_at
-             FROM new_content
-             WHERE content_id = :content_id'
-        );
-        $statement->execute(['content_id' => $id]);
-        $content = $statement->fetch();
-
-        if ($content === false) {
-            throw new HttpException('مطلب یافت نشد', 404);
-        }
-
-        return $content;
-    }
-}```


### `backend/DashboardController.php`

```diff
--- OLD/backend/DashboardController.php
+++ NEW/backend/DashboardController.php
@@ -1,25 +0,0 @@
-<?php
-
-declare(strict_types=1);
-
-namespace Controllers;
-
-use Core\Request;
-use Core\Response;
-use Helpers\Schedule;
-use Models\Dashboard;
-use Models\Timetable;
-
-final class DashboardController
-{
-    public static function show(Request $request): void
-    {
-        $date = Schedule::dateFilter($request);
-
-        Response::success([
-            'date' => $date,
-            'counts' => Dashboard::counts($date),
-            'schedule' => Schedule::groupByDay(Timetable::forAll($date)),
-        ], 'داشبورد');
-    }
-}```


### `backend/ImportController.php`

```diff
--- OLD/backend/ImportController.php
+++ NEW/backend/ImportController.php
@@ -1,111 +0,0 @@
-<?php
-
-declare(strict_types=1);
-
-namespace Controllers;
-
-use Core\Database;
-use Core\HttpException;
-use Core\Request;
-use Core\Response;
-use Helpers\Account;
-use Helpers\ExcelReader;
-use Helpers\ExcelTemplate;
-use Helpers\ImportDuplicates;
-use Helpers\ImportRowValidator;
-use Helpers\ImportSpec;
-use Throwable;
-
-final class ImportController
-{
-    private const XLSX_TYPE = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
-
-    private const MODES = ['strict', 'partial'];
-
-    private const HASH_COST = 10;
-
-    public static function template(Request $request, string $type): void
-    {
-        $spec = ImportSpec::forType($type);
-
-        Response::download(ExcelTemplate::build($spec), $spec['file'], self::XLSX_TYPE);
-    }
-
-    public static function import(Request $request, string $type): void
-    {
-        $spec = ImportSpec::forType($type);
-        $mode = self::mode($request);
-
-        set_time_limit(120);
-
-        $rows = ExcelReader::read($request->file('file'), $spec);
-        $checked = ImportRowValidator::validate($spec, $rows);
-
-        $valid = $checked['valid'];
-        $errors = $checked['errors'];
-
-        foreach (ImportDuplicates::find($valid) as $rowNumber => $rowErrors) {
-            unset($valid[$rowNumber]);
-            $errors[$rowNumber] = $rowErrors;
-        }
-
-        ksort($errors);
-
-        if ($valid === [] || ($errors !== [] && $mode === 'strict')) {
-            throw new HttpException(
-                $valid === []
-                    ? 'هیچ ردیف معتبری در فایل وجود ندارد'
-                    : 'فایل دارای ردیف نامعتبر است؛ هیچ ردیفی ثبت نشد',
-                422,
-                $errors
-            );
-        }
-
-        $created = self::insertAll($spec['role'], $valid);
-
-        Response::success([
-            'total_rows' => count($rows),
-            'created' => $created,
-            'failed' => count($errors),
-            'errors' => (object) $errors,
-        ], $created . ' ' . $spec['label'] . ' ثبت شد', 201);
-    }
-
-    private static function mode(Request $request): string
-    {
-        $mode = $request->body()['mode'] ?? 'strict';
-
-        if (!is_string($mode) || !in_array($mode, self::MODES, true)) {
-            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
-                'mode' => 'مقدار mode باید strict یا partial باشد',
-            ]);
-        }
-
-        return $mode;
-    }
-
-    private static function insertAll(string $role, array $rows): int
-    {
-        $pdo = Database::connection();
-        $created = 0;
-
-        $pdo->beginTransaction();
-
-        try {
-            foreach ($rows as $data) {
-                Account::register($role, $data, self::HASH_COST);
-                $created++;
-            }
-
-            $pdo->commit();
-        } catch (Throwable $exception) {
-            if ($pdo->inTransaction()) {
-                $pdo->rollBack();
-            }
-
-            throw $exception;
-        }
-
-        return $created;
-    }
-}```


### `backend/InfoController.php`

```diff
--- OLD/backend/InfoController.php
+++ NEW/backend/InfoController.php
@@ -1,50 +0,0 @@
-<?php
-
-declare(strict_types=1);
-
-namespace Controllers;
-
-use Core\Database;
-use Core\Request;
-use Core\Response;
-use Helpers\Validator;
-use RuntimeException;
-
-final class InfoController
-{
-    public static function update(Request $request): void
-    {
-        $data = Validator::validate($request->body(), [
-            'about' => ['max:5000'],
-            'phone' => ['max:30'],
-            'email' => ['max:120', 'email'],
-            'address' => ['max:255'],
-        ]);
-
-        $pdo = Database::connection();
-
-        $infoId = $pdo->query('SELECT info_id FROM info ORDER BY info_id LIMIT 1')->fetchColumn();
-
-        if ($infoId === false) {
-            throw new RuntimeException('The info row is missing. Run: php database/seed.php');
-        }
-
-        $statement = $pdo->prepare(
-            'UPDATE info
-             SET about = :about, phone = :phone, email = :email, address = :address
-             WHERE info_id = :info_id'
-        );
-        $statement->execute([
-            'about' => $data['about'] ?? null,
-            'phone' => $data['phone'] ?? null,
-            'email' => $data['email'] ?? null,
-            'address' => $data['address'] ?? null,
-            'info_id' => $infoId,
-        ]);
-
-        $current = $pdo->prepare('SELECT about, phone, email, address FROM info WHERE info_id = :info_id');
-        $current->execute(['info_id' => $infoId]);
-
-        Response::success($current->fetch(), 'اطلاعات سایت ذخیره شد');
-    }
-}```


### `backend/LandingController.php`

```diff
--- OLD/backend/LandingController.php
+++ NEW/backend/LandingController.php
@@ -1,43 +0,0 @@
-<?php
-
-declare(strict_types=1);
-
-namespace Controllers;
-
-use Core\Database;
-use Core\Response;
-
-final class LandingController
-{
-    public static function show(): void
-    {
-        $pdo = Database::connection();
-
-        $info = $pdo
-            ->query('SELECT about, phone, email, address FROM info ORDER BY info_id LIMIT 1')
-            ->fetch();
-
-        $slides = $pdo
-            ->query('SELECT slide_id, title, description, img_url FROM slide_shows ORDER BY slide_id')
-            ->fetchAll();
-
-        $contents = $pdo
-            ->query(
-                'SELECT content_id, title, description, img_url, created_at
-                 FROM new_content
-                    ORDER BY created_at DESC, content_id DESC
-                 LIMIT 20'
-            );
-
-                    $professors = $pdo
-            ->query('SELECT professor_id, name, skill, about, img_url FROM professors ORDER BY professor_id')
-            ->fetchAll();
-
-                Response::success([
-            'info' => $info === false ? null : $info,
-            'slides' => $slides,
-            'contents' => $contents,
-            'professors' => $professors,
-        ], 'اطلاعات صفحه‌ی اصلی');
-    }
-}```


### `backend/LocationController.php`

```diff
--- OLD/backend/LocationController.php
+++ NEW/backend/LocationController.php
@@ -1,112 +0,0 @@
-<?php
-
-declare(strict_types=1);
-
-namespace Controllers;
-
-use Core\HttpException;
-use Core\Request;
-use Core\Response;
-use Helpers\Validator;
-use Models\ClassLocation;
-use PDOException;
-
-final class LocationController
-{
-    private const RULES = [
-        'location' => ['required', 'max:100'],
-    ];
-
-    public static function index(): void
-    {
-        $items = ClassLocation::all();
-
-        Response::success(['items' => $items, 'total' => count($items)], 'لیست مکان‌ها');
-    }
-
-    public static function store(Request $request): void
-    {
-        $data = Validator::validate($request->body(), self::RULES);
-        $location = (string) $data['location'];
-
-        if (ClassLocation::nameExists($location, 0)) {
-            throw self::duplicate();
-        }
-
-        try {
-            $id = ClassLocation::create($location);
-        } catch (PDOException $exception) {
-            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
-                throw self::duplicate();
-            }
-
-            throw $exception;
-        }
-
-        Response::success(ClassLocation::find($id), 'مکان با موفقیت ثبت شد', 201);
-    }
-
-    public static function update(Request $request, string $id): void
-    {
-        $locationId = Validator::id($id);
-        self::findOrFail($locationId);
-
-        $data = Validator::validate($request->body(), self::RULES);
-        $location = (string) $data['location'];
-
-        if (ClassLocation::nameExists($location, $locationId)) {
-            throw self::duplicate();
-        }
-
-        try {
-            ClassLocation::update($locationId, $location);
-        } catch (PDOException $exception) {
-            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
-                throw self::duplicate();
-            }
-
-            throw $exception;
-        }
-
-        Response::success(self::findOrFail($locationId), 'مکان ویرایش شد');
-    }
-
-    public static function destroy(Request $request, string $id): void
-    {
-        $locationId = Validator::id($id);
-        self::findOrFail($locationId);
-
-        if (ClassLocation::classCount($locationId) > 0) {
-            throw self::inUse();
-        }
-
-        try {
-            ClassLocation::delete($locationId);
-        } catch (PDOException $exception) {
-            if ((int) ($exception->errorInfo[1] ?? 0) === 1451) {
-                throw self::inUse();
-            }
-
-            throw $exception;
-        }
-
-        Response::success(null, 'مکان حذف شد');
-    }
-
-    private static function findOrFail(int $id): array
-    {
-        return ClassLocation::find($id) ?? throw new HttpException('مکان یافت نشد', 404);
-    }
-
-    private static function duplicate(): HttpException
-    {
-        return new HttpException('این مکان قبلاً ثبت شده است', 409, [
-            'location' => 'این نام قبلاً ثبت شده است',
-        ]);
-    }
-
-    private static function inUse(): HttpException
-    {
-        return new HttpException('این مکان برای کلاس‌ها استفاده شده است', 409);
-    }
-}```


### `backend/ProfessorController.php`

```diff
--- OLD/backend/ProfessorController.php
+++ NEW/backend/ProfessorController.php
@@ -1,123 +0,0 @@
-<?php
-
-declare(strict_types=1);
-
-namespace Controllers;
-
-use Core\Database;
-use Core\HttpException;
-use Core\Request;
-use Core\Response;
-use Helpers\Upload;
-use Helpers\Validator;
-use Throwable;
-
-final class ProfessorController
-{
-    private const RULES = [
-        'name' => ['required', 'max:100'],
-        'skill' => ['max:100'],
-        'about' => ['max:5000'],
-    ];
-
-    public static function index(): void
-    {
-        $items = Database::connection()
-            ->query('SELECT professor_id, name, skill, about, img_url FROM professors ORDER BY professor_id')
-            ->fetchAll();
-
-        Response::success(['items' => $items, 'total' => count($items)], 'لیست اساتید');
-    }
-
-    public static function store(Request $request): void
-    {
-        $data = Validator::validate($request->body(), self::RULES);
-
-        $file = $request->file('image');
-        $path = Upload::hasFile($file) ? Upload::image($file, 'professors') : null;
-        $pdo = Database::connection();
-
-        try {
-            $statement = $pdo->prepare(
-                'INSERT INTO professors (name, skill, about, img_url)
-                 VALUES (:name, :skill, :about, :img_url)'
-            );
-            $statement->execute([
-                'name' => $data['name'],
-                'skill' => $data['skill'] ?? null,
-                'about' => $data['about'] ?? null,
-                'img_url' => $path,
-            ]);
-        } catch (Throwable $exception) {
-            Upload::delete($path);
-
-            throw $exception;
-        }
-
-        Response::success(self::find((int) $pdo->lastInsertId()), 'استاد با موفقیت اضافه شد', 201);
-    }
-
-    public static function update(Request $request, string $id): void
-    {
-        $professorId = Validator::id($id);
-        $professor = self::find($professorId);
-
-        $data = Validator::validate($request->body(), self::RULES);
-
-        $file = $request->file('image');
-        $newPath = Upload::hasFile($file) ? Upload::image($file, 'professors') : null;
-
-        try {
-            $statement = Database::connection()->prepare(
-                'UPDATE professors
-                 SET name = :name, skill = :skill, about = :about, img_url = :img_url
-                 WHERE professor_id = :professor_id'
-            );
-            $statement->execute([
-                'name' => $data['name'],
-                'skill' => $data['skill'] ?? null,
-                'about' => $data['about'] ?? null,
-                'img_url' => $newPath ?? $professor['img_url'],
-                'professor_id' => $professorId,
-            ]);
-        } catch (Throwable $exception) {
-            Upload::delete($newPath);
-
-            throw $exception;
-        }
-
-        if ($newPath !== null) {
-            Upload::delete($professor['img_url']);
-        }
-
-        Response::success(self::find($professorId), 'استاد با موفقیت ویرایش شد');
-    }
-
-    public static function destroy(Request $request, string $id): void
-    {
-        $professorId = Validator::id($id);
-        $professor = self::find($professorId);
-
-        $statement = Database::connection()->prepare('DELETE FROM professors WHERE professor_id = :professor_id');
-        $statement->execute(['professor_id' => $professorId]);
-
-        Upload::delete($professor['img_url']);
-
-        Response::success(null, 'استاد حذف شد');
-    }
-
-    private static function find(int $id): array
-    {
-        $statement = Database::connection()->prepare(
-            'SELECT professor_id, name, skill, about, img_url FROM professors WHERE professor_id = :professor_id'
-        );
-        $statement->execute(['professor_id' => $id]);
-        $professor = $statement->fetch();
-
-        if ($professor === false) {
-            throw new HttpException('استاد یافت نشد', 404);
-        }
-
-        return $professor;
-    }
-}```


### `backend/ScheduleController.php`

```diff
--- OLD/backend/ScheduleController.php
+++ NEW/backend/ScheduleController.php
@@ -1,45 +0,0 @@
-<?php
-
-declare(strict_types=1);
-
-namespace Controllers;
-
-use Core\Request;
-use Core\Response;
-use Helpers\Schedule;
-use Models\Timetable;
-
-final class ScheduleController
-{
-    public static function student(Request $request): void
-    {
-        $date = Schedule::dateFilter($request);
-        $rows = Timetable::forStudent((int) $request->user['user_id'], $date);
-
-        Response::success([
-            'date' => $date,
-            'days' => Schedule::groupByDay($rows),
-        ], 'برنامه‌ی هفتگی من');
-    }
-
-        public static function teacher(Request $request): void
-    {
-        $date = Schedule::dateFilter($request);
-        $rows = Timetable::forTeacher((int) $request->user['user_id'], $date);
-
-        Response::success([
-            'date' => $date,
-            'days' => Schedule::groupByDay($rows),
-        ], 'برنامه‌ی هفتگی من');
-    }
-
-        public static function admin(Request $request): void
-    {
-        $date = Schedule::dateFilter($request);
-
-        Response::success([
-            'date' => $date,
-            'days' => Schedule::groupByDay(Timetable::forAll($date)),
-        ], 'برنامه‌ی هفتگی آموزشگاه');
-    }
-}```


### `backend/SlideController.php`

```diff
--- OLD/backend/SlideController.php
+++ NEW/backend/SlideController.php
@@ -1,128 +0,0 @@
-<?php
-
-declare(strict_types=1);
-
-namespace Controllers;
-
-use Core\Database;
-use Core\HttpException;
-use Core\Request;
-use Core\Response;
-use Helpers\Upload;
-use Helpers\Validator;
-use Throwable;
-
-final class SlideController
-{
-    public static function index(): void
-    {
-        $slides = Database::connection()
-            ->query('SELECT slide_id, title, description, img_url FROM slide_shows ORDER BY slide_id')
-            ->fetchAll();
-
-        Response::success($slides, 'لیست اسلایدها');
-    }
-
-    public static function store(Request $request): void
-    {
-        $data = Validator::validate($request->body(), [
-            'title' => ['required', 'max:150'],
-            'description' => ['max:1000'],
-        ]);
-
-        $file = $request->file('image');
-
-        if (!Upload::hasFile($file)) {
-            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
-                'image' => 'تصویر اسلاید الزامی است',
-            ]);
-        }
-
-        $path = Upload::image($file, 'slides');
-        $pdo = Database::connection();
-
-        try {
-            $statement = $pdo->prepare(
-                'INSERT INTO slide_shows (title, description, img_url)
-                 VALUES (:title, :description, :img_url)'
-            );
-            $statement->execute([
-                'title' => $data['title'],
-                'description' => $data['description'] ?? null,
-                'img_url' => $path,
-            ]);
-        } catch (Throwable $exception) {
-            Upload::delete($path);
-
-            throw $exception;
-        }
-
-        Response::success(self::find((int) $pdo->lastInsertId()), 'اسلاید با موفقیت اضافه شد', 201);
-    }
-
-    public static function update(Request $request, string $id): void
-    {
-        $slideId = Validator::id($id);
-        $slide = self::find($slideId);
-
-        $data = Validator::validate($request->body(), [
-            'title' => ['required', 'max:150'],
-            'description' => ['max:1000'],
-        ]);
-
-        $file = $request->file('image');
-        $newPath = Upload::hasFile($file) ? Upload::image($file, 'slides') : null;
-
-        try {
-            $statement = Database::connection()->prepare(
-                'UPDATE slide_shows
-                 SET title = :title, description = :description, img_url = :img_url
-                 WHERE slide_id = :slide_id'
-            );
-            $statement->execute([
-                'title' => $data['title'],
-                'description' => $data['description'] ?? null,
-                'img_url' => $newPath ?? $slide['img_url'],
-                'slide_id' => $slideId,
-            ]);
-        } catch (Throwable $exception) {
-            Upload::delete($newPath);
-
-            throw $exception;
-        }
-
-        if ($newPath !== null) {
-            Upload::delete($slide['img_url']);
-        }
-
-        Response::success(self::find($slideId), 'اسلاید با موفقیت ویرایش شد');
-    }
-
-    public static function destroy(Request $request, string $id): void
-    {
-        $slideId = Validator::id($id);
-        $slide = self::find($slideId);
-
-        $statement = Database::connection()->prepare('DELETE FROM slide_shows WHERE slide_id = :slide_id');
-        $statement->execute(['slide_id' => $slideId]);
-
-        Upload::delete($slide['img_url']);
-
-        Response::success(null, 'اسلاید حذف شد');
-    }
-
-    private static function find(int $id): array
-    {
-        $statement = Database::connection()->prepare(
-            'SELECT slide_id, title, description, img_url FROM slide_shows WHERE slide_id = :slide_id'
-        );
-        $statement->execute(['slide_id' => $id]);
-        $slide = $statement->fetch();
-
-        if ($slide === false) {
-            throw new HttpException('اسلاید یافت نشد', 404);
-        }
-
-        return $slide;
-    }
-}```


### `backend/StudentController.php`

```diff
--- OLD/backend/StudentController.php
+++ NEW/backend/StudentController.php
@@ -1,116 +0,0 @@
-<?php
-
-declare(strict_types=1);
-
-namespace Controllers;
-
-use Core\HttpException;
-use Core\Request;
-use Core\Response;
-use Helpers\Account;
-use Helpers\Pagination;
-use Helpers\Schedule;
-use Helpers\Validator;
-use Models\User;
-use Models\Timetable;
-use Helpers\Rules;
-
-final class StudentController
-{
-    private const ROLE = 'student';
-
-    private const SEARCH_COLUMNS = ['fullname', 'national_code', 'phone'];
-
-    public static function index(Request $request): void
-    {
-        $page = Pagination::fromRequest($request);
-
-        $search = $request->query('search');
-        $search = is_string($search) ? mb_substr(trim($search), 0, 100, 'UTF-8') : '';
-
-        $result = User::paginate(self::ROLE, $search, self::SEARCH_COLUMNS, $page['per_page'], $page['offset']);
-
-        Response::success([
-            'items' => $result['items'],
-            'total' => $result['total'],
-            'page' => $page['page'],
-            'per_page' => $page['per_page'],
-        ], 'لیست زبان‌آموزها');
-    }
-
-        public static function store(Request $request): void
-    {
-        $data = Validator::validate($request->body(), Rules::STUDENT_STORE);
-
-        $nationalCode = (string) $data['national_code'];
-
-        Account::assertAvailable($nationalCode);
-
-        $id = Account::register(self::ROLE, [
-            'national_code' => $nationalCode,
-            'fullname' => $data['fullname'],
-            'phone' => $data['phone'],
-            'address' => $data['address'] ?? null,
-        ]);
-
-        Response::success(User::find($id, self::ROLE), 'زبان‌آموز با موفقیت ثبت شد', 201);
-    }
-
-        public static function update(Request $request, string $id): void
-    {
-        $studentId = Validator::id($id);
-        self::findOrFail($studentId);
-
-        $data = Validator::validate($request->body(), [
-            'fullname' => ['required', 'max:100'],
-            'phone' => ['required', 'mobile'],
-            'address' => ['max:255'],
-        ]);
-
-        User::update($studentId, self::ROLE, [
-            'fullname' => $data['fullname'],
-            'phone' => $data['phone'],
-            'address' => $data['address'] ?? null,
-        ]);
-
-        Response::success(self::findOrFail($studentId), 'اطلاعات زبان‌آموز ویرایش شد');
-    }
-
-    public static function destroy(Request $request, string $id): void
-    {
-        $studentId = Validator::id($id);
-        self::findOrFail($studentId);
-
-        User::delete($studentId, self::ROLE);
-
-        Response::success(null, 'زبان‌آموز حذف شد');
-    }
-
-    private static function findOrFail(int $id): array
-    {
-        return User::find($id, self::ROLE) ?? throw new HttpException('زبان‌آموز یافت نشد', 404);
-    }
-
-        public static function resetPassword(Request $request, string $id): void
-    {
-        $studentId = Validator::id($id);
-        $student = self::findOrFail($studentId);
-
-        Account::resetPassword($student, self::ROLE);
-
-        Response::success(null, 'رمز زبان‌آموز به کدملی او بازنشانی شد');
-    }
-
-        public static function schedule(Request $request, string $id): void
-    {
-        $studentId = Validator::id($id);
-        $student = self::findOrFail($studentId);
-        $date = Schedule::dateFilter($request);
-
-        Response::success([
-            'student' => $student,
-            'date' => $date,
-            'days' => Schedule::groupByDay(Timetable::forStudent($studentId, $date)),
-        ], 'برنامه‌ی زبان‌آموز');
-    }
-}```


### `backend/TeacherController.php`

```diff
--- OLD/backend/TeacherController.php
+++ NEW/backend/TeacherController.php
@@ -1,170 +0,0 @@
-<?php
-
-declare(strict_types=1);
-
-namespace Controllers;
-
-use Core\Database;
-use Core\HttpException;
-use Core\Request;
-use Core\Response;
-use Helpers\Pagination;
-use Helpers\Schedule;
-use Helpers\Upload;
-use Helpers\Validator;
-use Models\User;
-use Models\Timetable;
-use PDOException;
-use Throwable;
-use Helpers\Account;
-use Helpers\Rules;
-
-final class TeacherController
-{
-    private const ROLE = 'teacher';
-
-    private const SEARCH_COLUMNS = ['fullname', 'national_code', 'skill'];
-
-    public static function index(Request $request): void
-    {
-        $page = Pagination::fromRequest($request);
-
-        $search = $request->query('search');
-        $search = is_string($search) ? mb_substr(trim($search), 0, 100, 'UTF-8') : '';
-
-        $result = User::paginate(self::ROLE, $search, self::SEARCH_COLUMNS, $page['per_page'], $page['offset']);
-
-        Response::success([
-            'items' => $result['items'],
-            'total' => $result['total'],
-            'page' => $page['page'],
-            'per_page' => $page['per_page'],
-        ], 'لیست مدرس‌ها');
-    }
-
-        public static function store(Request $request): void
-    {
-        $data = Validator::validate($request->body(), Rules::TEACHER_STORE);
-
-        $nationalCode = (string) $data['national_code'];
-
-        Account::assertAvailable($nationalCode);
-
-        $file = $request->file('image');
-        $path = Upload::hasFile($file) ? Upload::image($file, 'users') : null;
-
-        try {
-            $id = Account::register(self::ROLE, [
-                'national_code' => $nationalCode,
-                'fullname' => $data['fullname'],
-                'skill' => $data['skill'],
-                'img_url' => $path,
-            ]);
-        } catch (Throwable $exception) {
-            Upload::delete($path);
-
-            throw $exception;
-        }
-
-        Response::success(User::find($id, self::ROLE), 'مدرس با موفقیت ثبت شد', 201);
-    }
-
-
-        public static function update(Request $request, string $id): void
-    {
-        $teacherId = Validator::id($id);
-        $teacher = self::findOrFail($teacherId);
-
-        $data = Validator::validate($request->body(), [
-            'fullname' => ['required', 'max:100'],
-            'skill' => ['required', 'max:100'],
-        ]);
-
-        $file = $request->file('image');
-        $newPath = Upload::hasFile($file) ? Upload::image($file, 'users') : null;
-
-        try {
-            User::update($teacherId, self::ROLE, [
-                'fullname' => $data['fullname'],
-                'skill' => $data['skill'],
-                'img_url' => $newPath ?? $teacher['img_url'],
-            ]);
-        } catch (Throwable $exception) {
-            Upload::delete($newPath);
-
-            throw $exception;
-        }
-
-        if ($newPath !== null) {
-            Upload::delete($teacher['img_url']);
-        }
-
-        Response::success(self::findOrFail($teacherId), 'اطلاعات مدرس ویرایش شد');
-    }
-
-    public static function destroy(Request $request, string $id): void
-    {
-        $teacherId = Validator::id($id);
-        $teacher = self::findOrFail($teacherId);
-
-        if (self::hasClasses($teacherId)) {
-            throw self::hasClassesError();
-        }
-
-        try {
-            User::delete($teacherId, self::ROLE);
-        } catch (PDOException $exception) {
-            if ((int) ($exception->errorInfo[1] ?? 0) === 1451) {
-                throw self::hasClassesError();
-            }
-
-            throw $exception;
-        }
-
-        Upload::delete($teacher['img_url']);
-
-        Response::success(null, 'مدرس حذف شد');
-    }
-
-    private static function findOrFail(int $id): array
-    {
-        return User::find($id, self::ROLE) ?? throw new HttpException('مدرس یافت نشد', 404);
-    }
-
-    private static function hasClasses(int $teacherId): bool
-    {
-        $statement = Database::connection()->prepare('SELECT COUNT(*) FROM classes WHERE user_id = :user_id');
-        $statement->execute(['user_id' => $teacherId]);
-
-        return (int) $statement->fetchColumn() > 0;
-    }
-
-    private static function hasClassesError(): HttpException
-    {
-        return new HttpException('این مدرس کلاس فعال دارد', 409);
-    }
-
-        public static function resetPassword(Request $request, string $id): void
-    {
-        $teacherId = Validator::id($id);
-        $teacher = self::findOrFail($teacherId);
-
-        Account::resetPassword($teacher, self::ROLE);
-
-        Response::success(null, 'رمز مدرس به کدملی او بازنشانی شد');
-    }
-
-               public static function schedule(Request $request, string $id): void
-    {
-        $teacherId = Validator::id($id);
-        $teacher = self::findOrFail($teacherId);
-        $date = Schedule::dateFilter($request);
-
-        Response::success([
-            'teacher' => $teacher,
-            'date' => $date,
-            'days' => Schedule::groupByDay(Timetable::forTeacher($teacherId, $date)),
-        ], 'برنامه‌ی مدرس');
-    }
-
-}```


### `backend/TeacherPanelController.php`

```diff
--- OLD/backend/TeacherPanelController.php
+++ NEW/backend/TeacherPanelController.php
@@ -1,35 +0,0 @@
-<?php
-
-declare(strict_types=1);
-
-namespace Controllers;
-
-use Core\Request;
-use Core\Response;
-use Helpers\Pagination;
-use Models\Classroom;
-
-final class TeacherPanelController
-{
-    public static function students(Request $request): void
-    {
-        $page = Pagination::fromRequest($request);
-
-        $search = $request->query('search');
-        $search = is_string($search) ? mb_substr(trim($search), 0, 100, 'UTF-8') : '';
-
-        $result = Classroom::studentsOfTeacher(
-            (int) $request->user['user_id'],
-            $search,
-            $page['per_page'],
-            $page['offset']
-        );
-
-        Response::success([
-            'items' => $result['items'],
-            'total' => $result['total'],
-            'page' => $page['page'],
-            'per_page' => $page['per_page'],
-        ], 'زبان‌آموزان من');
-    }
-}```


### `composer.json`

```diff
--- OLD/composer.json
+++ NEW/composer.json
@@ -1,6 +0,0 @@
-{
-    "require": {
-        "firebase/php-jwt": "^7.2",
-        "phpoffice/phpspreadsheet": "^5.11"
-    }
-}
```


### `database/infinityfree-import.sql`

```diff
--- OLD/database/infinityfree-import.sql
+++ NEW/database/infinityfree-import.sql
@@ -0,0 +1,209 @@
+-- Combined Schema + Initial Seed for if0_42241358_kooch (InfinityFree / MySQL)
+-- EIM Database Schema (Compatible with InfinityFree / shared MySQL / MariaDB without CREATE DATABASE privilege)
+SET NAMES utf8mb4;
+
+-- 1. users
+CREATE TABLE IF NOT EXISTS users (
+    user_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
+    username VARCHAR(50) NOT NULL,
+    national_code CHAR(10) NULL,
+    password VARCHAR(255) NOT NULL,
+    fullname VARCHAR(100) NOT NULL,
+    phone VARCHAR(15) NULL,
+    address VARCHAR(255) NULL,
+    skill VARCHAR(100) NULL,
+    img_url VARCHAR(255) NULL,
+    role ENUM('admin', 'teacher', 'student') NOT NULL,
+    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
+    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
+    PRIMARY KEY (user_id),
+    UNIQUE KEY uq_users_username (username),
+    UNIQUE KEY uq_users_national_code (national_code),
+    KEY idx_users_role (role)
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
+
+-- 2. class_location (the place of a class, e.g. room 107)
+CREATE TABLE IF NOT EXISTS class_location (
+    l_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
+    location VARCHAR(100) NOT NULL,
+    PRIMARY KEY (l_id),
+    UNIQUE KEY uq_class_location_location (location)
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
+
+-- 3. classes (user_id is the teacher)
+CREATE TABLE IF NOT EXISTS classes (
+    class_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
+    title VARCHAR(150) NOT NULL,
+    class_num VARCHAR(20) NOT NULL,
+    sessions SMALLINT UNSIGNED NOT NULL,
+    s_date DATE NOT NULL,
+    e_date DATE NOT NULL,
+    user_id INT UNSIGNED NOT NULL,
+    l_id INT UNSIGNED NOT NULL,
+    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
+    PRIMARY KEY (class_id),
+    UNIQUE KEY uq_classes_number (class_num),
+    KEY idx_classes_user (user_id),
+    KEY idx_classes_location (l_id),
+    CONSTRAINT fk_classes_user FOREIGN KEY (user_id)
+        REFERENCES users (user_id)
+        ON DELETE RESTRICT
+        ON UPDATE CASCADE,
+    CONSTRAINT fk_classes_location FOREIGN KEY (l_id)
+        REFERENCES class_location (l_id)
+        ON DELETE RESTRICT
+        ON UPDATE CASCADE,
+    CONSTRAINT chk_classes_dates CHECK (e_date >= s_date)
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
+
+-- 4. class_student (user_id is the student)
+CREATE TABLE IF NOT EXISTS class_student (
+    c_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
+    class_id INT UNSIGNED NOT NULL,
+    user_id INT UNSIGNED NOT NULL,
+    PRIMARY KEY (c_id),
+    UNIQUE KEY uq_class_student (class_id, user_id),
+    KEY idx_class_student_user (user_id),
+    CONSTRAINT fk_class_student_class FOREIGN KEY (class_id)
+        REFERENCES classes (class_id)
+        ON DELETE CASCADE
+        ON UPDATE CASCADE,
+    CONSTRAINT fk_class_student_user FOREIGN KEY (user_id)
+        REFERENCES users (user_id)
+        ON DELETE CASCADE
+        ON UPDATE CASCADE
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
+
+-- 5. class_time (day: 0 = saturday ... 6 = friday)
+CREATE TABLE IF NOT EXISTS class_time (
+    t_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
+    class_id INT UNSIGNED NOT NULL,
+    day TINYINT UNSIGNED NOT NULL,
+    s_clock TIME NOT NULL,
+    e_clock TIME NOT NULL,
+    PRIMARY KEY (t_id),
+    KEY idx_class_time_class (class_id),
+    CONSTRAINT fk_class_time_class FOREIGN KEY (class_id)
+        REFERENCES classes (class_id)
+        ON DELETE CASCADE
+        ON UPDATE CASCADE,
+    CONSTRAINT chk_class_time_day CHECK (day BETWEEN 0 AND 6),
+    CONSTRAINT chk_class_time_range CHECK (e_clock > s_clock)
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
+
+-- 6. class_session (one row per session of a class)
+CREATE TABLE IF NOT EXISTS class_session (
+    session_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
+    class_id INT UNSIGNED NOT NULL,
+    session_num SMALLINT UNSIGNED NOT NULL,
+    status ENUM('scheduled', 'held', 'cancelled', 'postponed') NOT NULL DEFAULT 'scheduled',
+    `date` DATE NULL,
+    PRIMARY KEY (session_id),
+    UNIQUE KEY uq_class_session_num (class_id, session_num),
+    KEY idx_class_session_date (`date`),
+    CONSTRAINT fk_class_session_class FOREIGN KEY (class_id)
+        REFERENCES classes (class_id)
+        ON DELETE CASCADE
+        ON UPDATE CASCADE
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
+
+-- 7. landing page: info (single row, admin edits it)
+CREATE TABLE IF NOT EXISTS info (
+    info_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
+    about TEXT NULL,
+    phone VARCHAR(30) NULL,
+    email VARCHAR(120) NULL,
+    address VARCHAR(255) NULL,
+    PRIMARY KEY (info_id)
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
+
+-- 8. landing page: slide_shows
+CREATE TABLE IF NOT EXISTS slide_shows (
+    slide_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
+    title VARCHAR(150) NOT NULL,
+    description TEXT NULL,
+    alt_text VARCHAR(200) NULL,
+    badge VARCHAR(80) NULL,
+    img_url VARCHAR(255) NULL,
+    is_active TINYINT(1) NOT NULL DEFAULT 1,
+    PRIMARY KEY (slide_id)
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
+
+-- 9. landing page: new_content
+CREATE TABLE IF NOT EXISTS new_content (
+    content_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
+    slug VARCHAR(160) NULL,
+    title VARCHAR(150) NOT NULL,
+    category VARCHAR(100) NULL DEFAULT 'عمومی',
+    excerpt TEXT NULL,
+    excerpt_mode ENUM('auto', 'manual') NOT NULL DEFAULT 'auto',
+    description MEDIUMTEXT NULL,
+    body_json MEDIUMTEXT NULL,
+    keywords VARCHAR(500) NULL,
+    img_url VARCHAR(255) NULL,
+    image_alt VARCHAR(200) NULL,
+    read_time_minutes SMALLINT UNSIGNED NULL,
+    is_published TINYINT(1) NOT NULL DEFAULT 1,
+    published_at DATETIME NULL,
+    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
+    PRIMARY KEY (content_id),
+    KEY idx_new_content_slug (slug),
+    KEY idx_new_content_published (is_published, created_at)
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
+
+-- 10. landing page: professors
+CREATE TABLE IF NOT EXISTS professors (
+    professor_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
+    teacher_id INT UNSIGNED NULL,
+    name VARCHAR(100) NOT NULL,
+    skill VARCHAR(100) NULL,
+    about TEXT NULL,
+    img_url VARCHAR(255) NULL,
+    is_active TINYINT(1) NOT NULL DEFAULT 1,
+    PRIMARY KEY (professor_id)
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
+
+-- 11. landing page: statistics (e.g. number of students, years of experience)
+CREATE TABLE IF NOT EXISTS statistics (
+    statistic_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
+    title VARCHAR(150) NOT NULL,
+    value VARCHAR(100) NOT NULL,
+    PRIMARY KEY (statistic_id)
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
+
+-- Initial Seed Data (Admin + Landing Page Defaults)
+SET NAMES utf8mb4;
+
+-- 1. Default Admin Account (username: admin, password: NewPass123)
+INSERT INTO users (username, password, fullname, role)
+SELECT 'admin', '$2y$10$C9jNCZgmA7fI97eIPYllReYWBSlu.ErGRknmzzX3g74pIeyB9LDou', 'مدیر سیستم', 'admin'
+FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'admin');
+
+-- 2. Landing Info
+INSERT INTO info (about, phone, email, address)
+SELECT 'آموزشگاه زبان کوچ با بهره‌گیری از مدیران و مربیان تعلیم‌دیده و به‌روز در امر یادگیری زبان و برخورداری از امکانات مدرن در محیطی شاد و استاندارد، مسیر یادگیری اصولی و پایدار زبان انگلیسی و دیگر زبان‌ها را در قالب کلاس‌های حضوری، آنلاین و تلفنی با بالاترین کیفیت و کمترین هزینه فراهم نموده است.', '034-34275171', 'koochacademy4@gmail.com', 'رفسنجان، ابتدای بلوار طالقانی، خیابان فرشته'
+FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM info);
+
+-- 3. Landing Statistics
+INSERT INTO statistics (title, value) SELECT 'استاد برجسته', '+۱۰' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM statistics WHERE title = 'استاد برجسته');
+INSERT INTO statistics (title, value) SELECT 'زبان‌آموز فعال', '+۲۰۰' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM statistics WHERE title = 'زبان‌آموز فعال');
+INSERT INTO statistics (title, value) SELECT 'دپارتمان زبان', '+۵' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM statistics WHERE title = 'دپارتمان زبان');
+INSERT INTO statistics (title, value) SELECT 'رضایت آموزشی', '٪۱۰۰' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM statistics WHERE title = 'رضایت آموزشی');
+
+-- 4. Landing Slides
+INSERT INTO slide_shows (title, description, img_url) SELECT 'کلاس‌های مجهز به نمایشگرهای لمسی و ارگونومیک', 'محیطی استاندارد با نور طبیعی، چیدمان مشارکتی و تجهیزات چندرسانه‌ای جهت یادگیری پویا', '/uploads/slides/slide-classroom.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM slide_shows WHERE title = 'کلاس‌های مجهز به نمایشگرهای لمسی و ارگونومیک');
+INSERT INTO slide_shows (title, description, img_url) SELECT 'لابراتوار دیجیتال و استودیو تقویت لیسنینگ و اسپیکینگ', 'ایستگاه‌های صوتی پیشرفته همراه با هدست‌های حرفه‌ای جهت ضبط و ارزیابی لهجه و تلفظ', '/uploads/slides/slide-language-lab.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM slide_shows WHERE title = 'لابراتوار دیجیتال و استودیو تقویت لیسنینگ و اسپیکینگ');
+INSERT INTO slide_shows (title, description, img_url) SELECT 'کتابخانه جامع و سالن مطالعه آرام', 'دسترسی به بیش از ۱۰۰۰ عنوان کتاب داستان، مراجع آیلتس و مجلات بین‌المللی زبان', '/uploads/slides/slide-library.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM slide_shows WHERE title = 'کتابخانه جامع و سالن مطالعه آرام');
+INSERT INTO slide_shows (title, description, img_url) SELECT 'لانژ تعاملی و کافه زبان برای تمرین مکالمه آزاد', 'فضایی صمیمی برای گفتگو با اساتید و سایر زبان‌آموزان به همراه بازی‌های آموزشی گروهی', '/uploads/slides/slide-lounge.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM slide_shows WHERE title = 'لانژ تعاملی و کافه زبان برای تمرین مکالمه آزاد');
+
+-- 5. Landing Articles
+INSERT INTO new_content (slug, title, category, excerpt, description, keywords, img_url, image_alt, read_time_minutes, is_published, published_at, created_at) SELECT 'why-learn-english', 'ضرورت یادگیری زبان انگلیسی در دنیای معاصر و آینده شغلی', 'عمومی', 'در عصر تحولات شتابان فناوری و ارتباطات بین‌المللی، تسلط بر زبان انگلیسی دیگر یک امتیاز اختیاری نیست...', 'در عصر تحولات شتابان فناوری و ارتباطات بین‌المللی، تسلط بر زبان انگلیسی دیگر یک امتیاز اختیاری نیست، بلکه یک ضرورت قطعی برای رشد شغلی و تحصیلی محسوب می‌شود...', 'یادگیری زبان انگلیسی,آموزش زبان,مکالمه انگلیسی,آینده شغلی', '/uploads/contents/article-speaking.webp', 'ضرورت یادگیری زبان انگلیسی در دنیای معاصر و آینده شغلی', 3, 1, '2026-10-26 09:00:00', '2026-10-26 09:00:00' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM new_content WHERE title = 'ضرورت یادگیری زبان انگلیسی در دنیای معاصر و آینده شغلی');
+INSERT INTO new_content (slug, title, category, excerpt, description, keywords, img_url, image_alt, read_time_minutes, is_published, published_at, created_at) SELECT 'kids-english-teaching', 'بهترین روش‌های آموزش زبان انگلیسی به کودکان و نوجوانان', 'کودک و نوجوان', 'آموزش به کودکان نیازمند رویکردهای بازی‌محور، داستان‌سرایی و ایجاد انگیزه درونی است...', 'آموزش به کودکان نیازمند رویکردهای بازی‌محور، داستان‌سرایی و ایجاد انگیزه درونی است تا فرآیند یادگیری بدون اضطراب و با بالاترین ماندگاری در ذهن ثبت شود...', 'آموزش زبان کودکان,زبان انگلیسی نوجوانان,آموزش بازی محور', '/uploads/contents/article-kids.webp', 'بهترین روش‌های آموزش زبان انگلیسی به کودکان و نوجوانان', 4, 1, '2026-10-23 09:00:00', '2026-10-23 09:00:00' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM new_content WHERE title = 'بهترین روش‌های آموزش زبان انگلیسی به کودکان و نوجوانان');
+INSERT INTO new_content (slug, title, category, excerpt, description, keywords, img_url, image_alt, read_time_minutes, is_published, published_at, created_at) SELECT 'schools-vs-institutes', 'مشکلات آموزش زبان در مدارس + ۸ عامل برتری آموزشگاه‌های تخصصی', 'آموزشی', 'بررسی چالش‌های ساختاری آموزش زبان در مدارس و عواملی که باعث برتری متدهای تخصصی آموزشگاه کوچ شده است...', 'بررسی چالش‌های ساختاری آموزش زبان در مدارس و عواملی که باعث شده متدهای تخصصی آموزشگاه‌های زبان مانند کوچ، به نتایج سریع‌تر و مکالمه روان‌تر منجر شوند...', 'آموزشگاه زبان کوچ,تفاوت مدرسه و آموزشگاه,تقویت مکالمه', '/uploads/contents/article-schools.webp', 'مشکلات آموزش زبان در مدارس + ۸ عامل برتری آموزشگاه‌های تخصصی', 5, 1, '2026-10-19 09:00:00', '2026-10-19 09:00:00' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM new_content WHERE title = 'مشکلات آموزش زبان در مدارس + ۸ عامل برتری آموزشگاه‌های تخصصی');
+INSERT INTO new_content (slug, title, category, excerpt, description, keywords, img_url, image_alt, read_time_minutes, is_published, published_at, created_at) SELECT 'phone-speaking-techniques', 'تکنیک‌های طلایی تقویت مکالمه تلفنی و مهارت اسپیکینگ در کمترین زمان', 'مکالمه', 'چگونه روزانه فقط با ۳۰ دقیقه مکالمه هدفمند تلفنی با استاد، ترس از صحبت کردن به انگلیسی را کنار بگذاریم...', 'چگونه روزانه فقط با ۳۰ دقیقه مکالمه هدفمند تلفنی با استاد، ترس از صحبت کردن به زبان انگلیسی را کنار بگذاریم و روان و با اعتماد به نفس صحبت کنیم...', 'مکالمه تلفنی,اسپیکینگ انگلیسی,تقویت مکالمه', '/uploads/contents/article-phone.webp', 'تکنیک‌های طلایی تقویت مکالمه تلفنی و مهارت اسپیکینگ در کمترین زمان', 4, 1, '2026-10-12 09:00:00', '2026-10-12 09:00:00' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM new_content WHERE title = 'تکنیک‌های طلایی تقویت مکالمه تلفنی و مهارت اسپیکینگ در کمترین زمان');
+
+-- 6. Landing Professors
+INSERT INTO professors (name, skill, about, img_url) SELECT 'دکتر فاطمه مژدگانی', 'دکتری زبان‌شناسی و سوپروایزر علمی', 'بیش از ۱۲ سال سابقه تدریس دوره‌های پیشرفته IELTS و تافل، مؤلف منابع تخصصی گرامر و مکالمه کاربردی بزرگسالان.', '/uploads/professors/teacher-mojdegani.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM professors WHERE name = 'دکتر فاطمه مژدگانی');
+INSERT INTO professors (name, skill, about, img_url) SELECT 'دکتر افسانه محمدی', 'دکتری آموزش زبان انگلیسی', 'متخصص متدهای نوین تدریس مکالمه، طراح سیستم آموزش تلفنی کوچ و پژوهشگر روان‌شناسی یادگیری زبان‌های خارجی.', '/uploads/professors/teacher-mohamadi.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM professors WHERE name = 'دکتر افسانه محمدی');
+INSERT INTO professors (name, skill, about, img_url) SELECT 'استاد رضا حسینی', 'کارشناس ارشد آموزش زبان انگلیسی', 'مدرس دوره‌های فشرده نوجوانان و مکالمه تجاری، دارای مدرک بین‌المللی CELTA از دانشگاه کمبریج با ۹ سال تجربه.', '/uploads/professors/teacher-hosseini.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM professors WHERE name = 'استاد رضا حسینی');
+INSERT INTO professors (name, skill, about, img_url) SELECT 'استاد سارا رادمنش', 'متخصص آموزش کودک و نوجوان', 'مبتکر شیوه‌های یادگیری تعاملی از طریق بازی و موسیقی، مجری ورکشاپ‌های تخصصی تربیت مدرس کودک (TTC).', '/uploads/professors/teacher-radmanesh.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM professors WHERE name = 'استاد سارا رادمنش');
```


### `database/landing-defaults.json`

```diff
--- OLD/database/landing-defaults.json
+++ NEW/database/landing-defaults.json
@@ -28,7 +28,7 @@
     "slides": [
       {
         "id": "classroom",
-        "image": "/mock-api/images/slide-classroom.webp",
+        "image": "/uploads/slides/slide-classroom.webp",
         "alt": "کلاس هوشمند آموزشگاه کوچ",
         "badge": "کلاس‌های هوشمند",
         "title": "کلاس‌های مجهز به نمایشگرهای لمسی و ارگونومیک",
@@ -36,7 +36,7 @@
       },
       {
         "id": "language-lab",
-        "image": "/mock-api/images/slide-language-lab.webp",
+        "image": "/uploads/slides/slide-language-lab.webp",
         "alt": "لابراتوار زبان آموزشگاه کوچ",
         "badge": "لابراتوار تخصصی",
         "title": "لابراتوار دیجیتال و استودیو تقویت لیسنینگ و اسپیکینگ",
@@ -44,7 +44,7 @@
       },
       {
         "id": "library",
-        "image": "/mock-api/images/slide-library.webp",
+        "image": "/uploads/slides/slide-library.webp",
         "alt": "کتابخانه آموزشگاه زبان کوچ",
         "badge": "کتابخانه و منابع اختصاصی",
         "title": "کتابخانه جامع و سالن مطالعه آرام",
@@ -52,7 +52,7 @@
       },
       {
         "id": "lounge",
-        "image": "/mock-api/images/slide-lounge.webp",
+        "image": "/uploads/slides/slide-lounge.webp",
         "alt": "لانژ گفتگوی آزاد کوچ",
         "badge": "بحث آزاد (Free Discussion)",
         "title": "لانژ تعاملی و کافه زبان برای تمرین مکالمه آزاد",
@@ -69,7 +69,7 @@
         "category": "مهارت‌های پایه",
         "publishedAt": "2026-10-26T09:00:00Z",
         "readTimeMinutes": 5,
-        "image": "/mock-api/images/article-speaking.webp",
+        "image": "/uploads/contents/article-speaking.webp",
         "imageAlt": "ضرورت یادگیری زبان انگلیسی",
         "excerpt": "در عصر تحولات شتابان فناوری و ارتباطات بین‌المللی، تسلط بر زبان انگلیسی دیگر یک امتیاز اختیاری نیست، بلکه یک ضرورت قطعی برای رشد شغلی و تحصیلی محسوب می‌شود..."
       },
@@ -80,7 +80,7 @@
         "category": "کودک و نوجوان",
         "publishedAt": "2026-10-23T09:00:00Z",
         "readTimeMinutes": 7,
-        "image": "/mock-api/images/article-kids.webp",
+        "image": "/uploads/contents/article-kids.webp",
         "imageAlt": "آموزش زبان به کودکان",
         "excerpt": "آموزش به کودکان نیازمند رویکردهای بازی‌محور، داستان‌سرایی و ایجاد انگیزه درونی است تا فرآیند یادگیری بدون اضطراب و با بالاترین ماندگاری در ذهن ثبت شود..."
       },
@@ -91,7 +91,7 @@
         "category": "تحلیل آموزشی",
         "publishedAt": "2026-10-19T09:00:00Z",
         "readTimeMinutes": 6,
-        "image": "/mock-api/images/article-schools.webp",
+        "image": "/uploads/contents/article-schools.webp",
         "imageAlt": "مقایسه آموزش مدارس با موسسات",
         "excerpt": "بررسی چالش‌های ساختاری آموزش زبان در مدارس و عواملی که باعث شده متدهای تخصصی آموزشگاه‌های زبان مانند کوچ، به نتایج سریع‌تر و مکالمه روان‌تر منجر شوند..."
       },
@@ -102,7 +102,7 @@
         "category": "مکالمه کاربردی",
         "publishedAt": "2026-10-12T09:00:00Z",
         "readTimeMinutes": 4,
-        "image": "/mock-api/images/article-phone.webp",
+        "image": "/uploads/contents/article-phone.webp",
         "imageAlt": "تکنیک‌های تقویت مکالمه",
         "excerpt": "چگونه روزانه فقط با ۳۰ دقیقه مکالمه هدفمند تلفنی با استاد، ترس از صحبت کردن به زبان انگلیسی را کنار بگذاریم و روان و با اعتماد به نفس صحبت کنیم..."
       }
@@ -115,28 +115,28 @@
         "name": "دکتر فاطمه مژدگانی",
         "role": "دکتری زبان‌شناسی و سوپروایزر علمی",
         "bio": "بیش از ۱۲ سال سابقه تدریس دوره‌های پیشرفته IELTS و تافل، مؤلف منابع تخصصی گرامر و مکالمه کاربردی بزرگسالان.",
-        "image": "/mock-api/images/teacher-mojdegani.webp"
+        "image": "/uploads/professors/teacher-mojdegani.webp"
       },
       {
         "id": "mohamadi",
         "name": "دکتر افسانه محمدی",
         "role": "دکتری آموزش زبان انگلیسی",
         "bio": "متخصص متدهای نوین تدریس مکالمه، طراح سیستم آموزش تلفنی کوچ و پژوهشگر روان‌شناسی یادگیری زبان‌های خارجی.",
-        "image": "/mock-api/images/teacher-mohamadi.webp"
+        "image": "/uploads/professors/teacher-mohamadi.webp"
       },
       {
         "id": "hosseini",
         "name": "استاد رضا حسینی",
         "role": "کارشناس ارشد آموزش زبان انگلیسی",
         "bio": "مدرس دوره‌های فشرده نوجوانان و مکالمه تجاری، دارای مدرک بین‌المللی CELTA از دانشگاه کمبریج با ۹ سال تجربه.",
-        "image": "/mock-api/images/teacher-hosseini.webp"
+        "image": "/uploads/professors/teacher-hosseini.webp"
       },
       {
         "id": "radmanesh",
         "name": "استاد سارا رادمنش",
         "role": "متخصص آموزش کودک و نوجوان",
         "bio": "مبتکر شیوه‌های یادگیری تعاملی از طریق بازی و موسیقی، مجری ورکشاپ‌های تخصصی تربیت مدرس کودک (TTC).",
-        "image": "/mock-api/images/teacher-radmanesh.webp"
+        "image": "/uploads/professors/teacher-radmanesh.webp"
       }
     ]
   },
```


### `database/migration-sync-fields.sql`

```diff
--- OLD/database/migration-sync-fields.sql
+++ NEW/database/migration-sync-fields.sql
@@ -0,0 +1,26 @@
+-- Migration for existing InfinityFree / MySQL databases (run once in phpMyAdmin SQL tab)
+SET NAMES utf8mb4;
+
+ALTER TABLE slide_shows
+    ADD COLUMN alt_text VARCHAR(200) NULL AFTER description,
+    ADD COLUMN badge VARCHAR(80) NULL AFTER alt_text,
+    ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER img_url;
+
+ALTER TABLE new_content
+    ADD COLUMN slug VARCHAR(160) NULL AFTER content_id,
+    ADD COLUMN category VARCHAR(100) NULL DEFAULT 'عمومی' AFTER title,
+    ADD COLUMN excerpt TEXT NULL AFTER category,
+    ADD COLUMN excerpt_mode ENUM('auto', 'manual') NOT NULL DEFAULT 'auto' AFTER excerpt,
+    MODIFY COLUMN description MEDIUMTEXT NULL,
+    ADD COLUMN body_json MEDIUMTEXT NULL AFTER description,
+    ADD COLUMN keywords VARCHAR(500) NULL AFTER body_json,
+    ADD COLUMN image_alt VARCHAR(200) NULL AFTER img_url,
+    ADD COLUMN read_time_minutes SMALLINT UNSIGNED NULL AFTER image_alt,
+    ADD COLUMN is_published TINYINT(1) NOT NULL DEFAULT 1 AFTER read_time_minutes,
+    ADD COLUMN published_at DATETIME NULL AFTER is_published,
+    ADD KEY idx_new_content_slug (slug),
+    ADD KEY idx_new_content_published (is_published, created_at);
+
+ALTER TABLE professors
+    ADD COLUMN teacher_id INT UNSIGNED NULL AFTER professor_id,
+    ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER img_url;
```


### `database/migrations/2026_12_01_class_session_date_null.sql`

```diff
--- OLD/database/migrations/2026_12_01_class_session_date_null.sql
+++ NEW/database/migrations/2026_12_01_class_session_date_null.sql
@@ -1,3 +0,0 @@
--- Session dates are registered by the teacher after the session is held,
--- so this column must accept NULL for not-yet-held sessions.
-ALTER TABLE class_session MODIFY `date` DATE NULL;
```


### `database/schema.sql`

```diff
--- OLD/database/schema.sql
+++ NEW/database/schema.sql
@@ -1,12 +1,8 @@
--- 1. Database
-CREATE DATABASE IF NOT EXISTS institute_db
-CHARACTER SET utf8mb4
-COLLATE utf8mb4_unicode_ci;
+-- EIM Database Schema (Compatible with InfinityFree / shared MySQL / MariaDB without CREATE DATABASE privilege)
+SET NAMES utf8mb4;
 
-USE institute_db;
-
--- 2. users
-CREATE TABLE IF NOT EXISTS users(
+-- 1. users
+CREATE TABLE IF NOT EXISTS users (
     user_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
     username VARCHAR(50) NOT NULL,
     national_code CHAR(10) NULL,
@@ -16,25 +12,24 @@
     address VARCHAR(255) NULL,
     skill VARCHAR(100) NULL,
     img_url VARCHAR(255) NULL,
-    role ENUM('admin' , 'teacher' , 'student') NOT NULL,
+    role ENUM('admin', 'teacher', 'student') NOT NULL,
     created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
-    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
-        ON UPDATE CURRENT_TIMESTAMP,
-    PRIMARY KEY(user_id),
+    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
+    PRIMARY KEY (user_id),
     UNIQUE KEY uq_users_username (username),
     UNIQUE KEY uq_users_national_code (national_code),
     KEY idx_users_role (role)
-) ENGINE=InnoDB;
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
 
--- 3. class_location (the place of a class, e.g. room 107)
+-- 2. class_location (the place of a class, e.g. room 107)
 CREATE TABLE IF NOT EXISTS class_location (
     l_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
     location VARCHAR(100) NOT NULL,
-    PRIMARY KEY(l_id),
+    PRIMARY KEY (l_id),
     UNIQUE KEY uq_class_location_location (location)
-) ENGINE=InnoDB;
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
 
--- 4. classes (user_id is the teacher)
+-- 3. classes (user_id is the teacher)
 CREATE TABLE IF NOT EXISTS classes (
     class_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
     title VARCHAR(150) NOT NULL,
@@ -45,115 +40,115 @@
     user_id INT UNSIGNED NOT NULL,
     l_id INT UNSIGNED NOT NULL,
     created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
-    PRIMARY KEY(class_id),
+    PRIMARY KEY (class_id),
     UNIQUE KEY uq_classes_number (class_num),
     KEY idx_classes_user (user_id),
     KEY idx_classes_location (l_id),
     CONSTRAINT fk_classes_user FOREIGN KEY (user_id)
-    REFERENCES users (user_id)
-    ON DELETE RESTRICT
-    ON UPDATE CASCADE,
+        REFERENCES users (user_id)
+        ON DELETE RESTRICT
+        ON UPDATE CASCADE,
     CONSTRAINT fk_classes_location FOREIGN KEY (l_id)
-    REFERENCES class_location (l_id)
-    ON DELETE RESTRICT
-    ON UPDATE CASCADE,
+        REFERENCES class_location (l_id)
+        ON DELETE RESTRICT
+        ON UPDATE CASCADE,
     CONSTRAINT chk_classes_dates CHECK (e_date >= s_date)
-) ENGINE=InnoDB;
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
 
--- 5. class_student (user_id is the student)
+-- 4. class_student (user_id is the student)
 CREATE TABLE IF NOT EXISTS class_student (
     c_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
     class_id INT UNSIGNED NOT NULL,
     user_id INT UNSIGNED NOT NULL,
-    PRIMARY KEY(c_id),
-    UNIQUE KEY uq_class_student (class_id , user_id),
+    PRIMARY KEY (c_id),
+    UNIQUE KEY uq_class_student (class_id, user_id),
     KEY idx_class_student_user (user_id),
     CONSTRAINT fk_class_student_class FOREIGN KEY (class_id)
-    REFERENCES classes (class_id)
-    ON DELETE CASCADE
-    ON UPDATE CASCADE,
+        REFERENCES classes (class_id)
+        ON DELETE CASCADE
+        ON UPDATE CASCADE,
     CONSTRAINT fk_class_student_user FOREIGN KEY (user_id)
-    REFERENCES users (user_id)
-    ON DELETE CASCADE
-    ON UPDATE CASCADE
-) ENGINE=InnoDB;
+        REFERENCES users (user_id)
+        ON DELETE CASCADE
+        ON UPDATE CASCADE
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
 
--- 6. class_time (day: 0 = saturday ... 6 = friday)
+-- 5. class_time (day: 0 = saturday ... 6 = friday)
 CREATE TABLE IF NOT EXISTS class_time (
     t_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
     class_id INT UNSIGNED NOT NULL,
     day TINYINT UNSIGNED NOT NULL,
     s_clock TIME NOT NULL,
     e_clock TIME NOT NULL,
-    PRIMARY KEY(t_id),
+    PRIMARY KEY (t_id),
     KEY idx_class_time_class (class_id),
     CONSTRAINT fk_class_time_class FOREIGN KEY (class_id)
-    REFERENCES classes (class_id)
-    ON DELETE CASCADE
-    ON UPDATE CASCADE,
+        REFERENCES classes (class_id)
+        ON DELETE CASCADE
+        ON UPDATE CASCADE,
     CONSTRAINT chk_class_time_day CHECK (day BETWEEN 0 AND 6),
     CONSTRAINT chk_class_time_range CHECK (e_clock > s_clock)
-) ENGINE=InnoDB;
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
 
--- 7. class_session (one row per session of a class)
+-- 6. class_session (one row per session of a class)
 CREATE TABLE IF NOT EXISTS class_session (
     session_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
     class_id INT UNSIGNED NOT NULL,
     session_num SMALLINT UNSIGNED NOT NULL,
     status ENUM('scheduled', 'held', 'cancelled', 'postponed') NOT NULL DEFAULT 'scheduled',
     `date` DATE NULL,
-    PRIMARY KEY(session_id),
-    UNIQUE KEY uq_class_session_num (class_id , session_num),
+    PRIMARY KEY (session_id),
+    UNIQUE KEY uq_class_session_num (class_id, session_num),
     KEY idx_class_session_date (`date`),
     CONSTRAINT fk_class_session_class FOREIGN KEY (class_id)
-    REFERENCES classes (class_id)
-    ON DELETE CASCADE
-    ON UPDATE CASCADE
-) ENGINE=InnoDB;
+        REFERENCES classes (class_id)
+        ON DELETE CASCADE
+        ON UPDATE CASCADE
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
 
--- 8. landing page: info (single row , admin only edits it)
+-- 7. landing page: info (single row, admin edits it)
 CREATE TABLE IF NOT EXISTS info (
     info_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
     about TEXT NULL,
     phone VARCHAR(30) NULL,
     email VARCHAR(120) NULL,
     address VARCHAR(255) NULL,
-    PRIMARY KEY(info_id)
-) ENGINE=InnoDB;
+    PRIMARY KEY (info_id)
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
 
--- 9. landing page: slide_shows
+-- 8. landing page: slide_shows
 CREATE TABLE IF NOT EXISTS slide_shows (
     slide_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
     title VARCHAR(150) NOT NULL,
     description TEXT NULL,
     img_url VARCHAR(255) NULL,
-    PRIMARY KEY(slide_id)
-) ENGINE=InnoDB;
+    PRIMARY KEY (slide_id)
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
 
--- 10. landing page: new_content
+-- 9. landing page: new_content
 CREATE TABLE IF NOT EXISTS new_content (
     content_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
     title VARCHAR(150) NOT NULL,
     description TEXT NULL,
     img_url VARCHAR(255) NULL,
     created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
-    PRIMARY KEY(content_id)
-) ENGINE=InnoDB;
+    PRIMARY KEY (content_id)
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
 
--- 11. landing page: professors
+-- 10. landing page: professors
 CREATE TABLE IF NOT EXISTS professors (
     professor_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
     name VARCHAR(100) NOT NULL,
     skill VARCHAR(100) NULL,
     about TEXT NULL,
     img_url VARCHAR(255) NULL,
-    PRIMARY KEY(professor_id)
-) ENGINE=InnoDB;
+    PRIMARY KEY (professor_id)
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
 
--- 12. landing page: statistics (e.g. number of students, years of experience)
+-- 11. landing page: statistics (e.g. number of students, years of experience)
 CREATE TABLE IF NOT EXISTS statistics (
     statistic_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
     title VARCHAR(150) NOT NULL,
     value VARCHAR(100) NOT NULL,
-    PRIMARY KEY(statistic_id)
-) ENGINE=InnoDB;+    PRIMARY KEY (statistic_id)
+) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```


### `database/seed.php`

```diff
--- OLD/database/seed.php
+++ NEW/database/seed.php
@@ -25,6 +25,17 @@
 }
 
 $pdo = Database::connection();
+
+// Auto-create tables from database/schema.sql if missing
+$schemaFile = BASE_PATH . '/database/schema.sql';
+if (is_file($schemaFile) && !tableExists($pdo, 'users')) {
+    $schemaSql = (string) file_get_contents($schemaFile);
+    $schemaSql = preg_replace('/^\xEF\xBB\xBF/', '', $schemaSql) ?? $schemaSql;
+    foreach (splitSqlStatements($schemaSql) as $sql) {
+        $pdo->exec($sql);
+    }
+    echo 'Tables created from schema.sql.' . PHP_EOL;
+}
 
 $check = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = :username');
 $check->execute(['username' => $username]);
@@ -46,10 +57,6 @@
     echo 'Admin created.' . PHP_EOL;
 }
 
-// ---------------------------------------------------------------------------
-// Landing page defaults (see database/landing-defaults.json)
-// ---------------------------------------------------------------------------
-
 $defaultsFile = BASE_PATH . '/database/landing-defaults.json';
 
 if (!is_file($defaultsFile)) {
@@ -77,7 +84,7 @@
 ];
 
 if (!tableExists($pdo, 'info')) {
-    echo 'Table info not found, skipped. Run database/schema.sql first.' . PHP_EOL;
+    echo 'Table info not found, skipped. Import database/schema.sql first.' . PHP_EOL;
 } else {
     $info = $pdo->query(
         'SELECT info_id, about, phone, email, address FROM info ORDER BY info_id LIMIT 1'
@@ -108,7 +115,7 @@
 $stats = $defaults['about']['stats'] ?? [];
 
 if (!tableExists($pdo, 'statistics')) {
-    echo 'Table statistics not found, skipped. Run database/schema.sql first.' . PHP_EOL;
+    echo 'Table statistics not found, skipped. Import database/schema.sql first.' . PHP_EOL;
 } elseif (countRows($pdo, 'statistics') > 0) {
     echo 'Statistics already exist, skipped.' . PHP_EOL;
 } else {
@@ -129,7 +136,7 @@
 $slides = $defaults['gallery']['slides'] ?? [];
 
 if (!tableExists($pdo, 'slide_shows')) {
-    echo 'Table slide_shows not found, skipped. Run database/schema.sql first.' . PHP_EOL;
+    echo 'Table slide_shows not found, skipped. Import database/schema.sql first.' . PHP_EOL;
 } elseif (countRows($pdo, 'slide_shows') > 0) {
     echo 'Slides already exist, skipped.' . PHP_EOL;
 } else {
@@ -152,7 +159,7 @@
 $articles = $defaults['articles']['items'] ?? [];
 
 if (!tableExists($pdo, 'new_content')) {
-    echo 'Table new_content not found, skipped. Run database/schema.sql first.' . PHP_EOL;
+    echo 'Table new_content not found, skipped. Import database/schema.sql first.' . PHP_EOL;
 } elseif (countRows($pdo, 'new_content') > 0) {
     echo 'Contents already exist, skipped.' . PHP_EOL;
 } else {
@@ -176,7 +183,7 @@
 $professors = $defaults['instructors']['items'] ?? [];
 
 if (!tableExists($pdo, 'professors')) {
-    echo 'Table professors not found, skipped. Run database/schema.sql first.' . PHP_EOL;
+    echo 'Table professors not found, skipped. Import database/schema.sql first.' . PHP_EOL;
 } elseif (countRows($pdo, 'professors') > 0) {
     echo 'Professors already exist, skipped.' . PHP_EOL;
 } else {
@@ -238,3 +245,21 @@
         return date('Y-m-d H:i:s');
     }
 }
+
+function splitSqlStatements(string $sql): array
+{
+    $lines = preg_split('/\R/', $sql) ?: [];
+    $filtered = array_filter(
+        $lines,
+        static fn (string $line): bool => !preg_match('/^\s*--/', $line)
+    );
+    $parts = explode(';', implode("\n", $filtered));
+    $statements = [];
+    foreach ($parts as $part) {
+        $trimmed = trim($part);
+        if ($trimmed !== '') {
+            $statements[] = $trimmed;
+        }
+    }
+    return $statements;
+}
```


### `database/seed.sql`

```diff
--- OLD/database/seed.sql
+++ NEW/database/seed.sql
@@ -0,0 +1,36 @@
+-- Initial Seed Data (Admin + Landing Page Defaults)
+SET NAMES utf8mb4;
+
+-- 1. Default Admin Account (username: admin, password: NewPass123)
+INSERT INTO users (username, password, fullname, role)
+SELECT 'admin', '$2y$10$C9jNCZgmA7fI97eIPYllReYWBSlu.ErGRknmzzX3g74pIeyB9LDou', 'مدیر سیستم', 'admin'
+FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'admin');
+
+-- 2. Landing Info
+INSERT INTO info (about, phone, email, address)
+SELECT 'آموزشگاه زبان کوچ با بهره‌گیری از مدیران و مربیان تعلیم‌دیده و به‌روز در امر یادگیری زبان و برخورداری از امکانات مدرن در محیطی شاد و استاندارد، مسیر یادگیری اصولی و پایدار زبان انگلیسی و دیگر زبان‌ها را در قالب کلاس‌های حضوری، آنلاین و تلفنی با بالاترین کیفیت و کمترین هزینه فراهم نموده است.', '034-34275171', 'koochacademy4@gmail.com', 'رفسنجان، ابتدای بلوار طالقانی، خیابان فرشته'
+FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM info);
+
+-- 3. Landing Statistics
+INSERT INTO statistics (title, value) SELECT 'استاد برجسته', '+۱۰' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM statistics WHERE title = 'استاد برجسته');
+INSERT INTO statistics (title, value) SELECT 'زبان‌آموز فعال', '+۲۰۰' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM statistics WHERE title = 'زبان‌آموز فعال');
+INSERT INTO statistics (title, value) SELECT 'دپارتمان زبان', '+۵' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM statistics WHERE title = 'دپارتمان زبان');
+INSERT INTO statistics (title, value) SELECT 'رضایت آموزشی', '٪۱۰۰' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM statistics WHERE title = 'رضایت آموزشی');
+
+-- 4. Landing Slides
+INSERT INTO slide_shows (title, description, img_url) SELECT 'کلاس‌های مجهز به نمایشگرهای لمسی و ارگونومیک', 'محیطی استاندارد با نور طبیعی، چیدمان مشارکتی و تجهیزات چندرسانه‌ای جهت یادگیری پویا', '/uploads/slides/slide-classroom.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM slide_shows WHERE title = 'کلاس‌های مجهز به نمایشگرهای لمسی و ارگونومیک');
+INSERT INTO slide_shows (title, description, img_url) SELECT 'لابراتوار دیجیتال و استودیو تقویت لیسنینگ و اسپیکینگ', 'ایستگاه‌های صوتی پیشرفته همراه با هدست‌های حرفه‌ای جهت ضبط و ارزیابی لهجه و تلفظ', '/uploads/slides/slide-language-lab.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM slide_shows WHERE title = 'لابراتوار دیجیتال و استودیو تقویت لیسنینگ و اسپیکینگ');
+INSERT INTO slide_shows (title, description, img_url) SELECT 'کتابخانه جامع و سالن مطالعه آرام', 'دسترسی به بیش از ۱۰۰۰ عنوان کتاب داستان، مراجع آیلتس و مجلات بین‌المللی زبان', '/uploads/slides/slide-library.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM slide_shows WHERE title = 'کتابخانه جامع و سالن مطالعه آرام');
+INSERT INTO slide_shows (title, description, img_url) SELECT 'لانژ تعاملی و کافه زبان برای تمرین مکالمه آزاد', 'فضایی صمیمی برای گفتگو با اساتید و سایر زبان‌آموزان به همراه بازی‌های آموزشی گروهی', '/uploads/slides/slide-lounge.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM slide_shows WHERE title = 'لانژ تعاملی و کافه زبان برای تمرین مکالمه آزاد');
+
+-- 5. Landing Articles
+INSERT INTO new_content (title, description, img_url, created_at) SELECT 'ضرورت یادگیری زبان انگلیسی در دنیای معاصر و آینده شغلی', 'در عصر تحولات شتابان فناوری و ارتباطات بین‌المللی، تسلط بر زبان انگلیسی دیگر یک امتیاز اختیاری نیست، بلکه یک ضرورت قطعی برای رشد شغلی و تحصیلی محسوب می‌شود...', '/uploads/contents/article-speaking.webp', '2026-10-26 09:00:00' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM new_content WHERE title = 'ضرورت یادگیری زبان انگلیسی در دنیای معاصر و آینده شغلی');
+INSERT INTO new_content (title, description, img_url, created_at) SELECT 'بهترین روش‌های آموزش زبان انگلیسی به کودکان و نوجوانان', 'آموزش به کودکان نیازمند رویکردهای بازی‌محور، داستان‌سرایی و ایجاد انگیزه درونی است تا فرآیند یادگیری بدون اضطراب و با بالاترین ماندگاری در ذهن ثبت شود...', '/uploads/contents/article-kids.webp', '2026-10-23 09:00:00' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM new_content WHERE title = 'بهترین روش‌های آموزش زبان انگلیسی به کودکان و نوجوانان');
+INSERT INTO new_content (title, description, img_url, created_at) SELECT 'مشکلات آموزش زبان در مدارس + ۸ عامل برتری آموزشگاه‌های تخصصی', 'بررسی چالش‌های ساختاری آموزش زبان در مدارس و عواملی که باعث شده متدهای تخصصی آموزشگاه‌های زبان مانند کوچ، به نتایج سریع‌تر و مکالمه روان‌تر منجر شوند...', '/uploads/contents/article-schools.webp', '2026-10-19 09:00:00' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM new_content WHERE title = 'مشکلات آموزش زبان در مدارس + ۸ عامل برتری آموزشگاه‌های تخصصی');
+INSERT INTO new_content (title, description, img_url, created_at) SELECT 'تکنیک‌های طلایی تقویت مکالمه تلفنی و مهارت اسپیکینگ در کمترین زمان', 'چگونه روزانه فقط با ۳۰ دقیقه مکالمه هدفمند تلفنی با استاد، ترس از صحبت کردن به زبان انگلیسی را کنار بگذاریم و روان و با اعتماد به نفس صحبت کنیم...', '/uploads/contents/article-phone.webp', '2026-10-12 09:00:00' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM new_content WHERE title = 'تکنیک‌های طلایی تقویت مکالمه تلفنی و مهارت اسپیکینگ در کمترین زمان');
+
+-- 6. Landing Professors
+INSERT INTO professors (name, skill, about, img_url) SELECT 'دکتر فاطمه مژدگانی', 'دکتری زبان‌شناسی و سوپروایزر علمی', 'بیش از ۱۲ سال سابقه تدریس دوره‌های پیشرفته IELTS و تافل، مؤلف منابع تخصصی گرامر و مکالمه کاربردی بزرگسالان.', '/uploads/professors/teacher-mojdegani.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM professors WHERE name = 'دکتر فاطمه مژدگانی');
+INSERT INTO professors (name, skill, about, img_url) SELECT 'دکتر افسانه محمدی', 'دکتری آموزش زبان انگلیسی', 'متخصص متدهای نوین تدریس مکالمه، طراح سیستم آموزش تلفنی کوچ و پژوهشگر روان‌شناسی یادگیری زبان‌های خارجی.', '/uploads/professors/teacher-mohamadi.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM professors WHERE name = 'دکتر افسانه محمدی');
+INSERT INTO professors (name, skill, about, img_url) SELECT 'استاد رضا حسینی', 'کارشناس ارشد آموزش زبان انگلیسی', 'مدرس دوره‌های فشرده نوجوانان و مکالمه تجاری، دارای مدرک بین‌المللی CELTA از دانشگاه کمبریج با ۹ سال تجربه.', '/uploads/professors/teacher-hosseini.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM professors WHERE name = 'استاد رضا حسینی');
+INSERT INTO professors (name, skill, about, img_url) SELECT 'استاد سارا رادمنش', 'متخصص آموزش کودک و نوجوان', 'مبتکر شیوه‌های یادگیری تعاملی از طریق بازی و موسیقی، مجری ورکشاپ‌های تخصصی تربیت مدرس کودک (TTC).', '/uploads/professors/teacher-radmanesh.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM professors WHERE name = 'استاد سارا رادمنش');
```


### `public/.htaccess`

```diff
--- OLD/public/.htaccess
+++ NEW/public/.htaccess
@@ -1,7 +0,0 @@
-
-RewriteEngine On
-
-# اگر فایل یا پوشه واقعی وجود نداشت، درخواست را به index.php بفرست
-RewriteCond %{REQUEST_FILENAME} !-f
-RewriteCond %{REQUEST_FILENAME} !-d
-RewriteRule ^ index.php [QSA,L]
```


### `public/index.php`

```diff
--- OLD/public/index.php
+++ NEW/public/index.php
@@ -1,30 +0,0 @@
-<?php
-
-declare(strict_types=1);
-
-define('BASE_PATH', dirname(__DIR__));
-
-require BASE_PATH . '/app/bootstrap.php';
-
-
-// بارگذاری کلاس‌ها (اگر از Composer استفاده می‌کنید autoload را صدا بزنید، در غیر این صورت دستیrequire کنید)
-// require_once __DIR__ . '/../vendor/autoload.php';
-
-use Core\Env;
-use Core\Router;
-use Core\Cors;
-
-// بارگذاری تنظیمات محیطی
-Env::load(__DIR__ . '/../.env');
-
-Cors::handle();
-
-// بارگذاری لیست مسیرهای API
-require_once __DIR__ . '/../routes/api.php';
-
-// گرفتن URI و متد درخواست کاربر
-$uri = $_SERVER['REQUEST_URI'];
-$method = $_SERVER['REQUEST_METHOD'];
-
-// اجرای روتر
-Router::dispatch($uri, $method);```


### `request.json`

```diff
--- OLD/request.json
+++ NEW/request.json
@@ -1 +0,0 @@
-{"location":"RoomB2"}
```


### `routes/api.php`

```diff
--- OLD/routes/api.php
+++ NEW/routes/api.php
@@ -23,6 +23,7 @@
 use Controllers\DashboardController;
 use Controllers\StatisticController;
 use Controllers\TeacherCourseController;
+use Controllers\UploadController;
 
 
 
@@ -43,10 +44,13 @@
 // Public landing page
 Router::get('/api/public/landing', [LandingController::class, 'show']);
 Router::get('/api/public/statistics', [StatisticController::class, 'publicIndex']);
+Router::get('/api/public/sitemap', [LandingController::class, 'sitemap']);
+Router::get('/sitemap.xml', [LandingController::class, 'sitemap']);
 
 $admin = [[AuthMiddleware::class, 'handle'], RoleMiddleware::allow('admin')];
 
 // Landing page management (admin only)
+Router::get('/api/admin/landing', [LandingController::class, 'adminShow'], $admin);
 Router::put('/api/admin/info', [InfoController::class, 'update'], $admin);
 Router::get('/api/admin/slides', [SlideController::class, 'index'], $admin);
 Router::post('/api/admin/slides', [SlideController::class, 'store'], $admin);
@@ -93,7 +97,10 @@
 Router::put('/api/admin/classes/{id}', [ClassController::class, 'update'], $admin);
 Router::get('/api/admin/classes', [ClassController::class, 'index'], $admin);
 Router::get('/api/admin/classes/{id}', [ClassController::class, 'show'], $admin);
+Router::get('/api/admin/classes/{id}/sessions', [ClassController::class, 'sessions'], $admin);
 Router::delete('/api/admin/classes/{id}', [ClassController::class, 'destroy'], $admin);
+// Admin image uploads
+Router::post('/api/admin/uploads', [UploadController::class, 'store'], $admin);
 $studentAccess = [[AuthMiddleware::class, 'handle'], RoleMiddleware::allow('student')];
 $teacherAccess = [[AuthMiddleware::class, 'handle'], RoleMiddleware::allow('teacher')];
 
```



## نکات مهمی که Agent باید جداگانه بررسی کند

- `composer.json` در نسخه اول وجود دارد و در نسخه دوم موجود نیست؛ حذف وابستگی‌ها را از روی نبود فایل نتیجه نگیر. کدهای پروژه هنوز ممکن است به PhpSpreadsheet نیاز داشته باشند.
- `public/index.php` در نسخه اول وجود دارد و نسخه دوم به‌جای آن `api-entry.php` در ریشه دارد. این تغییر به ساختار میزبانی وابسته است؛ قبل از تغییر نقطه ورود، rewrite و مسیر `BASE_PATH`/`PUBLIC_PATH` را با ساختار مقصد تطبیق بده.
- نسخه دوم فایل‌های SQL جدیدی مانند `database/migration-sync-fields.sql`، `database/infinityfree-import.sql` و `database/seed.sql` دارد. ابتدا schema مقصد را با migration تطبیق بده؛ migration را فقط یک بار و پس از backup اجرا کن.
- نسخه دوم پیاده‌سازی JWT و چند بخش امنیتی/زیرساختی را تغییر داده است. قبل از پذیرش، تست توکن معتبر، توکن منقضی، امضای دستکاری‌شده، نقش نامعتبر و سازگاری کلاینت را اجرا کن.
- نسخه دوم چند مسیر API جدید اضافه کرده است؛ پیش از ثبت route، تداخل مسیرها و middlewareهای پروژه اول را بررسی کن.
- فایل‌های `EIM/` و `backend/` در نسخه اول وجود دارند ولی در بسته دوم نیستند. این مسیرها را بدون بررسی وابستگی و کاربردشان حذف نکن.

## معیار پایان کار

ادغام زمانی کامل است که قابلیت‌های جدید نسخه دوم در پروژه اول قابل استفاده باشند، قابلیت‌های اختصاصی قبلی پروژه اول باقی مانده باشند، هیچ secret جایگزین یا افشا نشده باشد، همه فایل‌های PHP تغییرکرده از نظر syntax سالم باشند و نتیجه تست‌ها به‌صورت شفاف گزارش شده باشد.
