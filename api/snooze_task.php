<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

use App\Config;
use App\TaskSnoozeRepository;

/**
 * @OA\Post(
 *     path="/snooze_task",
 *     summary="Snooze a task in the Code Review dashboard metric.",
 *     description="This method hides the Jira task from the Code Review dashboard metric for [dashboard].code_review_snooze_hours hours.",
 *     @OA\RequestBody(
 *         required=true,
 *         description="Request data",
 *         @OA\MediaType(
 *             mediaType="application/json",
 *             @OA\Schema(
 *                 type="object",
 *                 example={
 *                     "task_key": "PROJ-123"
 *                 }
 *             )
 *         )
 *     ),
 *     @OA\Response(
 *          response=200,
 *          description="Successfully snoozed",
 *          @OA\JsonContent(
 *              @OA\Property(property="snoozed_until", type="integer", example=1764590400),
 *              @OA\Property(property="hours", type="integer", example=3)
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

if ($taskKey === '') {
    respond(['error' => 'Не указана задача'], 422);
}

$hours = Config::codeReviewSnoozeHours();
$until = (new TaskSnoozeRepository($pdo))->snooze($taskKey, $hours, time());

respond(['snoozed_until' => $until, 'hours' => $hours]);
