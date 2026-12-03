# المتطلب 3: الأداء والـ Caching (Order Service)

كل رقم مكتوب هون إما "مقاس فعلياً" (وبكتب كيف) أو "لسا لازم تقيسيه عندك" (وبكتب الأمر).

---

## 0. الفكرة بجملتين (ليش عملنا هيك)

الأداء ما بينحل بشي واحد. في ثلاث أماكن بتضيّع وقت، وكل واحد إلو علاج:

1. **قاعدة البيانات بطيئة** لأنو الاستعلام بيقرأ آلاف الصفوف وهو محتاج 10 → العلاج: Index + إصلاح N+1.
2. **نفس الجواب بينحسب آلاف المرات** (كاتالوج المنتجات واحد لكل الناس) → العلاج: Redis.
3. **الجواب بيرجع كامل حتى لو ما تغيّر** → العلاج: ETag (الموبايل بيسأل "تغيّر؟" والسيرفر بيقلو 304 بدون محتوى).
4. **سيرفر واحد لازم يتحمل القراءة والكتابة** → العلاج: Read Replica (القراءة على سيرفر تاني) مع ضمان إنو المستخدم يشوف الي عمله.

---

## 1. وين كل بند بالكود

| البند | الملفات |
|---|---|
| داتا ضخمة | `database/seeders/LargeDataSeeder.php` |
| EXPLAIN + تسريع | `app/Console/Commands/PerfExplain.php`، `database/migrations/2026_11_12_000001_add_performance_indexes.php` |
| N+1 | `API/ProductController`، `API/UserController`، `API/OrderController`، `WEB/OrderController`، `WEB/UserController` (eager loading) |
| Redis cache | `app/Support/CatalogCache.php`، `app/Observers/CatalogCacheObserver.php`، `AppServiceProvider` |
| ETag | `app/Http/Middleware/ETag.php`، `routes/API/users.php` (alias `etag`) |
| Read Replica | `config/database.php` (read/write/sticky)، `app/Http/Middleware/ReadYourWrites.php`، `LoginAction` |
| مفاتيح التشغيل/الإطفاء | `config/perf.php` + متغيرات `PERF_*` بالـ `.env` |
| اختبار الحمل | `perf/k6/load-test.js` |
| إثباتات للمناقشة | `perf/demo/etag_and_edit_demo.sh`، `perf/demo/replica_demo.sh` |
| تستات | `tests/Feature/CatalogCachingTest.php`، `tests/Unit/*` |

مفاتيح `PERF_*` موجودة ليك تشغلي نفس الكود "قبل" و"بعد" بدون ما تحذفي شي.

---

## 2. التشغيل خطوة بخطوة

```bash
# 1) مكتبة Redis (واحدة من اتنتين)
composer require predis/predis        # أسهل: بدون extension
# بالـ .env:  REDIS_CLIENT=predis   CACHE_STORE=redis   PERF_CACHE_STORE=redis

# 2) ملفات الـ .env الجديدة: انسخي كتلة "Requirement 3" من .env.example

# 3) الجداول + الداتا الضخمة
php artisan migrate
php artisan db:seed --class=LargeDataSeeder      # ~20 ثانية: 20 ألف يوزر، 5000 منتج، 300 ألف طلب، 750 ألف سطر

# 4) EXPLAIN
php artisan perf:explain
php artisan perf:explain --analyze               # + زمن التنفيذ الحقيقي

# 5) التستات
php artisan test
```

كلمة سر كل اليوزرات المولّدة: `Perf@2026pass`، والموبايلات `+963930000001` … `+963930020000`.
اليوزرات 1-10 كل واحد عنده 15 ألف طلب (هدول "الزبائن الكبار").

**افتراض لازم تعرفيه ويندكر بالمناقشة:** وزّعت 150 ألف من الـ 300 ألف طلب على 10 يوزرات بس. السبب: الـ Index بيفرق كتير بس لما اليوزر الواحد عنده طلبات كتيرة. لو كل يوزر عنده 15 طلب، الاستعلام سريع حتى بدون Index وما بنشوف فرق. هاد مو غش، هو سيناريو واقعي (تاجر جملة)، بس لازم نصرّح فيه.

---

## 3. قياس قاعدة البيانات (قبل / بعد) — **مقاس فعلياً**

القياس: MySQL 8.0.46 محلي، 300 ألف طلب، اليوزر 1 (15,007 طلب)، 300 تكرار لكل استعلام، مباشرة على SQL (بدون Laravel). الملفات الخام: `perf/results/db_before.txt`، `db_after.txt`، `explain_before.txt`، `explain_after.txt`.

