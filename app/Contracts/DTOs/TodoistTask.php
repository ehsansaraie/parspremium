<?php

namespace App\Contracts\DTOs;

class TodoistTask
{
    public function __construct(
        public string $id,
        public string $content,
        public string $description,
        public ?string $projectId,
        public ?string $sectionId,
        public ?string $parentId,
        public int $order,
        public array $labels,
        public ?string $assigneeId,
        public ?string $assignerId,
        public ?string $creatorId,
        public ?array  $due,
        public bool $isRecurring,
        public bool $isCompleted,
        public string $createdAt,
        public string $url,
        public int $commentCount,
        public ?string $dueString = null,
        public ?string $dueLang = null,
        public ?string $dueDate = null,
        public ?string $dueDatetime = null,
        public ?string $priority = null,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            content: $data['content'],
            description: $data['description'],
            projectId: $data['project_id'] ?? null,
            sectionId: $data['section_id'] ?? null,
            parentId: $data['parent_id'] ?? null,
            order: $data['order'],
            labels: $data['labels'] ?? [],
            assigneeId: $data['assignee_id'] ?? null,
            assignerId: $data['assigner_id'] ?? null,
            creatorId: $data['creator_id'] ?? null,
            due: $data['due'] ?? null,
            isRecurring: $data['is_recurring'] ?? false,
            isCompleted: $data['is_completed'] ?? false,
            createdAt: $data['created_at'],
            url: $data['url'],
            commentCount: $data['comment_count'] ?? 0,
            dueString: $data['due_string'] ?? null,
            dueLang: $data['due_lang'] ?? null,
            dueDate: $data['due_date'] ?? null,
            dueDatetime: $data['due_datetime'] ?? null,
            priority: $data['priority'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'id' => $this->id,
            'content' => $this->content,
            'description' => $this->description,
            'project_id' => $this->projectId,
            'section_id' => $this->sectionId,
            'parent_id' => $this->parentId,
            'order' => $this->order,
            'labels' => $this->labels,
            'assignee_id' => $this->assigneeId,
            'assigner_id' => $this->assignerId,
            'creator_id' => $this->creatorId,
            'due' => $this->due,
            'is_recurring' => $this->isRecurring,
            'is_completed' => $this->isCompleted,
            'created_at' => $this->createdAt,
            'url' => $this->url,
            'comment_count' => $this->commentCount,
            'due_string' => $this->dueString,
            'due_lang' => $this->dueLang,
            'due_date' => $this->dueDate,
            'due_datetime' => $this->dueDatetime,
            'priority' => $this->priority,
        ], fn($value) => $value !== null);
    }
}
