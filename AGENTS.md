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
- `telegram_recipients`: name, chat_id (unique), username, is_active, last_sent_at, last_error — кому слать уведомления о заказах (CRUD в админке)
- `pages`: slug (`agreement`, `privacy`), title, body (HTML из редактора админки) — тексты страниц магазина; по умолчанию заполняются `PageSeeder` (не перезаписывает правки)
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
| GET | `/pages/{slug}` | текстовая страница (`agreement`, `privacy`) |
| POST | `/orders` | оформление заказа `{name, phone, items:[{product_id, quantity}], visitor_id}` — цены считает сервер |
| POST | `/events` | пачка событий аналитики |

Админский «API» — это Filament (серверный рендер через Livewire), отдельные REST-роуты для админки не нужны.

## События аналитики

`page_view`, `product_view`, `add_to_cart`, `remove_from_cart`, `checkout_start`, `order_placed`. Отправка пачками, `navigator.sendBeacon` при закрытии вкладки.

## Команды

```bash
cp .env.example .env            # заполнить APP_KEY, пароли БД, ADMIN_*, TELEGRAM_BOT_TOKEN
docker compose run --rm app php artisan key:generate --show   # → вставить в APP_KEY
docker compose up -d --build
docker compose exec app php artisan migrate --seed            # админ из ADMIN_* + разделы + текст соглашения
docker compose exec app php artisan db:seed --class=DemoSeeder  # (опц.) демо-каталог, заказы, визиты

docker compose exec app php artisan test        # тесты (SQLite in-memory, dev-БД не трогают)
docker compose up -d --build nginx              # пересобрать магазин после правок в shop/
docker compose --profile dev up shop-dev        # магазин с hot-reload на :5173
docker compose restart queue                    # после правок в Job-классах
docker compose exec app php artisan shop:reset  # ПЕРЕД ПРОДОМ: удалить демо-каталог, заказы, статистику, контакты, фото
                                                # (остаются админы, Telegram-получатели, разделы, тексты страниц; --keep-catalog — только заказы/статистика; --force — без вопроса)
```

- Локально PHP/Node не установлены — всё через контейнеры. npm-команды: `docker run --rm -v "$PWD/shop":/app -w /app node:22-alpine npm …`
- Локальный порт `HTTP_PORT=8088` (8080 занят другим проектом на этой машине).
- Telegram: создать бота у @BotFather → `TELEGRAM_BOT_TOKEN` в `.env` (затем `docker compose up -d app queue`). Получатели — в админке «Настройки → Telegram-уведомления»: сотрудник пишет боту /start → «Найти в боте» (getUpdates, Telegram хранит ~24 ч) → отметить; либо вручную по chat id. Кнопка «Тест» шлёт проверочное сообщение. Если один получатель заблокировал бота — остальные получают, ошибка видна в списке; job повторяется, только если не доставлено никому. В уведомлении ссылка «Перейти к заказу» строится из `APP_URL`: Telegram делает её кликабельной только для адреса, доступного извне — с `localhost` приходит простым текстом. Локально `APP_URL=http://<IP компьютера в Wi-Fi>:8088` (сейчас 192.168.1.10; меняется вместе с IP), на проде — домен.

## Продакшн

- Сайт: https://casual-elegance.shop, код на сервере: `/opt/casual-elegance` (git clone, ветка `main`).
- На сервере живут и другие проекты (`yeral`, `sponsored`). Порты 80/443 держит общий прокси `edge-caddy-1` (`/srv/edge`), он же выпускает сертификаты. Caddy на хосте отключён — не включать.
- Схема: `edge-caddy-1` → Docker-сеть `edge` → `casual-elegance-shop:80` (алиас `nginx` магазина) → `app`.
- Файлы, которые есть только на сервере (не в git):
  - `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://casual-elegance.shop`, `HTTP_PORT=127.0.0.1:8088`, `SESSION_SECURE_COOKIE=true`;
  - `docker-compose.override.yml`: подключает `nginx` к внешней сети `edge` с алиасом;
  - конфиг сайта в `/srv/edge/sites/` (`casual-elegance.caddy`): прокси, редирект с `www`, заголовок `X-Robots-Tag: noindex` на время демо.

```bash
# обновление
cd /opt/casual-elegance && git pull
docker compose up -d --build
docker compose exec app composer install --no-interaction
docker compose exec -u www-data app php artisan migrate --force
docker compose restart queue nginx

# после правок в /srv/edge/sites
docker exec edge-caddy-1 caddy validate --config /etc/caddy/Caddyfile \
  && docker exec edge-caddy-1 caddy reload --config /etc/caddy/Caddyfile

# переход на реальные данные (удалит каталог, контакты, все заказы и статистику)
docker compose exec -u www-data app php artisan shop:reset
```