| الاستعلام | قبل (p50 / p95) | بعد (p50 / p95) | شو تغيّر |
|---|---|---|---|
| صفحة "طلباتي" (`where user_id order by created_at desc limit 10`) | 16.5 / 28.1 ms | 0.20 / 0.37 ms | كان `Using filesort` وبيقرأ 15 ألف صف؛ صار بيمشي عالـ index بالعكس وبيوقف عند 10 |
| "عنده طلب مفتوح؟" (كل إنشاء طلب + كل `user-data`) | 14.4 / 19.3 ms | 0.11 / 0.15 ms | بعد الـ index **وكتابة الشرط `IN` بدل `NOT IN`** |
| منتجات التصنيف | 0.46 / 0.78 ms | 0.58 / 0.73 ms | ما في فرق (التصنيف فيه ~170 منتج بس) |

### شغلتين لازم تعرفيهن (اكتشفتهن بالقياس، مو بالنظرية)

1. **`NOT IN` ما بيستفيد من الـ Index.** عملت الـ Index وضل الاستعلام 17 ms. لما كتبته `status IN ('pending','confirmed','on_the_way')` صار 0.1 ms. فغيّرت سطر بـ `CreateOrderAction` وسطر بـ `user-data`: نفس المعنى بالضبط، بس القائمة مبنية من الـ enum (`array_diff(OrderStatus::toArray(), [canceled, success])`) فلو أضفتوا حالة جديدة بتنحسب تلقائياً "مفتوحة".
2. **ما أضفت Index على `products(category_id, is_active)`** لأنو القياس بيقلّي ما بيفرق، وكل Index زيادة بيبطّئ الكتابة. (كنت كاتبتو بالأول وشلتو بعد القياس.)

ملاحظة عن الـ rollback: MySQL بيمسح لحاله الـ index العادي على `user_id` (الي أنشأه الـ foreign key) لما بيلاقي index مركّب بيغطيه. فـ `down()` لازم يرجّعو **قبل** ما يمسح المركّبين، وإلا MySQL بيرفض (خطأ 1553). جربت `up → down → up` على MySQL وبيشتغل.

---

## 4. حل N+1

N+1 = استعلام للقايمة + استعلام إضافي **لكل صف** (مثلاً 10 تصنيفات = 1 + 10 استعلام صور). الحل: `with(...)` بيجيب الكل بـ 2 استعلام.

الأماكن المصلّحة: كاتالوج المنتجات (صور التصنيف + المنتجات + صور المنتجات)، تفاصيل الطلب (`orderItems.product.media`)، جدول الطلبات بالأدمن (`user.roles`)، جدول المستخدمين (`roles`).

لإثبات N+1 بالمناقشة:
```
PERF_DEBUG_HEADERS=true  →  كل رد فيه X-DB-Queries (عدد الاستعلامات) و X-Cache-Hits
PERF_EAGER_LOADING=false →  الرقم كبير      |  =true → صغير
PERF_LOG_LAZY_LOADING=true → Laravel بيكتب بالـ log كل lazy-load بيصير (بيكشف N+1 المخفي)
```
(عدد الاستعلامات قبل/بعد على الكاتالوج: **لسا ما قستو** لأنو Laravel ما بينزل بالبيئة الي اشتغلت فيها. شغّلي `curl -i` عالمسار وبتشوفي الهيدر.)

---

## 5. Redis: شو منخزّن وشو لأ (وليش)

القاعدة: **منخزّن بس شي واحد لكل الناس، وغلطة قديمة فيه ما بتأذي أحد.**

| منخزّن | المدة (TTL) | ليش |
|---|---|---|
| قايمة التصنيفات + منتجاتها (`index`, `categories`, `products-by-category`) | 300 ث | أكتر شي بيتقرأ، نفسه لكل المستخدمين |
| تفاصيل منتج (`products/{id}`) | 300 ث | نفسه لكل الناس |
| الصفحة الرئيسية: السلايدر + أول 10 منتجات | 120 ث | نفسه لكل الناس |

