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
        if (file_exists($this->filePath)) {
            $json = file_get_contents($this->filePath);
            $this->tasks = json_decode($json, true) ?: [];
        }
    }

    public function __destruct()
    {
        file_put_contents($this->filePath, json_encode($this->tasks, JSON_PRETTY_PRINT));
    }

    public function find(string $id): ?Task
    {
        if (!isset($this->tasks[$id])) {
            return null;
        }
        return new Task(...$this->tasks[$id]);
    }

    public function findAll(?string $status, int $limit, ?string $cursor): array
    {
        $sortedTasks = $this->tasks;
        // сортировка по дате создания
        uasort($sortedTasks, fn($a, $b) => $a['createdAt'] <=> $b['createdAt']);

        $filtered = [];
        $cursorFound = $cursor === null;
        foreach ($sortedTasks as $task) {
            if (!$cursorFound && (string)$task['id'] === $cursor) {
                $cursorFound = true;
                continue;
            }

            if (!$cursorFound) {
                continue;
            }
            if ($status !== null && $task['status'] !== $status) { 
                continue;
            }
            $filtered[] = new Task(...$task);
        }

        $items = array_slice($filtered, 0, $limit);

        $nextCursor = null;
        if (count($items) > 0 && count($filtered) > $limit) {
            $nextItemIndex = array_search(end($items)->id, array_column($filtered, 'id'), true);
            if ($nextItemIndex !== false && isset($filtered[$nextItemIndex + 1])) {
                $nextCursor = $filtered[$nextItemIndex + 1]->id;
            }
        }

        return ['items' => $items, 'nextCursor' => $nextCursor];
    }

    public function save(Task $task): void
    {
        $this->tasks[$task->id] = $task->jsonSerialize();
    }

    public function delete(string $id): bool
    {
        if (isset($this->tasks[$id])) {
            unset($this->tasks[$id]);
            return true;
        }
        return false;
    }
}