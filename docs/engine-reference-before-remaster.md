# KRAI NETWORK Engine

Нове незалежне ядро сайту KRAI NETWORK для звичайного PHP-хостингу. Воно не завантажує і не використовує старий Ember/Slim/Vue-проєкт.

## Що вже працює

- швидкий серверний рендеринг без Node, Vue, Bootstrap і зовнішніх шрифтів;
- українська основна версія та англійська версія з `/en`;
- головна, сервери, моніторинг, новини, правила, Wiki, roadmap, магазин і підтримка;
- Discord OAuth, email-авторизація з підтвердженням та відновленням пароля, Steam OpenID, локальний профіль і Minecraft-нік;
- заявки підтримки та замовлення через тікетний сценарій;
- адмін-зведення для Discord ID зі списку `ADMIN_DISCORD_IDS`, адмін-розділи: користувачі й ролі (блокування акаунтів), сервери, тікети, контент (новини/сторінки/правила), магазин і промокоди, медіа (WebP-копія + alt + лічильник використань), налаштування сайту, SEO-редиректи та журнал дій;
- підготовлений Minecraft status API з файловим кешем на 45 секунд; live-моніторинг не вмикається, доки не підключений game-specific plugin;
- захищений POST endpoint `/api/monitoring/ingest` для KRAI Monitor; він приймає лише `krai-monitor/v1`, зберігає розширені snapshots і переводить моніторинг у live тільки після свіжого payload;
- sitemap, robots, canonical, hreflang, Open Graph, JSON-LD;
- CSRF, OAuth state, rate limit, security headers, prepared SQL і закриті службові папки;
- схема БД для майбутньої двосторонньої синхронізації тікетів із Discord-ботом.

## Вимоги

- PHP 8.2–8.5 (рекомендовано 8.5 на Cityhost);
- MySQL 5.7+ або MariaDB 10.5+;
- PHP extensions: `curl`, `json`, `mbstring`, `openssl`, `pdo_mysql`;
- Apache `mod_rewrite`.

Зовнішні Composer-пакети не потрібні.

## Швидкий локальний запуск

1. Скопіюй `.env.example` у `.env` і заповни БД, Discord OAuth, SMTP та Steam Web API.
2. Створи БД і виконай `php bin/install.php`, або імпортуй `database/schema.sql` через phpMyAdmin. Для вже існуючої БД додатково виконай міграції з `database/migrations/` за номерами (001–005).
3. Запусти `npm run dev` (або `php -S 127.0.0.1:8088 -t public tools/dev-router.php`).
4. Перевір `php bin/health-check.php`.

### Локальне середовище з БД (Windows)

Для ізольованої копії remaster використовуй [LOCAL-PREVIEW.md](LOCAL-PREVIEW.md): приватні БД, runtime та тестова пошта відокремлені від початкового сайту. Секрети зберігаються тільки в локальному `.env`.

Докладна інструкція для Cityhost: `DEPLOY_CITYHOST.md`.

## Де редагувати контент

- тексти, новини, правила, товари й roadmap: `config/content.php`;
- короткі UA/EN описи режимів і SEO-сторінок: `config/remaster-content.php`;
- публічний дизайн: `public/assets/css/remaster.css`, `remaster-content.css`, `remaster-pages.css`;
- публічна поведінка: `resources/assets/remaster.js`, сфера — `resources/assets/remaster-sphere.js`;
- legacy/admin стилі: `public/assets/css/app.css` та `resources/assets/admin.css`;
- маршрути: `app/routes.php` (завантажувач) + групи в `app/routes/` — `public.php`, `auth.php`, `profile.php`, `support.php`, `admin.php`, `api.php`, `system.php`, `seo-landings.php`;
- налаштування сайту (Discord-інвайт, email підтримки, GA4, банер оголошень) і 301/302-редиректи редагуються в адмінці: `/admin/settings` та `/admin/seo`;
- секрети, адреси та Discord ID адміністраторів: тільки `.env`.

## Важливо перед запуском

Безпечний upload-архів не містить `.env`. Окремий Cityhost-ready архів містить підготовлений production `.env`, тому його не можна публікувати або передавати третім особам. Для email-авторизації сайту потрібен SMTP; POP3/IMAP цим сайтом не використовуються, доки не з’явиться обробка вхідних листів.

Платежі та автоматична видача навмисно не підключені. Каталог товарів зараз порожній, а checkout показує чесний стан недоступної оплати без fake success. Двосторонню синхронізацію сайту з ботом можна додати окремим API, не перебудовуючи БД.

## Збірка та перевірки remaster

Для збірки потрібні Node.js/npm і PHP CLI у `PATH`. Єдина npm-залежність для розробки — `esbuild`; сервер працює на PHP й не потребує Node.js під час запитів.

```sh
npm ci
npm run build
npm run check:static
npm run check:weight
npm run test:content
```

| Команда | Призначення |
| --- | --- |
| `npm run dev` | Локальний PHP-сайт із dev-router на `http://127.0.0.1:8088` |
| `npm run build` | Публічний CSS, основний JS і окремий lazy chunk сфери; географія готується під час збірки |
| `npm run check:static` | Наявність remaster-ресурсів, маршрути, мобільний breakpoint і справжній `php -l` для всіх PHP-файлів поза `storage`/`node_modules` |
| `npm run check:weight` | Локальні gzip-бюджети: CSS ≤24 KiB, основний JS ≤8 KiB, lazy chunks сфери разом ≤30 KiB |
| `npm run test:content` | Перевірки редакційних даних, UA/EN та сторінок remaster |
| `npm run test:backend` | Безпечний Windows runner через PowerShell 7: окрема локальна БД `krai_remaster_test`, див. `LOCAL-PREVIEW.md` |
| `npm run db:migrate` / `npm run db:seed` | Міграції та імпорт даних у БД, налаштовану в `.env` |
| `npm run build:assets` | Окрема збірка збережених legacy/admin ресурсів, якщо змінювались їхні джерела |

`check:weight` перевіряє **розмір зібраних файлів після локального gzip level 9**. Це не вимірювання повної ваги сторінки, завантаження через мережу або Core Web Vitals; HTML, картинки та шрифти до цих бюджетів не входять. Перевірки не потребують Playwright або запущеного браузера. За потреби шлях до PHP для `check:static` можна задати через `PHP_BIN`.

Команди `ui:review`, `ui:design-context`, `qa:browser`, `qa:admin`, `check:motion`, `check:dark` прибрано. Історичні QA-скрипти залишено лише як довідкові матеріали: [tools/LEGACY-QA.md](tools/LEGACY-QA.md). Наявні runtime-ресурси адмінки збережено.