| **ممنوع** منخزّن | ليش |
|---|---|
| طلبات المستخدم (`orders`) | خاصة بكل يوزر. تخزينها بمفتاح غلط = شخص بيشوف طلبات غيرو (تسريب بيانات) |
| الطلب الحالي، الإشعارات، الرصيد، بيانات اليوزر | خاصة + بتتغير |
| **الكمية المتوفرة (stock)** | بتتغير مع كل طلب. لو كاش 5 دقايق = بنبيع منتج خلص. مصدر الحقيقة هو خدمة الـ Inventory |
| التوكن / الجلسة / أي كتابة (POST) | أمان + صح البيانات |
| نتيجة "غير موجود" (404) | ما منخزّنها حتى لو انضاف المنتج بعد شوي يظهر |

### سياسة الانتهاء والإبطال (invalidation)

- **إبطال فوري (الأهم):** أي حفظ أو حذف على `Product`/`Category`/`Slider`/صورة (Spatie `Media`) بيشغّل `CatalogCacheObserver` → `CatalogCache::bump()`. الـ bump بيكتب "رقم نسخة" جديد، ومفتاح الكاش بيحتوي رقم النسخة (`catalog:{نسخة}:{لغة}:{مفتاح}`)، فالمفاتيح القديمة ما بتنقرأ أبداً. هيك منتجنّب مسح مفاتيح بالقايمة ومنضمن إنو تعديل المنتج بيظهر عالطول.
- **انتهاء بالوقت (TTL):** شبكة أمان: لو فات إبطال لأي سبب (تعديل مباشر بـ SQL مثلاً)، الكاش بيموت لحاله بعد 2-5 دقايق.
- **Jitter ±10%:** كل TTL بينزاد/بيتنقص عشوائي شوي، حتى ما تنتهي كل المفاتيح بنفس اللحظة وتنضرب الـ DB كلها مرة وحدة (cache stampede).
- **اللغة بالمفتاح** لأنو التواريخ بتنترجم.
- **Fail-safe:** لو Redis وقع، `CatalogCache` بيمسك الاستثناء بيسجّل warning وبيجيب من الـ DB. الموقع ببطّئ بس ما بيوقع. (مختبر بالـ unit test وبمحاكاة.)
- **حد معروف:** الإبطال بيصير فقط لما التعديل بيمر عبر Eloquent. `Product::where(...)->update()` (جماعي) أو SQL مباشر ما بيشغّل الـ observer. الـ seeder بيستدعي `bump()` يدوياً لهاد السبب. وبالإنتاج مع Octane (سيرفر بيضل شغال) رقم النسخة محفوظ بذاكرة العملية، فهالنقطة بدها انتباه؛ مع `php artisan serve`/PHP-FPM كل طلب جديد فما في مشكلة.

---

## 5ب. ETag و304

1. أول طلب: السيرفر بيرد 200 مع هيدر `ETag: "<بصمة المحتوى>"`.
2. الموبايل بيرجع بيطلب ومعو `If-None-Match: "<البصمة>"`.
3. إذا المحتوى ما تغيّر → **304 بدون body**، فتوفير بالـ bandwidth والتحميل.
4. إذا تغيّر (تعديل منتج) → 200 مع المحتوى الجديد وبصمة جديدة.

الـ `Cache-Control: private, no-cache` معناها: "خزّن نسخة بس اسأل السيرفر قبل ما تستعملها". و`Vary: Authorization` حتى ما يختلط جواب يوزر بغيرو. مطبّق على مسارات الكاتالوج بس (نفسها لكل الناس)، مو على الطلبات.

نقطة صادقة: الـ 304 بيوفّر **الشبكة** مو **عمل السيرفر**؛ السيرفر لسا بيبني الرد ليحسب البصمة (بس هو سريع لأنو جاي من Redis).

إثبات حي للمناقشة: `bash perf/demo/etag_and_edit_demo.sh` — بيعرض 200 ثم 304 بجسم فاضي، بعدين بيعدّل اسم المنتج وبيثبت إنو الطلب التالي بيرجع 200 بالاسم الجديد فوراً.

---

## 6. Read Replica

### الفكرة
- **Primary**: بيستقبل الكتابة (INSERT/UPDATE) وبيرسل كل تغيير لـ Replica.
- **Replica**: نسخة بتتحدّث لحالها، **للقراءة بس** (`read_only` + `super_read_only`).
- Laravel بيوجّه SELECT للـ replica وباقي الأوامر للـ primary (`config/database.php`: `read` / `write`).

