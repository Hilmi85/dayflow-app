<?php

namespace App\Reminders;

/**
 * A derived reminder built from the user's own module records.
 * Reminders are never stored; only their read/dismissed/pushed state is persisted.
 */
final readonly class Reminder
{
    public function __construct(
        public string $key,
        public string $type,
        public string $group,
        public string $title,
        public string $message,
        public string $url,
        public string $icon,
        public string $tone,
        public int $priority,
        public ?string $dueDate = null,
    ) {}

    /**
     * @return array{key: string, type: string, group: string, title: string, message: string, url: string, icon: string, tone: string, priority: int, due_date: string|null}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'type' => $this->type,
            'group' => $this->group,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'icon' => $this->icon,
            'tone' => $this->tone,
            'priority' => $this->priority,
            'due_date' => $this->dueDate,
        ];
    }

    /**
     * JSON payload read by the service worker's push handler.
     *
     * @return array<string, string>
     */
    public function toPushPayload(): array
    {
        return [
            'title' => $this->title,
            'body' => $this->message,
            'url' => $this->url,
            'tag' => $this->key,
            'type' => $this->type,
            'group' => $this->group,
            'icon' => '/icons/icon-192.png',
            'badge' => '/icons/badge-72.png',
        ];
    }
}
