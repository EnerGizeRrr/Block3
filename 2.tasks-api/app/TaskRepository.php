<?php

declare(strict_types=1);

namespace App;

class TaskRepository
{
    private string $filePath;
    private array $tasks = [];

    public function __construct()
    {
        $this->filePath = dirname(__DIR__) . '/storage/tasks.json';
        $this->loadTasks();
    }

    private function loadTasks(): void
    {
        if (!file_exists($this->filePath)) {
            $this->tasks = [];
            return;
        }
        $handle = fopen($this->filePath, 'r');
        flock($handle, LOCK_SH); 
        $json = stream_get_contents($handle);
        flock($handle, LOCK_UN); 
        fclose($handle);
        $this->tasks = json_decode($json, true) ?: [];
    }

    private function persist(): void
    {
        file_put_contents($this->filePath, json_encode($this->tasks, JSON_PRETTY_PRINT), LOCK_EX); // Эксклюзивная блокировка на запись
    }

    public function find(int $id): ?Task
    {
        $taskData = $this->tasks[$id] ?? null;

        if ($taskData === null) {
            return null;
        }

        return new Task(
            $taskData['title'],
            $taskData['description'],
            $taskData['status'],
            $taskData['id'],
            $taskData['createdAt']
        );
    }

    public function findAll(?string $status, int $limit, ?int $cursor): array
    {
        $sortedTasks = $this->tasks;
        uksort($sortedTasks, 'strcmp');

        $filtered = [];
        foreach ($sortedTasks as $taskId => $taskData) {
            if ($cursor !== null && $taskId <= $cursor) {
                continue;
            }

            if ($status !== null && $taskData['status'] !== $status) {
                continue;
            }

            $filtered[] = new Task(
                $taskData['title'],
                $taskData['description'],
                $taskData['status'],
                $taskData['id'],
                $taskData['createdAt']
            );
        }

        $items = array_slice($filtered, 0, $limit);

        $nextCursor = null;
        if (!empty($items) && count($filtered) > count($items)) {
            $lastItem = end($items);
            $nextCursor = $lastItem->id;
        }

        return [
            'items' => $items,
            'nextCursor' => $nextCursor
        ];
    }

    public function save(Task $task): void
    {
        $this->tasks[$task->id] = $task->jsonSerialize();
        $this->persist();
    }

    public function delete(int $id): bool
    {
        if (isset($this->tasks[$id])) {
            unset($this->tasks[$id]);
            $this->persist();
            return true;
        }
        return false;
    }
}