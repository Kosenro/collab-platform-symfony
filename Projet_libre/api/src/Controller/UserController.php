<?php

namespace App\Controller;

use App\Entity\User;
use App\DTO\UserDTO;
use App\Enum\UserRole;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[Route('/user', name: 'user_')]
class UserController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $passwordHasher
    ) {}

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $currentUser = $this->getUser();
        $role = $currentUser?->getRole()->value ?? null;

        if (in_array($role, ['ROLE_ADMIN', 'ROLE_MODERATEUR'])) {
            $users = $this->em->getRepository(User::class)->findAll();
        } else {
            $users = $this->em->getRepository(User::class)->findBy(['isDisabled' => false]);
        }

        $dtoList = array_map(fn(User $user) => new UserDTO($user), $users);

        return $this->json($dtoList, Response::HTTP_OK, [], ['groups' => 'user:read']);
    }


    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(?User $user): JsonResponse
    {
        if (!$user) {
            return $this->json(['success' => false, 'error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }

        return $this->json(new UserDTO($user), Response::HTTP_OK, [], ['groups' => 'user:read']);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['username'], $data['password'])) {
            return $this->json(['success' => false, 'error' => 'Username and password are required'], Response::HTTP_BAD_REQUEST);
        }

        $user = new User();
        $user->setUsername($data['username']);

        $hashedPassword = $this->passwordHasher->hashPassword($user, $data['password']);
        $user->setPassword($hashedPassword);

        $role = $data['role'] ?? UserRole::ROLE_USER->value;

        try {
            $user->setRole(UserRole::from($role));
        } catch (\ValueError) {
            return $this->json(['success' => false, 'error' => 'Invalid role'], Response::HTTP_BAD_REQUEST);
        }

        $this->em->persist($user);
        $this->em->flush();

        return $this->json(new UserDTO($user), Response::HTTP_CREATED, [], ['groups' => 'user:read']);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT'])]
    public function update(Request $request, ?User $user): JsonResponse
    {
        if (!$user) {
            return $this->json(['success' => false, 'error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }

        $currentUser = $this->getUser();
        $isAdmin = $currentUser && $currentUser->getRole()->value === 'ROLE_ADMIN';

        if (!$isAdmin && $currentUser->getId() !== $user->getId()) {
            return $this->json(['success' => false, 'error' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        $data = json_decode($request->getContent(), true);

        if (isset($data['username'])) {
            $user->setUsername($data['username']);
        }

        if (isset($data['password'])) {
            $hashedPassword = $this->passwordHasher->hashPassword($user, $data['password']);
            $user->setPassword($hashedPassword);
        }

        if ($isAdmin && isset($data['role'])) {
            try {
                $user->setRole(UserRole::from($data['role']));
            } catch (\ValueError) {
                return $this->json(['success' => false, 'error' => 'Invalid role'], Response::HTTP_BAD_REQUEST);
            }
        }

        $this->em->flush();

        return $this->json(new UserDTO($user), Response::HTTP_OK, [], ['groups' => 'user:read']);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(?User $user): JsonResponse
    {
        if (!$user) {
            return $this->json(['success' => false, 'error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }

        $currentUser = $this->getUser();
        $isAdmin = $currentUser && $currentUser->getRole()->value === 'ROLE_ADMIN';

        if (!$isAdmin && $currentUser->getId() !== $user->getId()) {
            return $this->json(['success' => false, 'error' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        $this->em->remove($user);
        $this->em->flush();

        return $this->json(['success' => true], Response::HTTP_OK);
    }

    #[Route('/{id}/disable', name: 'disable', methods: ['PUT'])]
    public function disable(?User $user): JsonResponse
    {
        if (!$user) {
            return $this->json(['success' => false, 'error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }

        $currentUser = $this->getUser();
        $isOwner = $user->getId() === $currentUser->getId();
        $canModerate = in_array($currentUser->getRole()->value, ['ROLE_ADMIN', 'ROLE_MODERATEUR']);

        if (!$isOwner && !$canModerate) {
            return $this->json(['success' => false, 'error' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        $user->setIsDisabledBy($this->getUser());
        $user->setIsDisabled(true);
        $this->em->flush();

        return $this->json(['success' => true, 'message' => 'User disabled'], Response::HTTP_OK);
    }

    #[Route('/{id}/enable', name: 'enable', methods: ['PUT'])]
    public function enable(?User $user): JsonResponse
    {
        if (!$user) {
            return $this->json(['success' => false, 'error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }

        $currentUser = $this->getUser();
        $role = $currentUser->getRole()->value;
        $canModerate = in_array($role, ['ROLE_ADMIN', 'ROLE_MODERATEUR']);
        $isDisabler = $user->getIsDisabledBy()?->getId() === $currentUser->getId();

        if (!$canModerate && !$isDisabler) {
            return $this->json(['success' => false, 'error' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        $user->setIsDisabled(false);
        $user->setIsDisabledBy(null);
        $this->em->flush();

        return $this->json(['success' => true, 'message' => 'User enabled'], Response::HTTP_OK);
    }

}