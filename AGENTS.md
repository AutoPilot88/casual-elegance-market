# Casual Elegance — MVP магазин

Краткий справочник по проекту. **Обновлять по ходу реализации** (статус, решения, команды).

## Состав

| Часть | Стек | Где | URL (локально) |
|---|---|---|---|
| База (backend) | PHP 8.3, Laravel 13, MariaDB 11.8, очередь `database` | `backend/` | `http://localhost:8088/api/...` |
| Магазин (shop) | Vue 3 + Vite 7 + Pinia + Tailwind 4, IndexedDB (`idb-keyval`), PhotoSwipe 5 | `shop/` | `http://localhost:8088/` |
| Админка (admin) | Filament 5 (внутри Laravel) | `backend/app/Filament` | `http://localhost:8088/admin` |
| Инфраструктура | Docker Compose: `nginx`, `app` (php-fpm), `queue`, `db` | `docker/`, `docker-compose.yml` | |

nginx: `/` → собранный SPA магазина, `/api`, `/admin`, `/livewire`, `/storage` → Laravel.

## Ключевые требования

**Общее:** 90% трафика — мобильные браузеры → mobile-first верстка, крупные тап-зоны, user-friendly UX.

**Магазин** (без авторизации, без серверных сессий):
- Страницы: Главная (дерево категорий + новые товары «В наличии»/«Предзаказ»), Категории (каждая категория с 10–20 товарами), Категория, Товар, Корзина, Оформление, Контакты.
- Категории вложенные (parent_id).
- Товар: картинки (тап → полноэкранный просмотр с pinch-zoom), описание, размеры, габариты, раздел (В наличии / Предзаказ), селектор количества, цена, «Оформить сразу», «Добавить в корзину».
- Корзина: изменение количества, удаление, очистка, переход к оформлению.
- Оформление: нередактируемый список, количество/суммы, обязательные имя и телефон → `POST /api/shop/orders` → БД → уведомление в Telegram (через очередь).
- Корзина, имя, телефон, согласие, visitor_id — в IndexedDB браузера.
- Своя аналитика (вместо AppMetrica/Метрики): события отправляются только после согласия в cookie/consent-баннере.

**Админка** (логин/пароль): CRUD категорий, товаров, разделов, контактов, заказов; статистика заказов; статистика посещений. Списки на мобильном — карточками.

## Модель данных

- `categories`: parent_id, name, slug, image, sort, is_active
- `sections`: name, slug (`in-stock`, `preorder`), sort, is_active
- `products`: category_id, section_id, name, slug, description, sizes, dimensions, price, is_active, sort
- `product_images`: product_id, path, sort
- `contacts`: type (phone/instagram/tiktok/telegram/whatsapp/wechat/email/address), label, value, url, sort, is_active
- `orders`: number, customer_name, customer_phone, total, status (new/processing/completed/cancelled), comment, visitor_id, telegram_sent_at
- `order_items`: order_id, product_id (nullable), product_name, price, quantity, subtotal — снимок цены на момент заказа
- `analytics_events`: visitor_id, session_id, type, path, product_id, referrer, utm_*, device, created_at
- `users`: администраторы

## API магазина (`/api/shop`)

| Метод | Путь | Назначение |
|---|---|---|
| GET | `/config` | название магазина, валюта |
| GET | `/home` | дерево категорий + новые товары по разделам |
| GET | `/categories` | дерево категорий |
| GET | `/catalog` | категории верхнего уровня с товарами (до 20) |
| GET | `/categories/{slug}` | категория + товары (вкл. подкатегории), пагинация |
| GET | `/products?ids=1,2` | товары по id (актуализация корзины) |
| GET | `/products/{slug}` | карточка товара |
| GET | `/contacts` | контакты |
| POST | `/orders` | оформление заказа `{name, phone, items:[{product_id, quantity}], visitor_id}` — цены считает сервер |
| POST | `/events` | пачка событий аналитики |

Админский «API» — это Filament (серверный рендер через Livewire), отдельные REST-роуты для админки не нужны.

## События аналитики

`page_view`, `product_view`, `add_to_cart`, `remove_from_cart`, `checkout_start`, `order_placed`. Отправка пачками, `navigator.sendBeacon` при закрытии вкладки.

## Команды

```bash
cp .env.example .env            # заполнить APP_KEY, пароли БД, ADMIN_*, TELEGRAM_*
docker compose run --rm app php artisan key:generate --show   # → вставить в APP_KEY
docker compose up -d --build
docker compose exec app php artisan migrate --seed            # админ из ADMIN_* + разделы
docker compose exec app php artisan db:seed --class=DemoSeeder  # (опц.) демо-каталог, заказы, визиты

docker compose exec app php artisan test        # тесты (SQLite in-memory, dev-БД не трогают)
docker compose up -d --build nginx              # пересобрать магазин после правок в shop/
docker compose --profile dev up shop-dev        # магазин с hot-reload на :5173
docker compose restart queue                    # после правок в Job-классах
```

