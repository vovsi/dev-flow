<div align="center">

# 🧭 DevFlow

### A personal checklist for the routine around a Jira task

Paste a task link — the app walks you through every development step:
Story Points → branch → commit → PR → review → Jira → time tracking → sending the PR to a
reviewer. Each step also performs the work that goes with it: copies a command, generates the
branch name and the PR description with an LLM, transitions the Jira status, logs your time.

![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)
![SQLite](https://img.shields.io/badge/SQLite-local%20file-003B57?logo=sqlite&logoColor=white)
![Vanilla JS](https://img.shields.io/badge/Frontend-vanilla%20JS-F7DF1E?logo=javascript&logoColor=black)
![Docker](https://img.shields.io/badge/Docker-ready-2496ED?logo=docker&logoColor=white)
![Dependencies](https://img.shields.io/badge/dependencies-0-success)

<table>
<tr>
<td><img src="docs/screenshot-light.png" alt="DevFlow — task checklist, light theme" width="380"></td>
<td><img src="docs/screenshot-dark.png" alt="DevFlow — task checklist, dark theme" width="380"></td>
</tr>
</table>

<sub>The app is designed for a small <b>500×500</b> browser window — keep it next to your IDE.</sub>

</div>

---

## Contents

- [What it is and how it works](#what-it-is-and-how-it-works)
- [Checklist steps](#checklist-steps)
- [Claude Code skill mode (per task)](#claude-code-skill-mode-per-task)
- [What you need to install](#what-you-need-to-install)
- [Quick start in 5 minutes](#quick-start-in-5-minutes)
- [Open it in a standalone 500×500 window](#open-it-in-a-standalone-500500-window)
- [Configuration: `config/params.ini`](#configuration-configparamsini)
  - [1. Jira — `[atlassian]`](#1-jira--atlassian)
  - [2. LLM — `[llm]`](#2-llm--llm)
    - [Option A: Claude over the API](#option-a-claude-over-the-api-easier)
    - [Option B: LM Studio (local, free)](#option-b-lm-studio-local-free)
  - [3. GitHub CLI — `[github]`](#3-github-cli--github)
  - [4. Git commands — `[git]`](#4-git-commands--git)
  - [5. Checklist — `[checklist]`](#5-checklist--checklist)
  - [6. Team-specific texts — `[templates]` and `[docs]`](#6-team-specific-texts--templates-and-docs)
  - [7. Work day — `[worktime]`](#7-work-day--worktime)
  - [8. Dashboard metrics — `[dashboard]`](#8-dashboard-metrics--dashboard)
  - [9. Earnings — `[salary]`, `[currency]`, `[services]`](#9-earnings--salary-currency-services)
  - [10. Claude Code notifications — `[claude]`](#10-claude-code-notifications--claude)
- [Verify everything is up](#verify-everything-is-up)
- [What you can leave unconfigured](#what-you-can-leave-unconfigured)
- [Troubleshooting](#troubleshooting)
- [Project structure](#project-structure)
- [Updating and stopping](#updating-and-stopping)

---

## What it is and how it works

A single-page app with no frameworks: PHP 8.3 + a SQLite file, and one `app.js` on the frontend.
No Composer, no npm, no build step, no auth — this is a personal tool for one person, and the
database is just a file next to the code.

1. You paste a Jira task link (`https://your-domain.atlassian.net/browse/PROJ-123`).
2. The app checks that the task exists, pulls its title and description from Jira and creates
   (or finds) a checklist for it in its own database.
3. Then you work top to bottom: only the first unfinished item is unlocked. A completed item
   slides out of the list and the progress bar grows. Prefer picking steps in any order? Set
   `strict_order = 0` in [`[checklist]`](#5-checklist--checklist) and the list becomes
   free: all items stay visible and any of them is clickable.
4. Reopening the same task does **not** reset your ticks — it only refreshes the data from Jira.
   To reset the checklist use the "Начать заново" ("Start over") button; to delete the task
   entirely use the trash icon in the recent tasks list on the link screen. That list shows each
   task's key, its Jira title and the checklist completion percentage.

## Checklist steps

| Step | What the app does | Integration needed |
|---|---|---|
| Указать Story Points *(set Story Points)* | A modal with 1/2/3/5/8/13/21 (the team poker deck without the non-numeric `?` and `∞` cards) → writes the field in Jira. The item is hidden if Story Points are already set on the task, or always with `show_story_points = 0` in [`[checklist]`](#5-checklist--checklist) | Jira |
| Перевести в статус Doing *(transition to Doing)* | Transitions the Jira task to the status from your config. The item is hidden once the task is already in that status in Jira (for example, you moved it there by hand) or anywhere past "To Do" (Pull request, Blocked, Done…). The open task is re-read from Jira when you come back to the window (at most once a minute), so a status changed in Jira shows up without reopening the task | Jira |
| Создать ветку в Git *(create a git branch)* | Generates a branch name with the LLM from the task title, copies it to the clipboard, stores it in the DB. The item is hidden once the task already has a branch name saved — the name itself stays at the bottom of the screen with its git commands dropdown; `Удалить ветку из задачи` there brings the item back | LLM (optional) |
| Закоммитить код *(commit the code)* | A "what did you do" field → the LLM builds the commit message subject line in Conventional Commits form with the Jira key | LLM |
| Создать PR *(create the PR)* | Hands you a ready `gh pr create --draft` command with your reviewers, then asks for the link to the PR you created | GitHub CLI |
| Проверить PR Claude Code *(review the PR with Claude Code)* | Copies a ready review prompt with the PR link and links to your internal documentation | — |
| Указать описание PR *(write the PR description)* | The LLM fills in your team's PR description template, plus an optional deploy instruction block | LLM |
| Оставить описание в Jira *(leave a description in Jira)* | An editable field with the `Results` / `Testing` / `Database` / `Config` / `Pull Requests` sections. If those sections are already in the task description in Jira, their current text is pulled into the field when the modal opens, so you can edit the description right here; if they aren't, the field starts from the empty template. The link to the PR (from `Создать PR`) is put into the `Pull Requests` section for you — filling in the first empty item (an empty line or a dash), or as the next item down if another PR is already listed, so a multi-repo task keeps them all. Both list styles are understood, the `#` wiki list the template (and Jira itself) uses and the `1.` numbering left in older descriptions, and a new item reuses whichever the section already has; a link is written as a Jira smart link, the way Jira itself formats one, so it looks and expands like the PR links already in the list. Nothing is written to Jira until you press the save button. `Скопировать` *(copy)* copies whatever is in the field, keeping the section headers bold. The button next to it writes the field into the task description in Jira — `Добавить в описание задачи` *(add to the task description)* when the sections aren't there yet, and `Пункты уже в описании` *(the sections are already in the description)*, disabled, until you edit the text: as soon as you do, it turns into `Сохранить в описании` *(save into the description)* and replaces the sections in Jira with what you typed (the text above them is kept). If Jira can't be read at all (not configured, or down), the field still opens on the template with your PR link filled in, so you can copy the block by hand — only the save button is disabled, reading `Описание Jira недоступно` *(the Jira description is unavailable)*, because it is unknown whether the sections have to be replaced or appended. With the "Claude Skill" chip on, the item reads `Оставлено описание в Jira` and is ticked right on click, without this modal | Jira |
| Проверить Jira задачу *(check the Jira task)* | A single `/review-jira-task` button that copies the command together with the task link — a Claude Code skill then reviews how the task is filled in in Jira. In Claude Skill mode there is also `Вернуться к «Закоммитить изменения»` *(back to "commit changes")* — unticks `Закоммитить изменения` and every item after it, so the commit → description cycle can be repeated after fixes. `Готово` *(done)* ticks the item | Claude |
| PR`s переведены в Ready for review | Just a tick | — |
| Перевести задачу в Pull Request | Transitions the Jira task to the status from your config. The item is hidden when the task's workflow has no transition into that status at all (nothing to transition with — the click could only fail), and also once the task is already in it | Jira |
| Затрекать время *(log time)* | A slider spanning your whole work day (lunch excluded) → adds a worklog to Jira. When you hit your daily norm, a congrats modal shows today's earnings and a motivational quote. `Закончить бессрочно` *(call it a day)* logs the same time and closes the day even if you're short of the norm — see the [time logging](#time-logging) section | Jira |
| PR отправлен ревьюверу *(the PR was sent to a reviewer)* | A tick, and the PR link you entered earlier is copied to the clipboard so you can paste it straight into your messenger | — |

## Claude Code skill mode (per task)

Every task carries its own `claude_code_skill_mode` flag (`tasks.claude_code_skill_mode` in the
database) — **on by default**. While it's on, `Создать ветку в Git`, `Закоммитить код`, `Создать PR`,
`Проверить PR Claude Code` and `Указать описание PR` are hidden from the table above, and three
items appear instead. The first, `Checkout Git Branch`, replaces `Создать ветку в Git`: a single
button copies `/branch <argument>` for the Claude Code skill that creates and checks out the
branch — the argument is the task's saved branch name if it already has one, otherwise the Jira
task link; the button shows the full command, so you see which one the skill gets. When the
argument is the task link, a text field below the button lets you paste the branch the skill
created — `Готово` *(done)* saves it to the task (shown at the bottom of the screen) and ticks the
item; leave it empty to just tick the item. The second, `Написать код` *(write the code)*, just
copies commands for the Claude Code skill: `/implement-task`, which implements the task (the Jira
task link is appended after a space so the skill knows which task to work on), and `/document-api`,
which documents the API — copied as is. The item is
ticked with `Готово` *(done)* when the skill is finished. The third, `Закоммитить изменения`
*(commit the changes)*, is a single button that copies the `/commit` command for the skill that's
assumed to handle the commit, the PR, its description and the review for you; `Готово` *(done)*
ticks the item. The skill also writes the task description in Jira, so in this mode
`Оставить описание в Jira` is renamed `Оставлено описание в Jira` *(description left in Jira)*
and is ticked right on click — no modal.

Turn it off for a task you're doing by hand — open the task and click the "Claude Skill" chip in
the row right under the task key. It's per task, not global: some tasks can run through the skill
while others don't. Switching it back on never loses progress — the full checklist's ticks are
exactly as you left them.

## Waiting for another task's deploy (per task)

Sometimes a task can't be finished until another one is deployed: the PRs stay as drafts and
nobody gets pinged. Open the task and click the "Ждёт выливки" *(waiting for a deploy)* chip in
the row under the task key — the `tasks.waiting_for_deploy` flag, **off by default**. While it's
on, `PR`s переведены в Ready for review` and `PR отправлен
ревьюверу` disappear from the checklist, so they don't block the steps after them and don't count
towards the progress bar. Switch it off once the other task is out and both items come back
exactly as you left them — ticks included.

Independently of the checklist you also get: a back arrow in the top left corner (returns to the
link screen so you can open another task), a "time logged today" indicator, quick time logging
with a single slider, a list of today's tasks, and a git commands dropdown next to the branch
name (`checkout -b`, `push`, `rebase` onto your base branches). The last entry of that dropdown,
`Удалить ветку из задачи` *(remove the branch from the task)*, unlinks the saved branch name after
a confirmation — the branch creation step (`Создать ветку в Git` or `Checkout Git Branch`) comes
back to the checklist unticked. The branch itself in git is not touched.

### Time logging

The same modal is used everywhere — the round clock button next to the "time logged today"
indicator and the `Затрекать время` checklist item open it. Drag the slider to the time **up to
which the day is worked** (lunch is never logged) and pick one of two buttons:

| Button | What it does |
|---|---|
| `Затрекать` *(log it)* | Sends the difference with what's already logged to Jira. Disabled while there's nothing to add |
| `Закончить бессрочно` *(call it a day)* | Logs the same time (nothing added — nothing is sent to Jira) and marks the day as finished: the congrats modal opens and the indicator in the top left turns green with a tick, even if you're short of `[worktime].daily_hours` |

The day-finished mark is kept in your browser for the current date only, so the indicator is
green until midnight and starts over the next day. Hover it to see "Работа на сегодня закончена"
*(work is done for today)* next to the time.

Per-task flags live in a row of chips right under the task key, not in the settings — both the
"Claude Skill" and "Ждёт выливки" chips described above are there, and clicking one takes effect
right away.

On the link screen, the "+" button left of the gear copies the `/create-task` Claude Code skill command to the
clipboard — paste it into Claude Code to file a new Jira ticket. It is shown only when
`[mode] claude_code_skill_mode = 1` is set in `config/params.ini`.

The gear icon in the top right opens the settings popover, which holds only app-wide settings —
the theme switch (Светлая/Тёмная/Системная — *light/dark/system*; "Системная" is the default
and follows the macOS appearance live) and a "Claude" section with a "Уведомления" *(notifications)*
toggle that turns Claude Code desktop's notification hooks on and off, plus a macOS/Telegram
picker for how those notifications are delivered
(see [10. Claude Code notifications](#10-claude-code-notifications--claude)).

The link screen also shows a small dashboard above the input field: up to three tiles side by
side. The first two count Jira tasks **assigned to you** that have been sitting in one status for
longer than its threshold from `[dashboard]`; the third counts tasks waiting for **your review**.

| Tile | Counts tasks in |
|---|---|
| "Зависшие PR > 24 ч" *(stuck PRs)*, blue | any of the `pull_request_status` statuses (e.g. Pull request and Code Review), treated as one stage: moving between them does not reset the clock |
| "Blocked > 24 ч", orange | the Blocked status (`blocked_status`) |
| "Code Review", green | the Code Review status (`code_review_status`) where you are set in the "Code Reviewer" field (`code_reviewer_field`), no time threshold. Shown only when `code_reviewer_field` is set. Each task in its list has a "/task-code-review" button that copies `/review-jira-task <task link>` for the Claude Code skill, a "/task-code-review-msg" button that copies `/task-code-review-msg <task link>` (the skill that drafts the "review passed, please merge" Slack message), a "Заметка для себя…" (note to self) field — a private note per task, saved to the local database as you type — and an alarm-clock icon "Отложить" (snooze) that hides the task from the tile and the list for `[dashboard].code_review_snooze_hours` hours (3 by default); snoozed tasks are still reachable via the grey "Отложенные (N)" (snoozed) label under the list, which expands them (dimmed) below the list and collapses them back |

**Days off don't count** — a PR moved on Friday at 17:00 only becomes "stuck" on Monday at 17:00,
not on Saturday (the weekdays to skip live in `[worktime].non_working_days`). Click a tile to get
the list of its tasks — each row links to Jira; hover the tile to see the status, the threshold
and which days are skipped. The round button on the right refreshes **all** numbers at once;
hover it to see how long ago they were fetched. Like the "time logged today" indicator, they also
refresh on their own whenever you come back to the window (at most once a minute), so a PR merged
in another tab doesn't keep counting.

The **pencil** under the refresh button ("Выбрать показатели", *choose metrics*) opens a list of
the tiles available with your config, each with a switch: turn a tile off and it disappears from
the dashboard (and is no longer fetched from Jira), turn it back on and it is loaded right away.
The choice is kept in this browser (`localStorage`). Tiles disabled in the config
(`[dashboard].show_blocked = 0`, no `code_reviewer_field`) are not in that list at all. Hidden
tiles don't light the red dot described below.

While a task is open the dashboard itself is off-screen, so a **red dot appears on the back arrow**
(top-left, "Другая задача") whenever any dashboard metric is above zero. It follows the background
refresh: the dot shows up (or goes away) as soon as the numbers change, without leaving the task.

## What you need to install

The minimum to get the app open:

- **either** Docker Desktop (recommended — nothing else to install),
- **or** PHP 8.3+ with the `pdo_sqlite` extension (`php -m | grep pdo_sqlite`).

For individual features, additionally:

| I want | I need |
|---|---|
| Task title from Jira, status transitions, Story Points, time tracking | An Atlassian account + API token → [`[atlassian]`](#1-jira--atlassian) |
| Generated branch name / commit message / PR description | A Claude API key **or** LM Studio on your machine → [`[llm]`](#2-llm--llm) |
| A working PR creation command | GitHub CLI (`gh`) → [`[github]`](#3-github-cli--github) |

None of it is mandatory: without Jira and an LLM the checklist still works — those steps simply
don't perform any external action (see [What you can leave unconfigured](#what-you-can-leave-unconfigured)).

## Quick start in 5 minutes

```bash
git clone <repository-url> dev-flow
cd dev-flow
cp config/params.ini.example config/params.ini
```

Open `config/params.ini` and **either fill in or delete** the sections containing placeholder
values (`your-domain.atlassian.net`, `sk-ant-...`, `your-github-nickname`) — with placeholders
left in place the app still starts, but Jira will answer with an authorization error. How to
fill each section is covered in [Configuration](#configuration-configparamsini). You can also
start from a completely empty file and add sections as you need them.

Run with Docker:

```bash
docker compose up -d --build
```

Or without Docker, with a local PHP (from the project root — this matters, the document root is
the root itself, not `public/`). **`router.php` is required**: the document root is the whole
project, and the router is what keeps everything except `public/` and `api/` off the network —
without it `config/params.ini` (your tokens), `storage/app.sqlite` and `.git` would be
downloadable over HTTP:

```bash
PHP_CLI_SERVER_WORKERS=4 php -S localhost:8000 router.php
```

`PHP_CLI_SERVER_WORKERS` lets the built-in server handle requests in parallel (Docker sets it in
`docker-compose.yml`). Without it the server is single-threaded, and every checklist click waits
behind the background Jira requests the app fires when its window regains focus.

Then open: **http://localhost:8000/public/index.php** (or just http://localhost:8000 — it
redirects there).

The app has no authentication, so it is bound to `localhost` only. Docker publishes the port the
same way (`127.0.0.1:8000:8000` in `docker-compose.yml`) — do not change it to `0.0.0.0`, or
everyone on your Wi-Fi could open your tasks, log time to your Jira and spend your LLM tokens.
Also keep the config readable by you alone: `chmod 600 config/params.ini`.

The database file (`storage/app.sqlite`) is created on first open, and the schema and the
checklist items are applied automatically — there are no migrations to run by hand.

## Open it in a standalone 500×500 window

The app is designed for a small window that always sits next to your IDE. In Chrome:

1. Open http://localhost:8000/public/index.php
2. Menu ⋮ → **Cast, save and share** → **Install page as app** (in older versions:
   *More tools → Create shortcut* → check *Open as window*).
3. You get a separate window with no address bar — resize it to roughly 500×500 and park it on
   the side.

## Configuration: `config/params.ini`

The only settings file. It is not committed (see `.gitignore`) — it holds your tokens and
addresses. The template with every key and its comments is `config/params.ini.example`.

```bash
cp config/params.ini.example config/params.ini
```

The format is plain INI: sections in square brackets, values in double quotes.
**Every section is optional** — an unconfigured integration just disables its own features
instead of breaking the app. Editing the file needs no restart under Docker (the config is read
on every request), but if something doesn't get picked up, run `docker compose restart`.

---

### 1. Jira — `[atlassian]`

Gives you: the task title and description, the "does this task exist" check, Story Points,
status transitions, time logging, the "logged today" indicator and the list of today's tasks.

```ini
[atlassian]
base_url = "https://your-domain.atlassian.net"
email = "you@example.com"
api_token = "ATATT3xFfGF0..."
story_points_field = "customfield_10016"
doing_status = "Doing"
pull_request_status = "Pull request"
blocked_status = "Blocked"
code_reviewer_field = "customfield_12345"
code_review_status = "Code Review"
```

**Where to get `api_token`** (this is not your account password — a password will not work):

1. Go to **https://id.atlassian.com/manage-profile/security/api-tokens** signed in with your
   Atlassian account.
2. **Create API token** → give it any name (e.g. `devflow`) → **Create**.
3. Copy the token right away — it is shown only once. Paste it into `api_token`.

**`base_url`** — your Jira address with no path: open any task and the URL will look like
`https://SOMETHING.atlassian.net/browse/PROJ-123` → the config gets
`https://SOMETHING.atlassian.net`.

**`email`** — the email of the very Atlassian account the token was issued for (they only work
as a pair, Basic Auth).

**`story_points_field`** — the ID of the Story Points custom field, which differs between Jira
instances. The default is `customfield_10016` (correct for most Jira Cloud instances). To check
yours:

```bash
curl -s -u "you@example.com:YOUR_TOKEN" "https://your-domain.atlassian.net/rest/api/2/field" | grep -i "story point"
```

The response contains something like `"id":"customfield_10016","name":"Story Points"` — take the
`id`.

**`doing_status` / `pull_request_status`** — the transition names in your workflow; they must
match letter for letter (case doesn't matter, but spaces and wording do). To see which
transitions are actually available for a task:

```bash
curl -s -u "you@example.com:YOUR_TOKEN" \
  "https://your-domain.atlassian.net/rest/api/2/issue/PROJ-123/transitions" | python3 -m json.tool
```

Use the `transitions[].name` (or `.to.name`) values. Defaults are `Doing` and `Pull request`.

Both keys accept a **comma-separated list** of names in priority order — useful when the same
status is worded differently across your team's Jira projects:

```ini
doing_status = "Doing, В работе"
pull_request_status = "Pull request, Code Review"
```

The first name that actually exists among the task's transitions is the one used. The
"Зависшие PR" dashboard tile counts **all** names of `pull_request_status` as one stage: a task
moved from Pull request to Code Review keeps waiting since it first entered the stage.

`doing_status` is also matched against the task's **current** status: while the task already
sits in one of those statuses — or in any status outside Jira's "To Do" category — the
Перевести в статус Doing *(transition to Doing)* item is hidden from the checklist. `pull_request_status` is matched against the transitions the task's
workflow actually offers: if there is no transition into that status (some workflows don't have
one, and the transition out of the current status disappears once the task is in it), the
Перевести задачу в Pull Request item is hidden too — otherwise clicking it could only end in
"no such transition in Jira".

**`blocked_status`** — the status counted by the orange "Blocked" dashboard tile (see
[7. Dashboard metrics](#7-dashboard-metrics--dashboard)). Nothing is ever transitioned into it,
so it only has to match the **status** name in Jira, not a transition. Default is `Blocked`.

**`code_reviewer_field`** / **`code_review_status`** — the green "Code Review" dashboard tile:
tasks in `code_review_status` (default `Code Review`) where you are the user in the
`code_reviewer_field` custom field. The field is the **ID** of a user-picker field (find it via
`GET /rest/api/2/field`, look for the "Code Reviewer" name). There is no default — leave it empty
and the tile simply isn't shown.

> Without the `[atlassian]` section the app still works: tasks open without a title from Jira,
> and the Jira-backed checklist items are simply ticked without any external action.

---

### 2. LLM — `[llm]`

Gives you: a generated git branch name, the commit message subject line, the PR description
filled into your team's template, the deploy instruction block, and the translation of the
motivational quote.

Two providers are supported, switched with a **single line** — `provider`. Settings for both
live in the section at the same time, so nothing needs to be deleted:

```ini
[llm]
provider = "anthropic"          ; "anthropic" or "lmstudio" (defaults to "lmstudio")

; --- anthropic provider ---
anthropic_api_key = "sk-ant-api03-..."
anthropic_model = "claude-haiku-4-5"

; --- lmstudio provider ---
lmstudio_host = "http://host.docker.internal:1234"
lmstudio_model = "qwen3.5-4b"
```

#### Option A: Claude over the API (easier)

1. Sign up at **https://platform.claude.com**.
2. **Settings → API keys → Create key**, copy the key (`sk-ant-api03-...`) — it is shown only
   once.
3. Top up your balance under **Billing** (with an empty balance the API answers
   `credit balance is too low`).
4. In the config: `provider = "anthropic"`, `anthropic_api_key = "<key>"`.

`anthropic_model` can be omitted — it defaults to `claude-haiku-4-5`, the cheapest and fastest
model. Everything generated here is short (a branch line, a commit line, a PR description), so
real-world usage costs cents per month. No SDK is required: the request goes out over plain
cURL.

#### Option B: LM Studio (local, free)

A fully local LLM on your own machine — no keys, no billing, and no task descriptions leaving
your computer. The app talks to it over `POST <host>/api/v1/chat` with a
`{model, system_prompt, input}` body — that is LM Studio's built-in REST API, so you need
**LM Studio 0.4 or newer** (verified on 0.4.21).

**Step 1. Install LM Studio** — https://lmstudio.ai (macOS / Windows / Linux, free).

**Step 2. Download a model.** The 🔍 **Discover** tab → search by name → **Download**.
The tasks here are simple (one commit line, a short description), so a small model is more than
enough:

| Model | On-disk size | Who it's for |
|---|---|---|
| **Qwen3.5 4B** (`qwen3.5-4b`, Q4_K_M / Q4_K_S quantization) | ~2.5 GB | **recommended**: fast, fits in 8 GB of RAM, handles Russian and the requested output format well |
| **Gemma 3 4B** (`google/gemma-3-4b`) | ~2.5 GB | an alternative if Qwen gets sloppy with the format |
| **DeepSeek Coder V2 Lite Instruct** (`deepseek-coder-v2-lite-instruct`, Q4) | ~9 GB | if you have 16+ GB of RAM and want more "engineering" wording |

Don't go above 7–8B: for two lines of text the quality gain is invisible, while you'll be
waiting seconds instead of getting an instant answer.

**Step 3. Model load parameters** (the load panel, also reachable via ⚙️ next to the model):

| Parameter | Value | Why |
|---|---|---|
| Context Length | `4096` (`8192` is fine) | the PR description is the longest output; 4k is enough, and more context costs more memory |
| GPU Offload | max (all layers) | on Apple Silicon and discrete GPUs this is several times faster |
| Flash Attention | on | less memory, faster |
| Temperature | leave the default (~0.7) | output format is driven by the app's system prompts |
| Keep model in memory | on | otherwise the first generation after a pause waits for the model to load from disk |

**Step 4. Start the server.** The **Developer** tab (the `>_` icon) → the **Status: Running**
toggle. The default port is `1234`. While you're there, enable:

- **Just-in-Time model loading** — the model then loads itself on the first request;
- **Serve on Local Network** — **required if the app runs in Docker**: otherwise the server only
  listens on the host's `localhost` and the container cannot reach it.

**Step 5. Point the config at it:**

- running in **Docker** → `lmstudio_host = "http://host.docker.internal:1234"`
  (`localhost` inside the container is the container itself, not your machine);
- running via `php -S` → `lmstudio_host = "http://localhost:1234"`;
- `lmstudio_model` — the **exact** model id as the server reports it (not the file name).
  To list them:

```bash
curl -s http://localhost:1234/v1/models
```

**Step 6. Check that the LLM answers** with the same request the app makes:

```bash
curl -s http://localhost:1234/api/v1/chat -H 'Content-Type: application/json' -d '{"model":"qwen3.5-4b","system_prompt":"Answer with one word","input":"Hello"}'
```

You should get JSON with `output[0].content`. A `404` means the Developer tab's server isn't in
the *Running* state, or LM Studio is older than 0.4. A `Connection refused` from the container
means *Serve on Local Network* is off.

> With no `[llm]` section configured the "Сгенерировать" ("Generate") buttons answer with an
> error while the rest of the app works as usual; in the congrats modal the quote stays in
> English (the LLM is only the translator there).

---

### 3. GitHub CLI — `[github]`

The "Создать PR" step puts a ready `gh pr create --draft ... --reviewer <nicknames>` command on
your clipboard. To have something to run it with, install and authenticate the GitHub CLI:

```bash
brew install gh
gh auth login
```

(Windows/Linux and other installation methods — https://cli.github.com)

```ini
[github]
reviewers = "octocat, hubot"
```

`reviewers` — comma-separated GitHub nicknames of your reviewers; exactly these are substituted
into `--reviewer`. Not set — the flag is simply left out of the command.

---

### 4. Git commands — `[git]`

The dropdown next to the branch name at the bottom of the screen: `Create Branch`, `Push` and
`Rebase …` entries for your repositories.

```ini
[git]
rebase_targets = "API3:main, Adminka:dev"
```

The format is `Label:base-branch`, comma-separated. The label is what you see in the menu, the
base branch goes into the `git rebase origin/<base>` command. Not set — the dropdown keeps only
`Create Branch` and `Push`.

---

### 5. Checklist — `[checklist]`

How you walk through the checklist items of a task, and which optional items it shows.

```ini
[checklist]
strict_order = 1
show_story_points = 1
```

`strict_order = 1` (the default) — one step at a time: only the first unfinished item is
active, the rest are dimmed and not clickable, a finished item flies out of the list, and
`Перейти сюда` *(jump here)* on a locked item ticks off everything above it so you can skip
ahead.

`strict_order = 0` — a free list: every item of the task stays visible, finished ones keep
their green tick, and you can click any of them at any moment (there is nothing to skip, so
the `Перейти сюда` button is not shown). Clicking a finished item runs its step again.

`show_story_points = 1` (the default) — `Указать Story Points` *(set Story Points)* is shown
while Story Points are not set on the Jira task. `show_story_points = 0` — the item is never
shown (for teams that don't estimate in Story Points). Its ticks stay in the database, so
switching back to `1` brings the item back as it was.

---

### 6. Team-specific texts — `[templates]` and `[docs]`

The pieces of the copied texts that differ from team to team:

```ini
[templates]
review_skip_migration_repos = "api_v3, adminka"

[docs]
php_code_style = "https://your-domain.atlassian.net/wiki/spaces/DevTeam/pages/000000001"
testing_standards = "https://your-domain.atlassian.net/wiki/spaces/DevTeam/pages/000000002"
api_data_format = "https://your-domain.atlassian.net/wiki/spaces/DevTeam/pages/000000003"
```

- `review_skip_migration_repos` — repositories where migrations are not run: the review prompt
  asks Claude to skip them. Not set — that paragraph is left out of the prompt.
- `[docs]` — links to your internal documentation (Confluence and the like); the review prompt
  cites them next to the matching points. Every key is optional: a missing one simply leaves its
  link out of the prompt.

---

### 7. Work day — `[worktime]`

Configures the time-logging slider (its bounds, the lunch break and your daily hours norm) and
which weekdays are days off.

```ini
[worktime]
start = "09:00"
end = "18:00"
daily_hours = 8
lunch_start = "12:00"
lunch_end = "13:00"
non_working_days = "sat, sun"
```

Optional — the defaults are shown above. The slider position is the time **up to which the day
is worked**; lunch is highlighted in orange and never logged. `daily_hours` is also the
threshold that triggers the congrats modal (`Закончить бессрочно` opens it regardless of the
norm, see [Time logging](#time-logging)).

`non_working_days` is used by both dashboard metrics: hours that fall on those days
are not counted, so a PR moved on Friday evening stays fine over the weekend. Write it as
`"sat, sun"` (full names work too) or as ISO-8601 numbers `"6, 7"`, where 1 is Monday and 7 is
Sunday. Leave the key out and Saturday + Sunday are used; set it to an empty string and every
day counts. Listing all seven days is ignored — otherwise nothing would ever become stuck.

---

### 8. Dashboard metrics — `[dashboard]`

How long a task may sit in a status before it lands in one of the two dashboard counters on the
link screen.

```ini
[dashboard]
stale_pull_request_hours = 24
stale_blocked_hours = 24
code_review_snooze_hours = 3
show_blocked = 1
```

`show_blocked` — set to `0` to hide the orange "Blocked" tile entirely (the app then doesn't
query Jira for it either). Optional — shown by default.

`code_review_snooze_hours` — for how many hours (plain clock hours, not working hours) the
"Отложить" (snooze) icon in the "Code Review" task list hides a task from that tile. Optional — 3
by default.

The two thresholds are optional — 24 by default for both. Each metric has its own threshold: a blocked task and a
hanging PR are different kinds of waiting. Only working hours count: the weekdays from
`[worktime].non_working_days` are skipped entirely. The numbers are also what the tile labels
show ("Зависшие PR > 24 ч", "Blocked > 24 ч"), so changing them here changes the interface too.

The status names themselves come from `[atlassian]` — `pull_request_status` and `blocked_status`
(see [1. Jira](#1-jira--atlassian)); they must match the status names in your Jira exactly. If
`pull_request_status` lists several names, the tile counts tasks in any of them.

---

### 9. Earnings — `[salary]`, `[currency]`, `[services]`

The first time log of the day that brings today's total up to `[worktime].daily_hours` — or
pressing `Закончить бессрочно` at any point — opens a congrats modal: how much you earned today,
plus a motivational quote.

```ini
[salary]
monthly_usd = 2000          ; your monthly salary in USD — no default
working_days_per_month = 21

[currency]
code = "UAH"
label = "грн"

[services]
exchange_rate_url = "https://open.er-api.com/v6/latest/USD"
quotes_url = "https://zenquotes.io/api/random"
```

`monthly_usd` has **no default** (it's personal data, so it lives only in `params.ini`): leave it
unset and the earnings line is simply omitted from the modal. Everything else is optional — the
defaults are shown above. The hourly rate is
`monthly_usd / (working_days_per_month × daily_hours)`, and the amount is then converted into
`[currency].code` at the rate from `exchange_rate_url` (cached for 6 hours in
`storage/exchange_rate_cache.json`). A day always pays as a **full** day: even if you close it
with `Закончить бессрочно` below the norm, the modal shows the earnings for `daily_hours`
(anything logged above the norm is counted as it is). The rate and quote services are public and **need no
keys**. If the rate can't be fetched, the earnings line is simply omitted from the modal.

---

### 10. Claude Code notifications — `[claude]`

The gear icon → "Claude" section has a "Уведомления" *(notifications)* toggle and, right under
it, a picker for the delivery channel. Turning the toggle on writes a `hooks` block into Claude
Code desktop's own `settings.json` (`Notification` and `Stop` events, one command each); turning
it off removes the `hooks` key entirely, whatever it held before.

| Channel | What the hook runs | What it needs |
|---|---|---|
| **macOS** | `osascript` → a system notification titled "Claude Code", with the `Glass` sound | Nothing — it works out of the box |
| **Telegram** | `curl` to the Telegram Bot API | `telegram_bot_token` + `telegram_chat_id` below |

The channel isn't stored anywhere on its own — it is read back from the hook command already in
`settings.json`, so editing that file by hand stays safe. Switching the channel while the toggle
is on rewrites the hooks immediately; while it is off, the choice is just remembered until you
switch the toggle on. The picker row is hidden altogether when only one channel is available,
i.e. when Telegram isn't configured.

```ini
[claude]
telegram_bot_token = "123456:AA...your-bot-token"
telegram_chat_id = "000000000"
notification_text = "🔔 Claude Code просит внимания!"
stop_text = "✅ Claude Code завершил задачу!"
```

The whole section is optional — leave it out and you still get macOS notifications. To add
Telegram as a second option:

1. Create a bot with [@BotFather](https://t.me/BotFather) and copy its token.
2. Get your numeric chat id, e.g. from [@userinfobot](https://t.me/userinfobot).
3. Put both into `[claude]`. `notification_text`/`stop_text` are optional (they apply to both
   channels) — the messages shown above are the defaults.

**This is the one feature that reaches outside the container onto your machine.** The toggle
edits `~/.claude/settings.json` — the real settings file of the Claude Code desktop app running
on your host, not a file inside the project. `docker-compose.yml` mounts it in as
`/claude/settings.json` (via `${HOME}`, so it isn't tied to a particular username):

```yaml
volumes:
  - ${HOME}/.claude/settings.json:/claude/settings.json
```

Only that one file is mounted, not the whole `~/.claude` directory (which also holds MCP tokens
and session history the app has no business touching). If you don't want DevFlow to have write
access to it at all, remove that line from `docker-compose.yml` — the "Claude" section then just
fails to write, and everything else keeps working.

---

## Verify everything is up

| What to check | How | Expected |
|---|---|---|
| The app | Open http://localhost:8000/public/index.php | The screen with the "task link" field |
| The database | `ls -la storage/app.sqlite` | The file appeared after the first open |
| Secrets are not exposed | `curl -s -o /dev/null -w "%{http_code}" http://localhost:8000/config/params.ini` | `404` — the router serves nothing but `public/` and `api/` |
| Jira | Paste a link to a real task | The task key shows up on top, the checklist renders; the "time logged today" indicator appears in the top left |
| Jira (token) | `curl -s -u "email:token" "https://your-domain.atlassian.net/rest/api/2/myself"` | JSON with your account, not a `401` |
| The dashboard | Look above the "task link" field | Tiles with numbers — the blue "Зависшие PR > 24 ч", the orange "Blocked > 24 ч" and (with `code_reviewer_field` set) the green "Code Review"; clicking any opens its task list. The pencil next to them hides or shows tiles; if all are hidden, "Все показатели скрыты" (all metrics hidden) is shown instead |
| The dashboard alert dot | Open a task while a metric is above zero | A small red dot on the back arrow in the top-left corner |
| The LLM | Reach "Создать ветку в Git" → "Сгенерировать" | A branch name lands in the field |
| GitHub CLI | `gh auth status` | `Logged in to github.com` |
| Claude notifications | Gear icon → flip "Уведомления" on | `~/.claude/settings.json` on your host gets a `hooks` key with `Notification`/`Stop` commands — `osascript` for the macOS channel, `curl` for Telegram |

PHP logs when running under Docker: `docker compose logs -f app`.

## What you can leave unconfigured

| Not configured | What stops working | What keeps working |
|---|---|---|
| `[atlassian]` | Task title from Jira, Story Points, status transitions, time logging, the time indicator, both dashboard metrics on the link screen | The whole checklist as a manual tracker, branches, copying texts |
| `[llm]` | The "Сгенерировать" ("Generate") buttons (branch, commit message, PR description); the quote stays in English | Everything else; you can type the texts by hand |
| `[github]` | Reviewers in the `gh pr create` command | The command itself is still copied |
| `[git]`, `[templates]`, `[docs]` | The `Rebase …` entries, project names and documentation links inside the copied texts | The texts are copied without those pieces |
| `[checklist]`, `[worktime]`, `[dashboard]`, `[salary]`, `[currency]`, `[services]` | Nothing — the defaults kick in (the checklist stays strictly ordered) | Everything |
| `[claude]` | Telegram disappears from the notification channel picker | The "Claude" section itself, with macOS system notifications |
| `[mode]` | The "+" button that copies `/create-task` | Everything else |
| No `params.ini` at all | Every integration | The checklist, the branch, copying texts, the progress bar |

## Troubleshooting

| Symptom | Cause and fix |
|---|---|
| Blank page / 404 on open | The server wasn't started from the project root, or `router.php` was left out. You need `php -S localhost:8000 router.php` **from the root** and the `/public/index.php` path — the frontend calls the API over the relative `../api/` path |
| `404` on any path outside `public/` and `api/` | That is `router.php` doing its job — only those two directories are served over HTTP. Add a new public directory to `ALLOWED_PREFIXES` in `router.php` instead of dropping the router |
| `403 Запрос отклонён: недопустимый источник` (request rejected) | An API call arrived from another origin. The endpoints only accept requests from the app's own page (CSRF protection in `api/_bootstrap.php`) — open the app itself instead of calling the API from another site or tool |
| A PHP error shows as an empty response instead of a stack trace | Intended: error output is off (the trace can contain your tokens). Read it in the server log — `docker compose logs -f app` |
| `could not find driver` | The `pdo_sqlite` extension is missing. Check `php -m \| grep pdo_sqlite`; under Docker it is already built in |
| `unable to open database file` | No write permission on `storage/` → `chmod -R 775 storage` |
| "Не удалось распознать ссылку на задачу" (link not recognized) | The link contains no `PROJ-123`-style key. `.../browse/PROJ-123`, `?selectedIssue=PROJ-123` or plain `PROJ-123` all work |
| "Задача не найдена в Jira" (task not found in Jira) | A typo in the key, or your account has no access to the project. Jira being unreachable does not block task creation |
| Jira answers `401` | Wrong `email` + `api_token` pair, or an account password was pasted into `api_token` instead of a token |
| Story Points are not set | Wrong `story_points_field` — find yours via `/rest/api/2/field` (see above) |
| A status transition fails | The name in `doing_status` / `pull_request_status` doesn't match a transition in the workflow — check `/rest/api/2/issue/PROJ-123/transitions` |
| The "Сгенерировать" button errors out | The provider in `[llm]` isn't configured, or LM Studio isn't running / `lmstudio_model` is wrong |
| LLM: `Connection refused` from Docker | `lmstudio_host` says `localhost` instead of `host.docker.internal`, or *Serve on Local Network* is off in LM Studio |
| LLM: `404` from LM Studio | The Developer tab's server isn't *Running*, or LM Studio is older than 0.4 (no `/api/v1/chat`) |
| Claude: `credit balance is too low` | Empty balance at platform.claude.com → Billing |
| A checklist item hangs for a few seconds after a click (a spinner in place of the service icon) | The server handles requests one at a time and is busy with Jira. Under Docker `PHP_CLI_SERVER_WORKERS` is already set — recreate the container with `docker compose up -d`; with a local PHP start the server as shown in "Run" above |
| Code changes don't show up | Aggressive browser caching. Static assets are versioned by mtime automatically; under Docker run `docker compose restart` after editing |
| The dashboard above the input field is missing | `[atlassian]` isn't configured or Jira is unreachable — there is nothing to count, so the block hides itself. Check the `myself` call above |
| The green "Code Review" tile is missing | `[atlassian].code_reviewer_field` isn't set — the tile is off by design. Put the field ID there (`customfield_…`) |
| A dashboard counter stays at `0` with an old task in that status | Days off are skipped, so the age is measured in working hours only: check `[worktime].non_working_days` and `[dashboard].stale_pull_request_hours` / `stale_blocked_hours`. Also make sure `pull_request_status` / `blocked_status` match the status names in Jira exactly |
| Time you just logged isn't in the list | The Jira Cloud search index updates with a delay — the app re-fetches the open task directly, the rest show up within a few seconds |
| The channel picker under "Уведомления" is missing | Only one channel is available — fill in `telegram_bot_token`/`telegram_chat_id` in `[claude]` to get Telegram as well |
| A macOS notification doesn't pop up | macOS has notifications muted or turned off for the app running the hook (System Settings → Notifications, and check Do Not Disturb) |
| Toggling "Уведомления" fails with a write error | `${HOME}/.claude/settings.json` isn't mounted (check `docker-compose.yml`), the file doesn't exist yet on the host, or it isn't valid JSON |

## Project structure

```
router.php                 — built-in PHP server router: serves only public/ and api/,
                             keeps params.ini, storage/ and .git off the network
config/params.ini          — the only settings file (not in git, see params.ini.example)
database/schema.sql        — SQLite schema (tasks, checklist, task_checklist)
storage/                   — created automatically: app.sqlite + the exchange rate cache (not in git)
src/                       — App\* classes: Database, Config, repositories, services,
                             clients for Jira / LLMs / exchange rates / quotes
api/                       — JSON endpoints (POST, JSON-in/JSON-out), a thin layer over the services
public/index.php           — the single HTML page
public/assets/css/style.css — styles (light/dark theme, macOS-flavoured glass)
public/assets/js/app.js    — all the client logic (one file, no build step)
docs/                      — screenshots for this README
Dockerfile, docker-compose.yml — containerized run (PHP 8.3 + pdo_sqlite)
```

The full description of the architecture, the business rules, every endpoint and the behaviour
of every checklist item lives in [`CLAUDE.md`](CLAUDE.md).

## Updating and stopping

```bash
git pull                       # update the code
docker compose restart         # pick up the changes (the project is mounted as a volume)
docker compose up -d --build   # only needed when the Dockerfile changed
docker compose down            # stop
```

The database schema and the checklist items are brought up to date automatically on the first
request after an update — nothing to run by hand. `storage/app.sqlite` is never touched by
updates: your tasks and ticks are kept.
