<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

use App\TaskNoteRepository;

/**
 * @OA\Post(
 *     path="/get_task_notes",
 *     summary="Get personal notes for Jira tasks.",
 *     description="This method returns personal notes for the given Jira task keys. Tasks without a note are omitted.",
 *     @OA\RequestBody(
 *         required=true,
 *         description="Request data",
 *         @OA\MediaType(
 *             mediaType="application/json",
 *             @OA\Schema(
 *                 type="object",
 *                 example={
 *                     "task_keys": {"PROJ-123", "PROJ-124"}
 *                 }
 *             )
 *         )
 *     ),
 *     @OA\Response(
 *          response=200,
 *          description="Successful operation",
 *          @OA\JsonContent(
 *              @OA\Property(property="notes", type="object", example={"PROJ-123": "check migration"})
 *          )
 *      )
 * )
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['error' => 'Метод не поддерживается'], 405);
}

$input = readJsonInput();
$taskKeys = array_filter(
    array_map('strval', is_array($input['task_keys'] ?? null) ? $input['task_keys'] : []),
    static fn (string $key): bool => $key !== ''
);

// Пустой массив PHP кодирует в JSON как [], а фронт ждёт объект
respond(['notes' => (object) (new TaskNoteRepository($pdo))->findByKeys($taskKeys)]);
