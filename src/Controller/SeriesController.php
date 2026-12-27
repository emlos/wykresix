<?php

namespace App\Controller;

use App\Entity\Series;
use App\Form\SeriesType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Entity\Goal;

#[IsGranted('ROLE_USER')]
class SeriesController extends AbstractController
{
    #[Route('/series', name: 'app_series_index', methods: ['GET'])]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $seriesList = $entityManager->getRepository(Series::class)->findBy([
            'user' => $this->getUser(),
        ]);

        return $this->render('series/index.html.twig', [
            'seriesList' => $seriesList,
        ]);
    }

    #[Route('/series/new', name: 'app_series_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $series = new Series();
        $form = $this->createForm(SeriesType::class, $series);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $series->setUser($this->getUser());

            $entityManager->persist($series);

            $goalTargetValue = $form->get('goalTargetValue')->getData();
            if ($goalTargetValue !== null) {
                $goal = new Goal();
                $goal->setSeries($series);
                $goal->setTargetValue((float) $goalTargetValue);
                $goal->setTargetDate($form->get('goalTargetDate')->getData());
                $entityManager->persist($goal);
            }

            $entityManager->flush();

            $this->addFlash('success', 'Nowa seria została utworzona!');

            return $this->redirectToRoute('app_series_index');
        }

        return $this->render('series/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/series/{id}', name: 'app_series_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Series $series, EntityManagerInterface $entityManager): Response
    {
        if ($series->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Nie masz dostępu do tej serii.');
        }
        $goal = $entityManager->getRepository(Goal::class)->findOneBy(['series' => $series]);

        return $this->render('series/show.html.twig', [
            'series' => $series,
            'goal'=> $goal,
        ]);
    }

    #[Route('/series/{id}/delete', name: 'app_series_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Series $series, EntityManagerInterface $entityManager): Response
    {
        if ($series->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Nie masz dostępu do tej serii.');
        }

        if ($this->isCsrfTokenValid('delete' . $series->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($series);
            $entityManager->flush();

            $this->addFlash('success', 'Seria została usunięta.');
        }

        return $this->redirectToRoute('app_series_index');
    }

    #[Route('/series/{id}/edit', name: 'app_series_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Series $series, EntityManagerInterface $entityManager): Response
    {
        if ($series->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Nie masz dostępu do tej serii.');
        }
        $goal = $entityManager->getRepository(Goal::class)->findOneBy(['series' => $series]);

        $form = $this->createForm(SeriesType::class, $series);

        if ($goal !== null && !$request->isMethod('POST')) {
            $form->get('goalTargetValue')->setData($goal->getTargetValue());
            $form->get('goalTargetDate')->setData($goal->getTargetDate());
        }

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $goalTargetValue = $form->get('goalTargetValue')->getData();
            $goalTargetDate = $form->get('goalTargetDate')->getData();

            if ($goalTargetValue !== null) {
                if ($goal === null) {
                    $goal = new Goal();
                    $goal->setSeries($series);
                    $entityManager->persist($goal);
                }
                $goal->setTargetValue((float) $goalTargetValue);
                $goal->setTargetDate($goalTargetDate);
            }

            $entityManager->flush();

            $this->addFlash('success', 'Seria została zaktualizowana!');

            return $this->redirectToRoute('app_series_show', ['id' => $series->getId()]);
        }

        return $this->render('series/edit.html.twig', [
            'series' => $series,
            'goal'=> $goal,
            'form' => $form,
        ]);
    }

    //eksport csv nr 46
    #[Route('/series/{id}/export', name: 'app_series_export', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function export(Series $series): StreamedResponse
    {
        if ($series->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Nie masz dostępu do tej serii.');
        }

        $filename = sprintf('seria-%d.csv', $series->getId());

        $response = new StreamedResponse(function () use ($series): void {
            $handle = fopen('php://output', 'w');

            // BOM UTF-8 dla polskich znaków
            fwrite($handle, "\xEF\xBB\xBF");

            // naglowki csv
            fputcsv($handle, ['ID serii', 'Nazwa serii', 'Jednostka', 'Data pomiaru', 'Wartość'], ';');

            $measurements = array_reverse($series->getMeasurements()->toArray());

            if (count($measurements) === 0) {
                fputcsv($handle, [
                    $series->getId(),
                    $series->getName() ?? '',
                    $series->getUnit() ?? '',
                    '',
                    '',
                ], ';');
            } else {
                foreach ($measurements as $measurement) {
                    fputcsv($handle, [
                        $series->getId(),
                        $series->getName() ?? '',
                        $series->getUnit() ?? '',
                        $measurement->getMeasuredAt()?->format('Y-m-d H:i:s') ?? '',
                        $measurement->getValue() ?? '',
                    ], ';');
                }
            }

            fclose($handle);
        });

        $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        $response->headers->set('Content-Disposition', sprintf('attachment; filename="%s"', $filename));

        return $response;
    }
}
