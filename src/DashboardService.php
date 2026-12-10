<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;

/**
 * Показатели дашборда на экране ввода ссылки. Service поверх JiraSyncService: знает
 * бизнес-правила показателей (что считать «зависшей» задачей), но не знает про HTTP.
 *
 * Новый числовой показатель добавляется методом-расчётом + строкой в metrics(); эндпоинт
 * api/dashboard.php при этом не меняется.
 */
final class DashboardService
{
    /**
     * @param list<string> $pullRequestStatuses   Статусы стадии PR (Pull request, Code Review…):
     *                                            «зависание» считается по всей группе
     * @param int          $stalePullRequestHours Сколько часов в стадии PR считаем
     *                                            нормой — дольше задача «зависла»
     * @param int          $staleBlockedHours     То же для статуса Blocked
     * @param list<int>    $nonWorkingWeekdays    Дни недели (ISO-8601: 1 = Пн … 7 = Вс), которые
     *                                            не идут в счёт часов «зависания»
     */
    public function __construct(
        private readonly JiraSyncService $jiraSync,
        private readonly array $pullRequestStatuses,
        private readonly string $blockedStatus,
        private readonly int $stalePullRequestHours = Config::STALE_PULL_REQUEST_HOURS_DEFAULT,
        private readonly int $staleBlockedHours = Config::STALE_BLOCKED_HOURS_DEFAULT,
        private readonly array $nonWorkingWeekdays = [],
        private readonly ?string $codeReviewerField = null,
        private readonly string $codeReviewStatus = 'Code Review',
        private readonly ?TaskSnoozeRepository $snoozes = null,
        private readonly int $codeReviewSnoozeHours = Config::CODE_REVIEW_SNOOZE_HOURS_DEFAULT,
        private readonly bool $showBlocked = Config::DASHBOARD_SHOW_BLOCKED_DEFAULT,
    ) {
    }

    /**
     * Интеграция с Jira опциональна (как и у JiraSyncService) — без настроенного
     * config/params.ini возвращает null, а не бросает исключение.
     */
    public static function createFromConfig(TaskRepository $tasks, TaskSnoozeRepository $snoozes): ?self
    {
        $jiraSync = JiraSyncService::createFromConfig($tasks);
        if ($jiraSync === null) {
            return null;
        }

        return new self(
            $jiraSync,
            Config::atlassianPullRequestStatuses(),
            Config::atlassianBlockedStatus(),
            Config::stalePullRequestHours(),
            Config::staleBlockedHours(),
            Config::nonWorkingWeekdays(),
            Config::atlassianCodeReviewerField(),
            Config::atlassianCodeReviewStatus(),
            $snoozes,
            Config::codeReviewSnoozeHours(),
            Config::dashboardShowBlocked()
        );
    }

    /**
     * @return array<string, array{count: int, hours?: int, status?: string, statuses?: list<string>, non_working_weekdays?: list<int>, tasks: list<array{task_id: string, title: string, status: string, link: string}>}>
     */
    public function metrics(): array
    {
        // Таймзона пользователя Jira, а не сервера: в ней JQL трактует дату порога, а
        // контейнер живёт в UTC и на границах суток давал бы сдвиг. Читается один раз на все
        // показатели — иначе каждый дёргал бы /myself за одним и тем же значением
        $now = new DateTimeImmutable('now', $this->jiraSync->getUserTimeZone());

        $metrics = [
            'stale_pull_requests' => $this->stuckInStatus($now, $this->pullRequestStatuses, $this->stalePullRequestHours),
        ];

        // Выключен в [dashboard].show_blocked — показателя нет в ответе, фронт прячет его плитку
        if ($this->showBlocked) {
            $metrics['stale_blocked'] = $this->stuckInStatus($now, [$this->blockedStatus], $this->staleBlockedHours);
        }

        // Поле Code Reviewer не задано — показателя нет в ответе вовсе, фронт прячет его плитку
        if ($this->codeReviewerField !== null) {
            $metrics['code_review'] = $this->awaitingMyReview();
        }

        return $metrics;
    }