### المشكلة (الأهم بالمتطلب)
الـ replica بتتأخر شوي (replication lag). مستخدم بيعمل طلب وبعدها بميلي ثانية بيفتح "طلباتي" وبيقرأ من الـ replica **قبل ما توصلها الكتابة** → "وين طلبي؟!". جربتها فعلياً: وقّفت الـ SQL thread عالـ replica، عدّلت منتج عالـ primary، قرأت من الاتنين: primary شاف الاسم الجديد، replica ضل بالقديم، وبعد ما رجّعتها لحقت.

### الحل بطبقتين
1. **بنفس الطلب:** `'sticky' => true` بـ Laravel: بعد أي كتابة بنفس الطلب، باقي قراءاتو بتروح للـ primary.
2. **بين الطلبات:** `ReadYourWrites` middleware: بعد أي كتابة (POST/PUT/PATCH/DELETE) بيحفظ علامة "هاد المستخدم كتب" لمدة `PERF_REPLICA_PIN_SECONDS` (5 ث) بـ Redis، وطول ما العلامة موجودة **قراءات هاد المستخدم بس** بتروح للـ primary. باقي الناس بتضل عالـ replica. المستخدم = التوكن (API) أو الجلسة (الأدمن). وبعد الـ login بنثبّت التوكن الجديد (لأنو لسا ما وصل للـ replica وبيعطي 401 كاذب).
- **Fail-safe:** لو Redis ما اشتغل، بنقرأ من الـ primary (أبطأ بس صحيح).

### الإعداد (جربتو فعلياً على سيرفرين MySQL 8 بـ 3310 و3311، GTID)

**Primary** (`my.cnf` أو خيارات التشغيل):
```
server-id=1
log-bin=binlog
binlog-format=ROW
gtid-mode=ON
enforce-gtid-consistency=ON
```
```sql
CREATE USER 'repl'@'%' IDENTIFIED WITH mysql_native_password BY 'repl_pass';
GRANT REPLICATION SLAVE ON *.* TO 'repl'@'%';
```
**Replica:**
```
server-id=2
relay-log=relay
read-only=ON
super-read-only=ON
gtid-mode=ON
enforce-gtid-consistency=ON
log-bin=binlog
```
```sql
CHANGE REPLICATION SOURCE TO
  SOURCE_HOST='127.0.0.1', SOURCE_PORT=3310,
  SOURCE_USER='repl', SOURCE_PASSWORD='repl_pass',
  SOURCE_AUTO_POSITION=1, GET_SOURCE_PUBLIC_KEY=1;
START REPLICA;
SHOW REPLICA STATUS\G     -- لازم Replica_IO_Running: Yes و Replica_SQL_Running: Yes
```
ملاحظة: الـ replica لازم تبدأ من نفس نقطة الداتا. إذا الـ primary فيه داتا قديمة قبل تشغيل الـ binlog، اعملي dump/restore (`mysqldump --source-data --single-transaction`) قبل `START REPLICA`، أو شغّلي الـ binlog أول وبعدين اعملي الـ migrate والـ seed (هيك عملت أنا).

**Laravel `.env`:**
```
DB_HOST=127.0.0.1
DB_PORT=3310
DB_READ_HOST=127.0.0.1
DB_READ_PORT=3311
PERF_REPLICA_ENABLED=true
PERF_REPLICA_PIN_SECONDS=5
```
`php artisan config:clear` بعد أي تغيير بالـ `.env`.

### إثبات
`MYSQL_PRIMARY="mysql -h127.0.0.1 -P3310 -uroot" MYSQL_REPLICA="mysql -h127.0.0.1 -P3311 -uroot" bash perf/demo/replica_demo.sh`:
- (أ) بيقيس `Com_select` عالسيرفرين: القراءات بتروح للـ replica.
- (ب) بيجمّد الـ replica، بيعمل كتابة، وبيقرأ فوراً: لازم يشوف الجديد (لأنو انقرأ من الـ primary).

حد صادق: التثبيت (pin) هو 5 ثواني. لو الـ lag صار أكتر من 5 ثواني (حمل كبير)، ممكن يشوف قديم. زيدي `PERF_REPLICA_PIN_SECONDS` أو راقبي `Seconds_Behind_Source`.

---

## 7. اختبار الحمل k6

نفس السكربت قبل وبعد، بس بتغيّري مفاتيح السيرفر.

**قبل** (`.env`):
```
PERF_CACHE_ENABLED=false
PERF_ETAG_ENABLED=false
PERF_EAGER_LOADING=false
```
+ `php artisan migrate:rollback --step=1` (يشيل الـ indexes الجديدة). ملاحظة: شرط "الطلب المفتوح" صار `IN` بالكود الجديد؛ بدون index هو بطيء مثل الأصلي، فقياس "قبل" عادل.

