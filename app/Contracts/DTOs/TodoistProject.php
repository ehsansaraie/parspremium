<?php

namespace App\Contracts\DTOs;

use App\Contracts\Enums\TodoistColor;

class TodoistProject
{
    public function __construct(
        public string $id,
        public string $name,
        public int $commentCount,
        public int $order,
        public TodoistColor $color,
        public bool $isShared,
        public bool $isFavorite,
        public bool $isInboxProject,
        public bool $isTeamInbox,
        public string $viewStyle,
        public string $url,
        public ?string $parentId = null,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            name: $data['name'],
            commentCount: $data['comment_count'],
            order: $data['order'],
            color: TodoistColor::from($data['color']),
            isShared: $data['is_shared'],
            isFavorite: $data['is_favorite'],
            isInboxProject: $data['is_inbox_project'],
            isTeamInbox: $data['is_team_inbox'],
            viewStyle: $data['view_style'],
            url: $data['url'],
            parentId: $data['parent_id'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'comment_count' => $this->commentCount,
            'order' => $this->order,
            'color' => $this->color->value,
            'is_shared' => $this->isShared,
            'is_favorite' => $this->isFavorite,
            'is_inbox_project' => $this->isInboxProject,
            'is_team_inbox' => $this->isTeamInbox,
            'view_style' => $this->viewStyle,
            'url' => $this->url,
            'parent_id' => $this->parentId,
        ];
    }
}
