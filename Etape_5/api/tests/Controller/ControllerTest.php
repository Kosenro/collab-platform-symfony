<?php

namespace App\Tests;

use App\Entity\User;
use App\Entity\Address;
use App\Enum\UserRole;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ControllerTest extends WebTestCase
{
    public function testAuthenticate(): void
    {
        $client = static::createClient();
        $this->ensureAdminUserExists();
        $this->removeUserIfExists('testuser');

        // la route /register répond bien en 201.
        $client->request('POST', '/register', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'username' => 'testuser',
            'password' => 'testpass'
        ]));
        $this->assertResponseStatusCodeSame(201);

        // si vous rappelez /register avec les mêmes paramètres, vous obtenez bien une réponse 409 car l'utilisateur existe déjà.
        $client->request('POST', '/register', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'username' => 'testuser',
            'password' => 'testpass'
        ]));
        $this->assertResponseStatusCodeSame(409);

        // la route /authenticate retourne bien un statut 200 ainsi que votre token.
        $client->request('POST', '/authenticate', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'username' => 'testuser',
            'password' => 'testpass'
        ]));
        $this->assertResponseStatusCodeSame(200);

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('token', $data);

        $token = $data['token'];

        // la route /me retourne un statut 200 avec les informations de l'utilisateur (attention à bien penser au token Bearer).
        $client->request('GET', '/me', [], [], [
            'HTTP_Authorization' => 'Bearer '.$token
        ]);
        $this->assertResponseStatusCodeSame(200);
    }

    public function testUser(): void
    {
        $client = static::createClient();
        $this->ensureAdminUserExists();
        $this->createTestUser();

        // sans token Bearer, la route /user retourne bien un statut 401
        $client->request('GET', '/user');
        $this->assertResponseStatusCodeSame(401);

        // ROLE_USER
        $token = $this->getToken($client, 'testuser', 'testpass');

        // avec un token Bearer valide, la route /user retourne bien un statut 200.
        $client->request('GET', '/user', [], [], [
            'HTTP_Authorization' => 'Bearer '.$token
        ]);
        $this->assertResponseStatusCodeSame(200);

        $em = self::getContainer()->get(EntityManagerInterface::class);
        $admin = $em->getRepository(User::class)->findOneBy(['username' => 'admin']);

        // avec un ROLE_USER, la suppression retourne bien un statut 403.
        $client->request('DELETE', '/user/'.$admin->getId(), [], [], [
            'HTTP_Authorization' => 'Bearer '.$token
        ]);
        $this->assertResponseStatusCodeSame(403);

        // ROLE_ADMIN
        $adminToken = $this->getToken($client, 'admin', 'adminpass');

        // avec un ROLE_ADMIN, la suppression retourne bien un statut 200.
        $testUser = $em->getRepository(User::class)->findOneBy(['username' => 'testuser']);
        $client->request('DELETE', '/user/'.$testUser->getId(), [], [], [
            'HTTP_Authorization' => 'Bearer '.$adminToken
        ]);
        $this->assertResponseStatusCodeSame(200);

        $this->removeUserIfExists('testuser');
    }

    public function testAddress(): void
    {
        $client = static::createClient();
        $this->ensureAdminUserExists();
        $this->createTestUser();

        // sans token Bearer, la route /address/ retourne bien un statut 401.
        $client->request('GET', '/address');
        $this->assertResponseStatusCodeSame(401);

        // ROLE_USER
        $token = $this->getToken($client, 'testuser', 'testpass');

        // avec un token Bearer valide, la route /address/ retourne bien un statut 200.
        $client->request('GET', '/address', [], [], [
            'HTTP_Authorization' => 'Bearer '.$token
        ]);
        $this->assertResponseStatusCodeSame(200);

        // avec un token Bearer valide, l'ajout d'une adresse retourne bien un statut 201.
        $client->request('POST', '/address', [], [], [
            'HTTP_Authorization' => 'Bearer '.$token,
            'CONTENT_TYPE' => 'application/json'
        ], json_encode([
            'street' => '1 rue test',
            'postalCode' => '75000',
            'city' => 'Paris',
            'country' => 'France'
        ]));
        $this->assertResponseStatusCodeSame(201);

        $em = self::getContainer()->get(EntityManagerInterface::class);
        $admin = $em->getRepository(User::class)->findOneBy(['username' => 'admin']);

        // Crée une adresse appartenant à l'admin
        $adminAddress = new Address();
        $adminAddress->setUser($admin);
        $adminAddress->setStreet('Rue admin');
        $adminAddress->setPostalCode('75001');
        $adminAddress->setCity('Paris');
        $adminAddress->setCountry('France');
        $em->persist($adminAddress);
        $em->flush();

        // avec un ROLE_USER, la suppression d'une adresse qui n'est pas la sienne retourne bien un statut 403.
        $client->request('DELETE', '/address/'.$adminAddress->getId(), [], [], [
            'HTTP_Authorization' => 'Bearer '.$token
        ]);
        $this->assertResponseStatusCodeSame(403);

        // avec un ROLE_ADMIN, la suppression d'une adresse qui n'est pas la sienne retourne bien un statut 200.
        $adminToken = $this->getToken($client, 'admin', 'adminpass');
        $client->request('DELETE', '/address/'.$adminAddress->getId(), [], [], [
            'HTTP_Authorization' => 'Bearer '.$adminToken
        ]);
        $this->assertResponseStatusCodeSame(200);

        $this->removeUserIfExists('testuser');
    }

    private function getToken($client, string $username, string $password): string
    {
        $client->request('POST', '/authenticate', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'username' => $username,
            'password' => $password
        ]));

        $data = json_decode($client->getResponse()->getContent(), true);
        return $data['token'] ?? '';
    }

    private function ensureAdminUserExists(): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $existing = $em->getRepository(User::class)->findOneBy(['username' => 'admin']);
        if ($existing) return;

        $admin = new User();
        $admin->setUsername('admin');
        $admin->setRole(UserRole::ROLE_ADMIN);

        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        $hashedPassword = $hasher->hashPassword($admin, 'adminpass');
        $admin->setPassword($hashedPassword);

        $em->persist($admin);
        $em->flush();
    }

    private function removeUserIfExists(string $username): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $user = $em->getRepository(User::class)->findOneBy(['username' => $username]);
        if ($user) {
            $em->remove($user);
            $em->flush();
        }
    }

    private function createTestUser(): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $existing = $em->getRepository(User::class)->findOneBy(['username' => 'testuser']);
        if ($existing) return;

        $user = new User();
        $user->setUsername('testuser');
        $user->setRole(UserRole::ROLE_USER);

        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        $hashedPassword = $hasher->hashPassword($user, 'testpass');
        $user->setPassword($hashedPassword);

        $em->persist($user);
        $em->flush();
    }
}
