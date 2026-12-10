# CLAUDE.md — DevFlow

Инструкции для Claude Code по работе с этим проектом. Следуй им при любых правках.

## Суть проекта

Одностраничное приложение-чек-лист для рабочего процесса разработчика по задаче Jira:
вставил ссылку на задачу → приложение нашло/создало задачу в своей БД → показало чек-лист
из стандартных шагов разработки (Story Points → ветка → PR → ревью → Jira → трек времени →
отправка PR) → каждый пункт при выполнении помогает сделать сопутствующее действие
(скопировать текст/команду, попросить ввести ветку/ссылку на PR) и отмечается галочкой.

Рассчитано на постоянное использование в маленьком окне браузера (см. README.md) как
персональный трекер рутины по задаче, а не на многопользовательскую нагрузку — БД
локальный SQLite-файл, авторизации нет, это осознанно (см. YAGNI ниже).

**Целевое разрешение окна — 500×500 пикселей.** Весь дизайн (макеты, модалки, отступы,
переносы текста и кнопок) должен идеально выглядеть именно в этом размере — это основной,
а не крайний случай использования. Проверяй разметку в вьюпорте 500×500 при любых
визуальных правках, а не только на широком экране разработки.

## Стек

- PHP 8.3, без фреймворка и без Composer (масштаб проекта не оправдывает зависимости)
- SQLite через PDO
- Frontend: чистый HTML/CSS/JS (ванильный, без сборщиков и фреймворков), один файл `app.js`
- Docker (`php:8.3-cli-alpine` + `pdo_sqlite`) для запуска без локального PHP

## Принципы разработки — обязательны при любых изменениях

- **SOLID** — особенно единственная ответственность: репозитории только читают/пишут БД,
  сервис только оркестрирует бизнес-правило, API-файлы только разбирают HTTP и зовут сервис/репозиторий.
- **DRY** — общая логика вынесена (например `api/_bootstrap.php`, `notifyCopied()`,
  `showModal()` с параметризацией вместо копипаста модалок).
- **KISS** — простое решение предпочтительнее «гибкого». Здесь нет роутера, ORM,
  DI-контейнера — они не нужны при таком размере проекта.
- **YAGNI** — не добавлять авторизацию, миграционный фреймворк, API-версионирование,
  мультипользовательность и т.п., пока это не запрошено явно.
- **Паттерны проектирования — где это оправдано, не ради самих паттернов.** Используемые
  сейчас и их обоснование — в разделе «Паттерны» ниже. Не вводи новый паттерн, если задачу
  проще решить прямым кодом.
- **Никаких чувствительных и «своих» данных в коде — всё в `config/params.ini`.**
  Правило обязательное и без исключений: если значение относится к конкретному человеку,
  команде, компании или инстансу сервиса — оно идёт в `params.ini` (файл не в git), а в коде
  остаётся только чтение через `Config` и, если это уместно, безопасный дефолт. Что именно
  сюда попадает:
  - креды и всё, что их заменяет: токены, API-ключи, пароли, логины, почты, Basic-Auth-пары;
  - адреса и хосты внешних сервисов и инстансов (Jira, нейронка, любые публичные API),
    включая `localhost`/IP машины разработчика;
  - персональные идентификаторы: ники в GitHub/Telegram/Jira, account id, имена ревьюверов;
  - названия репозиториев, проектов, окружений и веток команды, названия статусов и
    кастомных полей Jira — то, что у другой команды называется иначе;
  - куски текстов/промптов, содержащие всё перечисленное выше (шаблоны сообщений,
    системные промпты, инструкции ревью).
  Не попадает: технические константы, не зависящие от команды и окружения (шаг ползунка,
  TTL кэша, лимиты, CSS-размеры) — их место в коде.
  Порядок при добавлении такого значения: ключ в нужную секцию `config/params.ini.example`
  (с комментарием, что это и что будет, если не задать) → геттер в `src/Config.php` с
  дефолтом или явной ошибкой → на фронт, если нужно, только через
  `window.DEVFLOW_CONFIG` в `public/index.php` → описать в разделе «Конфигурация» ниже и в
  `README.md`. Фичу, для которой значение не задано, отключаем молча (как Jira/LLM), а не
  роняем приложение. Заметил такой хардкод в существующем коде — вынеси его, даже если
  задача была про другое.
- Комментарии в коде — **на русском**, и только там, где неочевидно «почему» (скрытое
  ограничение, бизнес-правило, обходной путь). Не описывай комментарием то, что и так понятно
  из кода.
- **`README.md` держим актуальным — это часть задачи, а не отдельная просьба.** README —
  инструкция для человека, который проект не знает: он должен по нему поднять приложение с
  нуля. Появился новый ключ конфига, новая интеграция, новый внешний сервис, изменился порядок
  запуска, поменялось поведение шага чек-листа или список пунктов — правь README в том же
  коммите (разделы «Checklist steps», «Configuration», «Verify everything is up»,
  «Troubleshooting»). Описание архитектуры и внутренних правил остаётся здесь, в `CLAUDE.md`;
  в README идёт только то, что нужно пользователю для запуска и настройки.
- **README пишется на английском** — в отличие от `CLAUDE.md`, комментариев в коде и
  интерфейса. Названия пунктов чек-листа и кнопок цитируй так, как они выглядят в интерфейсе
  (по-русски), с переводом в скобках — иначе читатель не найдёт их на экране. Скриншоты —
  `docs/screenshot-light.png` / `docs/screenshot-dark.png`, окно 500×500; перерисовывай их,
  если экран чек-листа заметно изменился.

## Структура проекта

```
database/schema.sql       — схема SQLite (tasks, checklist, task_checklist)
config/params.ini         — конфиг интеграций (Jira, LLM, GitHub, рабочий день, зарплата),
                             в git не попадает — см. config/params.ini.example и раздел
                             «Конфигурация» ниже
src/
  bootstrap.php            — автозагрузчик классов App\* (без composer)
  Database.php             — подключение к БД + миграции + сидинг чек-листа (Singleton)
  Config.php               — чтение/валидация config/params.ini с дефолтами (Repository-подобный
                             ленивый статический кэш, тот же приём, что у Database::connection())
  TaskRepository.php       — CRUD по таблице tasks + разбор ссылки на задачу (Repository)
  TaskNoteRepository.php   — личные заметки по Jira-ключу задачи, таблица task_notes (Repository)
  TaskSnoozeRepository.php — отложенные из показателя Code Review задачи, таблица task_snoozes (Repository)
  ChecklistRepository.php  — CRUD/бизнес-правила по checklist и task_checklist (Repository)
  TaskService.php          — оркестрация «найти-или-создать задачу + подготовить чек-лист»,
                             фасад над Jira-интеграцией (JiraSyncService)
  JiraClient.php           — низкоуровневый HTTP-клиент Jira REST API v2 (Client)
  JiraDescriptionService.php — блок стандартных секций описания задачи (Results/Testing/…):
                             шаблон для записи в Jira, поиск уже дописанного блока в описании,
                             его замена отредактированным текстом и дописывание в секции
                             пунктов, введённых на других шагах чек-листа (ссылка на PR,
                             заметки о базе и конфиге — withItems(); уточнение к последнему
                             PR в скобках — withPullRequestNote())
  JiraSyncService.php      — Service поверх JiraClient + TaskRepository: синхронизация,
                             переходы статусов, время; опциональность интеграции — в
                             JiraSyncService::createFromConfig()
  LlmClientInterface.php   — контракт транспорта к нейронке (chat(systemPrompt, input): string),
                             общий для локальной нейронки и Claude
  LlmClient.php            — транспортный клиент к локальной нейронке / LM Studio (Client),
                             не знает про конкретные промпты
  AnthropicLlmClient.php   — транспортный клиент к Claude, Anthropic Messages API (Client)
  LlmClientFactory.php     — выбирает клиента по [llm].provider (Factory Method), как
                             JiraSyncService::createFromConfig() у Jira
  BranchNameService.php    — генерация имени git-ветки через LlmClientInterface (Service)
  CommitMessageService.php — генерация первой строки commit message через LlmClientInterface (Service)
  DeployInstructionService.php — форматирование инструкции выливки для PR через LlmClientInterface (Service)
  PrDescriptionService.php  — описание PR по шаблону команды через LlmClientInterface + опциональный
                             блок инструкции выливки от DeployInstructionService (Service)
  MotivationQuoteService.php — цитата из QuoteClient + перевод на русский через LlmClientInterface (Service)
  QuoteClient.php          — случайная цитата (адрес API из конфига), без кэша (Client)
  EarningsService.php      — расчёт заработка за отработанное время (Service)
  DashboardService.php     — числовые показатели дашборда на экране ввода ссылки (Service
                             поверх JiraSyncService; расчёт «висит в статусе дольше порога»
                             общий для всех показателей — stuckInStatus())
  ExchangeRateClient.php   — курс USD→валюта из [currency], файловый кэш на 6 часов (Client)
  ClaudeHooksService.php   — вкл/выкл блок hooks (Notification/Stop) в settings.json Claude Code
                             десктопного приложения + выбор канала доставки (системное
                             уведомление macOS через osascript либо сообщение в Telegram);
                             опциональность — в ClaudeHooksService::createFromConfig() (Service)
api/
  _bootstrap.php            — общий бутстрап для эндпоинтов (автозагрузка, JSON in/out,
                              проверка источника запроса — см. «Безопасность»)
  task.php                  — POST: найти/создать задачу (без сброса чек-листа для существующей)
  state.php                  — POST: read-only чтение текущего состояния задачи (без сброса)
  toggle.php                — POST: отметить пункт чек-листа
  toggle_claude_code_skill_mode.php — POST: вкл/выкл режим Claude Code Skill для задачи
  toggle_waiting_for_deploy.php — POST: вкл/выкл признак «задача ждёт выливки другой задачи»
  finish.php                — POST: сбросить чек-лист («Завершить задачу»)
  delete_task.php            — POST: полностью удалить задачу и её чек-лист
  clear_git_branch.php       — POST: отвязать ветку от задачи + снять отметки шагов создания ветки
  jira_description_sections.php — POST: read-only чтение блока секций из описания задачи
  save_jira_description.php  — POST: записать отредактированный блок секций в описание задачи
  dashboard.php              — POST: read-only показатели дашборда (зависшие PR)
  get_task_notes.php         — POST: read-only личные заметки по списку Jira-ключей
  save_task_note.php         — POST: сохранить личную заметку по Jira-ключу (пустая — удалить)
  snooze_task.php            — POST: отложить задачу из показателя Code Review на N часов
  today_time_spent.php       — POST: read-only затреканное сегодня время по всем задачам
  today_time_spent_breakdown.php — POST: read-only затреканное сегодня время по задачам (список)
  get_time_spent.php         — POST: read-only уже затреканное время по одной задаче
  log_time_quick.php         — POST: затрекать время без отметки пункта чек-листа
  log_time.php               — POST: затрекать время + отметить пункт чек-листа `time_tracking`
  update_story_points.php    — POST: проставить Story Points в Jira + отметить пункт
  transition_doing.php       — POST: перевести задачу в Jira в статус Doing + отметить пункт
  transition_pull_request.php — POST: перевести задачу в Jira в статус Pull Request + отметить пункт
  generate_branch_name.php   — POST: сгенерировать имя git-ветки (LLM)
  generate_commit_message.php — POST: сгенерировать первую строку commit message (LLM)
  generate_pr_description.php — POST: описание PR по шаблону + инструкция выливки (LLM)
  generate_deploy_instruction.php — POST: оформить блок инструкции выливки отдельно (LLM)
  generate_motivation_quote.php — POST: случайная цитата из открытого API + перевод (LLM)
  calc_earnings.php          — POST: посчитать заработок за отработанные секунды (валюта из конфига)
  get_claude_settings.php    — POST: read-only состояние тумблера уведомлений Claude Code
                               (вкл/выкл, выбранный и доступные каналы доставки)
  toggle_claude_notifications.php — POST: включить/выключить хуки Claude Code в settings.json
                               и выбрать канал доставки (macos/telegram)
public/
  index.php                 — единственная HTML-страница приложения
  assets/css/style.css      — стили (светлая/тёмная тема, glass-эффект в духе macOS)
  assets/js/app.js          — вся клиентская логика (один файл, IIFE, без модулей)
storage/                    — файл БД (app.sqlite) + файловый кэш курса валют
                             (exchange_rate_cache.json), создаются автоматически, в git не попадают
docs/                       — скриншоты для README (светлая/тёмная тема, окно 500×500)
router.php                  — роутер встроенного PHP-сервера: отдаёт по HTTP только public/ и
                              api/, всё остальное (config/params.ini, storage/, .git, .idea,
                              src/) — 404. Обязателен при любом запуске, см. «Безопасность»
Dockerfile, docker-compose.yml — контейнерный запуск, весь проект смонтирован как volume;
                              отдельным volume — settings.json Claude Code десктопного
                              приложения с хоста (`${HOME}/.claude/settings.json`), нужен
                              только тумблеру уведомлений ([claude], ClaudeHooksService)
```

## Архитектура

Классический трёхслойный backend без фреймворка:

1. **База данных** (`database/schema.sql`, `src/Database.php`) — SQLite-файл, схема и
   сидинг/миграция пунктов чек-листа.
2. **Репозитории и сервис** (`src/*.php`) — вся бизнес-логика и SQL. Ничего не знает про HTTP.
3. **API** (`api/*.php`) — тонкий слой: разобрать JSON-запрос → вызвать репозиторий/сервис →
   вернуть JSON. Никакой бизнес-логики внутри `api/*.php` не быть не должно — если чувствуешь
   потребность написать SQL или условие бизнес-правила прямо в `api/*.php`, это сигнал вынести
   его в репозиторий/сервис.
4. **Frontend** (`public/`) — одна страница, без роутинга и SPA-фреймворка. Общается с backend
   через `fetch()` к `api/*.php`, ходит по относительным путям (`../api/...`), поэтому
   документ-рут для сервера — **корень проекта**, а не `public/` (см. README.md).

### Паттерны, используемые в коде, и почему

- **Singleton** — `Database::connection()`. Одно соединение с SQLite на процесс,
  инкапсулирует миграции при первом обращении. Тот же приём (ленивый статический кэш) — у
  `Config::load()` для `config/params.ini`, только без соединения с внешним ресурсом.
- **Repository** — `TaskRepository`, `ChecklistRepository`. Изолируют SQL от остального кода;
  если менять СУБД или схему — трогать нужно только их.
- **Service (оркестрация use-case)** — `TaskService::findOrCreateByLink()`. Инкапсулирует
  правило «если задача уже была в БД — вернуть её текущий чек-лист как есть, если новая —
  создать пустой», не заставляя `api/task.php` знать детали. Тот же принцип на уровень ниже —
  `JiraSyncService` (оркестрирует `JiraClient` + `TaskRepository`; опциональность интеграции с
  Jira инкапсулирована в фабричном методе `JiraSyncService::createFromConfig()` — без настроенной
  Jira `TaskService` получает `null` вместо сервиса и просто пропускает шаги синхронизации,
  не роняя открытие задачи).
  Так же устроен `DashboardService` (показатели дашборда): бизнес-правило «зависшая задача =
  дольше порога **рабочих** часов в статусе» живёт в нём, а не в `api/dashboard.php` (там же и
  отсчёт порога с пропуском нерабочих дней — `staleCutoff()`), и опциональность Jira
  инкапсулирована в том же фабричном методе `createFromConfig()`. Оба текущих показателя
  («зависшие PR» и «Blocked») считаются одним приватным `stuckInStatus($now, $statuses, $hours)` —
  отличаются только списком статусов и порогом, дублировать расчёт не нужно; таймзона пользователя Jira
  читается один раз в `metrics()` и передаётся внутрь, иначе каждый показатель дёргал бы
  `/myself` за одним и тем же значением.
  **Новый числовой показатель — это строка в `DashboardService::metrics()`** (свой метод-расчёт
  нужен только если правило отличается от «висит в статусе дольше порога»), эндпоинт при этом
  не меняется.
  Тот же фабричный метод (`createFromConfig()` → `null`, если конфиг не читается) — у
  `ClaudeHooksService` (тумблер уведомлений Claude Code, `[claude]`):
  единственный Service в проекте, который не оркестрирует HTTP-клиент, а читает/пишет чужой
  файл — `settings.json` Claude Code десктопного приложения на хосте, смонтированный в
  контейнер отдельным volume (см. «Конфигурация» и docker-compose.yml).
- **Client (транспорт без бизнес-логики)** — `JiraClient` (Jira REST API v2, Basic Auth
  email+token), `LlmClient` (локальная нейронка / LM Studio, `POST <host>/api/v1/chat`),
  `AnthropicLlmClient` (Claude, `POST https://api.anthropic.com/v1/messages`, заголовки
  `x-api-key` + `anthropic-version`), `ExchangeRateClient`
  (курс USD→валюта из `[currency]`, файловый кэш `storage/exchange_rate_cache.json` на 6 часов,
  при недоступности сервиса — cache-aside: отдаётся последний закэшированный курс; кэш от другой
  валюты игнорируется — в файле рядом с курсом лежит её код),
  `QuoteClient` (случайная цитата, бесплатный публичный API без ключа,
  **без кэша намеренно** — цитата должна быть новой при каждом показе; слишком длинная для окна
  500×500 цитата перезапрашивается до `MAX_ATTEMPTS` раз). Каждый Client не знает, из-за какого
  сценария использования его вызвали. **Ни у одного Client адрес внешнего сервиса не зашит в
  код** — URL/хосты и токены приходят в конструктор из `Config` (`[atlassian]`, `[llm]`,
  `[services]`), дефолты — в `Config`, а не в самих клиентах.
- **Один Client + N Service с разными промптами (LLM-интеграция, DRY)** — клиент нейронки ничего
  не знает о конкретных промптах, только шлёт системный промпт + ввод и разбирает ответ. Поверх
  `LlmClientInterface` — пять тонких Service, у каждого свой
  фиксированный системный промпт под одну задачу: `BranchNameService` (имя git-ветки, пункт
  `git_branch`), `CommitMessageService` (первая строка commit message, пункт `code_written`),
  `DeployInstructionService` (инструкция выливки для PR), `PrDescriptionService` (описание PR
  по шаблону команды, пункт `pr_description`; единственный Service, который поверх клиента
  нейронки использует ещё один Service — дописывает результат `DeployInstructionService` в конец описания,
  и только если инструкция выливки реально введена),
  `MotivationQuoteService` (перевод цитаты для модалки поздравления, см. бизнес-правила — тут
  нейронка не автор текста, а только переводчик поверх `QuoteClient`, и клиент нейронки для него
  опционален: без настроенной `[llm]` сервис отдаёт оригинал на английском).
  Конфиг для всех пяти один — `Config::llm()` (`[llm]` в `config/params.ini`), а сам клиент все
  пять получают из `LlmClientFactory::createFromConfig()`. **Service-ы типизированы по `LlmClientInterface`,
  а не по конкретному клиенту** — иначе смена провайдера потребовала бы
  правок в каждом из них. Добавляя новую LLM-фичу — не пиши новый HTTP-клиент, добавь ещё один
  Service поверх `LlmClientInterface`.
- **Factory Method для выбора провайдера нейронки** — `LlmClientFactory::createFromConfig()`:
  `[llm].provider` = `anthropic` → `AnthropicLlmClient`, `lmstudio` → `LlmClient`. Знание о
  провайдерах живёт в одном месте, `api/generate_*.php` про него не знают вообще (тот же приём,
  что у `JiraSyncService::createFromConfig()`). **Появится третий провайдер — добавляй клиента
  и ветку в фабрику, а не условие в эндпоинтах.**
- **Identifier decoupled from position (стабильный `code`)** — у каждого пункта чек-листа
  есть неизменяемый `code` (например `git_branch`), отдельно от `id`/`sort_order`. Бизнес-правила
  (`ChecklistRepository::ALWAYS_DONE_ON_RESET_CODES`) и фронтовые обработчики (`ITEM_HANDLERS` в
  `app.js`) привязаны к `code`, а не к порядку/числу — так пункты можно свободно добавлять,
  удалять и переставлять в `Database::CHECKLIST_ITEMS`, не боясь сломать уже проставленные
  галочки существующих задач и не трогая остальной код. **Это ключевой инвариант проекта —
  не привязывай новую логику к порядковому номеру или id пункта, только к `code`.**
- **Strategy/Command map** (`app.js`) — `ITEM_HANDLERS` и `GIT_ACTION_COMMANDS` — это карты
  `code → функция`, а не цепочка `if/switch`. Добавление нового поведения = добавление новой
  записи в объект, без правок остального кода.

