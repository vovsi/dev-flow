<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Репозиторий отложенных задач показателя Code Review (таблица task_snoozes, ключ — Jira-ключ).
 */
final class TaskSnoozeRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    /**
     * Ключи задач, отложенных на момент $now (unix-время).
     *
     * @return string[]
     */
    public function activeKeys(int $now): array
    {
        $stmt = $this->db->prepare('SELECT task_key FROM task_snoozes WHERE snoozed_until > ?');
        $stmt->execute([$now]);

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Откладывает задачу на $hours часов от $now; повторное откладывание продлевает срок.
     * Попутно удаляет истёкшие записи — иначе таблица копила бы их бесконечно.
     *
     * @return int unix-время, до которого задача отложена
     */
    public function snooze(string $taskKey, int $hours, int $now): int
    {
        $until = $now + $hours * 3600;

        $this->db->prepare('DELETE FROM task_snoozes WHERE snoozed_until <= ?')->execute([$now]);
        $this->db->prepare(
            'INSERT INTO task_snoozes (task_key, snoozed_until) VALUES (?, ?)
             ON CONFLICT (task_key) DO UPDATE SET snoozed_until = excluded.snoozed_until'
        )->execute([$taskKey, $until]);

        return $until;
    }
}
