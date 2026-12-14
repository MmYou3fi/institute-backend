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
