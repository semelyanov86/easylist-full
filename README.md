# Easylist

Персональный ассистент для управления поиском работы и повседневными списками покупок. Отслеживание откликов на вакансии, AI-анализ компаний, генерация сопроводительных писем, Kanban-доска статусов и многое другое.

## Стек

| Слой          | Технологии                                                 |
|---------------|------------------------------------------------------------|
| Backend       | PHP 8.5 (поддерживается ^8.4), Laravel 13, Fortify, Sanctum, laravel/passkeys (WebAuthn), Pulse |
| Frontend      | Vue 3, TypeScript 6, Inertia.js v3, Tailwind CSS v4, shadcn-vue (reka-ui), Lucide (`@lucide/vue`) |
| Сборка        | Vite 8 (Rolldown), SSR опционально (`INERTIA_SSR_ENABLED`)                |
| Маршрутизация | Laravel Wayfinder (type-safe TS-функции для роутов)                       |
| ИИ            | polza.ai (по умолчанию), Claude skill-сервер или OpenAI Responses API          |
| Качество кода | PHPStan (max), ESLint + FSD-плагин, Prettier, Pint, Rector                |
| Тесты         | PHPUnit 13                                                                |
| Production    | Laravel Octane (RoadRunner) под systemd, очереди — Supervisor, планировщик — cron |
| Локально      | Octane (FrankenPHP) или Docker Compose (FrankenPHP + Nginx + MySQL + Redis) |

## Основные возможности

### Трекер вакансий

- Добавление вакансий с данными: название, компания, город, зарплата, ссылка на вакансию, ссылка на резюме
- **Два режима просмотра**: таблица с пагинацией и Kanban-доска с перетаскиванием между статусами
- **Пользовательские статусы** с настраиваемыми цветами (15 цветов) и порядком
- **Категории вакансий** с привязкой валюты (RUB/USD/EUR)
- **Избранные вакансии** — быстрый доступ к важным откликам
- Фильтрация по статусу, категории, дате и поиск по названию/компании
- Soft delete — удалённые вакансии можно восстановить

#### Вкладки вакансии

| Вкладка | Описание |
|---------|----------|
| Обзор | Основная информация, теги навыков, лента активности |
| Комментарии | Заметки и комментарии к вакансии |
| Документы | Файлы и ссылки (резюме, портфолио, рекомендации, сертификаты, сопроводительные письма) |
| Компания | AI-анализ компании (отзывы, новости, стек технологий) |
| Контакты | Контактные лица (email, телефон, LinkedIn, Facebook, WhatsApp) |
| Задачи | Задачи по вакансии с дедлайнами и синхронизацией с TickTick |

#### Публичный доступ

Вакансию можно расшарить по UUID-ссылке — получатель увидит основную информацию без авторизации.

### AI-функции

Все AI-функции доступны только Premium-аккаунтам (`users.is_premium`, переключается командой `user:toggle-premium`).

| Функция | Описание | Модель polza по умолчанию |
|---------|----------|---------------------------|
| Анализ компании | Отзывы, новости, стек, ключевые ссылки | `x-ai/grok-4.3` + веб-поиск |
| Извлечение навыков | Автоматическое определение тегов из описания вакансии | `google/gemini-3.1-flash-lite` |
| Поиск контактов | Поиск рекрутеров и HR по LinkedIn/email | `x-ai/grok-4.3` + веб-поиск |
| Форматирование текста | AI-форматирование описаний и заметок | `google/gemini-3.1-flash-lite` |
| Сопроводительное письмо | Генерация персонализированного cover letter | `google/gemini-3.1-pro-preview` |

Провайдер выбирается переменной `AI_PROVIDER` (`config/ai.php`):

- `polza` (по умолчанию) — прямые запросы к OpenAI-совместимому API polza.ai. Промпты хранятся в приложении: `resources/ai/prompts/*.md`, шаблон письма — `resources/ai/templates/cover-letter.tex`. Ключ — `POLZA_API_KEY`, модель любой задачи можно переопределить через `POLZA_MODEL_*`.
- `claude` — прежний skill-сервер `ask.sergeyem.ru` (`AI_FORMATTER_URL`, `AI_FORMATTER_TOKEN`); промпты живут в скиллах на сервере.

`AI_PROVIDER=openai` направляет все пять задач в OpenAI Responses API. Добавьте `OPENAI_API_KEY` в серверный `.env`. Модель по умолчанию — `gpt-6.2-sol`. Форматирование, теги и письма используют `high`, исследование компании и поиск контактов — `xhigh` с обязательным веб-поиском. Параметры задаются через `OPENAI_MODEL`, `OPENAI_REASONING_EFFORT` и `OPENAI_RESEARCH_REASONING_EFFORT`.

Для долгого исследования из карточки вакансии нужен работающий обработчик очереди (на сервере — `queue-easylist`). После изменения `AI_PROVIDER` обновите кеш конфигурации, перезагрузите Octane и перезапустите воркеры, как при штатном деплое.

### Списки покупок

