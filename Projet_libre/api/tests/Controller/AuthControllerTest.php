<?php

namespace App\Tests;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AuthControllerTest extends WebTestCase
{
    private ?EntityManagerInterface $em = null;

    public function testRegisterAuthenticateMe(): void
    {
        $client = static::createClient();

        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->removeUserIfExists('authuser');

        // Register
        $client->request('POST', '/register', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'username' => 'authuser',
            'password' => 'authpass'
        ]));
        $this->assertResponseStatusCodeSame(201);

        // Duplicate register
        $client->request('POST', '/register', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'username' => 'authuser',
            'password' => 'authpass'
        ]));
        $this->assertResponseStatusCodeSame(409);

        // Authenticate
        $client->request('POST', '/authenticate', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'username' => 'authuser',
            'password' => 'authpass'
        ]));
        $this->assertResponseStatusCodeSame(200);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('token', $data);

        $token = $data['token'];

        // /me endpoint
        $client->request('GET', '/me', [], [], [
            'HTTP_Authorization' => 'Bearer '.$token
        ]);
        $this->assertResponseStatusCodeSame(200);
        $json = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals('authuser', $json['username']);
    }

    private function removeUserIfExists(string $username): void
    {
        $user = $this->em->getRepository(User::class)->findOneBy(['username' => $username]);
        if ($user) {
            $this->em->remove($user);
            $this->em->flush();
        }
    }

    protected function tearDown(): void
    {
        $this->removeUserIfExists('authuser');
        parent::tearDown();
        $this->em = null;
    }
}
