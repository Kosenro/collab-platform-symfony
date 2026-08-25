<?php

namespace App\Tests;

use App\Entity\User;
use App\Enum\UserRole;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserControllerTest extends WebTestCase
{
    private ?EntityManagerInterface $em = null;
    private string $originalUsernameUser = 'usertest';
    private string $originalUsernameModerator = 'moderatoruser';

    public function testUserPermissions(): void
    {
        $client = static::createClient();

        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->ensureAdminUserExists();
        $this->removeUserIfExists($this->originalUsernameUser);
        $this->removeUserIfExists($this->originalUsernameModerator);

        $this->createUserWithRole($this->originalUsernameUser, 'userpass', UserRole::ROLE_USER);
        $this->createUserWithRole($this->originalUsernameModerator, 'modpass', UserRole::ROLE_MODERATEUR);

        $userToken = $this->getToken($client, $this->originalUsernameUser, 'userpass');
        $modToken = $this->getToken($client, $this->originalUsernameModerator, 'modpass');
        $adminToken = $this->getToken($client, 'admin', 'adminpass');

        $user = $this->em->getRepository(User::class)->findOneBy(['username' => $this->originalUsernameUser]);
        $mod = $this->em->getRepository(User::class)->findOneBy(['username' => $this->originalUsernameModerator]);

        // Un utilisateur ne peut pas supprimer un autre utilisateur
        $client->request('DELETE', "/user/{$mod->getId()}", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $userToken
        ]);
        $this->assertResponseStatusCodeSame(403);

        // Un modérateur ne peut pas supprimer un autre utilisateur
        $client->request('DELETE', "/user/{$user->getId()}", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $modToken
        ]);
        $this->assertResponseStatusCodeSame(403);

        // Un utilisateur ne peut pas modifier un autre utilisateur
        $client->request('PUT', "/user/{$mod->getId()}", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $userToken,
            'CONTENT_TYPE' => 'application/json'
        ], json_encode(['username' => 'hacked']));
        $this->assertResponseStatusCodeSame(403);

        // Un modérateur ne peut pas modifier un autre utilisateur
        $client->request('PUT', "/user/{$user->getId()}", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $modToken,
            'CONTENT_TYPE' => 'application/json'
        ], json_encode(['username' => 'modhacked']));
        $this->assertResponseStatusCodeSame(403);

        // Un utilisateur peut modifier son propre profil
        $client->request('PUT', "/user/{$user->getId()}", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $userToken,
            'CONTENT_TYPE' => 'application/json'
        ], json_encode(['username' => $this->originalUsernameUser . '_updated']));
        $this->assertResponseStatusCodeSame(200);

        // Un modérateur peut modifier son propre profil
        $client->request('PUT', "/user/{$mod->getId()}", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $modToken,
            'CONTENT_TYPE' => 'application/json'
        ], json_encode(['username' => $this->originalUsernameModerator . '_updated']));
        $this->assertResponseStatusCodeSame(200);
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
        $existing = $this->em->getRepository(User::class)->findOneBy(['username' => 'admin']);
        if ($existing) return;

        $admin = new User();
        $admin->setUsername('admin');
        $admin->setRole(UserRole::ROLE_ADMIN);

        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        $hashedPassword = $hasher->hashPassword($admin, 'adminpass');
        $admin->setPassword($hashedPassword);

        $this->em->persist($admin);
        $this->em->flush();
    }

    private function removeUserIfExists(string $username): void
    {
        $user = $this->em->getRepository(User::class)->findOneBy(['username' => $username]);
        if ($user) {
            $this->em->remove($user);
            $this->em->flush();
        }
    }

    private function createUserWithRole(string $username, string $password, UserRole $role): void
    {
        $existing = $this->em->getRepository(User::class)->findOneBy(['username' => $username]);
        if ($existing) return;

        $user = new User();
        $user->setUsername($username);
        $user->setRole($role);

        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        $hashedPassword = $hasher->hashPassword($user, $password);
        $user->setPassword($hashedPassword);

        $this->em->persist($user);
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        $this->removeUserIfExists($this->originalUsernameUser);
        $this->removeUserIfExists($this->originalUsernameModerator);
        $this->removeUserIfExists($this->originalUsernameUser . '_updated');
        $this->removeUserIfExists($this->originalUsernameModerator . '_updated');
        parent::tearDown();
        $this->em = null;
    }
}