- Папки для организации списков (с иконками)
- Списки покупок с товарами: название, описание, количество, тип, цена
- Отметка товара как купленного, звёздочка для приоритетных
- Перетаскивание для изменения порядка (списки, папки, товары)
- Публичный доступ по ссылке (UUID)
- Отправка списка по email
- Массовые действия: снять все отметки, удалить все товары

### Дашборд

7 виджетов с ленивой загрузкой и skeleton-анимацией:

- **Недавняя активность** — лента изменений по вакансиям
- **Задачи** — невыполненные задачи с дедлайнами
- **Воронка вакансий** — распределение по статусам (с фильтром по категории)
- **Избранные вакансии** — закреплённые вакансии
- **Последние вакансии** — недавно добавленные
- **Востребованные навыки** — топ навыков по всем вакансиям
- **Динамика откликов** — график подачи заявок во времени

### Аутентификация

- Регистрация и вход по email/паролю
- Сброс и смена пароля
- Подтверждение email
- **Двухфакторная аутентификация (2FA)**: TOTP (Google Authenticator, Authy и др.)
- **Аппаратные ключи безопасности (YubiKey, FIDO2)** как второй фактор: после пароля вход подтверждается касанием ключа (WebAuthn на базе `laravel/passkeys`)
- Коды восстановления
- **API-токены** (Laravel Sanctum) для внешних интеграций

### Настройки

- Профиль: имя, email, раздел «О себе»
- Смена пароля
- Внешний вид: светлая / тёмная тема / системная
- Управление 2FA и аппаратными ключами безопасности
- API-токены: создание и отзыв
- Пользовательские статусы вакансий
- Интеграция с TickTick (токен и ID списка)

### PWA

Приложение поддерживает установку на устройство как Progressive Web App (standalone-режим, иконки, тёмная тема).

### REST API (v1)

Полноценный API в формате JSON:API (`application/vnd.api+json`) с аутентификацией через Sanctum-токены. Спецификация — `documentation/openapi.yaml`.

- `/api/v1/me` — текущий пользователь
- `/api/v1/jobs` — CRUD вакансий, смена статуса, избранное, шаринг
- `/api/v1/jobs/{job}/comments` — комментарии
- `/api/v1/jobs/{job}/documents` — документы
- `/api/v1/jobs/{job}/contacts` — контакты
- `/api/v1/job-categories` — категории и вакансии по категории
- `/api/v1/statistics` — статистика для дашборда
- `/api/v1/tasks/pending` — незавершённые задачи
- `/api/v1/lists`, `/api/v1/items`, `/api/v1/folders` — списки покупок
- Публичные эндпоинты: `/api/v1/public/jobs/{uuid}`, `/api/v1/links/{uuid}`

### Как подключить MCP

EasyList сам работает как MCP-сервер (`laravel/mcp`, транспорт Streamable HTTP): `https://easylist.sergeyem.ru/mcp`. Доступ по OAuth 2.1 (Laravel Passport) с динамической регистрацией клиента и PKCE. Клиент регистрируется сам, вход — обычным аккаунтом EasyList (пароль и второй фактор: TOTP или ключ безопасности), затем экран согласия. Инструменты покрывают вакансии, справочники, комментарии, документы, контакты, задачи, статистику, AI-анализ и списки покупок.

- **claude.ai**: «Настройки → Коннекторы → Add custom connector», URL `https://easylist.sergeyem.ru/mcp`, затем «Connect» и вход в EasyList.
- **Claude Code**: `claude mcp add --transport http easylist https://easylist.sergeyem.ru/mcp`, затем в сессии `/mcp` → `easylist` → «Authenticate».
- Выданные доступы видны и отзываются в «Настройки → Подключённые приложения».
- Локальная отладка: `php artisan mcp:inspector mcp`.

## Архитектура

**Backend** — тонкие контроллеры (Form Request → Action → Inertia/Resource), бизнес-логика в Action-классах `app/Actions/<Домен>/` с методом `execute()`, DTO — `spatie/laravel-data` в `app/Data`. Eloquent-модели только для работы с БД и на фронтенд не передаются. Внешние сервисы (ИИ, TickTick) — через интерфейсы `app/Contracts` с Fake-реализациями для тестов.

**Frontend** — Feature-Sliced Design (FSD):

```
resources/js/
├── app.ts, ssr.ts  # Точки входа Inertia (клиент / SSR)
├── pages/          # Страницы (Inertia)
├── widgets/        # Сложные UI-блоки (app-shell, jobs-kanban, дашборд-виджеты)
├── features/       # Пользовательские сценарии (job, shopping-list, settings, two-factor)
├── entities/       # Бизнес-сущности (user, job, contact, skill и др.)
├── shared/         # UI-компоненты shadcn-vue, composables, утилиты, типы
└── actions/, routes/, wayfinder/  # Генерируются Wayfinder, в git не хранятся
```

Импорты строго по иерархии: `pages` → `widgets` → `features` → `entities` → `shared` (проверяет ESLint).

