<?php

namespace App\Controller;

use App\DTO\CommentDTO;
use App\Entity\Comment;
use App\Entity\Project;
use App\Entity\User;
use App\Repository\CommentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/comment', name: 'comment_')]
class CommentController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private CommentRepository $commentRepository
    ) {}

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $currentUser = $this->getUser();
        $role = $currentUser?->getRole()->value ?? null;

        if (in_array($role, ['ROLE_ADMIN', 'ROLE_MODERATEUR'])) {
            $comments = $this->commentRepository->findAll();
        } else {
            $comments = $this->commentRepository->findAllEnabled();
        }

        $dtoList = array_map(fn(Comment $comment) => new CommentDTO($comment), $comments);

        return $this->json($dtoList, Response::HTTP_OK, [], ['groups' => 'comment:read']);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(?Comment $comment): JsonResponse
    {
        if (!$comment) {
            return $this->json(['success' => false, 'error' => 'Comment not found'], Response::HTTP_NOT_FOUND);
        }

        return $this->json(new CommentDTO($comment), Response::HTTP_OK, [], ['groups' => 'comment:read']);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json(['success' => false, 'error' => 'Authentication required'], Response::HTTP_UNAUTHORIZED);
        }

        $comment = new Comment();
        $comment->setAuthor($user)
                ->setContent($data['content'] ?? '');

        if (isset($data['projectId'])) {
            $project = $this->em->getRepository(Project::class)->find($data['projectId']);
            if ($project) {
                $comment->setProject($project);
            }
        }

        if (isset($data['parentCommentId'])) {
            $parent = $this->commentRepository->find($data['parentCommentId']);
            if ($parent) {
                $comment->setParentComment($parent);
            }
        }

        $this->em->persist($comment);
        $this->em->flush();

        return $this->json(new CommentDTO($comment), Response::HTTP_CREATED, [], ['groups' => 'comment:read']);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT'])]
    public function update(Request $request, ?Comment $comment): JsonResponse
    {
        if (!$comment) {
            return $this->json(['success' => false, 'error' => 'Comment not found'], Response::HTTP_NOT_FOUND);
        }

        $currentUser = $this->getUser();
        $isOwner = $comment->getAuthor()->getId() === $currentUser->getId();
        $isAdmin = $currentUser->getRole()->value === 'ROLE_ADMIN';
        $isModerator = $currentUser->getRole()->value === 'ROLE_MODERATEUR';

        $data = json_decode($request->getContent(), true);

        if (!$isOwner && !$isAdmin && !$isModerator) {
            return $this->json(['success' => false, 'error' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        if ($isOwner && isset($data['content'])) {
            $comment->setContent($data['content']);
        }

        if (($isAdmin || $isModerator) && isset($data['isDisabled'])) {
            $comment->setIsDisabled((bool)$data['isDisabled']);
        }

        $this->em->flush();

        return $this->json(new CommentDTO($comment), Response::HTTP_OK, [], ['groups' => 'comment:read']);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(?Comment $comment): JsonResponse
    {
        if (!$comment) {
            return $this->json(['success' => false, 'error' => 'Comment not found'], Response::HTTP_NOT_FOUND);
        }

        $currentUser = $this->getUser();
        $isOwner = $comment->getAuthor()->getId() === $currentUser->getId();
        $isAdmin = $currentUser->getRole()->value === 'ROLE_ADMIN';

        if (!$isOwner && !$isAdmin) {
            return $this->json(['success' => false, 'error' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        $this->em->remove($comment);
        $this->em->flush();

        return $this->json(['success' => true], Response::HTTP_OK);
    }

    #[Route('/{id}/disable', name: 'disable', methods: ['PUT'])]
    public function disable(?Comment $comment): JsonResponse
    {
        if (!$comment) {
            return $this->json(['success' => false, 'error' => 'Comment not found'], Response::HTTP_NOT_FOUND);
        }

        $currentUser = $this->getUser();
        $isOwner = $comment->getAuthor()->getId() === $currentUser->getId();
        $canModerate = in_array($currentUser->getRole()->value, ['ROLE_ADMIN', 'ROLE_MODERATEUR']);

        if (!$isOwner && !$canModerate) {
            return $this->json(['success' => false, 'error' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        $comment->setIsDisabledBy($this->getUser());
        $comment->setIsDisabled(true);
        $this->em->flush();

        return $this->json(['success' => true, 'message' => 'Comment disabled'], Response::HTTP_OK);
    }

    #[Route('/{id}/enable', name: 'enable', methods: ['PUT'])]
    public function enable(?Comment $comment): JsonResponse
    {
        if (!$comment) {
            return $this->json(['success' => false, 'error' => 'Comment not found'], Response::HTTP_NOT_FOUND);
        }

        $currentUser = $this->getUser();
        $isOwner = $comment->getAuthor()->getId() === $currentUser->getId();
        $canModerate = in_array($currentUser->getRole()->value, ['ROLE_ADMIN', 'ROLE_MODERATEUR']);
        $isDisabler = $comment->getIsDisabledBy()?->getId() === $currentUser->getId();

        if (!$canModerate && !$isDisabler) {
            return $this->json(['success' => false, 'error' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        $comment->setIsDisabled(false);
        $comment->setIsDisabledBy(null);
        $this->em->flush();

        return $this->json(['success' => true, 'message' => 'Comment enabled'], Response::HTTP_OK);
    }

    #[Route('/user/{id}', name: 'list_by_user', methods: ['GET'])]
    public function listByUser(?User $user): JsonResponse
    {
        if (!$user) {
            return $this->json(['success' => false, 'error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }

        $currentUser = $this->getUser();
        $isOwner = $currentUser && $currentUser->getId() === $user->getId();
        $canModerate = in_array($currentUser?->getRole()->value ?? null, ['ROLE_ADMIN', 'ROLE_MODERATEUR']);

        $comments = $this->commentRepository->getByAuthorWithFilter($user, $isOwner || $canModerate);

        $dtoList = array_map(fn(Comment $c) => new CommentDTO($c), $comments);

        return $this->json($dtoList, Response::HTTP_OK, [], ['groups' => 'comment:read']);
    }
}
