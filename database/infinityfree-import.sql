-- Fresh-database import for shared MySQL hosting. No default administrator credentials are included.
-- Create the administrator separately through database/seed.php and the local .env file.

-- EIM schema; select the target database in the hosting control panel first.
SET NAMES utf8mb4;

-- 2. users
CREATE TABLE IF NOT EXISTS users(
    user_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    national_code CHAR(10) NULL,
    password VARCHAR(255) NOT NULL,
    fullname VARCHAR(100) NOT NULL,
    phone VARCHAR(15) NULL,
    address VARCHAR(255) NULL,
    skill VARCHAR(100) NULL,
    img_url VARCHAR(255) NULL,
    role ENUM('admin' , 'teacher' , 'student') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY(user_id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_national_code (national_code),
    KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. class_location (the place of a class, e.g. room 107)
CREATE TABLE IF NOT EXISTS class_location (
    l_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    location VARCHAR(100) NOT NULL,
    PRIMARY KEY(l_id),
    UNIQUE KEY uq_class_location_location (location)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. classes (user_id is the teacher)
CREATE TABLE IF NOT EXISTS classes (
    class_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(150) NOT NULL,
    class_num VARCHAR(20) NOT NULL,
    sessions SMALLINT UNSIGNED NOT NULL,
    s_date DATE NOT NULL,
    e_date DATE NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    l_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY(class_id),
    UNIQUE KEY uq_classes_number (class_num),
    KEY idx_classes_user (user_id),
    KEY idx_classes_location (l_id),
    CONSTRAINT fk_classes_user FOREIGN KEY (user_id)
    REFERENCES users (user_id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
    CONSTRAINT fk_classes_location FOREIGN KEY (l_id)
    REFERENCES class_location (l_id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
    CONSTRAINT chk_classes_dates CHECK (e_date >= s_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. class_student (user_id is the student)
CREATE TABLE IF NOT EXISTS class_student (
    c_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    class_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    PRIMARY KEY(c_id),
    UNIQUE KEY uq_class_student (class_id , user_id),
    KEY idx_class_student_user (user_id),
    CONSTRAINT fk_class_student_class FOREIGN KEY (class_id)
    REFERENCES classes (class_id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
    CONSTRAINT fk_class_student_user FOREIGN KEY (user_id)
    REFERENCES users (user_id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. class_time (day: 0 = saturday ... 6 = friday)
CREATE TABLE IF NOT EXISTS class_time (
    t_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    class_id INT UNSIGNED NOT NULL,
    day TINYINT UNSIGNED NOT NULL,
    s_clock TIME NOT NULL,
    e_clock TIME NOT NULL,
    PRIMARY KEY(t_id),
    KEY idx_class_time_class (class_id),
    CONSTRAINT fk_class_time_class FOREIGN KEY (class_id)
    REFERENCES classes (class_id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
    CONSTRAINT chk_class_time_day CHECK (day BETWEEN 0 AND 6),
    CONSTRAINT chk_class_time_range CHECK (e_clock > s_clock)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. class_session (one row per session of a class)
CREATE TABLE IF NOT EXISTS class_session (
    session_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    class_id INT UNSIGNED NOT NULL,
    session_num SMALLINT UNSIGNED NOT NULL,
    status ENUM('scheduled', 'held', 'cancelled', 'postponed') NOT NULL DEFAULT 'scheduled',
    `date` DATE NULL,
    PRIMARY KEY(session_id),
    UNIQUE KEY uq_class_session_num (class_id , session_num),
    KEY idx_class_session_date (`date`),
    CONSTRAINT fk_class_session_class FOREIGN KEY (class_id)
    REFERENCES classes (class_id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. landing page: info (single row , admin only edits it)
CREATE TABLE IF NOT EXISTS info (
    info_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    about TEXT NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(120) NULL,
    address VARCHAR(255) NULL,
    PRIMARY KEY(info_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. landing page: slide_shows
CREATE TABLE IF NOT EXISTS slide_shows (
    slide_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(150) NOT NULL,
    description TEXT NULL,
    alt_text VARCHAR(200) NULL,
    badge VARCHAR(80) NULL,
    img_url VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY(slide_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. landing page: new_content
CREATE TABLE IF NOT EXISTS new_content (
    content_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(160) NULL,
    title VARCHAR(150) NOT NULL,
    category VARCHAR(100) NULL DEFAULT 'عمومی',
    excerpt TEXT NULL,
    excerpt_mode ENUM('auto', 'manual') NOT NULL DEFAULT 'auto',
    description MEDIUMTEXT NULL,
    body_json MEDIUMTEXT NULL,
    keywords VARCHAR(500) NULL,
    img_url VARCHAR(255) NULL,
    image_alt VARCHAR(200) NULL,
    read_time_minutes SMALLINT UNSIGNED NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    published_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (content_id),
    KEY idx_new_content_slug (slug),
    KEY idx_new_content_published (is_published, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. landing page: professors
CREATE TABLE IF NOT EXISTS professors (
    professor_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    teacher_id INT UNSIGNED NULL,
    name VARCHAR(100) NOT NULL,
    skill VARCHAR(100) NULL,
    about TEXT NULL,
    img_url VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY(professor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. landing page: statistics (e.g. number of students, years of experience)
CREATE TABLE IF NOT EXISTS statistics (
    statistic_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(150) NOT NULL,
    value VARCHAR(100) NOT NULL,
    PRIMARY KEY(statistic_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Initial landing-page data. Create the administrator separately through database/seed.php and .env.
SET NAMES utf8mb4;

INSERT INTO info (about, phone, email, address)
SELECT 'آموزشگاه زبان کوچ با بهره‌گیری از مدیران و مربیان تعلیم‌دیده و به‌روز در امر یادگیری زبان و برخورداری از امکانات مدرن در محیطی شاد و استاندارد، مسیر یادگیری اصولی و پایدار زبان انگلیسی و دیگر زبان‌ها را در قالب کلاس‌های حضوری، آنلاین و تلفنی با بالاترین کیفیت و کمترین هزینه فراهم نموده است.', '034-34275171', 'koochacademy4@gmail.com', 'رفسنجان، ابتدای بلوار طالقانی، خیابان فرشته'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM info);

INSERT INTO statistics (title, value) SELECT 'استاد برجسته', '+۱۰' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM statistics WHERE title = 'استاد برجسته');
INSERT INTO statistics (title, value) SELECT 'زبان‌آموز فعال', '+۲۰۰' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM statistics WHERE title = 'زبان‌آموز فعال');
INSERT INTO statistics (title, value) SELECT 'دپارتمان زبان', '+۵' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM statistics WHERE title = 'دپارتمان زبان');
INSERT INTO statistics (title, value) SELECT 'رضایت آموزشی', '٪۱۰۰' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM statistics WHERE title = 'رضایت آموزشی');

INSERT INTO slide_shows (title, description, alt_text, badge, img_url) SELECT 'کلاس‌های مجهز به نمایشگرهای لمسی و ارگونومیک', 'محیطی استاندارد با نور طبیعی، چیدمان مشارکتی و تجهیزات چندرسانه‌ای جهت یادگیری پویا', 'کلاس هوشمند آموزشگاه کوچ', 'کلاس‌های هوشمند', '/uploads/slides/slide-classroom.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM slide_shows WHERE title = 'کلاس‌های مجهز به نمایشگرهای لمسی و ارگونومیک');
INSERT INTO slide_shows (title, description, alt_text, badge, img_url) SELECT 'لابراتوار دیجیتال و استودیو تقویت لیسنینگ و اسپیکینگ', 'ایستگاه‌های صوتی پیشرفته همراه با هدست‌های حرفه‌ای جهت ضبط و ارزیابی لهجه و تلفظ', 'لابراتوار زبان آموزشگاه کوچ', 'لابراتوار تخصصی', '/uploads/slides/slide-language-lab.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM slide_shows WHERE title = 'لابراتوار دیجیتال و استودیو تقویت لیسنینگ و اسپیکینگ');
INSERT INTO slide_shows (title, description, alt_text, badge, img_url) SELECT 'کتابخانه جامع و سالن مطالعه آرام', 'دسترسی به بیش از ۱۰۰۰ عنوان کتاب داستان، مراجع آیلتس و مجلات بین‌المللی زبان', 'کتابخانه آموزشگاه زبان کوچ', 'کتابخانه و منابع اختصاصی', '/uploads/slides/slide-library.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM slide_shows WHERE title = 'کتابخانه جامع و سالن مطالعه آرام');
INSERT INTO slide_shows (title, description, alt_text, badge, img_url) SELECT 'لانژ تعاملی و کافه زبان برای تمرین مکالمه آزاد', 'فضایی صمیمی برای گفتگو با اساتید و سایر زبان‌آموزان به همراه بازی‌های آموزشی گروهی', 'لانژ گفتگوی آزاد کوچ', 'بحث آزاد', '/uploads/slides/slide-lounge.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM slide_shows WHERE title = 'لانژ تعاملی و کافه زبان برای تمرین مکالمه آزاد');

INSERT INTO new_content (slug, title, category, excerpt, description, img_url, image_alt, read_time_minutes, is_published, published_at, created_at)
SELECT 'why-learn-english', 'ضرورت یادگیری زبان انگلیسی در دنیای معاصر و آینده شغلی', 'مهارت‌های پایه', 'در عصر تحولات شتابان فناوری و ارتباطات بین‌المللی، تسلط بر زبان انگلیسی دیگر یک امتیاز اختیاری نیست...', 'در عصر تحولات شتابان فناوری و ارتباطات بین‌المللی، تسلط بر زبان انگلیسی دیگر یک امتیاز اختیاری نیست، بلکه یک ضرورت قطعی برای رشد شغلی و تحصیلی محسوب می‌شود...', '/uploads/contents/article-speaking.webp', 'ضرورت یادگیری زبان انگلیسی', 5, 1, '2026-10-26 09:00:00', '2026-10-26 09:00:00'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM new_content WHERE slug = 'why-learn-english');

INSERT INTO new_content (slug, title, category, excerpt, description, img_url, image_alt, read_time_minutes, is_published, published_at, created_at)
SELECT 'kids-english-teaching', 'بهترین روش‌های آموزش زبان انگلیسی به کودکان و نوجوانان', 'کودک و نوجوان', 'آموزش به کودکان نیازمند رویکردهای بازی‌محور، داستان‌سرایی و ایجاد انگیزه درونی است...', 'آموزش به کودکان نیازمند رویکردهای بازی‌محور، داستان‌سرایی و ایجاد انگیزه درونی است تا فرآیند یادگیری بدون اضطراب و با بالاترین ماندگاری در ذهن ثبت شود...', '/uploads/contents/article-kids.webp', 'آموزش زبان به کودکان', 7, 1, '2026-10-23 09:00:00', '2026-10-23 09:00:00'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM new_content WHERE slug = 'kids-english-teaching');

INSERT INTO new_content (slug, title, category, excerpt, description, img_url, image_alt, read_time_minutes, is_published, published_at, created_at)
SELECT 'schools-vs-institutes', 'مشکلات آموزش زبان در مدارس + ۸ عامل برتری آموزشگاه‌های تخصصی', 'تحلیل آموزشی', 'بررسی چالش‌های ساختاری آموزش زبان در مدارس و عواملی که باعث برتری متدهای تخصصی شده است...', 'بررسی چالش‌های ساختاری آموزش زبان در مدارس و عواملی که باعث شده متدهای تخصصی آموزشگاه‌های زبان مانند کوچ، به نتایج سریع‌تر و مکالمه روان‌تر منجر شوند...', '/uploads/contents/article-schools.webp', 'مقایسه آموزش مدارس با موسسات', 6, 1, '2026-10-19 09:00:00', '2026-10-19 09:00:00'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM new_content WHERE slug = 'schools-vs-institutes');

INSERT INTO new_content (slug, title, category, excerpt, description, img_url, image_alt, read_time_minutes, is_published, published_at, created_at)
SELECT 'phone-speaking-techniques', 'تکنیک‌های طلایی تقویت مکالمه تلفنی و مهارت اسپیکینگ در کمترین زمان', 'مکالمه کاربردی', 'چگونه با مکالمه هدفمند تلفنی با استاد، ترس از صحبت کردن به انگلیسی را کنار بگذاریم...', 'چگونه روزانه فقط با ۳۰ دقیقه مکالمه هدفمند تلفنی با استاد، ترس از صحبت کردن به زبان انگلیسی را کنار بگذاریم و روان و با اعتماد به نفس صحبت کنیم...', '/uploads/contents/article-phone.webp', 'تکنیک‌های تقویت مکالمه', 4, 1, '2026-10-12 09:00:00', '2026-10-12 09:00:00'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM new_content WHERE slug = 'phone-speaking-techniques');

INSERT INTO professors (name, skill, about, img_url) SELECT 'دکتر فاطمه مژدگانی', 'دکتری زبان‌شناسی و سوپروایزر علمی', 'بیش از ۱۲ سال سابقه تدریس دوره‌های پیشرفته IELTS و تافل، مؤلف منابع تخصصی گرامر و مکالمه کاربردی بزرگسالان.', '/uploads/professors/teacher-mojdegani.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM professors WHERE name = 'دکتر فاطمه مژدگانی');
INSERT INTO professors (name, skill, about, img_url) SELECT 'دکتر افسانه محمدی', 'دکتری آموزش زبان انگلیسی', 'متخصص متدهای نوین تدریس مکالمه، طراح سیستم آموزش تلفنی کوچ و پژوهشگر روان‌شناسی یادگیری زبان‌های خارجی.', '/uploads/professors/teacher-mohamadi.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM professors WHERE name = 'دکتر افسانه محمدی');
INSERT INTO professors (name, skill, about, img_url) SELECT 'استاد رضا حسینی', 'کارشناس ارشد آموزش زبان انگلیسی', 'مدرس دوره‌های فشرده نوجوانان و مکالمه تجاری، دارای مدرک بین‌المللی CELTA از دانشگاه کمبریج با ۹ سال تجربه.', '/uploads/professors/teacher-hosseini.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM professors WHERE name = 'استاد رضا حسینی');
INSERT INTO professors (name, skill, about, img_url) SELECT 'استاد سارا رادمنش', 'متخصص آموزش کودک و نوجوان', 'مبتکر شیوه‌های یادگیری تعاملی از طریق بازی و موسیقی، مجری ورکشاپ‌های تخصصی تربیت مدرس کودک (TTC).', '/uploads/professors/teacher-radmanesh.webp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM professors WHERE name = 'استاد سارا رادمنش');