- Локально PHP/Node не установлены — всё через контейнеры. npm-команды: `docker run --rm -v "$PWD/shop":/app -w /app node:22-alpine npm …`
- Локальный порт `HTTP_PORT=8088` (8080 занят другим проектом на этой машине).
- Telegram: создать бота у @BotFather → `TELEGRAM_BOT_TOKEN`; написать боту/добавить в группу → chat id из `https://api.telegram.org/bot<TOKEN>/getUpdates` → `TELEGRAM_CHAT_ID` (можно несколько через запятую). Кнопка «Открыть в админке» появляется только при `APP_URL` на https.

## Структура

```
docker-compose.yml, .env(.example)      # один .env на всё: compose + Laravel (переменные окружения перекрывают backend/.env)
docker/php/Dockerfile                   # php-fpm 8.3 + composer
docker/nginx/{Dockerfile,default.conf}  # multi-stage: сборка shop → nginx
backend/
  app/Models, app/Enums (OrderStatus, ContactType)
  app/Http/Controllers/Shop/            # Catalog, Order, Event — API магазина
  app/Jobs/SendOrderToTelegram.php, app/Services/Telegram.php
  app/Filament/Resources/*              # CRUD: Categories, Products, Sections, Contacts, Orders
  app/Filament/Pages/{OrderStats,VisitStats}.php, app/Filament/Widgets/*   # статистика
  config/shop.php                       # валюта, telegram, админ
  database/seeders/{DatabaseSeeder,SectionSeeder,DemoSeeder}.php
  tests/Feature/*                       # API, рендер всех страниц админки, CRUD, виджеты
shop/src/
  pages/*, components/*, stores/{cart,customer,ui}.js
  lib/{api,storage,analytics,format}.js
```

## Статус

- [x] Docker-инфраструктура (nginx, app, queue, db; профиль dev для shop)
- [x] Backend: модели, миграции, сидеры (демо-данные с картинками)
- [x] Backend: API магазина, заказы (цены считает сервер), Telegram через очередь, аналитика, rate-limit
- [x] Админка: CRUD всех сущностей, таблицы-карточки на мобильном, мульти-загрузка фото с ресайзом, статистика заказов/посещений
- [x] Магазин: все страницы, корзина/«Оформить сразу», IndexedDB, лайтбокс с pinch-zoom, consent-баннер, своя аналитика
- [ ] Тексты пользовательского соглашения (сейчас шаблон в `shop/src/pages/AgreementPage.vue`)
- [ ] Прод: домен + HTTPS, бэкапы БД, `APP_ENV=production`, `APP_DEBUG=false`
- [ ] Реальные логотип/цвета (сейчас нейтральный стиль: крем/чёрный/золото)

## Решения и заметки

- Админка на Filament вместо отдельного SPA — быстрее, адаптивна; все таблицы `->stackedOnMobile()` (карточки на телефоне).
- Своя аналитика — данные у себя, без сторонних скриптов; события шлются только после согласия. Источник визита = utm_source или домен referrer первого события сессии.
- Цены в заказе всегда берутся из БД (клиентские цены игнорируются); позиции хранят снимок названия и цены.
- «Оформить сразу» не трогает корзину: товар кладётся в `cart.buyNow`, `/checkout?mode=now`.
- Ссылки на файлы относительные (`/storage/...`), чтобы картинки работали с любого хоста/IP.
- Валюта `SHOP_CURRENCY` (по умолчанию TMT), часовой пояс `APP_TIMEZONE` (Asia/Ashgabat) — поменять в `.env`.

## Подводные камни (Filament 5 / окружение)

- В замыканиях Filament параметры внедряются **по имени**: `$query`, `$record`, `$state`, `$data`, `$get`, `$set`. `fn ($q)` получит `null`.
- ChartWidget уже имеет `public ?string $filter` — не переобъявлять в трейтах (fatal), значение по умолчанию ставить в `mount()`.
- Контейнер получает `APP_ENV`/`DB_*` из окружения Docker → в `phpunit.xml` нужны `<server … force="true">`, иначе тесты пойдут в dev-MySQL и `RefreshDatabase` его очистит.
- Tailwind 4: свои составные классы (`btn`, `input`…) объявляются через `@utility`, а не `.class {}`.
- Laravel-скелет приносит свои `AGENTS.md/CLAUDE.md` в `backend/` — удалены, справочник один (этот файл).
- Livewire 4 отдаёт скрипт по пути `/livewire-<hash>/livewire.js` → в nginx правило `^/livewire` без слэша, иначе вернётся index.html магазина и админка не работает.
- Виджеты-графики помечены `$isLazy = false` (у ленивых виджетов в ru нет перевода `filament::loading.label`).