Подробные правила для разработчиков и AI-агентов — `.ai/guidelines/*.md`; Laravel Boost собирает их в `AGENTS.md` и `CLAUDE.md` (`php artisan boost:update`). Сгенерированные файлы вручную не правятся.

## Требования

- PHP >= 8.4 (прод и CI — 8.5)
- Node.js >= 20 (CI — 22)
- Composer
- MySQL (прод) / SQLite (локально и в тестах)
- [Task](https://taskfile.dev) — для команд из `Taskfile.yml`

## Установка

```bash
git clone <repo-url> easylist
cd easylist

# Установка зависимостей
composer install
npm install

# Конфигурация
cp .env.example .env
php artisan key:generate
php artisan passport:keys   # RSA-ключи OAuth для MCP (storage/oauth-*.key, не в git)

# База данных
php artisan migrate --seed

# Wayfinder (генерация TS-функций для роутов; при сборке Vite делает это сам)
php artisan wayfinder:generate --with-form

# Сборка фронтенда
npm run build
```

Или через Task-runner:

```bash
task install
```

## Разработка

```bash
# Laravel + очередь + логи (pail) + Vite одной командой
composer run dev

# Octane (FrankenPHP) на http://127.0.0.1:8000, с авто-перезагрузкой
task start-dev
npm run dev

# Docker: FrankenPHP + Nginx + MySQL + Redis (APP_ENV=local, порты 8080/8443) + Vite HMR
task dev
```

Полный список команд — `task --list`.

## Команды качества

| Команда | Описание |
|---------|----------|
| `task all` | Автоисправления + все проверки + тесты (перед коммитом) |
| `task fix` | Rector, Pint, ESLint, Prettier, composer normalize |
| `task check` | composer validate/audit, Rector, PHPStan, typecheck/ESLint/Prettier, сборка |
| `task phpstan` | Статический анализ (уровень max) |
| `task rector` | Проверка Rector (dry-run) |
| `task type-check` | Проверка TypeScript (`vue-tsc --noEmit`) и ESLint |
| `task test` | Pint (проверка стиля) + все PHPUnit-тесты |
| `task lint` | Синтаксическая проверка PHP (phplint) |
| `task fixcs` | Форматирование PHP (Pint) |
| `task generate` | Генерация Wayfinder-функций |

Те же проверки выполняет CI (`.github/workflows/ci.yml`) на PHP 8.5 при push и PR в `main`/`develop`.

## Управление пользователями

```bash
# Создать пользователя (пароль будет сгенерирован и показан в консоли)
php artisan user:create "Иван Иванов" ivan@example.com

# Создать пользователя с premium-статусом
php artisan user:create "Иван Иванов" ivan@example.com --premium

# Переключить premium-статус (включить/выключить)
php artisan user:toggle-premium ivan@example.com

# Удалить пользователя (с подтверждением, удаляет вакансии и документы)
php artisan user:delete ivan@example.com

# Удалить без подтверждения
php artisan user:delete ivan@example.com --force

# Синхронизация задач с TickTick
php artisan ticktick:sync
```

## Тестирование

```bash
# Все тесты
php artisan test --compact

# Конкретный файл
php artisan test --compact tests/Feature/Auth/AuthenticationTest.php

# По имени
php artisan test --compact --filter=test_login_screen_can_be_rendered

# Реальные e2e-запросы к polza.ai (платно, нужен POLZA_API_KEY в .env)
task test:e2e

# Реальные запросы к OpenAI (платно, нужен OPENAI_API_KEY в локальном .env)
task test:e2e:openai
```

Тесты работают на SQLite в памяти с синхронной очередью; внешние сервисы (ИИ, TickTick) подменяются Fake-реализациями из `app/Services`. Группы `e2e-polza` и `e2e-openai` запускаются отдельно.

## Деплой

Прод — `easylist.sergeyem.ru` на сервере vds01 (сайт описан в Ansible-репозитории `web-server`).

- **Автоматически:** push в `main` запускает `.github/workflows/deploy.yml`. Раннер подключается по SSH и на сервере от пользователя `site_easylist` выполняет: `git reset --hard origin/main` → `composer install --no-dev` → `npm ci && npm run build` → `migrate --force` → `optimize:clear` → `systemctl reload octane-easylist` → `queue:restart`. Секреты: `DEPLOY_SSH_USER`, `DEPLOY_SSH_HOST`, `DEPLOY_SSH_PORT`, `DEPLOY_SSH_KEY`.
- **Вручную:** `task deploy` (те же шаги), `task ssh` — shell на сервере в каталоге приложения.

Рантайм на сервере:

- Octane (RoadRunner, порт 8104) — systemd-сервис `octane-easylist.service`. После любого обновления кода нужен `sudo systemctl reload octane-easylist.service`, иначе Octane продолжит отдавать старый код из памяти.
- Очереди — Supervisor (программа `queue-easylist`); деплой делает `queue:restart`, и Supervisor поднимает воркеры уже с новым кодом. Планировщик (`ticktick:sync` ежедневно в 06:00) — cron.

## Лицензия

Проприетарная. Все права защищены.
