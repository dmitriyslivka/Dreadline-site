# KRAI NETWORK — Admin Backend API

Полная спецификация JSON API админ-панели и связанных публичных endpoints.
Дата: 2026-09-29. Backend готов к работе; frontend строится только на этом документе.

---

## 1. Общие соглашения

### Аутентификация
- Сессии PHP (cookie `krai_network_session`), как у всего сайта. Логин через существующие формы (`/login`).
- Доступ к API: залогиненный пользователь с админ-ролью + IP из allowlist (`ADMIN_ALLOWED_IPS`) + пройденная 2FA (если включена).
- Каждый ответ `GET /admin/api` (мета-endpoint) отдаёт свежий CSRF-токен.

### CSRF
- Все mutation-запросы (POST/PATCH/PUT/DELETE) требуют заголовок `X-CSRF-Token: <token>` (или поле `_token`).
- Без него: `419 {"error":{"code":"csrf_or_rate_limit",…}}`.

### Формат ответов
- Успех: `{ "data": …, "meta"?: {…} }`
- Ошибка: `{ "error": { "code": string, "message": string, "fields"?: string[] } }`

| Код | code | Смысл |
|---|---|---|
| 401 | `unauthenticated` | Не залогинен |
| 403 | `forbidden` / `2fa_required` | IP/роль/2FA |
| 403 | `permission_denied` | Нет права |
| 403 | `owner_only` | Только Owner (роли, матрица прав) |
| 404 | — | Не найдено (HTML 404 страница) |
| 419 | `csrf_or_rate_limit` | CSRF или rate-limit |
| 422 | `validation_failed` | `fields: string[]` — человекочитаемые ошибки по полям |
| 419/422/500 | `invalid_action` / `server_error` | Прочее |

### Пагинация / поиск / фильтры / сортировка (единый convention)
Все list-endpoints принимают:
- `q` — поиск (LIKE по searchable-полям сущности);
- `page` (>=1), `limit` (1–100, default 20);
- `sort` — алиас колонки из sortable-набора; `direction` — `asc|desc`;
- фильтры по сущности (см. ниже) — точное совпадение;
- `date_from`, `date_to` — `YYYY-MM-DD`, по date-колонке сущности.

`meta` ответа: `{ page, limit, total, pages, sort, direction, q }`.