Если в будущем список эндпоинтов или обработчиков пунктов вырастет настолько, что текущая
плоская структура станет неудобной — тогда, и не раньше, стоит рассмотреть выделение
отдельных классов-обработчиков (Command-объекты) или простой роутер. Пока для этого нет
оснований (YAGNI).

## База данных

```sql
tasks(id, task_link UNIQUE, task_id, title, description, story_points_set, in_doing_status,
      pull_request_transition_available, git_branch, claude_code_skill_mode, waiting_for_deploy,
      stat)
checklist(id, code UNIQUE, title, sort_order)
task_checklist(id, task_id, checklist_id, is_done, UNIQUE(task_id, checklist_id))
task_notes(task_key PRIMARY KEY, note, updated_at)
task_snoozes(task_key PRIMARY KEY, snoozed_until)
```

- `tasks.task_link` / `tasks.task_id` — по ним ищется существующая задача (`TaskRepository::findByLinkOrTaskId`).
- `tasks.title` / `tasks.description` — заголовок и описание из Jira, перечитываются при
  каждом открытии задачи (`syncJira()`, см. бизнес-правила ниже); используются также как вход
  для LLM-генерации (`BranchNameService`, `CommitMessageService`).
- `tasks.story_points_set` — признак того, что в самой задаче Jira Story Points уже проставлен,
  обновляется при каждой синхронизации — см. правило показа пункта `story_points` ниже.
- `tasks.in_doing_status` — задача в Jira уже взята в работу: текущий статус входит в
  `[atlassian].doing_status` либо вне категории «To Do» (Pull request, Blocked, Done…), обновляется при каждой синхронизации — см. правило показа пункта `status_doing` ниже.
- `tasks.pull_request_transition_available` — в workflow задачи есть доступный переход в
  `[atlassian].pull_request_status`, обновляется при каждой синхронизации — см. правило показа
  пункта `status_pull_request` ниже. Дефолт `1` (а не `0`, как у остальных снятых из Jira
  флагов): без настроенной Jira синхронизации не будет вовсе, и правило не должно молча
  прятать пункт.
- `tasks.git_branch` — сохраняется независимо от чек-листа, показывается внизу экрана
  всегда, если задано (не зависит от состояния пункта «Создать ветку в Git»).
- `tasks.claude_code_skill_mode` — режим «часть шагов делает скилл Claude Code» для этой
  конкретной задачи, `1`/`0`, по умолчанию `1` у каждой новой задачи (схема, не код —
  `INSERT INTO tasks` не проставляет её явно). Переключается чипом в ряду флагов под кодом
  задачи (`#task-flags`, см. Frontend) через `TaskRepository::updateClaudeCodeSkillMode()`
  и `api/toggle_claude_code_skill_mode.php` — см. бизнес-правила ниже. Раньше был общей настройкой
  `[mode].claude_code_skill_mode` в `config/params.ini`; теперь у каждой задачи своё значение,
  и `Config` про этот режим ничего не знает.
- `tasks.waiting_for_deploy` — признак «задача ждёт, пока выльют другую задачу», `1`/`0`,
  по умолчанию `0`. Переключается чипом в том же ряду флагов под кодом задачи через
  `TaskRepository::updateWaitingForDeploy()` и `api/toggle_waiting_for_deploy.php`; пока
  включён, пункты `status_ready_for_review` и `send_pr` скрыты из чек-листа этой задачи
  (`ChecklistRepository::WAITING_FOR_DEPLOY_HIDDEN_CODES`) — см. бизнес-правила ниже.
- `checklist.code` — единственный стабильный идентификатор смысла пункта, см. выше.
- `checklist.sort_order` — порядок отображения; можно менять свободно.
- `task_checklist.is_done` — состояние конкретного пункта у конкретной задачи.
- `task_notes` — личные заметки по задачам (`TaskNoteRepository`), ключ — **Jira-ключ**, а не
  `tasks.id`: заметки пишутся и к чужим задачам из списка Code Review дашборда, которых в
  `tasks` нет (заводить им строку `tasks` значило бы создать «задачу» с чек-листом). Пустая
  заметка удаляется, а не хранится пустой строкой. Удаление задачи (`delete_task.php`)
  заметку не трогает.
- `task_snoozes` — задачи, отложенные иконкой «Отложить» в модалке показателя Code Review
  (`TaskSnoozeRepository`), ключ — Jira-ключ по той же причине, что у `task_notes`.
  `snoozed_until` — unix-время; пока оно в будущем, `DashboardService::awaitingMyReview()`
  выкидывает задачу из счётчика и списка. Истёкшие записи удаляются при следующем откладывании.

Курс валют для расчёта заработка (`ExchangeRateClient`) кэшируется не в SQLite, а в отдельном
файле `storage/exchange_rate_cache.json` (`{rate, fetched_at}`, TTL 6 часов) — это не часть
постоянной схемы задач/чек-листа, поэтому в таблицы не попадает.

Список пунктов чек-листа — **единственный источник правды**: `Database::CHECKLIST_ITEMS`.
При каждом запросе к БД (`Database::migrate()`) этот массив синхронизируется в таблицу
`checklist` через upsert по `code` (`seedChecklist`) и удаляет пункты, которых больше нет в
массиве, вместе с их отметками (`pruneRemovedItems`). **Чтобы добавить, удалить или
переименовать пункт чек-листа — правь только этот массив.** Ничего больше менять не требуется.

## Конфигурация (`config/params.ini`)

Не в git, читается лениво и кэшируется на процесс через `Config` (см. «Паттерны» выше). Шаблон
с описанием всех ключей — `config/params.ini.example`. Секции:

- **`[atlassian]`** — `base_url`/`email`/`api_token` (обязательны для любой Jira-интеграции;
  без них `JiraSyncService::createFromConfig()` возвращает `null`, и все Jira-фичи молча
  отключаются, не ломая открытие задачи), `story_points_field` (ID кастомного поля Story Points,
  по умолчанию `customfield_10016`), `doing_status`/`pull_request_status` (названия статусов
  для переходов, по умолчанию `Doing`/`Pull request`; **оба — списки через запятую**
  (`Config::atlassianDoingStatuses()`/`Config::atlassianPullRequestStatuses()`, тот же
  `commaList()`): у одного и того же по смыслу статуса в разных workflow разные названия
  («Pull request, Code Review»), используется первый переход, реально найденный в workflow
  задачи), `blocked_status` (название статуса для
  показателя дашборда «Blocked», по умолчанию `Blocked`; в него ничего не переводится, поэтому
  совпадать должно с названием **статуса**, а не перехода), `code_reviewer_field`/
  `code_review_status` (показатель дашборда «Code Review»: ID пользовательского кастомного поля
  Code Reviewer — **без дефолта**, не задан → показателя нет в ответе и плитка скрыта, иначе JQL
  по несуществующему полю ронял бы весь дашборд; в JQL уходит как `cf[ID]`, `JiraClient::jqlFieldRef()`;
  статус по умолчанию `Code Review`).
- **`[worktime]`** — `start`/`end`/`daily_hours`/`lunch_start`/`lunch_end`, разбор и дефолты —
  `Config::workTime()` (см. использование в ползунке трека времени во Frontend ниже).
  `daily_hours` также используется как порог показа модалки поздравления (см. бизнес-правила).
  Отдельно от них — `non_working_days` (`Config::nonWorkingWeekdays()`, дефолт
  `Config::NON_WORKING_WEEKDAYS_DEFAULT` = сб и вс): дни недели, которые не идут в счёт часов
  «зависания» задачи у показателя дашборда. Формат — `sat, sun` (или номера ISO-8601 `6, 7`,
  разбор — `Config::parseWeekday()`); ключ задан пустым — не пропускается ни один день,
  перечислены все семь — список игнорируется (иначе отсчёт порога не сошёлся бы никогда).
- **`[dashboard]`** — пороги показателей дашборда в **рабочих** часах:
  `stale_pull_request_hours` (`Config::stalePullRequestHours()`, дефолт
  `Config::STALE_PULL_REQUEST_HOURS_DEFAULT` = 24) — сколько задача может висеть в статусе
  `[atlassian].pull_request_status`, прежде чем попасть в показатель «зависшие PR»;
  `stale_blocked_hours` (`Config::staleBlockedHours()`, дефолт
  `Config::STALE_BLOCKED_HOURS_DEFAULT` = 24) — то же для `[atlassian].blocked_status` и
  показателя «Blocked». Порог у каждого показателя свой, а не общий: заблокированная задача и
  висящий PR — разные по смыслу ожидания. Некорректное значение (не число, ≤ 0) молча
  заменяется дефолтом. Новый числовой показатель со своим порогом — ещё один ключ этой секции,
  а не константа в `DashboardService`.
  `code_review_snooze_hours` (`Config::codeReviewSnoozeHours()`, дефолт
  `Config::CODE_REVIEW_SNOOZE_HOURS_DEFAULT` = 3) — на сколько **календарных** часов иконка
  «Отложить» убирает задачу из показателя Code Review; уходит фронту в ответе дашборда
  (`code_review.snooze_hours`) для подсказки кнопки.
  `show_blocked` (`Config::dashboardShowBlocked()`, дефолт
  `Config::DASHBOARD_SHOW_BLOCKED_DEFAULT` = `true`): `0` — показателя «Blocked» нет в ответе
  `DashboardService::metrics()` (и запроса за ним в Jira тоже), фронт прячет плитку тем же
  правилом, что у неотданного `code_review`. Обе плитки (`show_blocked = 0` и не заданный
  `code_reviewer_field`) `public/index.php` рисует сразу с `hidden` — иначе их скелетон
  мелькал бы на экране до ответа `api/dashboard.php`. Список показателей, доступных при текущем
  конфиге, — `DashboardService::availableMetrics()` (ключи — константы `METRIC_*` там же), он
  уходит на фронт в `window.DEVFLOW_CONFIG.dashboardMetrics`: только эти показатели можно
  включить карандашом в дашборде (см. Frontend).
- **`[llm]`** — какая нейронка генерирует тексты. `provider` выбирает провайдера:
  `anthropic` — Claude (`anthropic_api_key` обязателен, `anthropic_model` необязателен,
  по умолчанию `Config::LLM_ANTHROPIC_MODEL_DEFAULT` = `claude-haiku-4-5` — задачи тут на пару
  строк, платить за более дорогую модель не за что), `lmstudio` — LM Studio и совместимые серверы
  (`lmstudio_host` + `lmstudio_model`, протокол `POST <host>/api/v1/chat`). Не задан `provider` —
  `lmstudio`. **Настройки обоих провайдеров лежат в секции одновременно и переключаются одной
  строкой `provider`** — при добавлении новых ключей провайдера сохраняй этот принцип, не
  заставляй удалять настройки другого. `Config::llm()` отдаёт их уже нормализованными
  (`provider` + `model` + специфичный ключ), поэтому ни фабрика, ни клиенты конфиг не разбирают.
  Провайдер не настроен — `Config::llm()` бросает исключение, четыре из пяти LLM-эндпоинтов
  отвечают 502; `generate_motivation_quote.php` переживает это (нейронка там только переводчик)
  и отдаёт цитату на языке оригинала.
- **`[github]`** — `reviewers` (список ников через запятую) для флага `--reviewer` в команде
  `gh pr create` на шаге `pull_request` (`Config::githubReviewers()`, прокидывается на фронт
  через `window.DEVFLOW_CONFIG.githubReviewers` в `public/index.php`). Не задано — флаг просто
  не добавляется в команду.
- **`[git]`** — `rebase_targets`: пункты «Rebase …» в дропдауне git-команд у названия ветки,
  формат `Подпись:базовая-ветка` через запятую (`API3:main, Adminka:dev`). Названия
  репозиториев и их базовые ветки — данные конкретной команды, поэтому в коде их нет:
  `Config::gitRebaseTargets()` → кнопки рисует `public/index.php` (`data-action="rebase"`,
  `data-base="<база>"`), а команду собирает единственный обработчик
  `GIT_ACTION_COMMANDS.rebase` в `app.js`. Не задано — пунктов rebase в дропдауне просто нет,
  `Create Branch`/`Push` остаются.
- **`[checklist]`** — `strict_order` (`Config::checklistStrictOrder()`, дефолт
  `Config::CHECKLIST_STRICT_ORDER_DEFAULT` = `true`): порядок работы с пунктами. `1` — строгая
  очерёдность (активен только первый невыполненный пункт, выполненный улетает из списка, есть
  кнопка «Перейти сюда»), `0` — свободный список (см. бизнес-правило ниже). Строгий режим
  отключается только явным «нулевым» значением (`0`/`false`/`no`/`off`) — опечатка в ключе не
  должна молча ломать основной режим работы. Уходит на фронт через
  `window.DEVFLOW_CONFIG.checklistStrictOrder` (`STRICT_ORDER` в `app.js`) — правило целиком
  фронтовое, ни один эндпоинт про него не знает.
  `show_story_points` (`Config::checklistShowStoryPoints()`, дефолт
  `Config::CHECKLIST_SHOW_STORY_POINTS_DEFAULT` = `true`): `0` — пункт `story_points` скрыт
  безусловно (команда не ставит Story Points), выключается тем же «нулевым» значением, разбор у
  обоих ключей общий — `Config::flag()` (тот же хелпер у `[dashboard].show_blocked`). В отличие от `strict_order` правило бэкендовое:
  фильтр в SQL `ChecklistRepository::getStatusesForTask()` (условие скрытия `story_points` при
  выключенном ключе — `1 = 1` вместо `t.story_points_set = 1`), отметки в `task_checklist`
  остаются. Геттер **не бросает** при отсутствии `params.ini`, а отдаёт дефолт — его читает
  репозиторий на каждом запросе чек-листа, а чек-лист работает и без конфига.
- **`[templates]`** — специфичные для команды куски текстов, которые нельзя зашивать в код:
  `review_skip_migration_repos` (репозитории без миграций, перечисляются в промпте пункта
  `claude_review` как исключение; не задано — блок «Важное исключение» в промпт не попадает,
  см. `buildReviewMigrationsExceptionBlock()` в `app.js`). Уходит на фронт через
  `window.DEVFLOW_CONFIG`.
- **`[docs]`** — ссылки на внутреннюю документацию команды, которые промпт Claude-ревью
  подставляет рядом с соответствующими пунктами: `php_code_style`, `testing_standards`,
  `api_data_format` (`Config::reviewDocLinks()` → `window.DEVFLOW_CONFIG.reviewDocLinks` →
  `reviewDocRef()` в `app.js`). Адреса конкретного инстанса Confluence, поэтому в коде их нет;
  ключ не задан — ссылка в промпт просто не подставляется, сам пункт остаётся.
- **`[salary]`** — `monthly_usd`/`working_days_per_month` для расчёта часовой ставки
  (`Config::salaryHourlyRateUsd()` = `monthly_usd / (working_days_per_month * daily_hours)`) —
  единственный потребитель: `EarningsService` в модалке поздравления. **У оклада дефолта в коде
  нет** (личные данные — только в `params.ini`): не задан — `salaryHourlyRateUsd()` отдаёт
  `null`, `api/calc_earnings.php` отвечает 422, строка заработка в модалке не показывается.
  У `working_days_per_month` дефолт 21 (`Config::SALARY_DEFAULTS`).
- **`[currency]`** — `code` (код валюты для курса USD→X у `ExchangeRateClient`) и `label`
  (подпись рядом с суммой, «грн»); дефолты `UAH`/`грн` — `Config::CURRENCY_DEFAULTS`.
  Подпись уходит на фронт в ответе `api/calc_earnings.php` (`currency_label`), **а не зашита
  в `app.js`** — меняя валюту, правь только конфиг.
- **`[services]`** — адреса внешних сервисов без ключей: `exchange_rate_url` (курс валют,
  база USD) и `quotes_url` (случайная цитата); дефолты — `Config::SERVICE_URL_DEFAULTS`.
  Сервисы с токенами живут в своих секциях (`[atlassian]`, `[llm]`) и сюда не переезжают.

- **`[mode]`** — `claude_code_skill_mode` (`Config::claudeCodeMode()`, дефолт
  `Config::CLAUDE_CODE_MODE_DEFAULT` = `false`, разбор — `Config::flag()`): режим Claude Code для
  всего приложения — пока включён, в правом верхнем углу есть кнопка «+», копирующая
  `/create-task`. **Пункты чек-листа этот ключ не скрывает** — это делает per-task флаг
  `tasks.claude_code_skill_mode` (чип «Claude Skill»); раньше ключ отвечал именно за это, теперь
  он только про кнопки общих скиллов, не привязанных к задаче.

- **`[claude]`** — тумблер «Уведомления» и выбор канала доставки в разделе «Claude» настроек
  приложения (иконка шестерёнки). **Секция целиком необязательна** — каналу
  `ClaudeHooksService::CHANNEL_MACOS` (системное уведомление macOS через `osascript`)
  настраивать нечего, поэтому `Config::claudeNotifications()` здесь ничего не бросает, в отличие
  от `[atlassian]`/`[llm]`. `telegram_bot_token`/`telegram_chat_id` нужны только каналу
  `CHANNEL_TELEGRAM`: не заполнены — он просто не попадает в
  `ClaudeHooksService::availableChannels()`, и ряд выбора канала на фронте не показывается
  (выбирать не из чего). `notification_text`/`stop_text` — необязательные тексты сообщений
  Notification/Stop, общие для обоих каналов, дефолты — `Config::CLAUDE_DEFAULTS`.
  `settings_path` — путь к
  `settings.json` **глазами контейнера**, не хоста (по умолчанию `/claude/settings.json`);
  сам файл — это `~/.claude/settings.json` реального пользователя на хосте, смонтированный в
  docker-compose.yml отдельным volume (`${HOME}/.claude/settings.json:/claude/settings.json`,
  не через `${HOME}` в самом `params.ini` — ini-файл переменные окружения не разворачивает).
  Тумблер не хранит состояние отдельно — «включено» проверяется по факту наличия непустого
  ключа `hooks` в файле (`ClaudeHooksService::state()`), включение перезаписывает `hooks`
  блоком из двух хуков (`Notification`, `Stop`, у каждого одна команда выбранного канала —
  `osascript` либо `curl` в Telegram Bot API), выключение удаляет ключ `hooks` целиком, не
  трогая остальной файл. **Выбранный канал тоже нигде отдельно не хранится** — он определяется
  по самой команде уже записанного хука (`detectChannel()`, маркер `osascript`): второе место
  хранения рассинхронизировалось бы с файлом, который пользователь может править руками.
  Новый канал = константа `CHANNEL_*` + метод сборки команды + ветка в `buildHooks()`, эндпоинты
  и фронт про конкретные каналы знают только их идентификаторы. **Единственная фича
  проекта, которая пишет за пределы контейнера** — см. «Безопасность» про то, почему
  смонтирован только сам файл, а не весь `~/.claude`.

Некорректные/отсутствующие значения `[worktime]`, `[dashboard]`, `[salary]` (кроме оклада — см. выше), `[currency]` и `[services]` молча
заменяются дефолтами (не роняют приложение); отсутствие `[atlassian]`/`[llm]` отключает
соответствующие фичи целиком; отсутствие `[git]`/`[templates]`/`[docs]` просто убирает
из интерфейса и текстов соответствующие куски, а отсутствие `[claude]` — только канал Telegram
(уведомления macOS работают без конфига).

Перечисления (`[github].reviewers`, `[git].rebase_targets`, `[templates].review_skip_migration_repos`)
разбираются одним приватным хелпером `Config::commaList()` — формат «через запятую» у всех
списков в конфиге одинаковый, новый список добавляй через него же, а не своим `explode()`.

## Бизнес-правила чек-листа

- **Ссылка на задачу валидируется до создания записи в БД** — сначала формат
  (`TaskRepository::parseTaskId`, ключ вида `PROJ-123`), затем реальное существование задачи
  в Jira (`TaskService::assertIssueExistsInJira`, только для новых задач). Опечатка в ключе или
  случайная ссылка не заводят мусорную задачу в БД, а возвращают 422 с текстом ошибки.
  **Недоступность Jira валидацией не считается** (сеть, 5xx, 401/403 — задача создаётся как
  раньше): это best-effort по тому же принципу, что и `syncJira()`, иначе при упавшей Jira
  приложением нельзя было бы пользоваться. Единственный ответ Jira, который блокирует создание,
  — HTTP 404 на саму задачу.
