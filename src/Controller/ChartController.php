<?php

namespace App\Controller;

use App\Entity\Goal;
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

        $measurements = [];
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

        $goal = null;
        $goalProgress = null;
        $milestonesData = [];

        if ($selectedSeries !== null) {
            $goal = $entityManager->getRepository(Goal::class)->findOneBy(['series' => $selectedSeries]);

            if ($goal !== null && count($values) > 0) {
                $targetValue = $goal->getTargetValue();
                $latestValue = end($values);
                $achieved = $latestValue >= $targetValue;
                $remaining = max(0, round($targetValue - $latestValue, 2));
                $percent = $targetValue > 0 ? min(100, round(($latestValue / $targetValue) * 100, 1)) : 0;

                $goalProgress = [
                    'target' => $targetValue,
                    'latest' => $latestValue,
                    'achieved' => $achieved,
                    'remaining' => $remaining,
                    'percent' => max(0, $percent),
                ];

                foreach ($goal->getMilestones() as $milestone) {
                    $milestoneValue = $milestone->getTargetValue();
                    $achievedIndex = null;
                    $achievedAt = null;

                    foreach ($measurements as $index => $measurement) {
                        if ($measurement->getValue() !== null && $measurement->getValue() >= $milestoneValue) {
                            $achievedIndex = $index;
                            $achievedAt = $measurement->getMeasuredAt()?->format('d.m.Y H:i');
                            break;
                        }
                    }

                    $isMilestoneAchieved = $achievedIndex !== null;

                    $milestonesData[] = [
                        'id' => $milestone->getId(),
                        'title' => $milestone->getTitle() ?: 'Kamień milowy',
                        'targetValue' => $milestoneValue,
                        'targetDate' => $milestone->getTargetDate()?->format('d.m.Y'),
                        'achieved' => $isMilestoneAchieved,
                        'achievedIndex' => $achievedIndex,
                        'achievedAt' => $achievedAt,
                        'remaining' => $isMilestoneAchieved ? 0 : max(0, round($milestoneValue - $latestValue, 2)),
                    ];
                }
            }
        }

        if ($exportPdf) {
            $pdfContent = $seriesPdf->render($selectedSeries, $labels, $values, $stats, $from, $to);
            $filename = sprintf('wykres-seria-%d.pdf', $selectedSeries->getId());

            return new Response($pdfContent, Response::HTTP_OK, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => sprintf('attachment; filename="%s"', $filename),
            ]);
        }

        $compareIds = array_map('intval', $request->query->all('compare'));
        $comparedSeries = [];
        $compareLabels = [];
        $compareDatasets = [];
        $allTimestamps = [];
        $seriesMeasurementsMap = [];

        foreach ($seriesList as $series) {
            if (in_array($series->getId(), $compareIds, true)) {
                $comparedSeries[] = $series;
                $seriesMeasurements = $this->measurementsInRange($series, $from, $to);
                $byDate = [];

                foreach ($seriesMeasurements as $measurement) {
                    $measuredAt = $measurement->getMeasuredAt();
                    if ($measuredAt === null) {
                        continue;
                    }
                    $dateKey = $measuredAt->format('d.m.Y H:i');
                    $allTimestamps[$measuredAt->getTimestamp()] = $dateKey;
                    $byDate[$dateKey] = $measurement->getValue();
                }

                $seriesMeasurementsMap[$series->getId()] = $byDate;
            }
        }

        ksort($allTimestamps);
        $compareLabels = array_values($allTimestamps);

        foreach ($comparedSeries as $series) {
            $byDate = $seriesMeasurementsMap[$series->getId()] ?? [];
            $alignedValues = [];

            foreach ($compareLabels as $label) {
                $alignedValues[] = $byDate[$label] ?? null;
            }

            if (count($byDate) > 0) {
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
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'dateError' => $dateError,
            'compareIds' => $compareIds,
            'comparedSeries' => $comparedSeries,
            'compareLabels' => $compareLabels,
            'compareDatasets' => $compareDatasets,
            'hasDateRange' => $from !== '' || $to !== '',
            'goal' => $goal,
            'goalProgress' => $goalProgress,
            'milestonesData' => $milestonesData,
        ]);
    }

    private function isValidDate(string $date): bool
    {
        if ($date === '') {
            return true;
        }

        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    private function measurementsInRange(Series $series, string $from, string $to): array
    {
        $tz = new \DateTimeZone('Europe/Warsaw');
        $fromDate = $from !== '' ? new \DateTimeImmutable($from . ' 00:00:00', $tz) : null;
        $toDate = $to !== '' ? new \DateTimeImmutable($to . ' 23:59:59', $tz) : null;

        $measurements = array_reverse($series->getMeasurements()->toArray());

        return array_values(array_filter($measurements, static function ($measurement) use ($fromDate, $toDate): bool {
            $measuredAt = $measurement->getMeasuredAt();
            if ($measuredAt === null) {
                return false;
            }
            if ($fromDate !== null && $measuredAt < $fromDate) {
                return false;
            }
            if ($toDate !== null && $measuredAt > $toDate) {
                return false;
            }

            return true;
        }));
    }
}