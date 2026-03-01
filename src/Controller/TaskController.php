<?php

namespace App\Controller;

use App\Entity\Task;
use App\Repository\TaskRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/tasks')]
class TaskController extends AbstractController
{
    #[Route('', methods: ['GET'])]
    public function index(TaskRepository $taskRepository): JsonResponse
    {
        $user = $this->getUser();

        $tasks = $taskRepository->findBy(['user' => $user]);

        return $this->json($tasks, 200, [], ['groups' => 'task:read']);
    }

    #[Route('', methods: ['POST'])]
public function create(
    Request $request,
    EntityManagerInterface $em,
    \App\Repository\CategoryRepository $categoryRepository
): JsonResponse {
    $user = $this->getUser();
    $data = json_decode($request->getContent(), true);

    $task = new Task();
    $task->setTitle($data['title'] ?? '');
    $task->setDescription($data['description'] ?? null);

    if (!empty($data['dueDate'])) {
        $task->setDueDate(new \DateTimeImmutable($data['dueDate']));
    }

    if (!empty($data['categoryId'])) {
        $category = $categoryRepository->find($data['categoryId']);

        if ($category && $category->getUser() === $user) {
            $task->setCategory($category);
        }
    }

    $task->setUser($user);

    $em->persist($task);
    $em->flush();

    return $this->json($task, 201, [], ['groups' => 'task:read']);
}

    #[Route('/{id}', methods: ['PUT'])]
public function update(
    $id,
    Request $request,
    TaskRepository $taskRepository,
    EntityManagerInterface $em
): JsonResponse {
    $user = $this->getUser();

    $task = $taskRepository->find($id);

    if (!$task || $task->getUser() !== $user) {
        return $this->json(['error' => 'Not found'], 404);
    }

    $data = json_decode($request->getContent(), true);

    if (isset($data['title'])) {
        $task->setTitle($data['title']);
    }

    if (isset($data['description'])) {
        $task->setDescription($data['description']);
    }

    if (isset($data['status'])) {
        $task->setStatus($data['status']);
    }

    if (!empty($data['dueDate'])) {
        $task->setDueDate(new \DateTimeImmutable($data['dueDate']));
    }

    $em->flush();

    return $this->json($task, 200, [], ['groups' => 'task:read']);
}
#[Route('/{id}', methods: ['DELETE'])]
public function delete(
    $id,
    TaskRepository $taskRepository,
    EntityManagerInterface $em
): JsonResponse {
    $user = $this->getUser();

    $task = $taskRepository->find($id);

    if (!$task || $task->getUser() !== $user) {
        return $this->json(['error' => 'Not found'], 404);
    }

    $em->remove($task);
    $em->flush();

    return $this->json(['message' => 'Task deleted'], 200);
}
}