**بعد:**
```
PERF_CACHE_ENABLED=true
PERF_ETAG_ENABLED=true
PERF_EAGER_LOADING=true
```
+ `php artisan migrate`.

بعد كل تغيير: `php artisan config:clear` وأعيدي تشغيل السيرفر. وقبل "بعد" شغّلي مرة تسخين (الـ cache فاضي).

```bash
mkdir -p perf/results
k6 run -e LABEL=before                        -e BASE_URL=http://127.0.0.1:8000 perf/k6/load-test.js
k6 run -e LABEL=after  -e USE_ETAG=1          -e BASE_URL=http://127.0.0.1:8000 perf/k6/load-test.js
```
(مهم: السيرفر `php artisan serve` أحادي المسار؛ للقياس شغّليه مع `PHP_CLI_SERVER_WORKERS=8` أو استعملي nginx+php-fpm، وإلا بتقيسي الطابور مو التطبيق.)

الخرج: جدول p50/p95/p99 لكل endpoint وللكل + عدد 200 مقابل 304. بيتحفظ بـ `perf/results/<LABEL>.txt`.

**شو منشرح بالمناقشة عن سلوك الاختبار:** 50 مستخدم افتراضي كل واحد بتوكنو (حتى ما يتخانقو عالصف الواحد لأنو Sanctum بيكتب `last_used_at` مع كل طلب)، خليط: 25% كاتالوج، 15% تصنيفات، 20% منتجات تصنيف، 15% تفاصيل منتج، 15% طلباتي، 10% user-data. الأوزان افتراض. المتوقع: مسارات الكاتالوج تنخفض كتير (من Redis)، "طلباتي" تنخفض بسبب الـ index (خصوصاً لليوزرات 1-10 والباقي سريع أصلاً)، وبعد 304 توفير بالبيانات المستلمة.

**أرقام k6 قبل/بعد: ما قدرت أقيسها هون** (k6 وLaravel ما بينزلو بالبيئة الي اشتغلت فيها، الشبكة محجوبة). لا تحطي أرقام مو مقاسة بالتقرير. شغّلي الأمرين وانسخي الجدول.

---

## 8. شغلات لاحظتها بكودك (مو مصلّحتها كلها)

- **`user-data` بيرسل `WelcomeNotification` مع كل استدعاء** (سطر `$user->notify(...)` بـ `API/UserController`): هاد كتابة على الـ DB بطلب GET، وبيعمل إشعار "أهلاً" كل مرة. تركتو لأنو سلوك مو أداء بحت، بس لازم يتشال/ينقل للتسجيل.
- **Sanctum بيكتب `last_used_at` مع كل طلب** (كتابة على كل قراءة). حل لاحق: تقليل التحديث أو إطفاءه.
- عندكن بالـ Inventory (مو بالـ Order): migration فيه فاصلة زيادة وعمود `sku` ناقص، و`idempotency_key` ما بينقرأ، وما في انتهاء لحجوزات المخزون. (ذكرتهن سابقاً.)

---

## 9. شو تحقّقت منو وشو لأ (بصدق)

| شغلة | الحالة |
|---|---|
| الـ seeder (SQL) | **اشتغل** على MySQL 8 حقيقي: 20k/5k/300k/750k، مجاميع الطلبات = مجموع السطور، ما في يتامى، التشغيل التاني ما بيعمل شي |
| الـ migration (up/down/up) + EXPLAIN + القياس | **اشتغل** على MySQL 8 حقيقي |
| الـ replica (GTID، read-only، lag) | **اشتغل** على سيرفرين MySQL حقيقيين |
| منطق `CatalogCache` (hit/miss، bump، TTL jitter، null، Redis down) | **اشتغل**: الملف الحقيقي مع store وهمي (10/10) |
| كل ملفات الـ PHP | `php -l` سليمة |
| k6 script | `node --check` سليم، **ما اشتغل** (k6 محجوب) |
| تستات Laravel (`php artisan test`) | **مكتوبة وما اشتغلت** (Composer/Packagist محجوب) |
| الـ middleware والـ controllers مع Laravel حقيقي، Redis حقيقي | **ما اشتغلو هون** |

يعني: لازم تشغّلي `php artisan test` أول شي عندك. لو أي تست فشل بعتيلي الخطأ وبصلّحو.
