<?php

namespace App\DTO;

use App\Entity\User;
use Symfony\Component\Serializer\Annotation\Groups;

class UserDTO
{
    #[Groups(['user:read', 'address:read'])]
    public int $id;

    #[Groups(['user:read', 'address:read'])]
    public string $username;

    #[Groups(['user:read', 'address:read'])]
    public string $role;

    public function __construct(User $user)
    {
        $this->id = $user->getId();
        $this->username = $user->getUsername();
        $this->role = $user->getRole()->value;
    }
}