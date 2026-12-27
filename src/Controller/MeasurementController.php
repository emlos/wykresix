<?php

namespace App\Controller;

use App\Entity\Measurement;
use App\Entity\Series;
use App\Form\MeasurementType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Goal;

#[IsGranted('ROLE_USER')]
class MeasurementController extends AbstractController
{
    #[Route('/measurements/new', name: 'app_measurement_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        $userSeries = $entityManager->getRepository(Series::class)->findBy(['user' => $user]);

        if (count($userSeries) === 0) {
            $this->addFlash('warning', 'Najpierw utwórz serię pomiarów, aby dodać pierwszy pomiar.');

            return $this->redirectToRoute('app_series_new');
        }

        $measurement = new Measurement();

        $seriesId = $request->query->getInt('series');
        if ($seriesId > 0) {
            $preselectedSeries = $entityManager->getRepository(Series::class)->find($seriesId);
            if ($preselectedSeries instanceof Series && $preselectedSeries->getUser() === $user) {
                $measurement->setSeries($preselectedSeries);
            }
        }

        $form = $this->createForm(MeasurementType::class, $measurement, [
            'user' => $user,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($measurement->getSeries()?->getUser() !== $user) {
                throw $this->createAccessDeniedException('Nie masz dostępu do wybranej serii.');
            }

            $measurement->setUser($user);

            $entityManager->persist($measurement);
            $entityManager->flush();

            $this->addFlash('success', 'Nowy pomiar został dodany!');

            $goal = $entityManager->getRepository(Goal::class)->findOneBy(['series' => $measurement->getSeries()]);
            if ($goal !== null && $measurement->getValue() >= $goal->getTargetValue()) {
                $this->addFlash('goal_achieved', 'Gratulacje! Osiągnięto cel dla tej serii!');
            }

            return $this->redirectToRoute('app_series_show', [
                'id' => $measurement->getSeries()->getId(),
            ]);
        }

        return $this->render('measurement/new.html.twig', [
            'form' => $form,
            'preselectedSeries' => $measurement->getSeries(),
        ]);
    }

    #[Route('/measurements/{id}/edit', name: 'app_measurement_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Measurement $measurement, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();

        if ($measurement->getUser() !== $user) {
            throw $this->createAccessDeniedException('Nie masz dostępu do tego pomiaru.');
        }

        $originalSeries = $measurement->getSeries();

        $form = $this->createForm(MeasurementType::class, $measurement, [
            'user' => $user,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($measurement->getSeries()?->getUser() !== $user) {
                throw $this->createAccessDeniedException('Nie masz dostępu do wybranej serii.');
            }

            $entityManager->flush();

            $this->addFlash('success', 'Pomiar został zaktualizowany!');

            $goal = $entityManager->getRepository(Goal::class)->findOneBy(['series' => $measurement->getSeries()]);
            if ($goal !== null && $measurement->getValue() >= $goal->getTargetValue()) {
                $this->addFlash('goal_achieved', 'Gratulacje! Osiągnięto cel dla tej serii!');
            }

            return $this->redirectToRoute('app_series_show', [
                'id' => $measurement->getSeries()->getId(),
            ]);
        }

        return $this->render('measurement/edit.html.twig', [
            'form' => $form,
            'measurement' => $measurement,
            'series' => $originalSeries,
        ]);
    }

    #[Route('/measurements/{id}/delete', name: 'app_measurement_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Measurement $measurement, EntityManagerInterface $entityManager): Response
    {
        if ($measurement->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Nie masz dostępu do tego pomiaru.');
        }

        $seriesId = $measurement->getSeries()->getId();

        if ($this->isCsrfTokenValid('delete_measurement_' . $measurement->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($measurement);
            $entityManager->flush();

            $this->addFlash('success', 'Pomiar został usunięty.');
        }

        return $this->redirectToRoute('app_series_show', [
            'id' => $seriesId,
        ]);
    }
}
