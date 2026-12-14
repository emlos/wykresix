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

        //pojedyncza seria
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

        //tab na pomiary z bazy
        $labels = [];
        $values = [];
        $stats = null;

        if (count($values) > 0) {
            $stats = [
                'avg' => round(array_sum($values) / count($values), 2),
                'min' => min($values),
                'max' => max($values),
            ];
        }

        //kilka serii
        $compareIds = array_map('intval', $request->query->all('compare'));
        $comparedSeries = [];
        $compareLabels = [];
        $compareDatasets = [];

        foreach ($seriesList as $series) {
            if (in_array($series->getId(), $compareIds, true)) {
                $comparedSeries[] = $series;

                // tab na pomiary z bazy dla porównywanych serii
                $seriesValues = [];

                if (count($seriesValues) > 0) {
                    $compareDatasets[] = [
                        'label' => sprintf('%s [%s]', $series->getName() ?: 'Seria bez nazwy', $series->getUnit()),
                        'unit' => $series->getUnit(),
                        'data' => $seriesValues,
                    ];
                }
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