    /**
     * Задачи, где я указан ревьюером и которые сейчас в статусе Code Review. Порога нет —
     * ревью нужно сделать, сколько бы задача ни висела, поэтому и форма ответа без
     * hours/non_working_weekdays. Отложенные кнопкой «Отложить» задачи не считаются, пока не
     * истёк их срок, — они уходят отдельным списком snoozed (фронт показывает их по запросу
     * под основным списком); snooze_hours уходит фронту для подсказки кнопки.
     *
     * @return array{count: int, status: string, snooze_hours: int, tasks: list<array{task_id: string, title: string, status: string, link: string}>, snoozed: list<array{task_id: string, title: string, status: string, link: string}>}
     */
    private function awaitingMyReview(): array
    {
        $tasks = $this->jiraSync->getIssuesAwaitingReview((string) $this->codeReviewerField, $this->codeReviewStatus);
        $snoozedTasks = [];

        if ($this->snoozes !== null) {
            $snoozedKeys = array_flip($this->snoozes->activeKeys(time()));
            $isSnoozed = static fn (array $task): bool => isset($snoozedKeys[$task['task_id']]);
            $snoozedTasks = array_values(array_filter($tasks, $isSnoozed));
            $tasks = array_values(array_filter($tasks, static fn (array $task): bool => !$isSnoozed($task)));
        }

        return [
            'count' => count($tasks),
            'status' => $this->codeReviewStatus,
            'snooze_hours' => $this->codeReviewSnoozeHours,
            'tasks' => $tasks,
            'snoozed' => $snoozedTasks,
        ];
    }

    /**
     * Общий расчёт показателя «задачи на мне, висящие в группе статусов дольше порога рабочих
     * часов» — оба текущих показателя отличаются только статусами и порогом, поэтому счёт один.
     * Переходы внутри группы ожидание не обнуляют (см. JiraClient::fetchIssuesStuckInStatus()).
     *
     * @param list<string> $statuses
     * @return array{count: int, hours: int, statuses: list<string>, non_working_weekdays: list<int>, tasks: list<array{task_id: string, title: string, status: string, link: string}>}
     */
    private function stuckInStatus(DateTimeImmutable $now, array $statuses, int $hours): array
    {
        $tasks = $this->jiraSync->getIssuesStuckInStatus($statuses, $this->staleCutoff($now, $hours));

        return [
            'count' => count($tasks),
            'hours' => $hours,
            'statuses' => $statuses,
            'non_working_weekdays' => $this->nonWorkingWeekdays,
            'tasks' => $tasks,
        ];
    }

    /**
     * Момент, раньше которого попадание в статус считается «зависанием»: отсчитываем $hours
     * назад от «сейчас», пропуская нерабочие дни целиком ([worktime].non_working_days).
     * Поэтому при пороге 24 ч перевод в Pull request в пятницу 17:00 станет «зависшим» только
     * в понедельник 17:00, а не в субботу.
     *
     * Шаг — час, а не сразу вся разница: сутки в нерабочий день должны вычитаться из
     * календаря, но не из отсчёта часов, и без пошагового прохода это не выразить.
     * Бесконечного цикла быть не может — Config::nonWorkingWeekdays() не возвращает все
     * семь дней.
     */
    private function staleCutoff(DateTimeImmutable $now, int $hours): DateTimeImmutable
    {
        $cursor = $now;
        $remainingHours = $hours;

        while ($remainingHours > 0) {
            $cursor = $cursor->modify('-1 hour');
            // Час относим к дню своего начала: шаг из понедельника 00:00 попадает в воскресенье
            if (!in_array((int) $cursor->format('N'), $this->nonWorkingWeekdays, true)) {
                $remainingHours--;
            }
        }

        return $cursor;
    }
}