- **Новая задача** (ссылка не найдена в БД) — чек-лист создаётся полностью пустым (все
  пункты не отмечены).
- **Режим Claude Code Skill — флаг конкретной задачи, не общий конфиг** (`tasks.claude_code_skill_mode`,
  по умолчанию `1` у каждой новой задачи; переключается чипом «Claude Skill» в ряду флагов под
  кодом задачи — `api/toggle_claude_code_skill_mode.php` →
  `TaskRepository::updateClaudeCodeSkillMode()`). Раньше это была общая настройка
  `[mode].claude_code_skill_mode` в `config/params.ini` — теперь у каждой задачи своё значение,
  и часть задач можно вести через скилл, а часть — вручную, не переключая ничего глобально.
  Пока флаг включён, пункты из `ChecklistRepository::CLAUDE_CODE_SKILL_MODE_HIDDEN_CODES`
  (сейчас `git_branch`, `code_written`, `pull_request`, `claude_review`, `pr_description` — эти
  шаги делает скилл Claude Code) не попадают в ответ ни одного эндпоинта: фильтр — прямо в SQL
  `getStatusesForTask()` по `t.claude_code_skill_mode` из уже присоединённой туда же таблицы
  `tasks` (рядом с `HIDE_IF_STORY_POINTS_ALREADY_SET_CODE`), поэтому они не показываются, не
  участвуют в прогрессе и в очерёдности шагов. **Отметки в `task_checklist` остаются в БД** —
  выключение флага у задачи возвращает пункты вместе с уже проставленными галочками. Обратная
  сторона того же фильтра — `CLAUDE_CODE_SKILL_MODE_ONLY_CODES` (сейчас `skill_branch`,
  `skill_code`, `skill_commit`): эти
  пункты существуют только пока флаг включён, при выключенном скрываются тем же условием.
  Третий вариант — пункт остаётся, но **отмечается сразу по клику, без модалки, и под другим
  заголовком** (сейчас `jira_description` → «Оставлено описание в Jira»: описание задачи пишет
  скилл). Это чисто фронтовое правило — карта `SKILL_MODE_INSTANT_TITLES` (`code` → заголовок в
  режиме скилла) в `app.js`: `renderChecklist()` подменяет заголовок и убирает значок модалки,
  `handleItemClick()` вместо обработчика пункта зовёт `markDone()`. Заголовок в БД не меняется —
  выключение флага возвращает обычный пункт с модалкой. Новый такой пункт — одна запись в карте.
  Именно поэтому пункты **не удалены** из
  `Database::CHECKLIST_ITEMS`: удаление оттуда стирает и сам пункт, и все галочки задач
  (`pruneRemovedItems`), то есть было бы необратимо. Поскольку значение читается из той же
  строки `tasks`, что уже присоединена в запросе, `ChecklistRepository` про этот режим ничего
  не спрашивает у `Config` — фильтр целиком в SQL, никакого отдельного параметра метода
  `getStatusesForTask()` для этого не потребовалось.
  Зависимости других пунктов от скрытых проверяются на фронте **по самим данным, которых
  скрытый пункт мог не оставить**, а не вторым списком скрытых пунктов (DRY): `claude_review`
  и `jira_description` берут ссылку на PR из `sessionStorage` и просто обходятся без неё, если
  `pull_request` (скрытый в режиме скилла) её не сохранил.
  Если проверить нужно именно состав чек-листа — он целиком лежит
  в `state.checklist` из ответа API; не заводи на фронте второй список скрытых пунктов.
- **Признак «ждёт выливки другой задачи» — тоже флаг конкретной задачи**
  (`tasks.waiting_for_deploy`, по умолчанию `0`; переключается чипом «Ждёт выливки» в том же
  ряду флагов — `api/toggle_waiting_for_deploy.php` → `TaskRepository::updateWaitingForDeploy()`).
  Пока флаг включён, пункты из `ChecklistRepository::WAITING_FOR_DEPLOY_HIDDEN_CODES`
  (сейчас `status_ready_for_review`, `send_pr`) не попадают в ответ ни одного эндпоинта: до
  выливки чужой задачи PR не переводят в Ready for review и не отправляют ревьюверу, то есть
  эти шаги не «ещё не сделаны», а не нужны вовсе — иначе они блокировали бы очерёдность и
  портили прогресс. Механика ровно та же, что у режима Claude Code Skill: фильтр в SQL
  `getStatusesForTask()` по `t.waiting_for_deploy`, отметки в `task_checklist` остаются в БД,
  выключение флага возвращает пункты вместе с уже проставленными галочками.
  **Условия скрытия по per-task флагам собираются одним приватным
  `ChecklistRepository::hiddenByFlagCondition()`** («пункты из списка не показывать, пока верно
  выражение по колонке `tasks`») — новый такой флаг это одна строка в `getStatusesForTask()`
  плюс своя константа со списком кодов, а не ещё один цикл сборки placeholder-ов.
- **Повторное открытие существующей задачи НЕ сбрасывает чек-лист** — ни ручной ввод ссылки,
  ни клик по строке в «Последних задачах» (оба идут через `TaskService::findOrCreateByLink`)
  не трогают отметки, только перечитывают заголовок/описание из Jira (`syncJira()`).
  Единственное действие, которое сбрасывает чек-лист живой задачи — кнопка «Начать заново»
  (`ChecklistRepository::resetAll()`); отдельно от этого удаление задачи (`deleteByLink()`)
  стирает её полностью, а не только отметки. Логика `resetAll()`: все пункты обнуляются,
  а пункты из `ChecklistRepository::ALWAYS_DONE_ON_RESET_CODES` (сейчас пуст) принудительно
  отмечаются выполненными — это для метаданных уровня задачи, не имеющих смысла
  «переделывать» в каждом новом цикле работы. Новые пункты чек-листа по умолчанию попадают
  в «обнуляемые»; чтобы пункт вместо этого всегда становился выполненным при сбросе — его
  `code` нужно явно добавить в эту константу. `story_points` раньше был в этой константе, но
  убран: с появлением скрытия пункта по реальному статусу в Jira (см. ниже) форсировать его
  `is_done` при сбросе было бы неверно — пункт остался бы скрытым как «выполненный», даже
  если Story Points в Jira ещё не проставлен. Теперь при сбросе он ведёт себя как все
  остальные пункты (обнуляется), а показывать/скрывать его — задача отдельного правила.
- **Выполненные пункты не отображаются в списке** (при `[checklist].strict_order = 1`) —
  после отметки пункт галочкой остаётся видимым ~0.5с, затем плавно анимированно скрывается (`animateItemCompletion` в `app.js`) и
  больше не рендерится, пока не будет сброшен.
- **Строгая очерёдность отключается конфигом** (`[checklist].strict_order`, дефолт `1`). При
  `0` — «свободный список»: `renderChecklist()` рисует **все** пункты задачи (выполненные — с
  классом `.done`, то есть галочка и приглушённый заголовок), `updateLockState()` никого не
  блокирует, кнопки «Перейти сюда» нет (в свободном списке перескакивать не через что), а
  клик работает по любому пункту, в том числе уже выполненному — шаг можно пройти заново.
  `animateItemCompletion()` в этом режиме не улетает пункт из списка, а только ставит галочку
  и через ту же паузу перерисовывает список (состав мог измениться — например `story_points`
  после отметки выпадает из ответа API). Всё правило живёт на фронте (`STRICT_ORDER` в
  `app.js`), backend и БД про него ничего не знают. Добавляя новое поведение вокруг
  очерёдности — проверяй `STRICT_ORDER`, а не заводи второй флаг.
- **Пункты выполняются строго по очереди** (при `[checklist].strict_order = 1`, по умолчанию)
  — из невыполненных активен и доступен для клика
  только первый (по `sort_order`), остальные заблокированы (класс `.locked`: приглушены,
  клик игнорируется). Как только активный пункт улетает по анимации, следующий автоматически
  разблокируется (`updateLockState()` в `app.js`, вызывается и при полном рендере, и сразу
  после удаления улетевшего пункта из DOM). Клик-обработчик у `li` также проверяет класс
  `.done` (не только `.locked`) — пункт остаётся кликабельным ~0.5с до улёта, а замыкание
  держит устаревший объект `item` (`state.checklist` к этому моменту уже заменён новым
  массивом из ответа API), поэтому проверка `item.is_done` внутри обработчика не спасает —
  нужна проверка по классу самого DOM-элемента. **Исключение из строгой очерёдности** — кнопка
  «Перейти сюда» (`.jump-here-btn`, есть у каждого видимого пункта) → `jumpToItem()` в `app.js`:
  массово отмечает выполненными все пункты выше выбранного напрямую через `api/toggle.php`
  (`is_done: true`), **без вызова их реальных обработчиков** — побочные эффекты пункта (ветка,
  ссылка на PR, переход статуса в Jira и т.п.) при этом не выполняются и не сохраняются, пункт
  просто пропускается. Осознанный «эскейп-люк» на случай, когда шаг уже сделан вручную вне
  приложения — не расширяй его на обработчик самого пункта.
- **Прогресс-бар** — процент `is_done` от общего числа пунктов данной задачи, пересчитывается
  при каждом изменении состояния.
- **Пункт «Указать Story Points» показывается только если в задаче Jira Story Points
  действительно не проставлен** (и не выключен целиком `[checklist].show_story_points = 0` —
  тогда скрыт всегда, см. «Конфигурация»). Флаг `tasks.story_points_set` обновляется при каждой
  синхронизации (`JiraSyncService::sync()` → `JiraClient::fetchIssue()` читает кастомное поле
  Story Points, `Config::atlassianStoryPointsField()`), так же как заголовок/описание.
  Фильтрация — на уровне SQL в `ChecklistRepository::getStatusesForTask()`
  (`HIDE_IF_STORY_POINTS_ALREADY_SET_CODE`), а не на фронте: пункт полностью выпадает из
  ответа API для всех эндпоинтов сразу, без дублирования правила в каждом месте, где читается
  чек-лист.
- **Пункт «Перевести в статус Doing» показывается только если задача в Jira ещё не в рабочем
  статусе.** Правило устроено точно так же, как у `story_points`: флаг `tasks.in_doing_status`
  обновляется при каждой синхронизации (`JiraSyncService::sync()` → `JiraClient::fetchIssue()`
  `isTakenIntoWork()`: статус вне категории «To Do» (`fields.status.statusCategory.key` ≠ `new`)
  либо `fields.status.name` без учёта регистра входит в `Config::atlassianDoingStatuses()` — тот
  же список, по которому ищется переход), фильтрация — в SQL
  `ChecklistRepository::getStatusesForTask()` (`HIDE_IF_ALREADY_IN_DOING_STATUS_CODE`).
  Смысл именно в реальном статусе, а не в отметке чек-листа: задачу могли перевести в работу
  руками в Jira или с доски, и тогда шаг не «ещё не сделан», а не нужен.
  **Сравнения только с Doing мало** — пока задача в Doing, пункт скрыт и не отмечен, и после
  перевода дальше по workflow (Pull request) он возвращался в чек-лист невыполненным. Поэтому
  «уже в работе» — это и любой статус после «To Do».
  Флаги статуса/переходов — снимок на момент синхронизации, поэтому открытая задача
  перечитывается из Jira и при возврате фокуса к окну (`refreshTaskOnReturn()` в `app.js`,
  `api/state.php` с `refresh_jira`, тот же троттлинг `BACKGROUND_REFRESH_MS`); пока открыта
  модалка или пункт в загрузке/анимации — пропускается, чтобы не перерисовать список под ними.
- **Пункт «Перевести задачу в Pull Request» показывается только если в workflow задачи такой
  переход вообще есть.** Флаг `tasks.pull_request_transition_available` обновляется при каждой
  синхронизации: `JiraClient::fetchIssue()` просит переходы тем же запросом
  (`expand=renderedFields,transitions`) и ищет среди них переход в
  `Config::atlassianPullRequestStatuses()` тем же сравнением по `to.name`, каким его ищет сам
  перевод статуса (список названий, первое совпадение и выигрывает) (общий приватный `matchTransitionId()` — отдельного запроса к
  `/transitions` при синхронизации не появилось). Фильтрация — в SQL
  `ChecklistRepository::getStatusesForTask()` (`HIDE_IF_NO_PULL_REQUEST_TRANSITION_CODE`).
  Смысл: в части workflow перехода в Pull request нет, и клик по пункту мог закончиться только
  ошибкой «В Jira не найден переход в статус». Тем же правилом пункт уходит, когда задача уже
  в этом статусе — перехода в текущий статус Jira не отдаёт.
  Флаги статуса/переходов перечитываются из Jira и сразу после перевода статуса самим
  приложением (`TaskService::transitionToDoing()`/`transitionToPullRequest()` → `syncJira()`):
  задача, открытая в статусе без перехода в Pull request, после перевода в Doing должна сразу
  показать этот пункт, а не дождаться фоновой синхронизации, когда остальные пункты уже пройдены.
- **Пункт «Создать ветку в Git» показывается только пока у задачи не сохранено имя ветки**
  (`tasks.git_branch` пуст; фильтрация — там же в SQL, `HIDE_IF_BRANCH_ALREADY_SET_CODE`).
  Ветка создаётся один раз и живёт отдельно от чек-листа (остаётся у задачи и после «Начать
  заново»), поэтому правило — по факту сохранённой ветки, а не по отметке пункта. Само имя
  по-прежнему видно внизу экрана вместе с дропдауном git-команд, так что скрытие пункта ничего
  не прячет от пользователя. Отсюда же в модалке пункта нет кнопки «Оставить текущую» — при
  сохранённой ветке пункт недостижим.
  Вернуть пункт можно, только отвязав ветку от задачи — последний пункт дропдауна git-команд
  «Удалить ветку из задачи» (с подтверждением) → `api/clear_git_branch.php` →
  `TaskService::clearGitBranch()`: обнуляет `tasks.git_branch` и снимает отметки с шагов
  создания ветки (`ChecklistRepository::BRANCH_STEP_CODES` — `git_branch` и `skill_branch`),
  иначе пункт вернулся бы выполненным и в строгой очерёдности так и остался бы невидимым.
  Сама ветка в git не трогается.
  **Все правила скрытия по состоянию задачи (Jira-состояние и сохранённая ветка) собираются тем
  же `hiddenByFlagCondition()`, что и per-task флаги** — новое такое правило это одна строка в
  `getStatusesForTask()` плюс своя константа с кодом пункта.
- **Достижение дневной нормы часов → модалка поздравления.** Не пункт чек-листа, а побочный
  эффект успешного трека времени: `showCongratsModal()` (`app.js`) вызывается из
  `openQuickTrackModal()` сразу после успешной отправки worklog в Jira, если норма
  `[worktime].daily_hours` достигнута **впервые за сегодня** —
  `alreadySeconds < normSeconds && totalSecondsToday >= normSeconds`, где `alreadySeconds` — то,
  что было затрекано до этого конкретного трека. Условие чисто арифметическое, без
  сохранения где-либо факта «уже показывали сегодня» — сверхурочный трек после того, как норма
  уже была выполнена ранее в тот же день, модалку не повторяет. Срабатывает из обеих точек
  входа в `openQuickTrackModal()` — кружка быстрого трека и пункта `time_tracking`.
  Модалка параллельно и независимо (`Promise.all`, у каждого запроса свой `.catch(() => null)`)
  подгружает: заработок за день (`api/calc_earnings.php` →
  `EarningsService`, строка «Ты заработал сегодня +N <валюта> 💸» не показывается, если запрос не
  удался или сумма ⩽ 0; секунды — не меньше дневной нормы, см. описание эндпоинта: день всегда
  оплачивается как полноценный) и мотивационную цитату (`api/generate_motivation_quote.php` →
  `MotivationQuoteService` — реальная случайная цитата из открытого API, переведённая на
  русский; показывается вместе с именем автора, при ошибке — случайная из локального
  фолбэк-массива `MOTIVATION_QUOTES_FALLBACK`, 5 фраз в `app.js`, уже без автора, чтобы модалка
  не зависела от внешней сети) и список сегодняшних задач с затреканным временем
  (`api/today_time_spent_breakdown.php`, блок `.congrats-tasks`: заголовок «Задачи за сегодня:
  N · Ч ч М м» — количество задач и сумма времени, посчитанная по самой разбивке, а не по
  переданным в модалку секундам, чтобы итог всегда сходился с показанным списком; ниже строки
  «ключ задачи (ссылка на Jira) + тайтл + время», при ошибке запроса или пустом списке блок не
  показывается). Разметка строк списка — общая с модалкой иконки-задач и модалками
  показателей дашборда (`taskListHtml()` в `app.js`, в поздравлении вызывается с
  `withStatus: false` — статус Jira там не нужен и не влезает).
  Ошибка одного из трёх запросов не блокирует показ модалки и не прячет результаты остальных.
  Единственная кнопка — «Отдыхать». Индикация загрузки — третий способ из раздела ниже
  (`showGlobalLoader()`/`hideGlobalLoader()` вокруг `Promise.all`): к моменту вызова кнопка
  «Затрекать» уже закрыла модалку и свою собственную индикацию через `setButtonLoading`, так
  что спиннер показать не на чем — тот же случай, что у `deleteRecentTask()`/`restoreTask()`.
- **«Закончить бессрочно» — закрытие рабочего дня независимо от нормы часов.** Вторая финальная
  кнопка модалки трека времени: трекает выбранное ползунком время ровно как «Затрекать», а затем
  помечает день законченным — поздравление показывается и при недоборе часов, а индикатор
  затреканного времени зеленеет (класс `today-time--met`) до конца дня. Обе кнопки идут через
  один `trackAndClose(buttonEl, finishDay)` внутри `openQuickTrackModal()` — не дублируй логику
  трека на вторую кнопку; в панели действий они стоят одной строкой пополам
  (`.modal-actions--pair`, см. оговорку к стандарту панели действий). Отличия ровно два: `finishDay` открывает поздравление помимо условия
  `justReachedNorm`, и добавленное время у неё **не обязательно** (в Jira уходит только
  `addedMinutes > 0` — нулевой worklog Jira не принимает, поэтому запроса просто нет; `render()`
  блокирует только `.btn-primary`, то есть «Затрекать»).
  Факт «день закрыт» — единственное состояние трека, которое приложение помнит: датой в
  `localStorage` (`devflow_day_finished`, хелперы `isDayFinished()`/`markDayFinished()`). Это
  состояние текущего дня в конкретном браузере, а не часть схемы задач, поэтому в БД его нет;
  запись с прошлой датой сама перестаёт действовать — чистить ключ не нужно. Подсветку
  индикатора считает единственное место — `applyTodayTimeSpent()`
  (`seconds >= DAILY_NORM_SECONDS || isDayFinished()`), поэтому зелёный цвет держится и после
  фоновых перезапросов времени.

## Пункты чек-листа и их поведение (`code` → поведение при клике)

Во всех эндпоинтах ниже `task_id` в запросе — это `tasks.id` (внутренний числовой PK), **кроме**
`generate_commit_message.php` и `generate_pr_description.php`, где `task_id` — это Jira-ключ
строкой (`tasks.task_id`); см. «API».

