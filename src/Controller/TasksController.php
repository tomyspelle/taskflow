<?php

namespace App\Controller;

use App\Repository\TaskRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Task;
use App\Entity\User;
use App\Form\TaskType;
use Knp\Component\Pager\PaginatorInterface;

final class TasksController extends AbstractController
{
    // READ + CREATE :
    // Cette route affiche la liste des tâches de l'utilisateur connecté.
    // Elle contient aussi le formulaire qui permet de créer une nouvelle tâche.
    #[Route('/tasks', name: 'app_task_index')]
    public function index(Request $request, TaskRepository $taskRepository, EntityManagerInterface $em, PaginatorInterface $paginator): Response
    {
        // On récupère l'utilisateur connecté pour lier les tâches à son compte.
        $user = $this->getAuthenticatedUser();

        // On prépare une nouvelle tâche vide pour alimenter le formulaire.
        $task = new Task();
        $task->setIsDone(false);
        $task->setCreatedAt(new \DateTimeImmutable());

        // Symfony crée le formulaire à partir de TaskType et le remplit si la requête est un POST.
        $form = $this->createForm(TaskType::class, $task);
        $form->handleRequest($request);

        // Si le formulaire a été envoyé et que les validations sont OK, on enregistre la tâche.
        if ($form->isSubmitted() && $form->isValid()) {
            // La tâche appartient à l'utilisateur connecté : elle ne sera visible que par lui.
            $task->setOwner($user);

            // persist() prépare l'insertion SQL, flush() exécute vraiment la requête en base.
            $em->persist($task);
            $em->flush();

            $this->addFlash('success', 'Tâche créée avec succès.');

            return $this->redirectToRoute('app_task_index');
        }

        // On récupère le texte tapé dans le formulaire de recherche.
        $q = trim((string) $request->query->get('q', ''));

        // On construit une requête Doctrine, sans l'exécuter tout de suite.
        // KnpPaginator va s'en servir pour récupérer seulement la page demandée.
        $qb = $taskRepository->createQueryBuilder('task')
            ->andWhere('task.owner = :user')
            ->setParameter('user', $user)
            ->orderBy('task.createdAt', 'DESC')
        ;

        // Si une recherche est saisie, on filtre les tâches dont le titre contient ce texte.
        if ($q !== '') {
            $qb->andWhere('LOWER(task.title) LIKE :q')
                ->setParameter('q', '%'.mb_strtolower($q).'%')
            ;
        }

        $pagination = $paginator->paginate(
            $qb,
            $request->query->getInt('page', 1),
            5
        );

        return $this->render('tasks/index.html.twig', [
            'pagination' => $pagination,
            'form' => $form,
            'q' => $q,
        ]);
    }

    // CREATE :
    // Cette méthode crée aussi une tâche, mais elle n'a pas de route actuellement.
    // Dans ton app, la création se fait surtout via index() sur /tasks.
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $user = $this->getAuthenticatedUser();
        $task = new Task();
        $task->setIsDone(false);
        $task->setCreatedAt(new \DateTimeImmutable());
        $form = $this->createForm(TaskType::class, $task);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $task->setOwner($user);

            $em->persist($task);
            $em->flush();
            $this->addFlash('success', 'Tâche créée avec succès.');
            return $this->redirectToRoute('app_task_index');
        }

        return $this->render('tasks/new.html.twig', [
            'form' => $form,
        ]);
    }

    // UPDATE :
    // Cette route marque une tâche comme terminée.
    // Le paramètre Task est injecté automatiquement grâce à l'id dans l'URL.
    #[Route('/tasks/{id}/done', name: 'app_task_done', methods: ['POST'])]
    public function done(Task $task, Request $request, EntityManagerInterface $em): Response
    {
        // On vérifie le token CSRF envoyé par le formulaire avant toute modification.
        if (!$this->isCsrfTokenValid('done'.$task->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide');
        }

        // Sécurité : on vérifie que la tâche appartient bien à l'utilisateur connecté.
        $this->denyAccessUnlessTaskOwner($task);

        // Modification de la tâche, puis flush() pour enregistrer le changement.
        $task->setIsDone(true);
        $em->flush();
        $this->addFlash('success', 'Tâche marquée comme terminée.');
        return $this->redirectToRoute('app_task_index');
    }

    // DELETE :
    // Cette route supprime une tâche.
    // Elle accepte uniquement les requêtes POST pour éviter une suppression par simple visite d'URL.
    #[Route('/tasks/{id}/delete', name: 'app_task_delete', methods: ['POST'])]
    public function delete(Task $task, Request $request, EntityManagerInterface $em): Response
    {
        // On vérifie le token CSRF envoyé par le formulaire avant toute suppression.
        if (!$this->isCsrfTokenValid('delete'.$task->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide');
        }

        // Même protection que pour done() : seul le propriétaire peut supprimer sa tâche.
        $this->denyAccessUnlessTaskOwner($task);

        // remove() prépare la suppression, flush() l'exécute en base.
        $em->remove($task);
        $em->flush();
        $this->addFlash('success', 'Tâche supprimée avec succès.');
        return $this->redirectToRoute('app_task_index');
    }

    // Petit helper privé pour être sûr d'avoir un vrai objet User connecté.
    private function getAuthenticatedUser(): User
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }

    // Petit helper privé pour empêcher un utilisateur d'agir sur les tâches d'un autre.
    private function denyAccessUnlessTaskOwner(Task $task): void
    {
        if ($task->getOwner()?->getId() !== $this->getAuthenticatedUser()->getId()) {
            throw $this->createAccessDeniedException();
        }
    }
}
