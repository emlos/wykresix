<?php

namespace App\Controller;

use App\Entity\Goal;
use App\Entity\Milestone;
use App\Form\MilestoneType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class MilestoneController extends AbstractController
{
    #[Route('/goal/{id}/milestones/new', name: 'app_milestone_new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function new(Goal $goal, Request $request, EntityManagerInterface $entityManager): Response
    {
        $series = $goal->getSeries();

        if ($series->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Nie masz dostępu do tego celu.');
        }

        $milestone = new Milestone();
        $milestone->setGoal($goal);

        $form = $this->createForm(MilestoneType::class, $milestone);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($milestone);
            $entityManager->flush();

            $this->addFlash('success', 'Kamień milowy został dodany!');

            return $this->redirectToRoute('app_series_show', ['id' => $series->getId()]);
        }

        return $this->render('milestone/new.html.twig', [
            'series' => $series,
            'goal' => $goal,
            'form' => $form,
        ]);
    }
}