| code | Заголовок | Сервис | Поведение |
|---|---|---|---|
| `story_points` | Указать Story Points | Jira | Модалка выбора значения (`STORY_POINTS_OPTIONS`: 1/2/3/5/8/13/21 — покерная колода команды без нечисловых карт `?` и `∞`, их поле Story Points в Jira не принимает; с описанием сложности для каждого) → «Подтвердить» отправляет `api/update_story_points.php` → отмечается только при успешном ответе Jira (тот же паттерн, что у `status_doing`/`status_pull_request`) |
| `status_doing` | Перевести в статус Doing | Jira | Переводит задачу в Jira в статус из `config/params.ini` (`atlassian.doing_status`, по умолчанию «Doing») через `api/transition_doing.php` → отмечается только при успешном переходе в Jira (тот же паттерн, что у `status_pull_request`/`transition_pull_request.php`). Пункт скрыт, если задача в Jira уже в этом статусе или дальше по workflow — вне категории «To Do» (см. бизнес-правила) |
| `git_branch` | Создать ветку в Git | Git | Запросить название ветки (кнопка «Сгенерировать» предлагает вариант через `api/generate_branch_name.php` → `BranchNameService`, LLM по заголовку/описанию задачи из Jira) → скопировать → сохранить в `tasks.git_branch` → отметить. Пункт скрыт, если ветка у задачи уже сохранена (см. бизнес-правила) |
| `skill_branch` | Checkout Git Branch | Git | **Только пока у задачи включён `claude_code_skill_mode`** — заменяет `git_branch` (тот в этом режиме скрыт, см. `CLAUDE_CODE_SKILL_MODE_HIDDEN_CODES`). Ветку создаёт/переключает скилл Claude Code, приложение только отдаёт его команду в буфер: модалка-карточка с единственной кнопкой в `.modal-copy-actions` — `/branch <аргумент>` (`SKILL_BRANCH_COMMAND` в `app.js`), где аргумент — `tasks.git_branch`, если ветка у задачи уже сохранена, иначе `tasks.task_link`. **В отличие от `skill_code`/`review_jira_task`, аргумент показывается на подписи кнопки целиком** — по нему видно, ветку или ссылку получит скилл; длинная подпись переносится по любому символу (`.btn-command`), иначе не влезла бы в 500×500. Если аргумент — ссылка на задачу (ветки у задачи ещё нет), под кнопкой поле «Ветка, созданная скиллом» (`data-branch-input`): имя придумал скилл, приложение его не знает. Копировать можно повторно → «Готово» отмечает пункт и, если поле заполнено, сохраняет ветку в `tasks.git_branch` (тот же `branch` в `api/toggle.php`, что у `git_branch`); пустое поле ветку не трогает |
| `skill_code` | Написать код | PHP | **Только пока у задачи включён `claude_code_skill_mode`** (чип «Claude Skill» под кодом задачи, см. `CLAUDE_CODE_SKILL_MODE_ONLY_CODES`). Сам код пишет скилл Claude Code, приложение только отдаёт его команды в буфер: модалка с двумя кнопками копирования в `.modal-copy-actions` — `/implement-task` (`SKILL_IMPLEMENT_COMMAND` в `app.js`) и `/document-api` (`SKILL_DOCUMENT_API_COMMAND`, документирование API делает тот же скилл на том же шаге, поэтому отдельного пункта чек-листа под него нет); копировать можно повторно, обе кнопки обслуживает один обработчик по `data-command`. У `/implement-task` в буфер уходит команда **со ссылкой на задачу через пробел** (`tasks.task_link` из `state.task`) — сам скилл её ниоткуда не возьмёт; на подписи кнопки ссылка не показывается (в окне 500×500 она не влезает). `/document-api` копируется как есть, без ссылки → «Готово» отмечает пункт |
| `skill_commit` | Закоммитить изменения | Claude | **Только пока у задачи включён `claude_code_skill_mode`** (чип «Claude Skill» под кодом задачи, см. `CLAUDE_CODE_SKILL_MODE_ONLY_CODES`). Коммит, PR и его описание делает скилл, приложение только отдаёт его команду в буфер: модалка-карточка с единственной кнопкой «/commit» в `.modal-copy-actions` (`SKILL_COMMIT_COMMAND` в `app.js`, копировать можно повторно), устроена как у `review_jira_task`. Ссылку на PR и заметки о выливке здесь больше не вводят — поэтому в этом режиме пункт `jira_description` получает ссылку на PR только если она попала в `sessionStorage` иначе (сам `pull_request` скрыт), а секции `Database`/`Config` не заполняет → «Готово» отмечает пункт |
| `code_written` | Закоммитить код | PHP | Модалка с полем «Опишите что сделали» → кнопка «Сгенерировать Description» отправляет текст в `api/generate_commit_message.php` → `CommitMessageService` (LLM формирует **только первую строку** commit message: `#JIRA-KEY <type>: <описание до 80 символов>`, без ссылки на задачу, тела и футера — тело и ссылка теперь живут в описании PR, пункт `pr_description`) — результат копируется в буфер сразу и показывается в теле окна (генерацию можно повторять) → кнопка «Закоммитил и Запушил» отмечает пункт и сохраняет введённое описание в `sessionStorage` (`devflow_commit_description_<task.id>`) — его подставляет в своё поле пункт `pr_description`. Команда `git push origin <ветка>` к этому пункту не относится — она отдельно живёт в дропдауне git-команд у названия ветки (`GIT_ACTION_COMMANDS.push`, см. Frontend ниже) |
| `pull_request` | Создать PR | GitHub | Шаг 1 — показать команду `gh pr create --draft ...` (ревьюверы из `config/params.ini`, `github.reviewers`, собирается в `buildGhPrCreateCommand()`) с кнопкой «Скопировать»; шаг 2 — запросить ссылку на созданный PR → сохранить в `sessionStorage` (читают пункты `claude_review`, `jira_description`) → отметить |
| `claude_review` | Проверить PR Claude Code | Claude | Показать промпт для ревью (со ссылкой на PR из `sessionStorage`, шаг `pull_request`; блок «Важное исключение» про репозитории без миграций добавляется, только если они перечислены в `[templates].review_skip_migration_repos`; ссылки на внутреннюю документацию подставляются из `[docs]` через `reviewDocRef()` — не задано, пункт остаётся без ссылки), кнопка «Скопировать» в теле окна копирует без отметки (можно повторять) → «Готово» в панели действий отмечает |
| `pr_description` | Указать описание PR | GitHub | Два многострочных поля: «Опишите что сделали» (обязательное, предзаполняется описанием из пункта `code_written`) и «Инструкция выливки» (необязательное) → «Сгенерировать» отправляет оба в `api/generate_pr_description.php` → `PrDescriptionService`: нейронка заполняет шаблон описания PR команды (`## What` / `## How` / `## Jira` / `## Checklist` / `## Screenshots / examples` / `## Breaking changes`, чек-бокс-лист копируется как есть — не отмеченным, его отмечает автор), а если инструкция выливки введена — её оформленный блок (`DeployInstructionService`, `### ❗ **ВАЖНО** ❗` / `**Перед мерджем сделать следующее:**` / `<инструкция>`; эмодзи вместо цветного текста, потому что GitHub вырезает inline-стили из описания PR) дописывается в конец через пустую строку. Инструкция не введена — блока в описании нет вообще, второго запроса к нейронке тоже. Результат копируется в буфер сразу и показывается в теле окна с отдельной кнопкой повторного копирования (генерацию можно повторять) → «Готово» отмечает пункт. После «Готово» — вопрос «Есть ещё один проект?»: при «Да» откатывает пункты `code_written`/`pull_request`/`claude_review`/`pr_description` (`rewindTo('code_written')`, сам `pr_description` при этом не отмечается) для повторного цикла коммит→PR→ревью→описание PR по второму репозиторию мультирепо-задачи |
| `jira_description` | Оставить описание в Jira | Jira | Перед открытием модалки читает блок секций из описания задачи в Jira (`api/jira_description_sections.php`, индикация — `setItemLoading`), передавая туда ссылку на PR из `sessionStorage` (её сохраняет шаг `pull_request`; заметки о базе/конфиге/прочем эндпоинт тоже принимает, но фронт их больше не передаёт — вводить их негде). Блок показывается в редактируемом поле (`data-sections`) уже со вставленными ссылкой на PR и этими заметками — в секциях `Pull Requests`, `Database` и `Config` соответственно, а «Другое» в скобках у последнего PR (ответ `draft`, см. эндпоинт, `JiraDescriptionService::withItems()` и `withPullRequestNote()`): он уже есть в описании — подтягивается его текущий текст, ещё нет — пустой шаблон; Jira недоступна — тот же шаблон, но **с дописанными пунктами** (ответ `available: false`, см. эндпоинт: терять введённую ссылку на PR из-за недоступного чтения описания нельзя), и только при совсем упавшем запросе — `JIRA_DESCRIPTION_TEMPLATE` с фронта (приходит с бэка). Само поле сравнивается не с показанным текстом, а с тем, что лежит в Jira (ответ `sections`), поэтому дописанные пункты сразу делают кнопку записи доступной — в Jira она попадает только по явному сохранению. Кнопки: «Скопировать» (копирует то, что в поле, с форматированием через `ClipboardItem` — wiki-жирный переводится в `<b>` функцией `jiraSectionsHtml()`), запись блока в описание задачи (`api/save_jira_description.php`) — её подпись и доступность считает `syncSaveButton()`: «Добавить в описание задачи», если блока в описании нет; «Пункты уже в описании» (недоступна), пока текст поля совпадает с тем, что в Jira; «Сохранить в описании», как только текст поправили, — так правки описания вносятся прямо из модалки, а не копипастом в Jira — ни одна не отмечает пункт, можно повторять → «Готово» в панели действий отмечает. **Пока у задачи включён `claude_code_skill_mode`**, модалки нет вовсе: описание пишет скилл, пункт называется «Оставлено описание в Jira» и отмечается сразу по клику (`SKILL_MODE_INSTANT_TITLES` в `app.js`, см. бизнес-правило режима) |
| `review_jira_task` | Проверить Jira задачу | Claude | Проверку оформления задачи делает скилл Claude Code, приложение только отдаёт его команду в буфер: модалка с единственной кнопкой копирования `/review-jira-task` (`SKILL_REVIEW_JIRA_COMMAND` в `app.js`, в `.modal-copy-actions`, копировать можно повторно). В буфер уходит команда **со ссылкой на задачу через пробел** (`tasks.task_link` из `state.task`) — сам скилл её ниоткуда не возьмёт; на подписи кнопки ссылка не показывается (в окне 500×500 она не влезает), устроено ровно как у `skill_code`. Если в чек-листе задачи есть `skill_commit` (режим Claude Code Skill), в панели действий есть ещё «Вернуться к «Закоммитить изменения»» — `rewindTo('skill_commit')` снимает отметки с него и всех пунктов ниже, чтобы после правок по итогам проверки пройти коммит заново → «Готово» отмечает пункт |
| `status_ready_for_review` | PR`s переведены в Ready for review | GitHub | Отмечается сразу по клику — без модалки и без сетевого запроса (`markDone(item.id)`) |
| `status_pull_request` | Перевести задачу в Pull Request | Jira | Переводит задачу в Jira в статус из `config/params.ini` (`atlassian.pull_request_status`, по умолчанию «Pull request»; в конфиге можно перечислить
несколько названий через запятую — берётся первое, найденное в workflow задачи) через `api/transition_pull_request.php` → отмечается только при успешном переходе в Jira (тот же паттерн, что у `story_points`/`update_story_points.php`). Пункт скрыт, если в workflow задачи нет перехода в этот статус (см. бизнес-правила) |
| `time_tracking` | Затрекать время | Jira | Прочитать затреканное за сегодня (`api/today_time_spent.php`) и по этой задаче (`api/get_time_spent.php`, оба read-only) → открыть **ту же модалку с ползунком, что и кружок быстрого трека** (`openQuickTrackModal()`, строкой сверху затреканное в задачу) → добавить worklog в Jira (`api/log_time.php`) → отметить (тот же паттерн, что у `story_points`/`status_pull_request`). Если это первый трек, доводящий сумму за день до нормы — см. модалку поздравления в бизнес-правилах. Вторая кнопка модалки, «Закончить бессрочно», закрывает рабочий день независимо от нормы (там же в бизнес-правилах) |
| `send_pr` | PR отправлен ревьюверу | Telegram | Отмечается сразу по клику — без модалки и без сетевого запроса (`markDone(item.id)`), как `status_ready_for_review`; попутно копирует в буфер ссылку на PR из `sessionStorage` (её сразу нужно отправить ревьюверу в мессенджер), если она там есть |

Модалки с несколькими действиями следуют единому расположению кнопок: повторяемые действия
копирования/генерации — отдельные кнопки (`.btn` внутри `.modal-copy-actions`) сверху тела
модалки; «Отмена» и финальная кнопка(и) — в нижней панели действий (`.modal-actions`, порядок
описан в стандарте по числу кнопок ниже). Группа `.modal-copy-actions` есть у `git_branch`
(«Сгенерировать» / «Скопировать»), `skill_branch` («/branch <ветка или ссылка>» — единственное содержимое
модалки), `skill_code` («/implement-task» и «/document-api» — единственное
содержимое модалки), `skill_commit` («/commit» — единственное содержимое модалки), `code_written`
(«Сгенерировать Description»),
`claude_review` («Скопировать»), `review_jira_task` («/review-jira-task»),
`pr_description` («Сгенерировать», затем отдельная
«Скопировать» после генерации) и `jira_description` («Скопировать» / кнопка записи блока в
описание задачи — в один ряд,
`.modal-copy-actions--row`: модалка полноэкранная, и кнопки столбиком занимали бы
пол-экрана; компактные подписи такого ряда — правило `.form-modal .modal-copy-actions--row .btn`,
вид группы в обычной карточке-модалке им не меняется).
Без отдельной группы
копирования — `story_points` (модалка с radio-выбором, без копирования) и `pull_request`
(своя кнопка копирования команды внутри разметки шагов `.pr-steps`, не через
`.modal-copy-actions`).

Модалки, содержимое которых должно занимать всё окно (`code_written`, `pr_description` —
большой многострочный ввод; `jira_description` — редактируемый блок секций),
раскрываются во весь
экран страницы вместо карточки 360px — обёртка `.form-modal` в теле модалки, вся вёрстка в CSS
через `.modal:has(.form-modal)` (тот же приём `:has()`, что у `.worktime` и `.today-tasks-modal`).
Добавляя новую модалку, где поле должно занимать всё окно, — оборачивай тело в `.form-modal`,
а поле помечай `data-*`-атрибутом, по которому в CSS задана его доля высоты
(`data-description`/`data-instruction` делят остаток 2:1, `data-sections` забирает его целиком —
это единственный контент своей модалки); своих CSS-правил под модалку не пиши.

**Полноэкранная модалка из нескольких разнородных блоков разбивается на пронумерованные
этапы.** Три поля/кнопки подряд без разделения (как было у `skill_commit`) читаются как свалка
контролов — непонятно, что делать первым и что от чего зависит. Каждый смысловой шаг —
`.form-step` с заголовком `.form-step-head` (номер `.form-step-num` + подпись
`.form-step-title`), содержимое лежит **под** заголовком, а не в ряд с номером (в этапе могут
быть многострочный ввод, кнопка генерации и её результат — этим блок и отличается от
однострочного `.pr-step` у `pull_request`; вид номера у обоих один и задан одним правилом CSS).
Этап с многострочным вводом помечается `.form-step--grow` — он забирает свободную высоту
модалки, остальные держат свою. Отступы внутри этапа задаёт сам `.form-step`, поэтому своих
`margin` у вложенных групп кнопок не пиши.

**Стандарт для панели действий (`.modal-actions`) по числу кнопок — обязателен при добавлении
новых модалок:**
- **2 кнопки** («Отмена» + финальная, либо любая другая пара) — горизонтальный ряд,
  `justify-content: space-between`, первая кнопка слева, вторая справа. Это единственный
  случай, где горизонтальное расположение допустимо.
- **3+ кнопки** (например «Отмена» / «Пропустить» / «Сохранить») —
  горизонтальный ряд на ширине
  500×500 **не помещается** и рвётся неровно (часть кнопок переносится на свою строку, часть
  остаётся в предыдущей — визуально хаотично). Обязателен вертикальный full-width стек:
  `.modal-actions--stacked` (`flex-direction: column`, каждая кнопка `width: 100%`), порядок
  кнопок сохраняется как передан в `buttons` (Отмена — первая/верхняя, финальная кнопка —
  последняя/нижняя). Класс переключается автоматически в `showModal()` по `buttons.length > 2` —
  при добавлении новой модалки с 3+ кнопками ничего дополнительно делать не нужно, просто не
  нарушай этот автоматизм ручной вёрсткой кнопок.
- Кнопки копирования в `.modal-copy-actions` в это правило не входят — это отдельная зона
  сверху тела модалки, а не часть `.modal-actions`.
- **Оговорка к правилу 3+ кнопок — два финала одного действия делят одну строку.** Единственный
  случай сейчас — модалка трека времени: «Затрекать» и «Закончить бессрочно» это одно и то же
  действие с разным финалом, тремя отдельными строками они читались как три разных. Такой ряд
  помечается `.modal-actions--pair` (`flex-wrap`, кнопки по `flex: 1 1 0`), а итог (сверху) и
  «Отмена» (**последняя** кнопка ряда, снизу — под парой, а не над ней: отдельной строкой над
  выбором она читалась как итог этого выбора) остаются на всю ширину своими строками — в один
  ряд с парой они в 500×500 не влезли бы. Порядок «Отмена — первая» из стандарта здесь поэтому
  не действует: в `buttons` она передаётся последней. Класс ставит сама модалка (в `render()` у трека времени, вместо
  автоматического `--stacked`), поэтому **новая модалка с 3+ кнопками по-прежнему получает
  вертикальный стек** — парный ряд заводи только когда две кнопки действительно один финал, и
  проверяй подписи в 500×500: длиннее ~19 символов в половину ширины уже не влезает.

**Индикация загрузки — обязательна для любого запроса к внешнему сервису (Jira, Git,
нейронка и т.п.) или для любого другого действия, которое очевидно выполняется не мгновенно.**
Запросы к собственному `api/*.php`, которые внутри не ходят во внешний сервис (например
`toggle.php`, `finish.php` — просто читают/пишут SQLite), быстрые и в индикации не нуждаются.
Исключение — отметка пункта чек-листа (`markDone()`, `jumpToItem()`): ответ может ждать
свободного воркера сервера, пока идут фоновые запросы к Jira, а пункт при этом висит без
реакции. Поэтому `markDone()` показывает `setItemLoading`, но только если ответ задержался
дольше `ITEM_LOADING_DELAY_MS` (иначе спиннер мелькал бы на каждом клике).

**Стиль — единый на всё приложение, минималистичный, в духе macOS Tahoe / iOS (Liquid Glass).**
Ориентир — Apple Human Interface Guidelines, раздел Progress Indicators
(https://developer.apple.com/design/human-interface-guidelines/components/status/progress-indicators/):
activity-индикатор должен быть маленьким и незаметным, показываться **рядом с конкретным
контролом**, а не поверх результата его работы (то есть не на месте, где появится финальная
галочка/иконка); крутиться непрерывно без остановок; никогда не подписывается текстом;
никогда не переходит в вид прогресс-бара. Отсюда — единственный спиннер на всё приложение,
`.ios-spinner` (`style.css`) — 8 затухающих по кругу «спиц» (воспроизводит системный
`UIActivityIndicatorView`), а не грубое кольцо с одним светлым сегментом. Разметка — через
`spinnerHtml()`/`spinnerHtml('lg')` в `app.js`, цвет — `currentColor` (наследуется от
родителя). **Новый индикатор загрузки — всегда через один из четырёх способов ниже; не
изобретай свой вид спиннера или своё расположение.**

Первые три варианта — про то, что запускает запрос (спиннер рядом с контролом), четвёртый —
про место, где данные появятся:
- **Кнопка, которая остаётся видимой на время запроса** (кнопка внутри модалки с `keepOpen`,
  либо кнопка со своим `addEventListener` вроде «Сгенерировать»/«Сгенерировать Description») —
  `setButtonLoading(buttonEl, true/false)` в `app.js`: вставляет/убирает `.ios-spinner` внутрь
  кнопки, гасит текст (`.btn-loading` делает `color: transparent`), ставит `disabled`. Не
  дублируй этот паттерн руками — всегда через хелпер. Пример — `story_points`, `log_time`,
  `generate_branch_name`, `generate_commit_message`, кнопка «Открыть» на экране ввода ссылки.
  Особый случай — строка «Последних задач»: класс `.btn-loading` там используется только как
  хук для показа волновой анимации `.task-ripple` (эффект касания воды), без `.ios-spinner`, —
  осознанное исключение, задокументированное прямо в CSS, руками не трогать и не унифицировать.
- **Пункт чек-листа, который делает запрос прямо по клику, без модалки** (например
  `status_pull_request`, а также первичная подгрузка данных в `time_tracking` до открытия
  модалки) — `setItemLoading(checklistId, true/false)` в `app.js`, класс `.loading` на `<li>`.
  По правилу HIG выше спиннер **не** показывается на чекбоксе (там появится финальная
  галочка) — он показывается в слоте иконки сервиса справа (`.item-spinner`, временно
  подменяет `.service-icon`), чекбокс и заголовок на это время просто приглушаются. Пункт
  временно не кликается (`pointer-events: none` из CSS + проверка класса `loading` в
  клик-хендлере рядом с `locked`/`done`).
- **Кнопка, которая уже закрыла модалку** (обычная кнопка `buttons` без `keepOpen`/`getValue`,
  после которой код делает запрос к внешнему сервису) — на самой кнопке спиннер показать
  нельзя, она уже не в DOM. Показывается глобальный прелоадер по центру экрана:
  `showGlobalLoader()` вызывается **после** того как модалка закрылась и **непосредственно
  перед** запросом, `hideGlobalLoader()` — в `finally`. Пример — `deleteRecentTask()` (кнопка
  «Удалить» в модалке подтверждения закрывается сразу, `api/delete_task.php` уходит уже после).
  Тот же приём — для запроса, который стартует ещё до появления любого экрана: восстановление
  задачи при загрузке страницы (`restoreTask()` дёргает Jira через `refresh_jira`, пока оба
  экрана скрыты).
- **Место, где появятся данные, пока пустое** (значение подгружается само, без нажатия кнопки:
  показатель дашборда, индикатор затреканного времени, процент выполнения в строке «Последних
  задач») — **скелетон**, а не спиннер: `skeletonHtml()` в `app.js` вставляет
  `<span class="skeleton">` — плашку с бегущим бликом ровно на месте будущего значения
  (`.skeleton` + `@keyframes skeleton-shimmer` в `style.css`). Спиннер здесь запрещён тем же
  правилом HIG (он рядом с контролом, а не на месте результата), а пустое место читается как
  «сломалось». Правила скелетона:
  - **один класс на всё приложение**, цвет — `currentColor` (плашка сама выходит в цвет
    значения, которое в ней появится), размер — переменные `--skeleton-w`/`--skeleton-h` в
    правиле места применения (`.metric-value .skeleton`, `.recent-task-percent .skeleton`,
    `.today-time #today-time-value .skeleton`), а не инлайн-стилями и не новыми классами;
  - **слот значения должен держать свой размер** (`min-width`/`min-height` у контейнера) —
    иначе появление данных сдвинет вёрстку, и весь смысл скелетона теряется;
  - плашка не обещает больше, чем придёт: ширина примерно как у настоящего значения;
  - скелетон **не отменяет спиннер там, где есть контрол** — у дашборда одновременно скелетон
    в плитке и `setButtonLoading` на кнопке актуализации;
  - ошибка запроса — скелетон убирается (пустое значение или скрытый блок), он не должен
    крутиться вечно.

Добавляя новый пункт/действие с сетевым запросом к внешнему сервису — выбери из четырёх
вариантов выше по тому, что запускает запрос и где появится результат, а не изобретай новый
способ индикации. Появилось новое место, куда данные подгружаются в фоне — там скелетон
нужен по умолчанию, отдельной просьбы для этого не требуется.

**Подсказки при наведении — только собственный тултип, нативный `title` запрещён.** Нативный
`title` не стилизуется, всплывает с системной задержкой, рисуется системным шрифтом мимо темы
приложения и выбивается из общего вида. Вместо него — атрибут `data-tooltip="текст"` на любом
элементе; показ берёт на себя единый делегат в `app.js` (`showTooltip()`/`hideTooltip()`,
слушатели `mouseover`/`mouseout`/`click` на `document`), а вид — единственный элемент
`#tooltip` (`.tooltip` в `style.css`, стеклянная плашка в духе macOS Tahoe с мягким
появлением). Правила, которые нельзя нарушать при добавлении новых подсказок:
- **никаких `title=` в разметке и `el.title = ...` в JS** — только `data-tooltip` (для
  доступности рядом ставится `aria-label`, если у элемента нет текстовой подписи);
- **не создавай второй вид тултипа** — ни своей плашки, ни своего позиционирования; всё через
  `data-tooltip`, в том числе у динамически отрисованных элементов (делегирование на `document`
  ловит их автоматически, вешать обработчики на каждый элемент не нужно);
- **динамический текст** (например «обновлено 4 мин назад») — обновляй `el.dataset.tooltip`
  на `mouseenter` элемента: делегат читает текст в момент показа, а не наведения;
- позиционирование — под элементом, а при нехватке места снизу автоматически над ним (окно
  всего 500×500, поэтому переворот обязателен и уже реализован в `positionTooltip()`).

Вся таблица «поведение» реализована как карта `ITEM_HANDLERS` в `public/assets/js/app.js` —
при изменении поведения пункта правь соответствующую запись там же. Колонка «Сервис» —
чисто визуальная (иконка справа в строке + лёгкая подсветка фона в цвет сервиса), задаётся
отдельной картой `ITEM_SERVICE` там же и не хранится в БД (это не бизнес-данные, а
презентационная привязка «какой сервис нужен для этого шага»). Меняя/добавляя пункт в
`Database::CHECKLIST_ITEMS` — не забудь добавить его `code` и в `ITEM_HANDLERS`, и в
`ITEM_SERVICE` на фронте, иначе пункт останется без обработчика клика и без иконки.

## API

Все эндпоинты — `POST`, JSON-in/JSON-out, эндпоинт для БД — весь `App\*` через
`api/_bootstrap.php` (автозагрузка, `Database::connection()`, хелперы `readJsonInput()`/`respond()`,
проверка источника запроса `assertSameOrigin()` — см. «Безопасность»; 403, если запрос пришёл не
со страницы приложения).

**`respond()` кодирует ответ с `JSON_INVALID_UTF8_SUBSTITUTE`, и этот флаг убирать нельзя.**
Без него одна битая байтовая последовательность в данных (текст приходит из Jira и от
пользователя) заставляет `json_encode` вернуть `false`, и браузер получает 200 с **пустым
телом** — на фронте это выглядит как «Failed to execute 'json' on 'Response'», то есть ошибка
без всякого указания на причину. То же соображение с другой стороны: **не используй `\R` в
регулярках по тексту из Jira** — без модификатора `u` он считает переводом строки одиночный
байт `0x85`, а это второй байт кириллической «х» (`D1 85`), и текст разрезается посреди
символа (именно так и появлялся пустой ответ у `jira_description_sections.php`). Готовое
разбиение на строки — `JiraDescriptionService::LINE_BREAK_PATTERN`.

### `POST /api/task.php` — найти или создать задачу

Запрос: `{ "link": "https://.../browse/PROJ-123" }`

Логика (`TaskService::findOrCreateByLink`):
- строго извлекает `task_id` из ссылки (`TaskRepository::parseTaskId`: `/browse/XXX-1`, просто
  `"XXX-1"`, либо ключ как отдельный токен в любом месте URL — так открываются ссылки вида
  `?selectedIssue=XXX-1`). Ключ не найден — **422**, задача не создаётся;
- ищет задачу по `task_link` или `task_id`;
- если найдена — возвращает её текущий чек-лист как есть, без сброса и без проверки в Jira
  (задача уже открывалась, значит валидна);
- если не найдена — сначала проверяет, что задача реально существует в Jira
  (`JiraSyncService::issueExists` → `JiraClient::issueExists`, HTTP 404 = нет такой задачи),
  и только потом создаёт запись и пустой чек-лист. Задачи нет в Jira — **422**, в БД ничего
  не пишется.

В обоих случаях перечитывает заголовок/описание из Jira (`syncJira()`).

Ответ: `{ "task": {...}, "checklist": [{id, code, title, is_done}, ...], "isNew": bool }`;
**422** с текстом ошибки в `error` — единственный код ошибки эндпоинта, оба случая выше
(нераспознанная ссылка и отсутствующая в Jira задача) это ошибка ввода. Фронт показывает текст
под полем ввода (`linkError` в `loadTask()`).

Вызывается когда пользователь вводит ссылку на экране ввода или кликает по строке в
«Последних задачах» (`loadTask()` в `app.js`) — в обоих случаях чек-лист не сбрасывается,
только подтягиваются свежие данные из Jira.

### `POST /api/state.php` — прочитать текущее состояние задачи (без побочных эффектов)

Запрос: `{ "link": "https://.../browse/PROJ-123" }`

Только ищет задачу и отдаёт её текущий чек-лист как есть, ничего не создаёт. 404
(`{"error": "Задача не найдена"}`), если задачи с такой ссылкой/id нет.

Ответ: `{ "task": {...}, "checklist": [...] }`

Вызывается при восстановлении последней открытой задачи из `localStorage` после обновления
страницы (`restoreTask()` в `app.js`, с `refresh_jira: true`) и при подгрузке процента
выполнения для строк «Последних задачи» (без `refresh_jira` — там это лёгкий предпросмотр, не
открытие). В отличие от `task.php` не умеет создавать задачу — если задачи нет, это 404,
а не повод её завести.

### `POST /api/toggle.php` — отметить пункт чек-листа

Запрос: `{ "task_id": 1, "checklist_id": 3, "done": true, "branch": "feature/..." (опционально) }`

`branch` используется только пунктом `git_branch` — если передан непустым, обновляет
`tasks.git_branch` до отметки пункта.

Ответ: `{ "task": {...}, "checklist": [...] }`

### `POST /api/toggle_claude_code_skill_mode.php` — переключить режим Claude Code Skill у задачи

Запрос: `{ "task_id": 1, "enabled": true }`

Логика: `TaskRepository::updateClaudeCodeSkillMode()` пишет флаг прямо в `tasks.claude_code_skill_mode`
этой задачи и перечитывает её чек-лист — никакой бизнес-логики сверх записи в БД нет, поэтому
`TaskService` не нужен (тот же случай, что у `api/toggle.php`, — репозитории напрямую). 422 —
не передан `task_id`. Пункты, которые появляются/пропадают при переключении — см. бизнес-правило
«Режим Claude Code Skill» выше.

Ответ: `{ "task": {...}, "checklist": [...] }`

Вызывается по клику на чип «Claude Skill» в ряду флагов задачи (`#task-flags`, общий
обработчик по карте `TASK_FLAG_TOGGLES` — см. Frontend) — без модалки, эндпоинт не ходит во
внешний сервис (пишет только SQLite), поэтому без индикации загрузки (тот же паттерн, что у
`api/toggle_claude_notifications.php`); при ошибке фронт показывает тост с текстом ошибки, а
вид чипа откатывать не нужно — он считается по `state.task`, который меняется только при успехе.

### `POST /api/toggle_waiting_for_deploy.php` — переключить «ждёт выливки другой задачи»

Запрос: `{ "task_id": 1, "enabled": true }`

Устроен один-в-один как `toggle_claude_code_skill_mode.php`, только пишет
`tasks.waiting_for_deploy` (`TaskRepository::updateWaitingForDeploy()`) — бизнес-логики сверх
записи в БД нет, поэтому репозитории напрямую, без `TaskService`. 422 — не передан `task_id`.
Какие пункты пропадают при включении — см. бизнес-правило «ждёт выливки» выше.

Ответ: `{ "task": {...}, "checklist": [...] }`

Вызывается по клику на чип «Ждёт выливки» — тем же общим обработчиком
(`TASK_FLAG_TOGGLES` в `app.js`), что и чип «Claude Skill», без модалки и без индикации
загрузки (эндпоинт пишет только SQLite).

### `POST /api/finish.php` — «Завершить задачу»

Запрос: `{ "task_id": 1 }`

Сбрасывает чек-лист (`ChecklistRepository::resetAll`) — см. «Сброс чек-листа» в бизнес-правилах:
все пункты обнуляются, кроме `ALWAYS_DONE_ON_RESET_CODES` (принудительно отмечаются выполненными).

Ответ: `{ "checklist": [...] }`

### `POST /api/delete_task.php` — удалить задачу

Запрос: `{ "link": "https://.../browse/PROJ-123" }`

Полностью удаляет задачу и её чек-лист из БД (`TaskService::deleteByLink` →
`ChecklistRepository::deleteForTask` + `TaskRepository::delete`) — без возврата, в отличие от
`finish.php`, который только сбрасывает отметки. 404 (`{"error": "Задача не найдена"}`), если
задачи с такой ссылкой/id нет.

Вызывается из списка «Последние задачи» на экране ввода ссылки (иконка корзины у строки,
`app.js`) — после подтверждения в модалке удаляет запись и из `devflow_recent_tasks` в
`localStorage`.

Ответ: `{ "success": true }`

### `POST /api/clear_git_branch.php` — отвязать ветку от задачи

Запрос: `{ "task_id": 1 }`

Логика (`TaskService::clearGitBranch`): `TaskRepository::clearGitBranch()` обнуляет
`tasks.git_branch`, `ChecklistRepository::resetBranchSteps()` снимает отметки с
`BRANCH_STEP_CODES` — пункт создания ветки возвращается в чек-лист невыполненным. Ветка в git не
трогается. 422 — не передан `task_id`; 404 — задача не найдена.

Ответ: `{ "task": {...}, "checklist": [...] }`

Вызывается пунктом «Удалить ветку из задачи» в дропдауне git-команд (после модалки
подтверждения), без индикации загрузки — эндпоинт пишет только SQLite.

### `POST /api/dashboard.php` — показатели дашборда

Запрос: `{ "hidden": ["stale_blocked"] }` — `hidden` необязателен: ключи показателей, скрытых
пользователем карандашом в дашборде. `DashboardService::metrics($hidden)` их не считает — в
ответе их нет, и запросов за ними в Jira тоже (таймзона `/myself` читается, только если нужен
хоть один показатель с порогом).

Read-only (`DashboardService::metrics()`): считает числовые показатели дашборда на экране ввода
ссылки. Сейчас их три: два про «задачи на мне, висящие в статусе дольше порога рабочих часов»
(оба считаются одним приватным `stuckInStatus()`) и один про ревью (`awaitingMyReview()`):
- `stale_pull_requests` — **все** статусы `[atlassian].pull_request_status` как одна стадия
  (Pull request → Code Review): задача считается зависшей, если вошла в эту группу из статуса
  вне её раньше порога, — переход внутри группы ожидание не обнуляет. Порог
  `[dashboard].stale_pull_request_hours` (по умолчанию 24 ч);
- `stale_blocked` — статус `[atlassian].blocked_status` (по умолчанию `Blocked`), порог
  `[dashboard].stale_blocked_hours` (по умолчанию 24 ч);
- `code_review` — задачи в статусе `[atlassian].code_review_status`, где текущий пользователь
  указан в поле `[atlassian].code_reviewer_field` (`cf[ID] = currentUser()`), **без порога и без
  `assignee`** — ревью ждёт с момента перевода в статус. Форма ответа короче: `{count, status,
  tasks}` без `hours`/`non_working_weekdays`. Поле не задано — ключа в ответе нет. JQL-поиск
  и разбор строк списка общий с `fetchIssuesStuckInStatus()` — `JiraClient::searchIssueList()`.

`JiraClient::fetchIssuesStuckInStatus()` ищет их JQL-запросом
`assignee = currentUser() AND status = "…" AND status CHANGED TO "…" BEFORE "<дата-порог>"`
(через тот же `/rest/api/2/search/jql`, что и сегодняшние ворклоги; выборка ограничена 100 задачами).
**Момент попадания в статус берётся из истории изменений**, а не из `updated`
(его меняет любой комментарий) и не из `statuscategorychangedate` (у Doing и Pull request одна
категория, дата не обновляется). Запрос на каждый показатель свой (Jira не умеет отдать оба
одним JQL), а вот таймзона пользователя читается один раз на весь `metrics()` — иначе каждый
показатель дёргал бы `/myself` за тем же значением. Сам JQL (`status CHANGED TO ... BEFORE ...`) проверяет лишь
факт когда-либо случившегося перехода до даты-порога, поэтому нашедшихся кандидатов
`JiraClient::fetchIssuesStuckInStatus()` дополнительно фильтрует по changelog
(`lastEntryIntoStatuses()` — последний переход в статус группы из статуса вне её): задача,
успевшая выйти из группы и вернуться в неё уже после даты-порога, в показатель не попадает —
учитывается именно последний вход, а не любой. В ответе у этих показателей вместо `status` —
список `statuses` (подпись на фронте — `stuckStatusesText()`), у `code_review` — по-прежнему `status`.
Дозапрос идёт только по уже отфильтрованным JQL кандидатам (их единицы), а не по всем задачам
пользователя. 422 — интеграция с Jira не настроена; 502 — ошибка Jira.

**Нерабочие дни в счёт часов «зависания» не идут** (`[worktime].non_working_days`, по умолчанию
сб и вс): перевели PR в пятницу 17:00 — при пороге 24 ч он станет зависшим только в
понедельник 17:00, а не в субботу. Поэтому в JQL уходит **абсолютный** момент-порог
(`"yyyy/MM/dd HH:mm"`), а не относительное `-24h`, которое пропускать дни не умеет:
`DashboardService::staleCutoff()` отсчитывает порог назад по одному часу, не убавляя счётчик
на нерабочих днях. Дата в JQL трактуется в таймзоне пользователя Jira, поэтому «сейчас» берётся
в ней же (`JiraSyncService::getUserTimeZone()` → `JiraClient::fetchUserTimeZone()`, `/myself`) —
контейнер живёт в UTC и давал бы сдвиг. `Config::nonWorkingWeekdays()` не отдаёт все семь дней
разом (иначе отсчёт порога не сошёлся бы никогда).

Ответ: `{ "stale_pull_requests": { "count": 3, "hours": 24, "statuses": ["Pull request", "Code Review"],
"non_working_weekdays": [6, 7],
"tasks": [{ "task_id": "PROJ-123", "title": "…", "status": "Pull request", "link": "https://…" }] },
"stale_blocked": { "count": 1, "hours": 24, "statuses": ["Blocked"], "non_working_weekdays": [6, 7],
"tasks": [...] } }` — у всех показателей форма ответа одинаковая, поэтому фронт рисует их одним
кодом (см. `DASHBOARD_METRICS` во Frontend ниже).

Число и список приходят одним ответом — по клику на показатель список задач берётся из уже
полученных данных, второго запроса к Jira нет. Название статуса, порог и нерабочие дни
(`non_working_weekdays`, номера ISO-8601) тоже приходят с сервера: подпись, подсказка показателя
и приписка «(Сб, Вс не считаем)» собираются из них, на фронте не зашиты.

Вызывается из `loadDashboard()` в `app.js` — при инициализации (независимо от загрузки задачи,
как `loadTodayTimeSpent()`), по кнопке актуализации в блоке дашборда (она одна на весь блок и
обновляет все показатели сразу — эндпоинт возвращает их одним ответом) и при возврате фокуса к окну
(`refreshDashboardOnReturn()`, не чаще раза в `BACKGROUND_REFRESH_MS` = 60 с — PR ревьювят и
мерджат в другой вкладке, поэтому к возвращению показатели уже устарели). Периодического опроса
по таймеру нет — как и у индикатора затреканного времени, с которым дашборд делит и константу
троттлинга, и общий обработчик возврата фокуса (`refreshOnReturn()` в инициализации).

### `POST /api/get_task_notes.php` / `POST /api/save_task_note.php` — личные заметки по задачам

Запросы: `{ "task_keys": ["PROJ-123", ...] }` → `{ "notes": { "PROJ-123": "текст" } }` (задачи
без заметки в ответ не попадают, всегда объект); `{ "task_key": "PROJ-123", "note": "текст" }` →
`{ "success": true }`, пустой `note` удаляет заметку, 422 — не передан `task_key`. Только SQLite
(`TaskNoteRepository`), сервис не нужен — бизнес-логики сверх записи нет. Вызываются модалкой
показателя Code Review (см. Frontend, дашборд).

### `POST /api/snooze_task.php` — отложить задачу из показателя Code Review

Запрос: `{ "task_key": "PROJ-123" }` → `{ "snoozed_until": 1764590400, "hours": 3 }`. Пишет в
`task_snoozes` срок «сейчас + `[dashboard].code_review_snooze_hours`» (повторный вызов продлевает
срок), 422 — не передан `task_key`. Только SQLite (`TaskSnoozeRepository`), сервис не нужен.
Отложенная задача не попадает в `code_review.tasks`/`count` ответа `api/dashboard.php`, пока срок не истёк, —
она уходит отдельным списком `code_review.snoozed` (та же форма строк).

### `POST /api/today_time_spent.php` — затреканное сегодня время (по всем задачам)

Запрос: `{ "task_id": 1 }` — `task_id` (`tasks.id`) необязателен, см. правило про задержку
индекса Jira ниже.

Read-only: считает суммарное время ворклогов текущего пользователя Jira за сегодня по всем
задачам (`TaskService::getTodayTimeSpentSeconds` → `JiraSyncService` →
`JiraClient::fetchTodayTimeSpentSeconds`):
JQL-поиск `worklogAuthor = currentUser() AND worklogDate >= startOfDay()` → ворклоги каждой
найденной задачи → суммируются только свои и только попавшие в границы текущих суток.
«Сегодня» считается в таймзоне пользователя Jira (`/myself` → `timeZone`), а не сервера —
контейнер живёт в UTC и на границах суток давал бы сдвиг. 422, если интеграция с Jira не
настроена; 502 при ошибке Jira. **Поиск идёт через `/rest/api/2/search/jql`** — старый
`/rest/api/2/search` на Jira Cloud удалён и отвечает HTTP 410, не возвращай его.

**Индекс JQL-поиска на Jira Cloud обновляется с задержкой** — только что добавленный worklog
в выборку не попадает, поэтому сразу после трека задача (а у первого за день трека — и весь
результат) оказывалась пустой. Отсюда необязательный `task_id`: задачу с этим `tasks.id`
`JiraClient` читает напрямую по ключу (`/issue/<key>?fields=summary,status`) и добавляет к
найденным поиском, если поиск её не вернул. Дозапрос — best-effort: задачи может не быть в
Jira, тогда ошибка глотается и отдаётся то, что нашёл поиск. Фронт передаёт открытую задачу
всегда, когда она есть (`ensureTaskPayload()` в `app.js`) — во всех вызовах обоих эндпоинтов
сегодняшнего времени.

Ответ: `{ "time_spent_seconds": 1200 }`

Вызывается из `loadTodayTimeSpent()` в `app.js` — при инициализации (намеренно вне цепочки
загрузки задачи: индикатор появляется сам, когда Jira ответит, и ничего не задерживает),
после успешного трека времени в пункте `time_tracking`, при возврате фокуса к окну
(`refreshTodayTimeSpentOnReturn()` на `visibilitychange` + `focus`, не чаще раза в
`BACKGROUND_REFRESH_MS` = 60 с — так учитывается время, затреканное руками прямо в Jira;
слушатели `visibilitychange`/`focus` навешаны один раз в инициализации и дёргают заодно
показатели дашборда, у каждого свой троттлинг),
по клику на сам индикатор (клик — явный запрос пользователя, поэтому идёт мимо троттлинга) и
перед открытием модалки быстрого трека времени (см. ниже — от этого числа считаются и
подсветка относительно нормы, и объём добавляемого времени). Периодического опроса по таймеру
нет и не нужно.

### `POST /api/today_time_spent_breakdown.php` — сегодняшнее время по задачам (список)

Запрос: `{ "task_id": 1 }` — `task_id` (`tasks.id`) необязателен, тот же смысл и та же причина
(задержка индекса JQL), что у `today_time_spent.php`.

Read-only (`TaskService::getTodayTimeSpentBreakdown` → `JiraSyncService` →
`JiraClient::fetchTodayTimeSpentBreakdown`):
та же выборка задач и ворклогов, что у `today_time_spent.php`, но без суммирования в одно
число — по каждой задаче с ненулевым сегодняшним временем возвращается `task_id`, `title` и
`status` (вместе с `key` дозапрашиваются `summary`/`status` в том же JQL-поиске), `link`
(собирается из `atlassian.base_url` + `/browse/<key>`) и `seconds`. 422/502 — та же схема, что
у `today_time_spent.php`.

Ответ: `{ "tasks": [{ "task_id": "PROJ-123", "title": "...", "status": "In Progress", "link": "https://.../browse/PROJ-123", "seconds": 1200 }, ...] }`

Вызывается по клику на иконку `#today-tasks-btn` (третий кружок в `.today-time-group`,
всплывает по наведению рядом с кружком быстрого трека) — модалка со списком задач, каждая
строка кликабельна и ведёт на задачу в Jira в новой вкладке.

### `POST /api/jira_description_sections.php` — прочитать блок секций из описания задачи

Запрос: `{ "task_id": 1, "pr_link": "https://github.com/…/pull/42", "database": "выполнить миграции…",
"config": "добавить параметр…", "other": "мерджить после API3" }` — всё, кроме `task_id`,
необязательно; поля собираются в один массив `$notes` и уходят в сервис им же, а не четырьмя
позиционными аргументами.

Read-only (`TaskService::getJiraDescriptionSections` → `JiraSyncService::getDescription` →
`JiraClient::fetchDescriptionRaw` + `JiraDescriptionService::extractSections`): читает описание
задачи **из самой Jira**, а не из `tasks.description` — описание могли изменить руками уже после
открытия задачи, а этот же текст пользователь правит в модалке и пишет обратно. Описание
берётся сырым (`fields=description`, без `expand=renderedFields`): renderedFields отдаёт HTML
для показа, а обратно в Jira пишется исходная разметка. 422 — не передан `task_id`; 502 —
только если задача не найдена в БД.

**Недоступность Jira (не настроена, упала, задачи в ней нет) — не ошибка эндпоинта**, а
`available: false` в ответе 200: `sections` тогда `null`, а `draft` всё равно собирается из
пустого шаблона **с уже дописанными пунктами**. Иначе введённые пользователем ссылка на PR и
заметки о выливке исчезали бы из поля вместе с ошибкой чтения — а ввести их больше негде (шаг
`skill_commit` уже пройден), и получалось, что пункт «Оставить описание в Jira» терял данные
предыдущего шага. Записывать такой блок в описание по-прежнему нельзя (неизвестно, заменять
блок или дописывать), поэтому кнопка записи остаётся недоступной с подписью «Описание Jira
недоступно», а причина уходит фронту в `error` и показывается тостом.

Ответ: `{ "available": true, "error": null, "has_sections": true, "sections": "*Results*\n\n# …",
"draft": "*Results*\n\n# …" }` —
`sections` это хвост описания от первого заголовка секции (блок всегда дописывается в конец)
либо `null`, если блока там нет (или Jira недоступна); `draft` — что показать в редактируемом
поле: тот же блок (или пустой шаблон, если блока в описании ещё нет) с дописанными ссылкой на
PR и заметками о выливке.

**Переданные пункты попадают только в `draft`, в Jira эндпоинт по-прежнему ничего не пишет.**
Правило вставки у трёх из них одно — `JiraDescriptionService::withItems()` (карта «секция → текст»,
`Pull Requests` / `Database` / `Config`): каждая непустая строка текста становится отдельным
пунктом списка своей секции — заполняет пустой пункт, если он там есть (пустой пункт шаблона или
прочерк вместо текста, `ITEM_PLACEHOLDERS`), и встаёт следующим пунктом ниже, если там уже
что-то есть (у мультирепо-задачи несколько PR, у выливки — несколько шагов); своя нумерация и
маркеры во введённом тексте отбрасываются, маркер проставляется заново.
**Пункт, который целиком состоит из ссылки, пишется smart-link'ом** (`formatItem()`,
`[url|url|smart-link]`) — тем же способом, каким Jira сама оформляет вставленную в описание
ссылку: иначе дописанная ссылка на PR оставалась в списке сырым текстом рядом с уже
оформленными. Дубли при этом ловятся по самому URL, поэтому повторная вставка уже оформленной
ссылки ничего не добавляет.
**Пунктом списка считаются обе разметки** (`ITEM_LINE_PATTERN`): и «#» — нумерованный список
самой wiki-разметки Jira, которым размечен наш шаблон и блок, написанный в Jira руками или
скиллом, — и «1. »/«1) », оставшиеся в описаниях от прежнего шаблона. Новый пункт повторяет маркер, уже
использованный в секции, иначе один список размечался бы двумя способами (а до этого
`#`-пункты не считались пунктами вовсе, и ссылка на PR вставала отдельной строкой «1. …»
рядом с чужим списком, не заполняя прочерки). Уже упомянутый в секции текст второй раз не добавляется, секции нет в
блоке — блок не меняется. **Новый пункт из другого шага чек-листа — это ещё одна запись в
карте у `TaskService::getJiraDescriptionSections()`, а не свой метод вставки.**

Исключение — `other` («Другое»): это не отдельный пункт списка, а уточнение к самому свежему
PR, поэтому оно дописывается **в скобках в конец последнего пункта** секции `Pull Requests`
(`JiraDescriptionService::withPullRequestNote()`, вызывается после `withItems()` — иначе
последним номером был бы предыдущий PR). Многострочная заметка склеивается в одну строку через
«; »: перевод строки внутри скобок разорвал бы пункт списка надвое. Пунктов в секции нет либо
там только пустые заглушки — заметка не вставляется вовсе (скобки без ссылки бессмысленны).
Разделение ответа на `sections` и `draft` нужно самой модалке: по их несовпадению она понимает,
что сохранять есть что (иначе дописанные пункты выглядели бы как «уже в описании»).

Вызывается из обработчика `jira_description` в `ITEM_HANDLERS` до открытия модалки
(`setItemLoading`); ни `available: false`, ни совсем упавший запрос модалку не отменяют — в поле
остаётся блок с дописанными пунктами (а при упавшем запросе — `JIRA_DESCRIPTION_TEMPLATE`,
приходит с бэка), кнопка записи недоступна.

### `POST /api/save_jira_description.php` — записать блок секций в описание задачи

Запрос: `{ "task_id": 1, "sections": "*Results*\n\n# сделал…" }`

Логика (`TaskService::saveJiraDescriptionSections`): перечитывает описание из Jira (в модалке
оно было прочитано раньше, и за это время текст постановщика могли изменить) →
`JiraDescriptionService::replaceSections()` заменяет в нём хвост-блок секций присланным текстом,
сохраняя всё, что выше (блока в описании нет — текст дописывается в конец) →
`JiraSyncService::setDescription()` пишет описание целиком (Jira умеет только заменить поле,
дописать в него — нет). Разметка блока — wiki (`*Results*`), потому что REST API v2 сам
конвертирует wiki-строку в формат задачи, а HTML показал бы тегами; шаблон пустого блока —
`JiraDescriptionService::template()`, он же уходит на фронт (`jiraDescriptionTemplate` в
`window.DEVFLOW_CONFIG`), чтобы список секций не дублировался в `app.js`. Чек-лист эндпоинт не
трогает — сам пункт отмечает кнопка «Готово» через `toggle.php`. 422 — не передан `task_id` либо
`sections` пустые (пустой текст затёр бы блок молча — это потеря данных, а не сохранение); 502 —
задача не найдена / Jira не настроена или ответила ошибкой.

Ответ: `{ "success": true }`

Вызывается кнопкой записи блока в модалке пункта `jira_description` (`setButtonLoading`); её
подпись и доступность считает `syncSaveButton()` в обработчике — после успеха текст поля
становится новым «сохранённым», и кнопка снова недоступна, пока его не поправят.

### `POST /api/get_time_spent.php` — уже затреканное время по одной задаче (read-only)

Запрос: `{ "task_id": 1 }`

Read-only (`TaskService::getTimeSpentSeconds` → `JiraSyncService::getTimeSpentSeconds` →
`JiraClient::fetchTimeSpentSeconds`): в отличие от `today_time_spent.php` не по всем задачам
пользователя, а по одной конкретной, и требует `task_id`. 422, если не передан `task_id`; 502 —
задача не найдена в БД, интеграция с Jira не настроена, либо ошибка самой Jira (все три случая
неразличимы по коду ответа, различается только текст `error`).

Ответ: `{ "time_spent_seconds": 1200 }`

Вызывается из обработчика `time_tracking` в `ITEM_HANDLERS` параллельно с
`today_time_spent.php` (`Promise.all`) перед открытием модалки трека времени — оба числа нужны
сразу: одно для позиции ползунка (за сегодня по всем задачам), другое для строки «Уже
затрекано в задачу: …» над ним.

### `POST /api/log_time_quick.php` — быстрый трек времени в текущую задачу

Запрос: `{ "task_id": 1, "minutes": 95 }`

Добавляет worklog в Jira (`TaskService::logTimeOnly` → `JiraSyncService::addWorklog`) и
**не трогает чек-лист** — в отличие от `log_time.php`, где трек времени является выполнением
пункта `time_tracking`. Обе операции идут через один и тот же `logTimeOnly()`, `logTime()`
лишь добавляет к нему отметку пункта. 422 при пустой задаче/нулевом времени, 502 при ошибке Jira.

Ответ: `{ "success": true }`

Вызывается из модалки быстрого трека времени (`openQuickTrackModal()` в `app.js`), после
успеха фронт перезапрашивает индикатор через `loadTodayTimeSpent()`.

### `POST /api/log_time.php` — затрекать время и отметить пункт чек-листа

Запрос: `{ "task_id": 1, "checklist_id": 3, "hours": 1, "minutes": 35 }`

`hours`/`minutes` складываются в секунды (`hours*3600 + minutes*60`). Логика
(`TaskService::logTime` → `logTimeOnly` → `JiraSyncService::addWorklog`) переиспользует тот же
`logTimeOnly()`, что и `log_time_quick.php`, и дополнительно отмечает пункт чек-листа
выполненным — **только при успешном ответе Jira** (в отличие от `log_time_quick.php`, который
чек-лист вообще не трогает). 422 — не переданы `task_id`/`checklist_id` либо итоговое время
⩽ 0; 502 — задача не найдена / интеграция с Jira не настроена / ошибка Jira.

Ответ: `{ "task": {...}, "checklist": [...] }`

Вызывается как `submit` внутри `openQuickTrackModal()` из обработчика пункта `time_tracking` —
единственное отличие от кружка быстрого трека (который вызывает `log_time_quick.php`) в этом
и есть: свой эндпоинт + своя отметка пункта.

### `POST /api/update_story_points.php` — проставить Story Points в Jira

Запрос: `{ "task_id": 1, "checklist_id": 3, "story_points": 5 }`

Логика (`TaskService::updateStoryPoints`): требует настроенную интеграцию с Jira → проставляет
Story Points в самой задаче Jira (`JiraSyncService::updateStoryPoints` → `JiraClient`,
кастомное поле — `Config::atlassianStoryPointsField()`) → отмечает пункт чек-листа выполненным
— только при успешном ответе Jira (тот же паттерн, что у `transition_doing.php`/
`transition_pull_request.php` ниже). 422 — не переданы `task_id`/`checklist_id`/`story_points`
(или `story_points ⩽ 0`); 502 — задача не найдена / интеграция с Jira не настроена / ошибка Jira
(неразличимо по коду ответа, только по тексту `error`).

Ответ: `{ "task": {...}, "checklist": [...] }`

Вызывается из обработчика `story_points` в `ITEM_HANDLERS` — кнопка «Подтвердить» в модалке
выбора значения (`keepOpen`, спиннер через `setButtonLoading`, модалка закрывается вручную
только при успехе).

### `POST /api/transition_doing.php` — перевести задачу в Jira в статус Doing

Запрос: `{ "task_id": 1, "checklist_id": 3 }`

Логика (`TaskService::transitionToDoing`): требует настроенную интеграцию с Jira → переводит
задачу в статус из `config/params.ini` (`atlassian.doing_status`, по умолчанию «Doing») через
`JiraClient::transitionToDoing` → отмечает пункт чек-листа выполненным только при успехе.
422/502 — та же схема, что у `update_story_points.php`.

Ответ: `{ "task": {...}, "checklist": [...] }`

Вызывается из обработчика `status_doing` в `ITEM_HANDLERS` — без модалки, прямо по клику,
индикация через `setItemLoading(item.id, true)`.

### `POST /api/transition_pull_request.php` — перевести задачу в Jira в статус Pull Request

Запрос: `{ "task_id": 1, "checklist_id": 3 }`

Логика (`TaskService::transitionToPullRequest`): аналогично `transition_doing.php`, статус — из
`atlassian.pull_request_status` (по умолчанию «Pull request»; список названий через запятую —
первое найденное в workflow). 422/502 — та же схема.

Ответ: `{ "task": {...}, "checklist": [...] }`

Вызывается из обработчика `status_pull_request` в `ITEM_HANDLERS` — без модалки,
`setItemLoading`.

### LLM-эндпоинты — общее для всех пяти

`generate_branch_name.php`, `generate_commit_message.php`, `generate_pr_description.php`,
`generate_deploy_instruction.php` и `generate_motivation_quote.php` устроены одинаково: берут клиента у
`LlmClientFactory::createFromConfig()` и зовут `chat()` через свой Service (см. «Один Client +
N Service» в разделе «Паттерны») — 502, если LLM не настроен или ответил ошибкой. **Про
провайдера эндпоинты не знают и `Config::llm()` сами не читают** — иначе выбор провайдера
пришлось бы дублировать в каждом. Ни один из пяти не пишет
ничего в БД напрямую. Исключение — `generate_motivation_quote.php`: там нейронка только
переводит уже полученную из внешнего API цитату, поэтому её недоступность не является ошибкой
эндпоинта (см. ниже).

### `POST /api/generate_branch_name.php` — сгенерировать имя git-ветки

Запрос: `{ "task_id": 1 }`

Логика: ищет задачу по `task_id` (`tasks.id`) → **404**, если не найдена; **422**, если у
задачи ещё нет `title` (Jira ни разу не синхронизировалась успешно — переоткрыть задачу или
проверить `config/params.ini`) → `BranchNameService::generate()` строит промпт из Jira-ключа,
заголовка и описания (описание предварительно очищается от HTML) → ответ чистится от
кавычек/бэктиков и описание в имени ветки принудительно обрезается до 5 слов без служебных
слов — подстраховка на случай, если нейронка не соблюдёт системный промпт точно. 502 — LLM не
настроен/ошибка нейронки.

Ответ: `{ "branch_name": "feature/PROJ-123-..." }`

Вызывается кнопкой «Сгенерировать» внутри модалки пункта `git_branch` — заполняет поле ввода
ветки результатом, индикация через `setButtonLoading`.

### `POST /api/generate_commit_message.php` — сгенерировать первую строку commit message

Запрос: `{ "description": "текст изменений", "task_id": "PROJ-123" }`

**Внимание — `task_id` здесь не `tasks.id`, а Jira-ключ строкой** (`state.task.task_id` на
фронте; так же и в `generate_pr_description.php`) — этот эндпоинт вообще не обращается к БД.
`task_id` необязателен (пустая строка допустима), обязателен только `description` (422 при
пустом значении).

Логика (`CommitMessageService::generate()`): собирает промпт (Jira-ключ + описание) по
стандарту команды — Conventional Commits с `#JIRA-KEY` в начале subject, описание не длиннее
80 символов — и зовёт `chat()` клиента нейронки; ответ возвращается как есть, без дополнительной
пост-обработки (в отличие от `generate_branch_name.php`). Промпт требует вернуть **ровно одну
строку** — ссылка на задачу, тело и футер сюда больше не входят, они ушли в описание PR
(`generate_pr_description.php`), поэтому ссылка на задачу этому эндпоинту и не передаётся.

Ответ: `{ "message": "#PROJ-123 feat: add filter for fraud user column" }`

Вызывается кнопкой «Сгенерировать Description» внутри модалки пункта `code_written` —
результат сразу копируется в буфер (`notifyCopied('commit message')`) и показывается в теле
модалки, генерацию можно повторять.

### `POST /api/generate_pr_description.php` — собрать описание PR

Запрос: `{ "description": "что сделано", "instruction": "сырой текст инструкции выливки",
"task_id": "PROJ-123", "task_link": "https://.../browse/PROJ-123" }`

Обязателен только `description` (422 при пустом значении); `instruction`, `task_id` и
`task_link` необязательны. `task_id` — Jira-ключ строкой, как в
`generate_commit_message.php`; к БД эндпоинт не обращается.

Логика (`PrDescriptionService::generate()`): системный промпт даёт нейронке шаблон описания PR
команды (`## What` / `## How` / `## Jira` / `## Checklist` / `## Screenshots / examples` /
`## Breaking changes`) и требует сохранить заголовки секций символ-в-символ, убрать
HTML-комментарии-подсказки, скопировать чек-лист неотмеченным, подставить в `## Jira` ровно
переданную ссылку, ничего не выдумывать и копировать код/идентификаторы символ-в-символ.
Дальше — единственное бизнес-правило сервиса: если `instruction` не пустая, к описанию через
пустую строку (`\n\n`, иначе на GitHub блок склеивается с последним абзацем описания)
дописывается результат `DeployInstructionService::generate()` (тот же
фиксированный шаблон `### ❗ **ВАЖНО** ❗` / `**Перед мерджем сделать следующее:**` /
`<инструкция>`, см. таблицу пунктов чек-листа для причины эмодзи вместо цвета); если пустая —
второго запроса к нейронке нет и блок в описание не попадает.

Ответ: `{ "description": "## What\n...\n## Breaking changes\nNone" }`

Вызывается кнопкой «Сгенерировать» внутри модалки пункта `pr_description` — результат
копируется сразу и показывается в теле модалки с отдельной кнопкой повторного копирования,
генерацию можно повторять.

### `POST /api/generate_deploy_instruction.php` — оформить инструкцию выливки

Запрос: `{ "database": "что сделать с базой", "config": "что сделать с конфигами",
"other": "что ещё важно" }`

Каждое поле по отдельности необязательно, но хотя бы одно должно быть непустым (иначе 422 —
оформлять нечего); к БД эндпоинт не обращается. Логика — `DeployInstructionService::generateFromParts()`:
собирает из частей один текст инструкции (подписи «База данных»/«Конфиги»/«Другое» нужны самой
нейронке — без них склеенные абзацы читаются как один список шагов; пустая часть в текст не
попадает)
и зовёт тот же `generate()`, что и `PrDescriptionService` изнутри `generate_pr_description.php`,
только результат отдаётся отдельным блоком, а не дописывается к описанию PR (**новый Service
тут не нужен — переиспользуется существующий**). 502 — LLM не настроен/ошибка нейронки.

Ответ: `{ "instruction": "### ❗ **ВАЖНО** ❗\n**Перед мерджем сделать следующее:**\n..." }`

Сейчас фронтом не вызывается: раньше его звала кнопка «Сгенерировать» в модалке пункта
`skill_commit`, из которой поля инструкции выливки убраны.

### `POST /api/generate_motivation_quote.php` — случайная мотивационная цитата

Запрос: `{}` (без параметров)

Логика (`MotivationQuoteService::generate()`): цитата **не придумывается нейронкой**, а тянется
реальной из открытого API (`QuoteClient` → `[services].quotes_url`, по умолчанию
`zenquotes.io/api/random`, англоязычный — живых бесплатных русскоязычных API без ключа нет),
затем переводится на русский через клиента нейронки
(системный промпт: сохранить смысл и краткость, вернуть только перевод; результат чистится от
кавычек). Перевод — best-effort: если `[llm]` не настроена или нейронка упала, отдаётся оригинал
на английском, эндпоинт при этом не считается упавшим. 502 — только если недоступен сам сервис
цитат. **Никакого кэширования** — цитата запрашивается заново при каждом вызове (в отличие от
курса валют у `calc_earnings.php`).

Ответ: `{ "quote": "...", "author": "Robert Greene" }` (`author` может быть пустой строкой)

Вызывается только из `showCongratsModal()` (см. бизнес-правила — модалка поздравления при
достижении дневной нормы часов) вместе с `calc_earnings.php`, параллельно и независимо. Автор
показывается отдельной строкой под цитатой (`.congrats-quote-author`) — только для цитаты из
API. При ошибке фронт берёт случайную цитату из локального фолбэк-массива
`MOTIVATION_QUOTES_FALLBACK` в `app.js` (уже без автора), чтобы модалка не зависела от внешней
сети.

### `POST /api/calc_earnings.php` — заработок за отработанное время

Запрос: `{ "seconds": 28800 }` (отработанные сегодня секунды)

Логика (`EarningsService::earningsForSeconds`): `earnings = round(seconds/3600 *
hourlyRateUsd * rateFromUsd(), 2)`, где `hourlyRateUsd` — `Config::salaryHourlyRateUsd()`
(`[salary]` в `config/params.ini`), `rateFromUsd()` — курс USD → `[currency].code` с публичного
API (`[services].exchange_rate_url`) через `ExchangeRateClient` (файловый кэш
`storage/exchange_rate_cache.json` на 6 часов, при недоступности сервиса отдаётся устаревший
кэш, если он есть). Не привязан к задаче (нет `task_id`) — идёт мимо `TaskService`. 422 при
`seconds ⩽ 0`; 502 при ошибке курса валют.

Ответ: `{ "earnings": 1234.56, "currency_label": "грн" }`

Вызывается только из `showCongratsModal()` с `seconds` = `max(затреканное за сегодня после
трека, [worktime].daily_hours)` — **день считается полноценным независимо от числа
затреканных часов**: закрытый «бессрочно» с недобором день оплачивается так же, как полный,
и показывать за него урезанную сумму неверно; сверхурочные сверх нормы при этом считаются по
факту. Фронт форматирует через `formatMoney(earnings, currency_label)` — **подпись валюты
берётся из ответа, на фронте её не хардкодить**. Строка заработка в модалке не показывается,
если запрос не удался или вернул `0`.

### `POST /api/get_claude_settings.php` — состояние тумблера уведомлений Claude Code

Запрос: `{}` (без параметров)

Read-only (`ClaudeHooksService::state()` + `availableChannels()`): читает `settings.json` Claude
Code и проверяет, есть ли там непустой ключ `hooks`, а канал доставки определяет по самой
команде хука. `available: false` — не читается сам `config/params.ini` (`createFromConfig()`
вернул `null`), раздел «Claude» на фронте не показывается вовсе; **отсутствие секции `[claude]`
таким случаем больше не является** — канал macOS работает без конфига. 502 — файл
`settings.json` существует, но не читается или содержит невалидный JSON.

Ответ: `{ "available": true, "enabled": false, "channel": "macos", "channels": ["macos", "telegram"] }`
— `channel` при выключенных уведомлениях это первый доступный канал (хранить выбор негде, см.
`[claude]` в «Конфигурации»), `channels` — то, из чего фронт рисует ряд выбора.

Вызывается при инициализации приложения (`loadClaudeSettings()` в `app.js`, рядом с
`loadDashboard()`/`loadTodayTimeSpent()`) — так раздел «Claude» и состояние тумблера готовы уже
к моменту первого открытия попапа настроек, без отдельного запроса по клику на шестерёнку.

### `POST /api/toggle_claude_notifications.php` — включить/выключить хуки Claude Code

Запрос: `{ "enabled": true, "channel": "macos" }` — `channel` необязателен (не передан — берётся
первый доступный, тот же, что отдаёт `get_claude_settings.php`).

Логика (`ClaudeHooksService::setEnabled()`): `enabled: true` — записывает в `settings.json`
блок `hooks` из двух хуков (`Notification`, `Stop`, тексты — `notification_text`/`stop_text` из
`[claude]`, команда — по выбранному каналу), `enabled: false` — удаляет ключ `hooks` целиком,
каким бы он ни был. 422 — конфиг не читается либо канал недоступен (`telegram` без
`telegram_bot_token`/`telegram_chat_id`); 502 — `settings.json` не читается/не пишется
(невалидный JSON, файл не смонтирован, нет прав на запись).

Ответ: `{ "enabled": true, "channel": "macos" }`

Вызывается по переключению тумблера «Уведомления» и по клику на кнопку выбора канала в разделе
«Claude» настроек — без модалки, эндпоинт не ходит во внешний сервис (пишет только локальный
файл), поэтому без индикации загрузки (см. правило про четыре способа индикации выше); при
ошибке фронт откатывает и тумблер, и выбранный канал визуально и показывает тост с текстом
ошибки.

## Frontend (`public/`)

- `index.php` — единственная страница. Генерирует версию статики `?v=<mtime файла>` для
  CSS/JS (`clearstatcache()` + `filemtime()`) и шлёт `Cache-Control: no-cache` на сам HTML —
  это осознанное решение против кэша браузера/встроенного PHP-сервера при активной разработке,
  **не убирай эти заголовки и версионирование**.
- `app.js` — один файл, IIFE, без модулей/сборки. Состояние (`state.task`, `state.checklist`)
  живёт в замыкании, а не в DOM — рендер-функции (`renderChecklist`, `renderGitBranch`,
  `renderProgress`) читают из `state` и перерисовывают DOM.
- **Плавающие кнопки верхнего ряда не должны наезжать на контент — правило на будущее.**
  Группа `.today-time-group` слева (кнопка возврата + индикатор времени + кружки трека) и
  `.icon-btn` справа (шестерёнка настроек и левее неё «+» `.create-task-btn` на экране ввода ссылки) висят `position: fixed` (`top: 14px`, размер 30px) поверх
  карточки. Место под них резервирует верхний `padding` у `.app` (сейчас `50px` =
  `14 + 30 + 6` зазора) — **меняя `top`/размер этих кнопок, пересчитай отступ**. Второе
  условие того же правила: у `.app` вертикальное центрирование сделано через
  `margin-block: auto` у `.screen` при `overflow-y: auto`, а не `justify-content: center` —
  при центрировании контент, который выше окна (длинный список последних задач), переполнялся
  **вверх**, верхний `padding` визуально исчезал и карточка снова уезжала под кнопки; теперь
  такой контент скроллится. Полоса прокрутки `.app` намеренно скрыта
  (`scrollbar-width: none` + `::-webkit-scrollbar`) — в окне 500×500 она отнимала ~15px
  ширины карточки и рисовалась поверх неё. Любую новую плавающую кнопку в верхнем ряду
  проверяй в вьюпорте 500×500 и на коротком, и на переполненном экране.
- **Карточка экрана ввода ссылки не выше окна, лишнюю высоту забирает список последних задач.**
  `.link-screen` — `max-height: 100%`, `.link-card` — flex-колонка, где все блоки
  (`.link-card > *`) `flex: none`, кроме `.recent-tasks`; у `.recent-tasks-list` вместо
  фиксированного `max-height` — `min-height: 0` + `overflow-y: auto`, то есть его высота это
  «сколько осталось в карточке». Так при любом числе задач и низ карточки, и поле ссылки
  остаются видимыми в окне 500×500 (фиксированный `max-height: 240px` этого не давал: при
  длинном списке карточка вылезала за нижний край). Добавляя на этот экран новый блок —
  оставляй его `flex: none`, сжимаемым должен быть только список.
- Дашборд показателей (`.dashboard`, экран ввода ссылки, между заголовком и полем ссылки) —
  числовые показатели по Jira из `api/dashboard.php` (`loadDashboard()`), сейчас три в одну
  строку: зависшие в статусе Pull request и зависшие в статусе Blocked (каждый — дольше своего
  порога рабочих часов из `[dashboard]`) и зелёный «Code Review» (задачи на моём ревью). У
  каждой записи `DASHBOARD_METRICS` свои `tooltip`/`emptyText` (у Code Review нет порога);
  показателя нет в ответе — `applyDashboard()` прячет его плитку.
  У Code Review в модалке со списком у каждой строки есть кнопка «/task-code-review» — копирует
  `/review-jira-task <ссылка на задачу>` (`SKILL_REVIEW_JIRA_COMMAND`, ревью чужой задачи делает
  тот же скилл), и рядом «/task-code-review-msg» — копирует `/task-code-review-msg <ссылка на
  задачу>` (`SKILL_REVIEW_MSG_COMMAND`, скилл сообщения в Slack после пройденного ревью): массив
  `copyActions` записи `DASHBOARD_METRICS` → одноимённая опция `taskListHtml()` (строка
  оборачивается в `.today-task-row`, кнопки `.today-task-copy` поверх неё справа сверху — кнопку
  нельзя вкладывать в `<a>`; новая команда у строки — ещё один элемент массива, в 500×500 к двум
  текущим третья уже не влезет). Там же под каждой задачей — поле личной
  заметки (`withNotes` записи → опция `notes` у `taskListHtml()`, карта «ключ → текст»; строка
  становится карточкой `.today-task-row--note`, поле `.today-task-note` растёт по содержимому):
  заметки читаются `api/get_task_notes.php` **до** показа модалки (SQLite, быстро — поля не
  заполняются рывком), сохраняются `bindTaskNotes()` через `api/save_task_note.php` по паузе в
  наборе (`TASK_NOTE_SAVE_DELAY_MS`) и на `blur`, без кнопки «Сохранить» и без индикации
  загрузки (только SQLite); ошибка — тост. Непустая заметка вне фокуса показывается не
  полем, а блоком просмотра `.today-task-note-view` с кликабельными ссылками (`linkifyHtml()`:
  в textarea ссылку кликабельной не сделать), клик мимо ссылки возвращает поле для правки.
  Слева от кнопки копирования — круглая иконка
  «Отложить» (`withSnooze` записи → опция `snoozeHours` у `taskListHtml()`, кнопки строки
  лежат одной группой `.today-task-actions`): `bindTaskSnooze()` зовёт `api/snooze_task.php`,
  убирает строку и правит данные показателя на месте (`view.data`, число на плитке, заголовок
  модалки, красная точка) — без перезапроса Jira; срок в подсказке — `snooze_hours` из ответа
  дашборда. Под списком — серая надпись «Отложенные (N)» (`.today-tasks-snoozed-btn`, есть только
  у записи с `withSnooze`, при N = 0 скрыта) — заголовок секции, а не одноразовая кнопка: клик
  раскрывает/сворачивает под ней задачи из `code_review.snoozed` (приглушены, без иконки
  «Отложить», заметки и копирование работают) — `bindSnoozedTasks()`. Список отложенных —
  `flex: none`, иначе с `overflow-y: auto` он сжимался во flex-колонке модалки до полосы;
  заметки для них читаются тем же запросом до показа модалки. Строка, отложенная в открытой
  модалке, не удаляется, а переезжает в список отложенных вместе с полем заметки. Порог,
  название статуса и нерабочие дни приходят с сервера — подпись, подсказка и приписка
  «(Сб, Вс не считаем)» (`daysOffNote()` + `WEEKDAY_SHORT` в `app.js`) собираются из ответа,
  в тексты не зашиты: не заданы нерабочие дни — приписки нет вообще. Плитка показателя
  кликабельна — открывает модалку со
  списком задач (строки — ссылки на Jira), разметка списка общая с модалками задач за сегодня и
  поздравления (`taskListHtml()`, флаги `withStatus`/`withTime`). Круглая кнопка справа —
  актуализация **всех** показателей (эндпоинт отдаёт их одним ответом, второй кнопки не
  завести); давность обновления пересчитывается на `mouseenter` в `data-tooltip` (тот же
  приём, что у индикатора времени).
  **Выбор показателей — карандаш** (`#dashboard-edit`) под кнопкой актуализации (обе — половины одной
  вертикальной капсулы `.dashboard-tools` шириной 30px: кружки в ряд отняли бы ширину у трёх
  плиток в 500×500, а столбиком кружков нормального размера не влезали в высоту плитки; капсула
  с `contain: size` не участвует в высоте ряда, иначе плитки растягивались бы под неё) →
  `openDashboardEditor()`: модалка с тумблером (`.toggle-switch`) на каждый показатель из
  `DEVFLOW_CONFIG.dashboardMetrics`, название — поле `name` записи `DASHBOARD_METRICS`, цвет
  точки — класс-цвет самой плитки. Изменения применяются сразу (`setMetricShown()`): скрытие —
  плитка прячется без запроса; включение — плитка встаёт со скелетоном и дашборд
  перезапрашивается (если запрос уже идёт — `dashboardReloadQueued`, перезапрос после него).
  Скрытые ключи — `localStorage` `devflow_dashboard_hidden` (вид конкретного браузера, как
  тема), уходят в `api/dashboard.php` параметром `hidden`, а их плитки прячутся ещё до первого
  ответа. Скрыты все — запроса нет вовсе, вместо плиток подпись «Все показатели скрыты»
  (`#dashboard-empty`), кнопка актуализации прячется, карандаш остаётся (`renderDashboardEmpty()`).
  Красная точка на кнопке возврата считается по `view.data` записей `DASHBOARD_METRICS`, поэтому
  скрытые показатели её не зажигают.
  **Показатели на фронте — карта `DASHBOARD_METRICS` в `app.js`** (`ключ ответа` → id плитки,
  функция подписи, заголовок и эмодзи модалки): рендер, тултип, скелетон и модалка со списком
  задач у всех показателей общие, потому что форма ответа у них одинаковая.
  **Новый показатель = запись в `DASHBOARD_METRICS` (с `name` для модалки карандаша) + плитка
  в `public/index.php`** (`.metric` с id `metric-<...>` и вложенными `-value`/`-label`,
  класс-цвет) + константа `METRIC_*` в `DashboardService` (ключ в `metrics()` и в
  `availableMetrics()`), править остальной код дашборда не нужно — в модалке карандаша он
  появится сам. В окне 500×500 в ряд влезают три плитки с подписью в две строки — четвёртый
  показатель потребует переноса на вторую строку, проверяй в этом вьюпорте. Показатели перезапрашиваются и при возврате фокуса к окну —
  тем же общим обработчиком и с тем же троттлингом, что индикатор времени (см. `api/dashboard.php`). Индикация запроса — `setButtonLoading`
  на кнопке актуализации, и **только там**: до первой загрузки блок несёт класс `loading`
  (стоит в разметке `public/index.php`, снимается в `applyDashboard()`), который подменяет
  содержимое плитки скелетоном — плашки на местах значения и подписи (общий `.skeleton`,
  стоят прямо в разметке и затираются значением при первом успешном ответе). Раньше в слоте
  значения крутился спиннер, и плитка на секунду выглядела иначе, чем с данными (спиннер
  вместо цифры, подпись без порога часов); пустая плитка вместо него выглядела «сломанной»,
  пока Jira отвечает. У `.metric-value` задан
  `min-height` — пустой слот держит высоту плитки, размеры блока при загрузке и после
  совпадают. **Скелетон не отменяет правило трёх способов индикации выше** — это заполнение
  будущего содержимого, а не индикатор запроса; сам запрос по-прежнему показан спиннером на
  кнопке. Ошибка запроса
  (Jira не настроена/недоступна) просто скрывает блок целиком — показывать в нём нечего.
  **Цвет плитки задаётся одной переменной `--metric-color`** (классы `.metric--blue`,
  `.metric--orange` и `.metric--green` в `style.css`): новый показатель = новый класс-цвет плюс строка в
  `DashboardService::metrics()`, остальные CSS-правила общие — не копируй блок стилей под каждый
  показатель.
- Возврат к экрану ввода ссылки — стеклянный кружок со стрелкой (`.back-btn`,
  `#change-task-btn`) первым элементом в группе `.today-time-group` слева сверху, симметрично
  шестерёнке справа. Раньше это была текстовая ссылка «сменить задачу» под заголовком задачи
  (`.link-btn`): серый текст без границ не читался как кликабельный и занимал в окне 500×500
  отдельную строку. Показ — снятие класса `hidden` в `showTaskScreen()`/возврат его в
  `showLinkScreen()`, т.е. кнопка существует только внутри задачи. На ней же — красная точка
  (`.back-btn.has-alert::after`), если в дашборде есть показатель с ненулевым значением:
  внутри задачи сам дашборд не виден, а показатели обновляются в фоне (возврат фокуса к окну),
  поэтому иначе о зависших PR не узнать, не выйдя из задачи. Класс ставит
  `updateDashboardAlert()` из `applyDashboard()` (и снимает при ошибке запроса) — условие
  считается **по всем показателям ответа** через их `count`, поэтому новый показатель
  дашборда попадает в точку сам, без правок фронта.
- Индикатор затреканного сегодня времени (`.today-time`, левый верхний угол, симметрично
  иконке настроек) — формат «часы:минуты» (`formatClock()`), показывается на обоих экранах.
  Грузится независимо от страницы и задачи (`loadTodayTimeSpent()`, см. `api/today_time_spent.php`):
  пока идёт запрос — скелетон (`skeletonHtml()`) на месте значения, при ошибке индикатор
  просто скрывается.
  Сам индикатор — кнопка: клик по нему перезапрашивает время (когда трекал руками в Jira).
  Подсказка при наведении — «Затрекано времени (обновлено 4 мин назад)», сокращённо (`formatAgo()`):
  `data-tooltip` пересчитывается на `mouseenter`, чтобы не держать фоновый таймер ради текста.
- Быстрый трек времени ползунком — кружок `.track-time-btn` правее индикатора, всплывает
  по наведению на группу `.today-time-group` (наведение считается по группе, а не по пилюле:
  иначе кружок прятался бы, пока мышь идёт к нему), но **не по наведению на кнопку возврата**
  `.back-btn` — она в той же группе, к треку времени отношения не имеет, поэтому оба селектора
  раскрытия исключают этот случай через `:hover:not(:has(.back-btn:hover))`. Класс `.available` ставит
  `updateTrackTimeAvailability()` — кружок доступен только когда открыта задача и индикатор
  времени не скрыт (скрыт = Jira недоступна, трекать всё равно некуда). Клик перечитывает
  затреканное за сегодня (спиннер на самом кружке через `setButtonLoading`) и открывает
  модалку `openQuickTrackModal()`. **Эта же модалка — единственный способ трека времени в
  приложении**: пункт чек-листа `time_tracking` открывает её же (см. таблицу пунктов выше),
  различаются только `submit` (свой эндпоинт + свой тост/отметка пункта) и `noteHtml` (строка
  над ползунком). Не заводи вторую модалку/форму ввода времени:
  - ползунок (`.worktime-range`, шаг `TRACK_STEP_MINUTES` = 10 мин) растянут на весь рабочий
    день из `config/params.ini` (`[worktime]` → `WORK_TIME` на фронте), слева/справа от него
    подписи начала и конца дня;
  - **позиция бегунка — это время, до которого отработан день**, поэтому сумма трека за день =
    отработанные минуты до позиции (`workedMinutes()` — обед вычитается, см. ниже), а в Jira
    уходит только разница с уже затреканным. Отсюда стартовая позиция — уже затреканное время
    (через `positionFor()`, обратное к `workedMinutes()`; левее бегунок не пускается:
    «раз-трекать» нельзя), а заполнение двухцветное: зелёное до старта (уже в Jira) + синее
    до бегунка (добавится);
  - **обеденный перерыв** (`[worktime].lunch_start`/`lunch_end`, по умолчанию 12:00–13:00) —
    оранжевая полоса на ползунке (отдельный слой градиента поверх заполнения, видна и на
    пройденной, и на непройденной части) и **не идёт в трекинг**: `workedMinutes()` вычитает
    пересечение позиции с обедом. Внутри обеда бегунок не останавливается (отработанное там
    не растёт) — `normalizePosition()` перекидывает его через обед в сторону движения
    (сравнение с `lastValue`). Обед вне границ рабочего дня Config отключает (пустые строки),
    тогда `hasLunch === false` и ползунок ведёт себя как раньше;
  - **итог первой строкой ряда действий** — жирная надпись «Будет затрекано: 4 часа 15 мин»
    (`.worktime-summary`, формат — `formatHoursMinutes()` с русскими падежами часов, в отличие
    от `formatClock()` у индикатора и пузырька): показывает то, что уйдёт в
    Jira, уже без обеда. Вставляется в `.modal-actions` из `render()`, а не из `onRender` —
    кнопки `showModal()` создаёт после `onRender`, и раньше вставлять просто некуда. Там же
    `render()` меняет автоматический `--stacked` на `--pair` (см. оговорку к стандарту панели
    действий): сверху итог, под ним «Затрекать» и «Закончить бессрочно» одной строкой пополам,
    самой нижней строкой — «Отмена» (в `buttons` она передана последней);
  - пузырёк над бегунком в покое показывает затреканное за сегодня — оранжевым
    (`--warning`) при недоборе нормы `[worktime].daily_hours` и зелёным при норме и выше;
    при перетаскивании — синим `+Ч:ММ (сумма)`; под бегунком время дня (`formatTimeOfDay()`)
    в плоской пилюле — голый серый текст на светлом фоне модалки не читался. Пилюля
    подсвечивается по текущему времени машины пользователя: позиция позже «сейчас» — зелёная
    (`.worktime-clock--ok`), не позже — оранжевая (`.worktime-clock--warn`).
    Время читается в `render()`, а не при открытии модалки —
    за время работы с ползунком оно уходит вперёд;
  - границы заполнения и позиции подписей считаются в пикселях от центра бегунка (а не в
    процентах ширины): бегунок не выезжает за края трека, и проценты давали бы смещение стыка;
  - жёлоб высокий (18px), бегунок 26px намеренно выше жёлоба и выступает за него. Диаметр
    бегунка задан дважды — `TRACK_THUMB_SIZE` в `app.js` (по нему считаются позиции) и
    `::-webkit-slider-thumb`/`::-moz-range-thumb` в CSS: **меняя одно, меняй второе**, иначе
    пузырёк и пилюля времени разъедутся с бегунком;
  - перетаскивание, клик по треку и стрелки клавиатуры — **нативные**: свой drag-хендлер с
    замедлением тут был и убран осознанно, шага в 10 минут достаточно. `render()` (по событию
    `input`) только доводит значение до допустимого — граница затреканного и обед;
  - **вид ползунка строго плоский** (iOS / macOS Tahoe): сплошные цвета, никаких градиентов-
    бликов, внутренних теней и тени под бегунком — у бегунка только плоский контур
    (`--worktime-thumb-border`), чтобы белый круг не терял края на светлом фоне. Не добавляй
    сюда объём;
  - сама модалка светлее и шире обычной (`.modal:has(.worktime)` в `style.css`): плоские цвета
    ползунка на стандартной полупрозрачной поверхности сливаются с фоном за модалкой, а
    `max-width: 470px` с уменьшенными боковыми отступами (18px вместо 28px у `.card`) тянет
    трек почти на всю ширину окна 500×500 — от длины трека напрямую зависит точность попадания
    в нужные минуты. Тень у модалки остаётся общая (`--shadow`). Селектор по содержимому
    специально вместо параметра-модификатора в `showModal()` — это презентационное исключение
    для одной модалки;
  - первый рендер — в `requestAnimationFrame`: `showModal()` показывает окно уже после
    `onRender`, у скрытого ползунка ширина нулевая и позиции посчитались бы неверно;
  - кнопка «Затрекать» заблокирована, пока добавлять нечего (`.btn:disabled`), после успеха —
    тост и `loadTodayTimeSpent()`; в одной строке с ней — «Закончить бессрочно», которая тем же
    кодом трекает время и закрывает рабочий день (см. бизнес-правило выше), поэтому «добавлять
    нечего» для неё не препятствие.
- **Шапка задачи (`.task-header`) — отдельная карточка** в том же стекле, что и список пунктов
  (`--surface` + `--surface-border` + `--shadow`, радиус 18px, ширина как у `.checklist`): код
  задачи, её заголовок и ряд флагов это данные одной задачи, и общая карточка показывает эту
  группировку. **Прогресс-бар в неё намеренно не входит** — он про состояние чек-листа, а не про
  саму задачу, и остаётся отдельной строкой между карточкой и списком.
- Заголовок задачи из Jira (`.task-title`/`#task-title` в `.task-header`, между кодом задачи и
  рядом флагов) — вспомогательная подпись, а не второй заголовок: мелкий приглушённый текст,
  обрезанный двумя строками (`-webkit-line-clamp`), **без тултипа** — подпись справочная, а
  всплывашка на пол-экрана в окне 500×500 мешает больше, чем помогает. Прижат вплотную к коду
  задачи (`gap: 0` у `.task-header` + `line-height` у `.task-id`), а ряд флагов отделён от этой
  пары своим `margin-top` — код и описание читаются как один блок. Заполняет
  `renderTaskTitle()` из `state.task.title`; тайтл пустой (Jira не настроена/недоступна) — блок
  скрыт целиком, пустая строка только съедала бы высоту в окне 500×500.
- **Флаги текущей задачи — ряд чипов под её кодом** (`.task-flags`/`#task-flags` внутри
  `.task-header`, между кодом задачи и прогресс-баром), а не тумблеры в настройках: они меняют
  состав чек-листа, то есть относятся к экрану задачи, а не к настройкам приложения (раньше это
  был раздел «Эта задача» в попапе — попап приходилось открывать ради двух галочек). Чип —
  плоская пилюля с точкой-индикатором (`.task-flag`, включённый — `.task-flag--on`: акцентная
  заливка и точка; полноценный `.toggle-switch` в такой размер не влезает, а состояние читается
  по заливке), полное описание флага — в `data-tooltip`. Сейчас чипов два: «Claude Skill»
  (`claude_code_skill_mode`) и «Ждёт выливки» (`waiting_for_deploy`).
  **Весь ряд рисуется из карты `TASK_FLAG_TOGGLES` в `app.js`** (`поле задачи` → подпись,
  эндпоинт, подсказка, тексты тостов) функцией `renderTaskFlags()`, а клики ловит один делегат
  на контейнере, поэтому **новый флаг задачи — это одна запись в карте**: ни разметку в
  `public/index.php`, ни обработчик править не нужно. Состояние чипов берётся из `state.task`
  (значения приходят в самом объекте задачи, отдельного запроса нет), поэтому `renderTaskFlags()`
  вызывается и из `showTaskScreen()`/`showLinkScreen()`, и после переключения; при ошибке
  запроса откатывать вид нечего — он и не менялся, показывается только тост. Ряд переносится по
  строкам (`flex-wrap`), в окне 500×500 в строку влезает четыре коротких чипа — подпись нового
  флага держи такой же короткой.
- Кнопка «+» (`#create-task-btn`, `.icon-btn.create-task-btn`, левее шестерёнки, только на экране
  ввода ссылки: в разметке стоит `hidden`, его снимает `showLinkScreen()` и возвращает `showTaskScreen()`)
  копирует команду скилла `/create-task` (`SKILL_CREATE_TASK_COMMAND` в `app.js`) — заводить
  задачу в Jira скиллом Claude Code; ничего не отмечает и в API не ходит. Рисуется в
  `public/index.php` только при включённом `[mode].claude_code_skill_mode` (`Config::claudeCodeMode()`,
  см. «Конфигурация»), поэтому обработчик в `app.js` вешается через `?.`.
- Попап настроек (`#theme-popover`, открывается иконкой шестерёнки в правом верхнем углу) —
  выбор темы (Светлая/Тёмная/Системная) и раздел «Claude» под разделителем
  (`.popover-divider`/`.popover-label`) с тумблером «Уведомления»
  (`#claude-notifications-toggle`, разметка `.toggle-switch` — общий iOS-стиль переключателя,
  новый тумблер заводи через тот же класс) и рядом выбора канала доставки под ним
  (`#claude-channel-row`, сегментированный контрол `.channel-row`/`.channel-option`: «macOS» —
  системное уведомление, «Telegram» — сообщение в бота).
  Флагов конкретной задачи в попапе больше нет (см. пункт про ряд чипов выше) — в нём остались
  только общие настройки приложения. Раздел «Claude» — как раз такая: состояние подгружается
  один раз при инициализации
  (`loadClaudeSettings()`, рядом с `loadDashboard()`), а не при каждом открытии попапа —
  секция `#claude-settings-section` остаётся `hidden`, пока `api/get_claude_settings.php` не
  ответит `available: true`, второго запроса при клике на шестерёнку нет. Ряд каналов рисует
  `renderClaudeChannels()` по списку `channels` из ответа: недоступные кнопки прячутся, а при
  единственном доступном канале прячется весь ряд — выбирать не из чего. И тумблер, и кнопка
  канала идут в один и тот же `applyClaudeSettings(enabled, channel)` — не дублируй запрос на
  второй обработчик; **смена канала при выключенном тумблере в `settings.json` ничего не пишет**
  (писать туда нечего — канал запоминается до включения). Оба действия работают напрямую по
  событию, без модалки и без спиннера (см. описание эндпоинта выше про отсутствие индикации),
  при ошибке откатываются визуально и показывают тост с текстом ошибки из ответа API.
- Дропдаун git-команд (`gitActionsBtn`/`gitActionsPopover`) — открывается по клику у названия
  ветки внизу экрана (виден только когда `tasks.git_branch` задан, см. `renderGitBranch()`),
  список команд не хранится в БД и не связан с чек-листом — карта `code → команда`
  (`GIT_ACTION_COMMANDS` в `app.js`): `create-branch` (`git checkout -b <ветка>`), `push`
  (`git push origin <ветка>` — команда, которую раньше показывал пункт `code_written`, теперь
  живёт только здесь) и один общий `rebase` (`git rebase origin/<база>`). Пункты «Rebase …»
  не зашиты в код: их список — `[git].rebase_targets` в `config/params.ini`, кнопки рисует
  `public/index.php`, базовая ветка приходит в `data-base` (см. «Конфигурация»); добавляя
  новый репозиторий, правь конфиг, а не `app.js`. Клик по пункту дропдауна копирует команду и
  показывает тост, ничего не отмечает. Исключение — последний пункт под разделителем,
  «Удалить ветку из задачи» (`#git-clear-branch-btn`, `.git-action-option--danger`, без
  `data-action` — обработчик копирования вешается только на `.git-action-option[data-action]`):
  после подтверждения зовёт `api/clear_git_branch.php` (см. бизнес-правило пункта «Создать ветку
  в Git»), эндпоинт пишет только SQLite, поэтому без индикации загрузки.
- `localStorage`:
  - `devflow_theme` — выбранная тема (`light`/`dark`/`system`; нет ключа — `system`). При
    `system` в `data-theme` уходит тема из `prefers-color-scheme`, а слушатель `change` у
    `matchMedia` перекрашивает страницу при смене оформления системы без перезагрузки;
    выбранный пункт в попапе — `.theme-option--active`;
  - `devflow_dashboard_hidden` — JSON-массив ключей показателей дашборда, скрытых карандашом
    (см. дашборд выше); нет ключа — показываются все доступные при конфиге;
  - `devflow_day_finished` — дата (`YYYY-MM-DD`), в которую нажали «Закончить бессрочно» в
    модалке трека времени: пока она совпадает с сегодняшней, индикатор затреканного времени
    зелёный независимо от нормы часов (см. бизнес-правило «Закончить бессрочно»);
  - `devflow_task_link` — ссылка последней открытой задачи, чтобы не вводить её повторно после
    обновления страницы. При инициализации восстанавливается через `restoreTask()` →
    `api/state.php` (не через `loadTask()`/`task.php` — `state.php` не создаёт задачу, если её
    вдруг не окажется в БД, а просто покажет экран ввода);
  - `devflow_recent_tasks` — последние `RECENT_TASKS_LIMIT` (10) открытых задач `{taskId, link, title}`,
    новые в начале, без дублей (`rememberRecentTask()`). Показываются списком на экране ввода
    ссылки (`renderRecentTasks()`); клик по строке — это `loadTask(link)`, т.е. равносильно
    ручному вводу той же ссылки (чек-лист не сбрасывается, только подтягиваются свежие данные
    из Jira). Процент выполнения справа от каждой строки подгружается отдельно через
    `api/state.php` (без побочных эффектов) уже после отрисовки списка — сетевая задержка не
    блокирует открытие экрана, а ошибка запроса просто оставляет процент пустым. До ответа на
    месте процента стоит скелетон (`skeletonHtml()`), а `min-width` у `.recent-task-percent`
    держит место, чтобы строка не «прыгала».
    Рядом с ключом — заголовок задачи из Jira (`.recent-task-title`, приглушённый, в одну строку
    с многоточием — строка не растёт в высоту, в окне 500×500 влезает столько же задач).
    Сразу рисуется заголовок, сохранённый в `localStorage`, а затем заменяется свежим
    `task.title` из того же ответа `api/state.php`, что и процент, — отдельного запроса нет;
    пустой заголовок (Jira не настроена) просто не показывается.
- `sessionStorage`:
  - `devflow_pr_link_<task.id>` — ссылка на PR, введённая на шаге `pull_request`; читают её
    пункты `claude_review` (промпт для ревью), `jira_description` (вставка ссылки в секцию
    `Pull Requests` блока описания) и `send_pr`. В режиме Claude Code Skill `pull_request`
    скрыт, поэтому ссылки обычно нет — потребители это переживают (пустое значение).
    Специально `sessionStorage`, а не БД — это данные текущей рабочей сессии, не часть
    постоянной схемы.
  - `devflow_commit_description_<task.id>` — описание изменений, введённое на шаге `code_written`;
    подставляется в поле «Опишите что сделали» пункта `pr_description`, чтобы не набирать один и
    тот же текст дважды. Перезаписывается при каждом проходе `code_written` (в мультирепо-цикле
    через `rewindTo('code_written')` актуально описание последнего репозитория).
- Копирование в буфер — всегда через `copyText()`/`copyRichText()` и **всегда** сопровождается
  тостом через `notifyCopied()` с описанием, что скопировано (сверху экрана, см. `.toast` в
  CSS). Добавляя новое копирование — используй `notifyCopied()`, не изобретай свой текст-тост.

## Безопасность — правила, которые нельзя отменять «для удобства»

Приложение персональное и без авторизации (осознанный YAGNI), поэтому вся защита строится на
одном допущении: доступ к нему есть только у хозяина машины. Всё ниже поддерживает именно это
допущение — если правку хочется сделать «чтобы открывалось с телефона» или «чтобы дёргать API
скриптом», сначала обсуди её, а не выключай проверку.

- **Наружу отдаются только `public/` и `api/`** — `router.php`, обязателен и в `Dockerfile`
  (`php -S ... -t /app /app/router.php`), и при ручном `php -S localhost:8000 router.php`.
  Документ-рут — корень проекта (фронт ходит в `../api/`), поэтому без роутера по HTTP
  скачивались бы `config/params.ini` с токенами Jira/нейронки, `storage/app.sqlite`, `.git` и
  `.idea`. Новый публичный каталог — новая запись в `ALLOWED_PREFIXES`, а не отказ от роутера.
- **Порт публикуется только на loopback** — `127.0.0.1:8000:8000` в `docker-compose.yml`.
  На `0.0.0.0` вся локальная сеть получала бы право читать задачи, трекать время в Jira,
  переводить статусы и жечь токены нейронки.
- **Каждый эндпоинт проверяет источник запроса** — `assertSameOrigin()` в `api/_bootstrap.php`
  (`Sec-Fetch-Site`, фолбэк по `Origin` против `Host`), вызывается один раз в бутстрапе, то
  есть новый эндпоинт получает защиту автоматически. Без неё любая открытая в браузере
  страница могла бы вслепую отправить POST на `localhost:8000/api/*` (`Content-Type:
  text/plain` не требует preflight, CORS такой запрос не останавливает) и удалить задачу или
  затрекать время. Токен/сессия здесь были бы избыточны — проверять нужно только источник.
- **Тексты ошибок PHP не уходят в браузер** — `display_errors = 0` в `src/bootstrap.php`
  (стектрейс содержит пути и аргументы, включая токены из `params.ini`). Смотреть ошибки —
  в логе сервера (`docker compose logs -f app`).
- **Ссылка на задачу — только `http`/`https`** (`TaskService::assertLinkSchemeIsWeb()`), потому
  что она сохраняется в БД и подставляется на фронте в `href`: строка вида
  `javascript:alert(1)/PROJ-1` тоже содержит ключ задачи. На фронте то же правило дублирует
  `safeHttpUrl()` в `app.js` — для записей, уже лежащих в БД.
- **Любая подстановка данных в HTML — через `escapeHtml()`** (экранирует и кавычки, поэтому
  безопасна внутри атрибутов), любой `href` — через `safeHttpUrl()`. Данные из Jira (заголовок,
  статус, ключ) — такой же недоверенный ввод, как введённый руками текст.
- **Конфиг в inline-скрипте кодируется с `JSON_HEX_*`** (`JSON_ENCODE_FLAGS` в
  `public/index.php`) — иначе строка `</script>` в `params.ini` разорвала бы тег.
- **Защитные заголовки страницы** — CSP (`default-src 'self'`, внешних ресурсов приложение не
  грузит вообще), `X-Content-Type-Options`, `Referrer-Policy` в `public/index.php`. Добавляя
  внешний ресурс (шрифт, CDN), сначала подумай, нужен ли он: сейчас CSP запрещает всё внешнее,
  и это правильное состояние для проекта без зависимостей.
- **SQL — только через prepared statements** (весь SQL живёт в репозиториях), путей из запроса
  в файловые операции не попадает, `shell_exec`/`eval` в проекте нет — так и держим.
- `config/params.ini` держим с правами `600` (см. README).
- **`ClaudeHooksService` — единственное место в проекте, где приложение пишет за пределы
  контейнера, в реальный файл на хосте** (`settings.json` Claude Code десктопного приложения).
  Поэтому в `docker-compose.yml` смонтирован volume-ом только этот один файл
  (`${HOME}/.claude/settings.json`), а не весь каталог `~/.claude` — там же токены MCP-серверов
  и история сессий, которым в приложении делать нечего. Расширяя эту фичу — не меняй эту
  границу на «смонтировать каталог целиком ради удобства».

## Запуск

**Встроенный сервер PHP запускается с `PHP_CLI_SERVER_WORKERS`** (в `docker-compose.yml` — 4,
при ручном запуске — переменной окружения, см. README). Без воркеров сервер однопоточный: при
возврате фокуса к окну фронт параллельно шлёт три запроса в Jira (дашборд, время, синхронизация
задачи), и даже отметка пункта в SQLite ждала их в очереди по несколько секунд. Не убирай.
Параллельные воркеры одновременно пишут в SQLite (`Database::migrate()` на каждом запросе) —
это безопасно за счёт busy timeout PDO SQLite по умолчанию (60 с), записи короткие и вне
транзакций с сетевыми вызовами.

См. `README.md`. Короткая версия: `docker compose up -d --build` (весь проект смонтирован
как volume — после `docker compose restart` подхватывается любой правленый файл, пересборка
образа нужна только при изменении `Dockerfile`).