- `HTTP_PORT` — только с `127.0.0.1:`, иначе Docker откроет порт наружу в обход ufw.
- Artisan-команды, которые пишут файлы, запускать с `-u www-data`, иначе папки с фото достанутся root и загрузка из админки сломается.
- После пересоздания `app` перезапускать `nginx`: он помнит старый IP контейнера → 502.
- `DemoSeeder` запускается один раз (повтор падает на уникальных slug) и требует Faker из dev-зависимостей → не ставить с `--no-dev`, пока он нужен.
- Пароли БД и `ADMIN_*` применяются только при создании базы/админа; последующая правка `.env` их не меняет.
- `docker compose down -v` удаляет базу.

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
- [x] Пользовательское соглашение: текст в БД, правится в админке «Настройки → Тексты страниц» (исходник по умолчанию — `backend/database/seeders/pages/agreement.html`)
- [x] Политика конфиденциальности `/privacy`: там же в админке (исходник — `backend/database/seeders/pages/privacy.html`). На уже развёрнутой базе добавить: `php artisan db:seed --class=PageSeeder --force` (правки других страниц не трогает)
- [ ] В соглашении и политике заполнить реквизиты продавца (плейсхолдер `[укажите ИП…]`), согласовать текст с юристом
- [x] Прод развёрнут (2026-12-15): https://casual-elegance.shop, HTTPS, пока с демо-данными — см. «Продакшн»
- [ ] Прод, перед открытием: `shop:reset`, реальные контакты и каталог, убрать `noindex`
- [ ] Прод: бэкапы БД и `backend/storage/app/public` с копией вне сервера
- [x] Логотип (вешалка на розовом круге) и фирменные цвета: розовый `#f4b5d0` / акцент `#c4508a` / чёрный
- [x] Telegram-получатели в БД + CRUD, команда `shop:reset`, телефон с +993, иерархия категорий в админке

## Решения и заметки

- Админка на Filament вместо отдельного SPA — быстрее, адаптивна; все таблицы `->stackedOnMobile()` (карточки на телефоне).
- Своя аналитика — данные у себя, без сторонних скриптов; события шлются только после согласия. Источник визита = utm_source или домен referrer первого события сессии.
- Цены в заказе всегда берутся из БД (клиентские цены игнорируются); позиции хранят снимок названия и цены.
- «Оформить сразу» не трогает корзину: товар кладётся в `cart.buyNow`, `/checkout?mode=now`.
- Ссылки на файлы относительные (`/storage/...`), чтобы картинки работали с любого хоста/IP.
- Логотип: исходник обрезан в круг с прозрачным фоном → `shop/public/{logo.png,logo-128.png,favicon.png,apple-touch-icon.png,icon-192/512.png}`, для админки `backend/public/images/{logo-128,favicon}.png` (nginx `/images/` → Laravel public), бренд админки — `resources/views/filament/brand.blade.php`.
- Телефон в оформлении: предзаполнен `+993 `, формат `+993 65 123456`, для +993 требуется ровно 8 цифр, введённая после кода «8» отбрасывается; поле редактируемо (иностранные номера 6–15 цифр).
- Категории в админке — «папки»: список показывает один уровень (`?parent=ID`), тап по категории с детьми открывает их, хлебные крошки, «Подкатегория» создаёт с предзаполненным родителем, массовое «Переместить в…» (защита от циклов), поиск — по всем уровням. Счётчик товаров включает подкатегории. При удалении категории её дети поднимаются на уровень выше.
- Валюта `SHOP_CURRENCY` (по умолчанию TMT), часовой пояс `APP_TIMEZONE` (Asia/Ashgabat) — поменять в `.env`.

## Подводные камни (Filament 5 / окружение)

- В замыканиях Filament параметры внедряются **по имени**: `$query`, `$record`, `$state`, `$data`, `$get`, `$set`. `fn ($q)` получит `null`.
- ChartWidget уже имеет `public ?string $filter` — не переобъявлять в трейтах (fatal), значение по умолчанию ставить в `mount()`.
- Контейнер получает `APP_ENV`/`DB_*` из окружения Docker → в `phpunit.xml` нужны `<server … force="true">`, иначе тесты пойдут в dev-MySQL и `RefreshDatabase` его очистит.
- Tailwind 4: свои составные классы (`btn`, `input`…) объявляются через `@utility`, а не `.class {}`.
- Laravel-скелет приносит свои `AGENTS.md/CLAUDE.md` в `backend/` — удалены, справочник один (этот файл).
- Livewire 4 отдаёт скрипт по пути `/livewire-<hash>/livewire.js` → в nginx правило `^/livewire` без слэша, иначе вернётся index.html магазина и админка не работает.
- `ListRecords` уже имеет `$parentRecord`/`getParentRecord()` (nested resources) — свои свойства так не называть.
- Модалки действий Filament не рендерятся в HTML Livewire-тестов — проверять результат через БД/`assertSet`, а не `assertSee`.
- В своих Blade-вставках для Filament (бренд и т.п.) Tailwind-классы вроде `h-9`/`flex` не работают: в Filament только его собственный CSS → inline-стили.
- Виджеты-графики помечены `$isLazy = false` (у ленивых виджетов в ru нет перевода `filament::loading.label`).
