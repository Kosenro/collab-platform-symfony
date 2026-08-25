<?php

namespace App\Controller;

use App\DTO\UserDTO;
use App\Entity\User;
use App\Enum\UserRole;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class AuthenticationController extends AbstractController
{
    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    #[Route('/register', name: 'register', methods: ['POST'])]
    public function register(Request $request, UserPasswordHasherInterface $passwordHasher): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['username']) || !isset($data['password'])) {
            return $this->json(['error' => 'Username and password are required.'], 400);
        }

        $username = $data['username'];
        $password = $data['password'];

        $existingUser = $this->entityManager->getRepository(User::class)->findOneBy(['username' => $username]);

        if ($existingUser) {
            return $this->json(['error' => 'Username already exists.'], 409);
        }

        $user = new User();
        $user->setUsername($username);

        $hashedPassword = $passwordHasher->hashPassword($user, $password);
        $user->setPassword($hashedPassword);

        $user->setRole(UserRole::ROLE_USER);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $this->json((new UserDTO($user))->toArray(), 201);
    }

    #[Route('/authenticate', name: 'authenticate', methods: ['POST'])]
    public function authenticate(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        UserProviderInterface $userProvider,
        JWTTokenManagerInterface $jwtManager
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);
        $username = $data['username'] ?? null;
        $password = $data['password'] ?? null;

        if (!$username || !$password) {
            return $this->json(['error' => 'Username and password are required.'], 400);
        }

        try {
            $user = $userProvider->loadUserByIdentifier($username);
        } catch (\Exception) {
            return $this->json(['error' => 'Invalid username or password.'], 401);
        }

        if (!$passwordHasher->isPasswordValid($user, $password)) {
            return $this->json(['error' => 'Invalid username or password.'], 401);
        }

        $token = $jwtManager->create($user);

        return $this->json(['token' => $token], 200);
    }

    #[Route('/me', name: 'me', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function me(UserInterface $user): JsonResponse
    {
        return $this->json((new UserDTO($user))->toArray());
    }
}