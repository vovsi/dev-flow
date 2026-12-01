<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

use App\TaskNoteRepository;

/**
 * @OA\Post(
 *     path="/save_task_note",
 *     summary="Save a personal note for a Jira task.",
 *     description="This method saves a personal note for the Jira task key. An empty note deletes it.",
 *     @OA\RequestBody(
 *         required=true,
 *         description="Request data",
 *         @OA\MediaType(
 *             mediaType="application/json",
 *             @OA\Schema(
 *                 type="object",
 *                 example={
 *                     "task_key": "PROJ-123",
 *                     "note": "check migration"
 *                 }
 *             )
 *         )
 *     ),
 *     @OA\Response(
 *          response=200,
 *          description="Successfully saved",
 *          @OA\JsonContent(
 *              @OA\Property(property="success", type="boolean", example=true)
 *          )
 *      ),
 *      @OA\Response(
 *          response=422,
 *          description="Task key is not specified"
 *      )
 * )
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['error' => 'Метод не поддерживается'], 405);
}

$input = readJsonInput();
$taskKey = trim((string) ($input['task_key'] ?? ''));
$note = (string) ($input['note'] ?? '');

if ($taskKey === '') {
    respond(['error' => 'Не указана задача'], 422);
}

(new TaskNoteRepository($pdo))->save($taskKey, $note);

respond(['success' => true]);
