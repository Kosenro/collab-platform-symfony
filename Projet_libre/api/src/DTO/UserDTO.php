<?php

namespace App\DTO;

use App\Entity\User;
use App\Entity\Project;
use App\Entity\Comment;
use Symfony\Component\Serializer\Annotation\Groups;

class UserDTO
{
    #[Groups(['user:read', 'address:read'])]
    public int $id;

    #[Groups(['user:read', 'address:read'])]
    public string $username;

    #[Groups(['user:read', 'address:read'])]
    public string $role;

    #[Groups(['user:read'])]
    public bool $isDisabled;

    #[Groups(['user:read'])]
    public ?\DateTimeInterface $createdAt;

    #[Groups(['user:read'])]
    public ?\DateTimeInterface $updatedAt;

    #[Groups(['user:read'])]
    public array $contributedProjectIds = [];

    public function __construct(User $user)
    {
        $this->id = $user->getId();
        $this->username = $user->getUsername();
        $this->role = $user->getRole()->value;
        $this->isDisabled = $user->isDisabled();
        $this->createdAt = $user->getCreatedAt();
        $this->updatedAt = $user->getUpdatedAt();
        $this->contributedProjectIds = array_map(fn(Project $p) => $p->getId(), $user->getContributedProjects()->toArray());
    }
}