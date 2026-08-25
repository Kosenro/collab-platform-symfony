<?php

namespace App\Controller;

use App\Entity\Project;
use App\DTO\ProjectDTO;
use App\Entity\User;
use App\Entity\Comment;
use App\DTO\CommentDTO;
use App\Repository\CommentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/project', name: 'project_')]
class ProjectController extends AbstractController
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
            $projects = $this->em->getRepository(Project::class)->findAll();
        } else {
            $projects = $this->em->getRepository(Project::class)->findBy(['isDisabled' => false]);
        }

        $dtoList = array_map(fn(Project $p) => new ProjectDTO($p), $projects);

        return $this->json($dtoList, Response::HTTP_OK, [], ['groups' => 'project:read']);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(?Project $project): JsonResponse
    {
        if (!$project) {
            return $this->json(['success' => false, 'error' => 'Project not found'], Response::HTTP_NOT_FOUND);
        }

        return $this->json(new ProjectDTO($project), Response::HTTP_OK, [], ['groups' => 'project:read']);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json(['success' => false, 'error' => 'Authentication required'], Response::HTTP_UNAUTHORIZED);
        }

        $project = new Project();
        $project->setOwner($user)
                ->setTitle($data['title'] ?? '')
                ->setDescription($data['description'] ?? '')
                ->setRepoLink($data['repoLink'] ?? null)
                ->setDueDate(isset($data['dueDate']) ? new \DateTime($data['dueDate']) : null)
                ->setTechnologies($data['technologies'] ?? []);

        $this->em->persist($project);
        $this->em->flush();

        return $this->json(new ProjectDTO($project), Response::HTTP_CREATED, [], ['groups' => 'project:read']);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT'])]
    public function update(Request $request, ?Project $project): JsonResponse
    {
        if (!$project) {
            return $this->json(['success' => false, 'error' => 'Project not found'], Response::HTTP_NOT_FOUND);
        }

        $currentUser = $this->getUser();
        $isOwner = $project->getOwner()->getId() === $currentUser->getId();
        $isAdmin = $currentUser->getRole()->value === 'ROLE_ADMIN';

        if (!$isOwner && !$isAdmin) {
            return $this->json(['success' => false, 'error' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        $data = json_decode($request->getContent(), true);

        if (isset($data['title'])) {
            $project->setTitle($data['title']);
        }

        if (isset($data['description'])) {
            $project->setDescription($data['description']);
        }

        if (isset($data['repoLink'])) {
            $project->setRepoLink($data['repoLink']);
        }

        if (isset($data['dueDate'])) {
            $project->setDueDate(new \DateTime($data['dueDate']));
        }

        if (isset($data['technologies'])) {
            $project->setTechnologies($data['technologies']);
        }

        if ($isAdmin && isset($data['isDisabled'])) {
            $project->setIsDisabled((bool)$data['isDisabled']);
        }

        $this->em->flush();

        return $this->json(new ProjectDTO($project), Response::HTTP_OK, [], ['groups' => 'project:read']);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(?Project $project): JsonResponse
    {
        if (!$project) {
            return $this->json(['success' => false, 'error' => 'Project not found'], Response::HTTP_NOT_FOUND);
        }

        $currentUser = $this->getUser();
        $isOwner = $project->getOwner()->getId() === $currentUser->getId();
        $isAdmin = $currentUser->getRole()->value === 'ROLE_ADMIN';

        if (!$isOwner && !$isAdmin) {
            return $this->json(['success' => false, 'error' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        $this->em->remove($project);
        $this->em->flush();

        return $this->json(['success' => true], Response::HTTP_OK);
    }

    #[Route('/{id}/add-contributor', name: 'add_contributor', methods: ['POST'])]
    public function addContributor(Request $request, ?Project $project): JsonResponse
    {
        if (!$project) {
            return $this->json(['success' => false, 'error' => 'Project not found'], Response::HTTP_NOT_FOUND);
        }

        $currentUser = $this->getUser();
        if (!$currentUser instanceof User) {
            return $this->json(['success' => false, 'error' => 'Authentication required'], Response::HTTP_UNAUTHORIZED);
        }

        $isAdmin = $currentUser->getRole()->value === 'ROLE_ADMIN';
        $targetUser = $currentUser;

        $queryUserId = $request->query->get('user_id');

        if ($isAdmin && $queryUserId) {
            $targetUser = $this->em->getRepository(User::class)->find($queryUserId);
            if (!$targetUser) {
                return $this->json(['success' => false, 'error' => 'Target user not found'], Response::HTTP_NOT_FOUND);
            }
        }

        $project->addContributor($targetUser);
        $this->em->flush();

        return $this->json(['success' => true, 'message' => 'User added as contributor'], Response::HTTP_OK);
    }

    #[Route('/{id}/remove-contributor', name: 'remove_contributor', methods: ['POST'])]
    public function removeContributor(Request $request, ?Project $project): JsonResponse
    {
        if (!$project) {
            return $this->json(['success' => false, 'error' => 'Project not found'], Response::HTTP_NOT_FOUND);
        }

        $currentUser = $this->getUser();
        if (!$currentUser instanceof User) {
            return $this->json(['success' => false, 'error' => 'Authentication required'], Response::HTTP_UNAUTHORIZED);
        }

        $isAdmin = $currentUser->getRole()->value === 'ROLE_ADMIN';
        $targetUser = $currentUser;

        $queryUserId = $request->query->get('user_id');

        if ($isAdmin && $queryUserId) {
            $targetUser = $this->em->getRepository(User::class)->find($queryUserId);
            if (!$targetUser) {
                return $this->json(['success' => false, 'error' => 'Target user not found'], Response::HTTP_NOT_FOUND);
            }
        }

        $project->removeContributor($targetUser);
        $this->em->flush();

        return $this->json(['success' => true, 'message' => 'User removed from contributors'], Response::HTTP_OK);
    }

    #[Route('/{id}/disable', name: 'disable', methods: ['PUT'])]
    public function disable(?Project $project): JsonResponse
    {
        if (!$project) {
            return $this->json(['success' => false, 'error' => 'Project not found'], Response::HTTP_NOT_FOUND);
        }

        $currentUser = $this->getUser();
        $role = $currentUser->getRole()->value;
        $isOwner = $project->getOwner()->getId() === $currentUser->getId();
        $canModerate = in_array($role, ['ROLE_ADMIN', 'ROLE_MODERATEUR']);

        if (!$isOwner && !$canModerate) {
            return $this->json(['success' => false, 'error' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        $project->setIsDisabledBy($this->getUser());
        $project->setIsDisabled(true);
        $this->em->flush();

        return $this->json(['success' => true, 'message' => 'Project disabled'], Response::HTTP_OK);
    }

    #[Route('/{id}/enable', name: 'enable', methods: ['PUT'])]
    public function enable(?Project $project): JsonResponse
    {
        if (!$project) {
            return $this->json(['success' => false, 'error' => 'Project not found'], Response::HTTP_NOT_FOUND);
        }

        $currentUser = $this->getUser();
        $role = $currentUser->getRole()->value;
        $isOwner = $project->getOwner()->getId() === $currentUser->getId();
        $canModerate = in_array($role, ['ROLE_ADMIN', 'ROLE_MODERATEUR']);
        $isDisabler = $project->getIsDisabledBy()?->getId() === $currentUser->getId();

        if (!$canModerate && !$isDisabler) {
            return $this->json(['success' => false, 'error' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        $project->setIsDisabled(false);
        $project->setIsDisabledBy(null);
        $this->em->flush();

        return $this->json(['success' => true, 'message' => 'Project enabled'], Response::HTTP_OK);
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

        $projects = $this->em->getRepository(Project::class)->findByOwnerWithFilter($user, $isOwner || $canModerate);

        $dtoList = array_map(fn(Project $p) => new ProjectDTO($p), $projects);

        return $this->json($dtoList, Response::HTTP_OK, [], ['groups' => 'project:read']);
    }

    #[Route('/{id}/comments', name: 'comments', methods: ['GET'])]
    public function comments(Request $request, ?Project $project): JsonResponse
    {
        if (!$project) {
            return $this->json(['success' => false, 'error' => 'Project not found'], Response::HTTP_NOT_FOUND);
        }

        $currentUser = $this->getUser();
        $canModerate = in_array($currentUser?->getRole()->value ?? null, ['ROLE_ADMIN', 'ROLE_MODERATEUR']);

        $authorId = $request->query->getInt('author_id');
        $limit = $request->query->getInt('limit', 10);
        $offset = $request->query->getInt('offset', 0);

        $comments = $this->commentRepository->getByProjectWithFilters(
            $project,
            $canModerate,
            $authorId ?: null,
            $limit,
            $offset
        );

        $total = $this->commentRepository->countByProjectWithFilters(
            $project,
            $canModerate,
            $authorId ?: null
        );

        $dtoList = array_map(fn(Comment $c) => new CommentDTO($c), $comments);

        return $this->json([
            'total' => $total,
            'items' => $dtoList,
        ], Response::HTTP_OK, [], ['groups' => 'comment:read']);
    }
}
