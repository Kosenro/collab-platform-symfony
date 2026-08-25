<?php

namespace App\Controller;

use App\Entity\Address;
use App\Entity\User;
use App\Repository\AddressRepository;
use App\DTO\AddressDTO;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\HttpFoundation\Response;

#[Route('/address', name: 'address_')]
class AddressController extends AbstractController
{
    public function __construct(
        private Security $security,
        private EntityManagerInterface $em,
        private AddressRepository $addressRepository
    ) {}

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $user = $this->getUser();
        $isAdmin = $user->getRole()->value === 'ROLE_ADMIN';

        $addresses = $isAdmin
            ? $this->addressRepository->findAll()
            : $this->addressRepository->findBy(['user' => $user]);

        $dtoList = array_map(fn(Address $a) => new AddressDTO($a), $addresses);

        return $this->json($dtoList, Response::HTTP_OK, [], ['groups' => 'address:read']);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(?Address $address): JsonResponse
    {
        if (!$address) {
            return $this->json(['success' => false, 'error' => 'Address not found'], Response::HTTP_NOT_FOUND);
        }

        $user = $this->getUser();
        $isAdmin = $user->getRole()->value === 'ROLE_ADMIN';

        if (!$isAdmin && $address->getUser() !== $user) {
            return $this->json(['success' => false, 'error' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        return $this->json(new AddressDTO($address), Response::HTTP_OK, [], ['groups' => 'address:read']);
    }

    #[Route('/user/{userId}', name: 'list_by_user', methods: ['GET'])]
    public function listByUser(int $userId): JsonResponse
    {
        $user = $this->getUser();
        $isAdmin = $user->getRole()->value === 'ROLE_ADMIN';

        if (!$isAdmin) {
            return $this->json(['success' => false, 'error' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        $addresses = $this->addressRepository->findBy(['user' => $userId]);

        $dtoList = array_map(fn(Address $a) => new AddressDTO($a), $addresses);

        return $this->json($dtoList, Response::HTTP_OK, [], ['groups' => 'address:read']);
    }


    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $currentUser = $this->getUser();

        $user = $currentUser;
        $isAdmin = $currentUser->getRole()->value === 'ROLE_ADMIN';

        if (isset($data['userId']) && $isAdmin) {
            $existingUser = $this->em->getRepository(User::class)->find($data['userId']);
            if (!$existingUser) {
                return $this->json(['message' => 'Utilisateur non trouvé.'], Response::HTTP_NOT_FOUND);
        }
        $user = $existingUser;
            }

        $address = new Address();
        $address->setStreet($data['street'] ?? '');
        $address->setPostalCode($data['postalCode'] ?? '');
        $address->setCity($data['city'] ?? '');
        $address->setCountry($data['country'] ?? '');
        $address->setUser($user);

        $this->em->persist($address);
        $this->em->flush();

        return $this->json(new AddressDTO($address), Response::HTTP_CREATED, [], ['groups' => 'address:read']);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT'])]
    public function update(Request $request, ?Address $address): JsonResponse
    {
        if (!$address) {
            return $this->json(['success' => false, 'error' => 'Address not found'], Response::HTTP_NOT_FOUND);
        }

        $user = $this->getUser();
        $isAdmin = $user->getRole()->value === 'ROLE_ADMIN';

        if (!$isAdmin && $address->getUser() !== $user) {
            return $this->json(['success' => false, 'error' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        $data = json_decode($request->getContent(), true);

        if (isset($data['street'])) $address->setStreet($data['street']);
        if (isset($data['postalCode'])) $address->setPostalCode($data['postalCode']);
        if (isset($data['city'])) $address->setCity($data['city']);
        if (isset($data['country'])) $address->setCountry($data['country']);

        $this->em->flush();

        return $this->json(new AddressDTO($address), Response::HTTP_OK, [], ['groups' => 'address:read']);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(?Address $address): JsonResponse
    {
        if (!$address) {
            return $this->json(['success' => false, 'error' => 'Address not found'], Response::HTTP_NOT_FOUND);
        }

        $user = $this->getUser();
        $isAdmin = $user->getRole()->value === 'ROLE_ADMIN';

        if (!$isAdmin && $address->getUser() !== $user) {
            return $this->json(['success' => false, 'error' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        $this->em->remove($address);
        $this->em->flush();

        return $this->json(['success' => true], Response::HTTP_OK);
    }
}
