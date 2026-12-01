<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Репозиторий личных заметок по задачам Jira (таблица task_notes, ключ — Jira-ключ задачи).
 */
final class TaskNoteRepository
{
    /** Верхняя граница числа ключей в одном запросе — список задач дашборда ограничен 100 */
    public const MAX_KEYS = 200;

    public function __construct(private readonly PDO $db)
    {
    }

    /**
     * Заметки по списку ключей задач.
     *
     * @param string[] $taskKeys
     * @return array<string, string> ключ задачи → текст заметки (задачи без заметки не попадают)
     */
    public function findByKeys(array $taskKeys): array
    {
        $taskKeys = array_slice(array_values(array_unique($taskKeys)), 0, self::MAX_KEYS);
        if ($taskKeys === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($taskKeys), '?'));
        $stmt = $this->db->prepare(
            "SELECT task_key, note FROM task_notes WHERE task_key IN ($placeholders)"
        );
        $stmt->execute($taskKeys);

        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /** Сохраняет заметку; пустой текст удаляет её, чтобы не копить пустые строки */
    public function save(string $taskKey, string $note): void
    {
        if (trim($note) === '') {
            $stmt = $this->db->prepare('DELETE FROM task_notes WHERE task_key = ?');
            $stmt->execute([$taskKey]);

            return;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO task_notes (task_key, note, updated_at) VALUES (?, ?, CURRENT_TIMESTAMP)
             ON CONFLICT (task_key) DO UPDATE SET note = excluded.note, updated_at = excluded.updated_at'
        );
        $stmt->execute([$taskKey, $note]);
    }
}
