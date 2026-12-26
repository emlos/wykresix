<?php

namespace App\Controller;

use App\Entity\Goal;
use App\Entity\Series;
use App\Form\GoalType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class GoalController extends AbstractController
{
    #[Route('/series/{id}/goal/new', name: 'app_goal_new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function new(Series $series, Request $request, EntityManagerInterface $entityManager): Response
    {
        if ($series->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Nie masz dostępu do tej serii.');
        }

        $existingGoal = $entityManager->getRepository(Goal::class)->findOneBy(['series' => $series]);
        if ($existingGoal !== null) {
            $this->addFlash('warning', 'Ta seria ma już ustawiony cel.');
            return $this->redirectToRoute('app_series_show', ['id' => $series->getId()]);
        }

        $goal = new Goal();
        $goal->setSeries($series);

        $form = $this->createForm(GoalType::class, $goal);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($goal);
            $entityManager->flush();

            $this->addFlash('success', 'Cel został dodany do serii!');

            return $this->redirectToRoute('app_series_show', ['id' => $series->getId()]);
        }

        return $this->render('goal/new.html.twig', [
            'series' => $series,
            'form' => $form,
        ]);
    }
}
