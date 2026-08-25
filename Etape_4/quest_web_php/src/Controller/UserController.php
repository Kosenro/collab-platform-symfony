<?php

namespace App\Controller;

use App\Entity\User;
use App\DTO\UserDTO;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Response;

#[Route('/user', name: 'user_')]
class UserController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {}

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $users = $this->em->getRepository(User::class)->findAll();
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

    #[Route('/{id}', name: 'update', methods: ['PUT'])]
    public function update(Request $request, ?User $user): JsonResponse
    {
        if (!$user) {
            return $this->json(['success' => false, 'error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }

        $currentUser = $this->getUser();
        $isAdmin = $currentUser->getRole()->value === 'ROLE_ADMIN';

        if (!$isAdmin && $currentUser->getId() !== $user->getId()) {
            return $this->json(['success' => false, 'error' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        $data = json_decode($request->getContent(), true);

        if (isset($data['username'])) {
            $user->setUsername($data['username']);
        }

        if ($isAdmin && isset($data['role'])) {
            try {
                $user->setRole(\App\Enum\UserRole::from($data['role']));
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
        $isAdmin = $currentUser->getRole()->value === 'ROLE_ADMIN';

        if (!$isAdmin && $currentUser->getId() !== $user->getId()) {
            return $this->json(['success' => false, 'error' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        $this->em->remove($user);
        $this->em->flush();

        return $this->json(['success' => true], Response::HTTP_OK);
    }
}
