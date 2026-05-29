<?php

namespace App\Controller;

use App\Repository\TaskRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Task;
use App\Form\TaskType;

final class TasksController extends AbstractController
{
    #[Route('/tasks', name: 'app_task_index')]
    public function index(Request $request, TaskRepository $taskRepository, EntityManagerInterface $em): Response
    {
        $task = new Task();
        $task->setIsDone(false);
        $task->setCreatedAt(new \DateTimeImmutable());

        $form = $this->createForm(TaskType::class, $task);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($task);
            $em->flush();

            $this->addFlash('success', 'Tâche créée avec succès.');

            return $this->redirectToRoute('app_task_index');
        }

        $tasks = $taskRepository->findBy([], ['createdAt' => 'DESC']);

        return $this->render('tasks/index.html.twig', [
            'tasks' => $tasks,
            'form' => $form,
        ]);
    }

    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $task = new Task();
        $task->setIsDone(false);
        $task->setCreatedAt(new \DateTimeImmutable());
        $form = $this->createForm(TaskType::class, $task);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($task);
            $em->flush();
            $this->addFlash('success', 'Tâche créée avec succès.');
            return $this->redirectToRoute('app_task_index');
        }

        return $this->render('tasks/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/tasks/{id}/done', name: 'app_task_done', methods: ['POST'])]
    public function done(Task $task, EntityManagerInterface $em): Response
    {
        $task->setIsDone(true);
        $em->flush();
        $this->addFlash('success', 'Tâche marquée comme terminée.');
        return $this->redirectToRoute('app_task_index');
    }

    #[Route('/tasks/{id}/delete', name: 'app_task_delete', methods: ['POST'])]
    public function delete(Task $task, EntityManagerInterface $em): Response
    {
        $em->remove($task);
        $em->flush();
        $this->addFlash('success', 'Tâche supprimée avec succès.');
        return $this->redirectToRoute('app_task_index');
    }
}
