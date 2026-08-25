<?php

namespace App\Tests;

use App\Entity\User;
use App\Enum\UserRole;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ProjectControllerTest extends WebTestCase
{
    private ?EntityManagerInterface $em = null;
    private string $userUsername = 'projectuser';
    private string $moderatorUsername = 'projectmoderator';

    public function testProjectCrudPermissions(): void
    {
        $client = static::createClient();

        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->ensureAdminUserExists();
        $this->removeUserIfExists($this->userUsername);
        $this->removeUserIfExists($this->moderatorUsername);
        
        $this->createUserWithRole($this->userUsername, 'userpass', UserRole::ROLE_USER);
        $this->createUserWithRole($this->moderatorUsername, 'modpass', UserRole::ROLE_MODERATEUR);

        $userToken = $this->getToken($client, $this->userUsername, 'userpass');
        $modToken = $this->getToken($client, $this->moderatorUsername, 'modpass');
        $adminToken = $this->getToken($client, 'admin', 'adminpass');

        // User creates a project
        $client->request('POST', '/project', [], [], [
            'HTTP_Authorization' => 'Bearer ' . $userToken,
            'CONTENT_TYPE' => 'application/json'
        ], json_encode(['title' => 'My Project', 'description' => 'Some desc']));
        $this->assertResponseStatusCodeSame(201);
        $projectId = json_decode($client->getResponse()->getContent(), true)['id'];

        // User disables their own project
        $client->request('PUT', "/project/$projectId/disable", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $userToken
        ]);
        $this->assertResponseStatusCodeSame(200);

        // User can enable the project
        $client->request('PUT', "/project/$projectId/enable", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $userToken
        ]);
        $this->assertResponseStatusCodeSame(200);

        // Moderator enables the project
        $client->request('PUT', "/project/$projectId/enable", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $modToken
        ]);
        $this->assertResponseStatusCodeSame(200);

        // Moderator disables the project again
        $client->request('PUT', "/project/$projectId/disable", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $modToken
        ]);
        $this->assertResponseStatusCodeSame(200);

        // Another user (unauthorized) tries to disable the project
        $this->createUserWithRole('unauthorizeduser', 'pass', UserRole::ROLE_USER);
        $unauthToken = $this->getToken($client, 'unauthorizeduser', 'pass');
        $client->request('PUT', "/project/$projectId/disable", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $unauthToken
        ]);
        $this->assertResponseStatusCodeSame(403);

        // Moderator tries to delete the project (not allowed)
        $client->request('DELETE', "/project/$projectId", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $modToken
        ]);
        $this->assertResponseStatusCodeSame(403);

        // Admin deletes the project
        $client->request('DELETE', "/project/$projectId", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $adminToken
        ]);
        $this->assertResponseStatusCodeSame(200);

        // Visibility tests
        // User recreates a project
        $client->request('POST', '/project', [], [], [
            'HTTP_Authorization' => 'Bearer ' . $userToken,
            'CONTENT_TYPE' => 'application/json'
        ], json_encode(['title' => 'Hidden Project', 'description' => 'To hide']));
        $this->assertResponseStatusCodeSame(201);
        $hiddenId = json_decode($client->getResponse()->getContent(), true)['id'];

        // Disable it
        $client->request('PUT', "/project/$hiddenId/disable", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $userToken
        ]);
        $this->assertResponseStatusCodeSame(200);

        // Moderator should see it
        $client->request('GET', '/project', [], [], [
            'HTTP_Authorization' => 'Bearer ' . $modToken
        ]);
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertTrue(array_filter($response, fn($p) => $p['id'] === $hiddenId) !== []);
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
        $admin->setPassword($hasher->hashPassword($admin, 'adminpass'));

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
        if ($this->em->getRepository(User::class)->findOneBy(['username' => $username])) return;

        $user = new User();
        $user->setUsername($username);
        $user->setRole($role);

        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        $user->setPassword($hasher->hashPassword($user, $password));

        $this->em->persist($user);
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        $this->removeUserIfExists($this->userUsername);
        $this->removeUserIfExists($this->moderatorUsername);
        $this->removeUserIfExists('unauthorizeduser');
        parent::tearDown();
        $this->em = null;
    }
}
