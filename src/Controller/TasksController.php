<?php

namespace App\Controller;

use App\Repository\TaskRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class TasksController extends AbstractController
{
    #[Route('/tasks', name: 'app_task_index')]
    public function index(TaskRepository $taskRepository): Response
    {
        $tasks = $taskRepository->findBy([], ['createdAt' => 'DESC']);

        return $this->render('tasks/index.html.twig', [
            'tasks' => $tasks,
        ]);
    }
}