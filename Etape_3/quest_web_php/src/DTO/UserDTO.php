<?php

namespace App\DTO;

use App\Entity\User;

class UserDTO
{
    public int $id;
    public string $username;
    public string $role;

    public function __construct(User $user)
    {
        $this->id = $user->getId();
        $this->username = $user->getUsername();
        $this->role = $user->getRole()->value;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'role' => $this->role,
        ];
    }
}
