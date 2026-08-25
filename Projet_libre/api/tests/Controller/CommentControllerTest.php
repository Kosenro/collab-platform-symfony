<?php

namespace App\Tests;

use App\Entity\User;
use App\Enum\UserRole;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class CommentControllerTest extends WebTestCase
{
    private ?EntityManagerInterface $em = null;

    public function testCommentCrud(): void
    {
        $client = static::createClient();

        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->ensureAdminUserExists();
        $this->removeUserIfExists('commentuser');
        $this->removeUserIfExists('moderatoruser');
        
        $this->createUserWithRole('commentuser', 'testpass', UserRole::ROLE_USER);
        $this->createUserWithRole('moderatoruser', 'modpass', UserRole::ROLE_MODERATEUR);

        $token = $this->getToken($client, 'commentuser', 'testpass');
        $moderatorToken = $this->getToken($client, 'moderatoruser', 'modpass');
        $adminToken = $this->getToken($client, 'admin', 'adminpass');

        // Créer un projet pour commenter
        $client->request('POST', '/project', [], [], [
            'HTTP_Authorization' => 'Bearer ' . $token,
            'CONTENT_TYPE' => 'application/json'
        ], json_encode([
            'title' => 'Comment Project',
            'description' => 'Project for comment testing'
        ]));
        $this->assertResponseStatusCodeSame(201);
        $projectId = json_decode($client->getResponse()->getContent(), true)['id'];

        // Ajouter un commentaire au projet
        $client->request('POST', "/comment", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $token,
            'CONTENT_TYPE' => 'application/json'
        ], json_encode([
            'content' => 'Mon premier commentaire',
            'project_id' => $projectId
        ]));
        $this->assertResponseStatusCodeSame(201);
        $commentId = json_decode($client->getResponse()->getContent(), true)['id'];

        // Désactiver un commentaire en tant qu'utilisateur (propriétaire)
        $client->request('PUT', "/comment/$commentId/disable", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $token
        ]);
        $this->assertResponseStatusCodeSame(200);

        // Réactiver en tant que modérateur
        $client->request('PUT', "/comment/$commentId/enable", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $moderatorToken
        ]);
        $this->assertResponseStatusCodeSame(200);

        // Le modérateur désactive un commentaire d'un autre utilisateur
        $client->request('PUT', "/comment/$commentId/disable", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $moderatorToken
        ]);
        $this->assertResponseStatusCodeSame(200);

        // Le modérateur réactive le commentaire d'un autre utilisateur
        $client->request('PUT', "/comment/$commentId/enable", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $moderatorToken
        ]);
        $this->assertResponseStatusCodeSame(200);

        // Le modérateur ne peut pas supprimer un commentaire qu'il ne possède pas
        $client->request('DELETE', "/comment/$commentId", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $moderatorToken
        ]);
        $this->assertResponseStatusCodeSame(403);

        // L'utilisateur ne peut pas activer un commentaire désactivé par un autre utilisateur
        // Désactive le commentaire par un modérateur
        $client->request('PUT', "/comment/$commentId/disable", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $moderatorToken
        ]);
        $this->assertResponseStatusCodeSame(200);

        // L'utilisateur ne peut pas activer un commentaire désactivé par un autre utilisateur
        $client->request('PUT', "/comment/$commentId/enable", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $token
        ]);
        $this->assertResponseStatusCodeSame(403);

        // Liste des commentaires d’un projet (vérifie pagination + filtre auteur)
        $client->request('GET', "/project/$projectId/comments?author_id=1&limit=5&offset=0", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $adminToken
        ]);
        $this->assertResponseStatusCodeSame(200);
        $json = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('total', $json);
        $this->assertArrayHasKey('items', $json);

        // Supprimer le commentaire
        $client->request('DELETE', "/comment/$commentId", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $adminToken
        ]);
        $this->assertResponseStatusCodeSame(200);

        // Supprimer le projet
        $client->request('DELETE', "/project/$projectId", [], [], [
            'HTTP_Authorization' => 'Bearer ' . $adminToken
        ]);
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
        $this->removeUserIfExists('commentuser');
        $this->removeUserIfExists('moderatoruser');
        parent::tearDown();
        $this->em = null;
    }
}