### Permissions
Роль пользователя задаёт права (`Auth::can(permission)`). Реестр: `Broken\Core\Rbac` (+ переопределения в settings `rbac.permissions`, редактируются Owner'ом через `PUT /admin/api/roles`).

Роли: `owner` (всё, не редактируется), `admin`, `content_manager`, `content_editor` (легаси-алиас), `smm_manager`, `support`, `moderator`, `developer`, `partner_manager`, `store_manager`, `monitoring_operator`, `auditor`.

Полный список permissions (group: права):
- Общее: `dashboard.view`
- Игры: `games.view`, `games.manage`
- Серверы: `servers.view`, `servers.manage` (легаси), `servers.create`, `servers.edit`, `servers.maintenance`, `servers.archive`, `monitoring.view`
- Контент: `content.manage` (легаси), `news.view`, `news.create`, `news.edit`, `news.publish`, `news.archive`, `pages.view`, `pages.manage`, `seo.manage`, `media.manage` (легаси), `media.upload`, `media.delete`
- Партнёры: `partners.view`, `partners.create`, `partners.edit`, `partners.manage_tier`, `partners.applications`
- Магазин: `store.manage` (легаси), `products.view`, `products.manage`, `orders.view`, `orders.manage`, `orders.refund`, `promos.manage`
- Пользователи: `users.view`, `users.manage`, `users.notes`
- Система: `security.manage`, `settings.manage`, `audit.view`, `system.logs.view`, `roles.manage`

---

## 2. Endpoint-каталог

### 2.0 Meta
`GET /admin/api` → `{data: {role, role_label, permissions[], csrf_token, sections[{id,label,permission}]}}`
Позволяет frontend отрисовать меню по правам и получить CSRF без формы.

### 2.1 Dashboard
`GET /admin/api/dashboard` — `dashboard.view`
→ `{data: {stats: {total_users, new_users, banned_users, total_servers, online_servers, current_players, draft_news, scheduled_news, published_news, open_tickets, pending_partner_applications, visible_partners, orders_pending, orders_paid_total}, latest_orders[10], open_ticket_list[10], server_states[], recent_admin_actions[10], system_warnings[{code,message}], generated_at}}`
Побочно исполняет publishDue() — отложенные новости уходят в свет.

### 2.2 Games (`games.*`)
- `GET /admin/api/games` — list; filters: `enabled`, `game` (slug); sort: `sort_order|name|updated_at|id`; каждая строка с `server_count`.
- `GET /admin/api/games/options` — enabled для селектов (`servers.view`).
- `POST /admin/api/games` — `games.manage`. Body: `{name, slug?, short_name?, description_uk?, description_en?, icon_media_id?, cover_media_id?, sort_order?, enabled?}`.
- `GET/PATCH /admin/api/games/{id}`.
- `POST /admin/api/games/{id}/enable|disable` — `games.manage`.
- `POST /admin/api/games/{id}/archive|restore` — `games.manage`.
- `POST /admin/api/games/reorder` — `{ids: number[]}` в новом порядке.
Удаления нет — только disable/archive. Slug авто-генерируется из name (укр. транслит).

### 2.3 Game servers (`servers.*`) — критический модуль
- `GET /admin/api/servers` — `servers.view`; filters: `game` (slug), `game_id`, `release_status` (`development|testing|coming_soon|online|maintenance|offline|archived`), `visible`, `featured`; sort: `sort_order|name|status|updated_at|id`. Строки включают live-мониторинг: `online, current_players, ping, queried_at, failure_count, last_online_at, last_error`.
- `POST /admin/api/servers` — `servers.create`. Body: `{game_id, name, slug?, internal_name?, short_description_uk/en?, full_description_uk/en?, host?, port?, query_port?, connection_string?, version?, game_mode?, region?, language?('uk'|'en'|'uk,en'), max_players?, image_path?, icon_media_id?, cover_media_id?, visible?, featured?, sort_order?, maintenance_mode?, release_status?, release_date?, metadata?{...}}`.
- `GET/PATCH /admin/api/servers/{id}` — detail содержит `metadata` (декодированный JSON) и live-состояние.
- `POST /admin/api/servers/{id}/show|hide` — `servers.edit` (visible).
- `POST /admin/api/servers/{id}/feature|unfeature` — `servers.edit`.
- `POST /admin/api/servers/{id}/maintenance-on|maintenance-off` — `servers.maintenance`.
- `POST /admin/api/servers/{id}/archive|restore` — `servers.archive`.
- `POST /admin/api/servers/reorder` — `{ids}`.
- `GET /admin/api/monitoring` — `monitoring.view`: live-состояния всех серверов.
Действие всех флагов мгновенное: hide снимает с сайта и sitemap, maintenance-on переводит статус сервера в maintenance на всех публичных страницах, archive прячет из всего.

### 2.4 Partners (`partners.*`)
- `GET /admin/api/partners` — filters: `tier` (slug), `tier_id`, `category` (`community|server|creator|media|organization|other`), `visible`, `featured`, `verified`; date по created_at.
- `POST /admin/api/partners` — `partners.create`. Body: `{name, slug?, tier_id?, category?, short_description_uk/en?, description_uk/en?, logo_media_id?, cover_media_id?, website_url?, discord_url?, youtube_url?, twitch_url?, telegram_url?, other_url?, member_count?, verified?, featured?, visible?, sort_order?, partnership_started_at?, partnership_ended_at?, internal_notes?}`.
- `GET/PATCH /admin/api/partners/{id}`.
- `POST /admin/api/partners/{id}/tier` — `{tier_id: number|null}` — partners.edit.
- `POST /admin/api/partners/{id}/show|hide|feature|unfeature|verify|unverify` — partners.edit.
- `POST /admin/api/partners/{id}/archive|restore`; `POST /admin/api/partners/reorder`.
Tiers: `GET /admin/api/partners/tiers`; `POST` + `PATCH /admin/api/partners/tiers/{id}` (`partners.manage_tier`); `DELETE /admin/api/partners/tiers/{id}` — отказ, если уровень используется.
Applications: `GET /admin/api/partner-applications` (filters: `status`: pending|reviewing|approved|rejected|archived; date), `GET/PATCH /admin/api/partner-applications/{id}` (`partners.applications`). PATCH body: `{status?, internal_comment?, assigned_admin_id?}`.

### 2.5 News CMS (`news.*`)
- `GET /admin/api/news` — `news.view`. ЛЁГКИЙ DTO (без тел): id, slug, status, title_uk/en, category, author, featured, pinned, published_at, scheduled_at, has_en_translation, tags[]. Filters: `status` (draft|review|scheduled|published|archived), `category`/`category_id`, `author_id`, `featured`, `pinned`; sort: `published_at|updated_at|created_at|title|status|id`.
- `POST /admin/api/news` — `news.create`; `PATCH /admin/api/news/{id}` — `news.edit`. Body: `{slug?, title_uk, title_en?, subtitle_uk/en?, excerpt_uk/en?, body_uk|content_json, body_en|content_json_en, category_id?, category?, cover_path?, cover_media_id?, author_name?, featured?, pinned?, status?, scheduled_at?, published_at?, seo_*, og_*, canonical_url?, robots_index?, robots_follow?, tags?: string[]}`.
  - `content_json` — блочный документ (см. §3). `body_uk` строкой = легаси plain text. Отдать можно любое из двух.
  - `update` БЕЗ `slug` не меняет URL. `update` без `status` не меняет статус.
- `PATCH /admin/api/news/{id}/autosave` — сохраняет контент БЕЗ ревизий и смены статуса → `{data: {last_autosaved_at, warnings[]}}`. В body достаточно контентных полей.
- `POST /admin/api/news/{id}/publish` — `news.publish`. Body: `{scheduled_at?}` — дата в будущем = scheduled, без даты = published сейчас.
- `POST /admin/api/news/{id}/unpublish` — → draft.
- `POST /admin/api/news/{id}/archive|restore` — `news.archive`.
- `POST /admin/api/news/{id}/feature|unfeature|pin|unpin` — news.edit.
- `GET /admin/api/news/{id}/revisions` — история (без тел); `POST /admin/api/news/{id}/revisions/{number}/restore` — news.edit; restore создаёт НОВУЮ ревизию.
- Категории: `GET /admin/api/news/categories`, `POST` + `PATCH /admin/api/news/categories/{id}` (`news.edit`): `{name, slug?, description?, icon_media_id?, enabled?, sort_order?}`.
- Теги: `GET /admin/api/news/tags`. Теги статьи синхронизируются полем `tags` при create/update.
- Bulk: `POST /admin/api/news/bulk` — `{action: publish|archive|draft|feature|unfeature|pin|unpin|category, ids: number[], category_id?}`. Permission по action. Ответ: `{ok, updated}`.

### 2.6 Pages (`pages.*`)
- `GET /admin/api/pages` — `pages.view`; filters: `status`, `system` (0/1); строка лёгкая (`has_content` флаг).
- `POST /admin/api/pages` — `pages.manage` (custom page со slug → публично на `/pages/{slug}`).
- `GET/PATCH /admin/api/pages/{id}` — detail содержит `content_rendered`/`content_rendered_en`. Body PATCH: `{slug?, title_uk/en?, description_uk/en?, content_json?, content_json_en?, status?, seo_*, og_image_media_id?, robots_index?, robots_follow?, sort_order?}`.
- `POST /admin/api/pages/{id}/status` — `{status: draft|published|archived}`.
- У system-страниц (is_system=1) контент недоступен — только мета/SEO.

### 2.7 Media (`media.*`)
- `GET /admin/api/media` — `media.manage`; `q`, `page`, `limit`.
- `POST /admin/api/media` — `media.upload`; multipart/form-data, поле `image` (JPG/PNG/WEBP/GIF ≤ 10 МБ; JPEG/PNG получают WebP-копию).
- `PATCH /admin/api/media/{id}` — `{alt_text?, title?}` — media.manage.
- `GET /admin/api/media/{id}/references` — список мест использования.
- `DELETE /admin/api/media/{id}` — `media.delete`; 422 с перечнем ссылок, если файл используется (ссылки проверяются по media_id и по путям в JSON-контенте).

### 2.8 Store (`products.*`, `orders.*`, `promos.manage`)
- Категории: `GET /admin/api/store/categories`; `POST` + `PATCH /admin/api/store/categories/{id}` — products.manage.
- Товары: `GET /admin/api/store/products` — products.view; filters: `category`, `category_id`, `game`/`game_id`, `server_id`, `availability` (available|preorder|unavailable), `active`, `featured`, `type`.
- `POST /admin/api/store/products` + `PATCH /admin/api/store/products/{id}` — products.manage. Body: `{product_key, name, name_en?, description_uk/en?, game_id?|game?, server_id?, category_id?, product_type, type_en?, price, old_price?, currency(UAH|USD|EUR), coin_price?, image?, scope_uk/en?, duration_uk/en?, features_uk/en?: string[], is_active?, featured?, sort_order?, fulfillment_type(manual|entitlement|command), fulfillment_payload?, availability?, release_date?, purchase_limit?}`.
- `POST /admin/api/store/products/{id}/enable|disable|feature|unfeature`; `POST /admin/api/store/products/reorder`.
- Заказы: `GET /admin/api/orders` — orders.view; filters: `status` (pending|pending_ticket|paid|fulfilled|cancelled|refunded), `payment_status` (unpaid|paid|refunded), `fulfillment_status` (none|pending|partial|fulfilled|failed), `user_id`; поиск по коду/товару/юзеру.
- `GET /admin/api/orders/{code}` — detail: items c `product_snapshot`, payments, fulfillment states.
- `PATCH /admin/api/orders/{code}` — orders.manage: `{status?, staff_note?}`.
- `POST /admin/api/orders/{code}/mark-paid` — orders.manage: `{transaction_id?}`.
- `POST /admin/api/orders/{code}/fulfill` — orders.manage: выдаёт entitlements по оплаченным позициям (идемпотентно).
- `POST /admin/api/orders/{code}/refund` — orders.refund.
- Промокоды остаются на легаси HTML-админке (`/admin/store/promos`) и праве `promos.manage`.

### 2.9 Users (`users.*`)
- `GET /admin/api/users` — `users.view`; filters: `role`, `status` (active|banned); date по created_at.
- `GET /admin/api/users/{id}` — полный профиль: заказы, тикеты, entitlements, linked_accounts, notes, audit_history.
- `POST /admin/api/users/{id}/ban` — users.manage: `{reason}`; self-ban и ban owner (не-owner'ом) запрещены.
- `POST /admin/api/users/{id}/unban`.
- `POST /admin/api/users/{id}/role` — users.manage + Owner only: `{role}`.
- `POST /admin/api/users/{id}/notes` — users.notes: `{note}` → заметка с автором.
- `POST /admin/api/users/{id}/revoke-sessions` — users.manage.

### 2.10 RBAC / Audit / System
- `GET /admin/api/roles` — roles.manage: все роли + permissions + labels.
- `PUT /admin/api/roles` — roles.manage + Owner: `{permissions: {role: string[]}}`. Матрица частичная: меняет только присланные роли.
- `GET /admin/api/audit` — audit.view; filters: `user_id`, `entity_type`, `event`; date. Строка: `{id, user_id, username, event, entity_type, entity_id, context{...}, ip_address, created_at}`. Context содержит `previous_data`/`new_data` для diff.
- `GET /admin/api/settings` / `PUT /admin/api/settings` — settings.manage. Поля: `project_name, description_uk/en, discord_invite, support_email, support_links{}, social_links{}, ga4_id, maintenance_mode, maintenance_banner{enabled,text_uk,text_en,link}, registration_enabled, store_enabled, payments_enabled, default_locale(uk|en), default_seo{title_uk,en,description_uk,en}`. Секреты — только .env, через API не пишутся.
- `GET /admin/api/system/logs` — system.logs.view: последние 200 строк app.log.

---

## 3. Блочный документ контента (news + pages)

Канонический формат `content_json` (schema `krai/doc/v1`). Это единственный источник
данных; HTML генерируется backend-рендером (`Broken\Core\ContentDocument`), клиентский
HTML приниматься не будет.

```json
{"schema":"krai/doc/v1","blocks":[ … ]}
```

Блоки:
- `{"type":"paragraph","text":"…"}` (max 10000)
- `{"type":"heading","level":2..4,"text":"…"}`
- `{"type":"image","src":"/assets/…","alt":"…","caption":"…"}` — относительный путь в /assets/ или https
- `{"type":"gallery","items":[{"src","alt"},…≤12]}`
- `{"type":"video","url":"https://…","title":"…"}` (рендерится ссылкой — CSP не даёт iframe)
- `{"type":"quote","text":"…","cite":"…"}`
- `{"type":"unordered_list"|"ordered_list","items":["…"]≤50}`
- `{"type":"divider"}`
- `{"type":"callout","variant":"info|warning|danger|success","title":"…","text":"…"}`
- `{"type":"code","language":"…","code":"…"}`
- `{"type":"button","label":"…","url":"/…|https://…","style":"primary|ghost"}`
- `{"type":"table","header":["…"]≤10,"rows":[["…"]]≤100×10}`
- `{"type":"caption","text":"…"}`

Инлайн-разметка внутри текста (безопасно, парсится после экранирования):
`**bold**`, `*italic*`, `__underline__`, `~~strike~~`, `[label](https://…)` или `[label](/path)`.

Autosave не создаёт ревизии; обычный create/update создаёт по ревизии (лимит 50 на локаль).

---

## 4. Публичные endpoints (frontend сайта)

- `POST /api/checkout` — сессия + CSRF. Body: `{items:[{key,quantity}]≤20, promo_code?}`. Цены берутся из БД (клиент не влияет). Ответ: `{ok, order:{code,status,total,currency}}`. Статус заказа `pending_ticket` пока `payments_enabled=false`.
- `POST /api/payments/webhook` — HMAC: заголовок `X-KRAI-Signature: hex(hmac_sha256(rawBody, PAYMENTS_WEBHOOK_SECRET))`. Payload: `{event, payment:{provider, provider_transaction_id, order_code, amount, status}}`. Идемпотентен по (provider, tx). `status=…paid…` → order paid + auto-fulfillment entitlement-позиций.
- `POST /api/monitoring/ingest` — Bearer `MONITORING_INGEST_TOKEN`, schema `krai-monitor/v1`. Теперь принимает slug ЛЮБОГО сервера из `game_servers` (не только Minecraft) — пишет live-состояние + историю.
- `GET /api/monitoring`, `/api/status` — как раньше, но данные из game_servers/server_monitoring.
- `POST /partners/apply` — сессия + CSRF: заявка в партнёры → `{ok, application_id}`.
- `POST /api/promo/validate` — без изменений.
- Превью: `/news/{slug}?preview=1` (news.view) и `/pages/{slug}?preview=1` (pages.view) — любые статусы, noindex.

---

## 5. Схемы данных (новое)

Таблицы: `games`, `game_servers`, `server_monitoring`, `news_categories`, `news_tags`, `article_tag`, `article_revisions`, `partner_tiers`, `partners`, `partner_applications`, `store_categories`, `order_items`, `payments`, `fulfillment_attempts`, `site_pages`, `media`, `user_notes`. Расширения: `news_articles` (+30 колонок, `status`, `created_at`), `product_catalog` (+11), `orders` (+11), `audit_logs` (+entity_type/entity_id).

Схема полностью: `database/schema.sql` + миграции `database/migrations/006…012`.

Инструменты: `php bin/migrate.php` (бейзлайнит легаси-схему, идемпотентен), `php bin/seed.php` (переносит контент из config/content.php в БД, идемпотентен), `npm run test:backend` (изолированная локальная тестовая БД через PowerShell 7; прямой запуск с preview/production конфигурацией запрещён).

---

## 6. Ключевые гарантии (для UI-состояний)

1. Порядок полей валидируется на backend: `422 + fields[]` — показывай как список ошибок формы.
2. Все статусы/enum'ы валидируются — недопустимое значение = 422, не тихая деградация.
3. Bulk-операции не падают целиком: `{ok, updated}` — часть строк могла не пройти.
4. Order lifecycle: `pending|pending_ticket → paid → fulfilled`; отдельно `payment_status` и `fulfillment_status`. Отмена/возврат — через PATCH status / refund.
5. fulfillment_attempts: (order_item_id, attempt) unique — retry безопасен.
6. Payments: (provider, provider_transaction_id) unique — replay webhook безопасен.
7. Медиа-удаление блокируется при ссылках (422 + список) — UI должен показывать список.
8. SEO: изменение slug новости автоматически ставит 301 `/news/{old}→{new}` (cms.redirects).
