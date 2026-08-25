<?php

namespace App\DTO;

use App\Entity\Comment;
use Symfony\Component\Serializer\Annotation\Groups;

class CommentDTO
{
    #[Groups(['comment:read'])]
    public int $id;

    #[Groups(['comment:read'])]
    public int $authorId;

    #[Groups(['comment:read'])]
    public ?int $projectId;

    #[Groups(['comment:read'])]
    public ?int $parentCommentId;

    #[Groups(['comment:read'])]
    public string $content;

    #[Groups(['comment:read'])]
    public bool $isDisabled;

    #[Groups(['comment:read'])]
    public ?\DateTimeInterface $createdAt;

    #[Groups(['comment:read'])]
    public ?\DateTimeInterface $updatedAt;

    public function __construct(Comment $comment)
    {
        $this->id = $comment->getId();
        $this->authorId = $comment->getAuthor()->getId();
        $this->projectId = $comment->getProject()?->getId();
        $this->parentCommentId = $comment->getParentComment()?->getId();
        $this->content = $comment->getContent();
        $this->isDisabled = $comment->isDisabled();
        $this->createdAt = $comment->getCreatedAt();
        $this->updatedAt = $comment->getUpdatedAt();
    }
}