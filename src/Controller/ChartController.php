<?php

namespace App\Controller;

use App\Entity\Series;
use App\Service\SeriesPdf;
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
    #[Route('/wykresy/pdf', name: 'app_charts_pdf', methods: ['GET'])]
    public function index(Request $request, EntityManagerInterface $entityManager, SeriesPdf $seriesPdf): Response
    {
        $exportPdf = $request->attributes->get('_route') === 'app_charts_pdf';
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

        if ($exportPdf && $selectedSeries === null) {
            throw $this->createNotFoundException('Nie znaleziono serii do eksportu.');
        }

        if ($selectedSeries === null && count($seriesList) > 0) {
            $selectedSeries = $seriesList[0];
        }

        $dateFrom = $request->query->getString('from');
        $dateTo = $request->query->getString('to');
        $dateError = null;

        if (!$this->isValidDate($dateFrom) || !$this->isValidDate($dateTo)) {
            $dateError = 'Podaj poprawne daty.';
        } elseif ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            $dateError = 'Data końcowa nie może być wcześniejsza od początkowej.';
        }

        if ($exportPdf && $dateError !== null) {
            return new Response($dateError, Response::HTTP_BAD_REQUEST);
        }

        $from = $dateError === null ? $dateFrom : '';
        $to = $dateError === null ? $dateTo : '';

        $labels = [];
        $values = [];
        $stats = null;

        if ($selectedSeries !== null) {
            $measurements = $this->measurementsInRange($selectedSeries, $from, $to);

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

        if ($exportPdf) {
            $pdf = $seriesPdf->render($selectedSeries, $labels, $values, $stats, $from, $to);

            return new Response($pdf, Response::HTTP_OK, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => sprintf('attachment; filename="seria-%d.pdf"', $selectedSeries->getId()),
                'Cache-Control' => 'private, no-store',
            ]);
        }

        // Porównanie kilku serii
        $compareIds = array_map('intval', $request->query->all('compare'));
        $comparedSeries = [];
        $timestampLabels = [];
        $seriesMaps = [];

        foreach ($seriesList as $series) {
            if (in_array($series->getId(), $compareIds, true)) {
                $comparedSeries[] = $series;
                $measurements = $this->measurementsInRange($series, $from, $to);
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
            'comparedSeries' => $comparedSeries,
            'compareLabels' => $compareLabels,
            'compareDatasets' => $compareDatasets,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'dateError' => $dateError,
            'hasDateRange' => $from !== '' || $to !== '',
        ]);
    }

    private function isValidDate(string $value): bool
    {
        if ($value === '') {
            return true;
        }

        if (strlen($value) !== 10 || str_contains($value, "\0")) {
            return false;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function measurementsInRange(Series $series, string $from, string $to): array
    {
        $measurements = array_reverse($series->getMeasurements()->toArray());

        if ($from === '' && $to === '') {
            return $measurements;
        }

        $filtered = [];
        foreach ($measurements as $measurement) {
            $day = $measurement->getMeasuredAt()?->format('Y-m-d');
            if ($day !== null && ($from === '' || $day >= $from) && ($to === '' || $day <= $to)) {
                $filtered[] = $measurement;
            }
        }

        return $filtered;
    }
}
