<?php

namespace App\Controller;

use App\Entity\Series;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class ChartController extends AbstractController
{
    #[Route('/wykresy', name: 'app_charts', methods: ['GET'])]
    public function index(Request $request, EntityManagerInterface $entityManager): Response
    {
        $seriesList = $entityManager->getRepository(Series::class)->findBy([
            'user' => $this->getUser(),
        ]);

        // Pojedyncza seria
        $selectedSeries = null;
        $selectedId = $request->query->getInt('series');

        if ($selectedId > 0) {
            foreach ($seriesList as $series) {
                if ($series->getId() === $selectedId) {
                    $selectedSeries = $series;
                    break;
                }
            }
        }

        if ($selectedSeries === null && count($seriesList) > 0) {
            $selectedSeries = $seriesList[0];
        }

        $labels = [];
        $values = [];
        $stats = null;

        if ($selectedSeries !== null) {
            $measurements = array_reverse($selectedSeries->getMeasurements()->toArray());

            foreach ($measurements as $measurement) {
                $labels[] = $measurement->getMeasuredAt()?->format('d.m.Y H:i') ?? '';
                $values[] = $measurement->getValue();
            }
        }

        if (count($values) > 0) {
            $stats = [
                'avg' => round(array_sum($values) / count($values), 2),
                'min' => min($values),
                'max' => max($values),
            ];
        }

        // Porównanie kilku serii
        $compareIds = array_map('intval', $request->query->all('compare'));
        $comparedSeries = [];
        $timestampLabels = [];
        $seriesMaps = [];

        foreach ($seriesList as $series) {
            if (in_array($series->getId(), $compareIds, true)) {
                $comparedSeries[] = $series;
                $measurements = array_reverse($series->getMeasurements()->toArray());
                $valueMap = [];

                foreach ($measurements as $measurement) {
                    $measuredAt = $measurement->getMeasuredAt();
                    if ($measuredAt !== null) {
                        $ts = $measuredAt->getTimestamp();
                        $timestampLabels[$ts] = $measuredAt->format('d.m.Y H:i');
                        $valueMap[$ts] = $measurement->getValue();
                    }
                }

                $seriesMaps[$series->getId()] = $valueMap;
            }
        }

        ksort($timestampLabels);
        $compareLabels = array_values($timestampLabels);
        $compareDatasets = [];

        foreach ($comparedSeries as $series) {
            $valueMap = $seriesMaps[$series->getId()] ?? [];

            if (count($valueMap) > 0) {
                $alignedValues = [];
                foreach (array_keys($timestampLabels) as $ts) {
                    $alignedValues[] = $valueMap[$ts] ?? null;
                }

                $compareDatasets[] = [
                    'label' => sprintf('%s [%s]', $series->getName() ?: 'Seria bez nazwy', $series->getUnit()),
                    'unit' => $series->getUnit(),
                    'data' => $alignedValues,
                ];
            }
        }

        return $this->render('chart/index.html.twig', [
            'seriesList' => $seriesList,
            'selectedSeries' => $selectedSeries,
            'labels' => $labels,
            'values' => $values,
            'stats' => $stats,
            'compareIds' => $compareIds,
            'comparedSeries' => $comparedSeries,
            'compareLabels' => $compareLabels,
            'compareDatasets' => $compareDatasets,
        ]);
    }
}