<?php

namespace App\DTO;

use App\Entity\Project;
use App\Entity\User;
use Symfony\Component\Serializer\Annotation\Groups;

class ProjectDTO
{
    #[Groups(['project:read'])]
    public int $id;

    #[Groups(['project:read'])]
    public string $title;

    #[Groups(['project:read'])]
    public string $description;

    #[Groups(['project:read'])]
    public ?string $repoLink;

    #[Groups(['project:read'])]
    public ?\DateTimeInterface $dueDate;

    #[Groups(['project:read'])]
    public ?array $technologies;

    #[Groups(['project:read'])]
    public bool $isDisabled;

    #[Groups(['project:read'])]
    public ?\DateTimeInterface $createdAt;

    #[Groups(['project:read'])]
    public ?\DateTimeInterface $updatedAt;

    #[Groups(['project:read'])]
    public int $ownerId;

    #[Groups(['project:read'])]
    public array $contributorIds = [];

    public function __construct(Project $project)
    {
        $this->id = $project->getId();
        $this->title = $project->getTitle();
        $this->description = $project->getDescription();
        $this->repoLink = $project->getRepoLink();
        $this->dueDate = $project->getDueDate();
        $this->technologies = $project->getTechnologies();
        $this->isDisabled = $project->isDisabled();
        $this->createdAt = $project->getCreatedAt();
        $this->updatedAt = $project->getUpdatedAt();
        $this->ownerId = $project->getOwner()->getId();
        $this->contributorIds = array_map(fn(User $u) => $u->getId(), $project->getContributors()->toArray());
    }
}
