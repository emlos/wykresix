<?php

namespace App\Service;

use App\Entity\Series;
use Dompdf\Dompdf;
use Twig\Environment;

final class SeriesPdf
{
    public function __construct(private Environment $twig)
    {
    }

    public function render(Series $series, array $labels, array $values, ?array $stats, string $from, string $to): string
    {
        $html = $this->twig->render('chart/pdf.html.twig', [
            'series' => $series,
            'labels' => $labels,
            'values' => $values,
            'stats' => $stats,
            'from' => $from,
            'to' => $to,
            'plot' => $values === [] ? null : $this->plot($labels, $values),
        ]);

        $pdf = new Dompdf(['isJavascriptEnabled' => false]);
        $pdf->setPaper('A4');
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->render();

        $page = $pdf->getCanvas();
        $font = $pdf->getFontMetrics()->getFont('DejaVu Sans');
        $page->page_text(42, $page->get_height() - 28, 'Wykresix  /  {PAGE_NUM} z {PAGE_COUNT}', $font, 8, [0.39, 0.36, 0.44]);

        return $pdf->output();
    }

    private function plot(array $labels, array $values): string
    {
        $min = min($values);
        $max = max($values);
        $padding = $min === $max ? max(0.5, abs($min) * 0.05) : ($max - $min) * 0.12;
        $floor = $min - $padding;
        $span = $max + $padding - $floor;

        $last = count($values) - 1;
        $points = [];
        foreach ($values as $i => $value) {
            $points[] = [
                'x' => $last === 0 ? 340 : round(55 + 570 * $i / $last, 2),
                'y' => round(157 - 140 * ($value - $floor) / $span, 2),
            ];
        }

        $ticks = [];
        for ($i = 0; $i <= 4; $i++) {
            $ticks[] = ['y' => 157 - 35 * $i, 'value' => $floor + $span * $i / 4];
        }

        $svg = $this->twig->render('chart/pdf_plot.svg.twig', [
            'points' => $points,
            'ticks' => $ticks,
            'firstLabel' => $labels[0],
            'lastLabel' => $labels[$last],
        ]);

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
