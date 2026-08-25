<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;

final class DefaultController extends AbstractController
{
    #[Route('/testSuccess', name: 'test_success')]
    public function testSuccess(): Response
    {
        return new Response('success', Response::HTTP_OK);
    }

    #[Route('/testNotFound', name: 'test_not_found')]
    public function testNotFound(): Response
    {
        return new Response('not found', Response::HTTP_NOT_FOUND);
    }

    #[Route('/testError', name: 'test_error')]
    public function testError(): Response
    {
        return new Response('error', Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}
