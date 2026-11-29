<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Admin\ActivityReportService;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\View\View;

/** The admin's activity report: on screen, printable, and as a CSV file. */
final class ReportController
{
    public function __construct(
        private readonly ActivityReportService $reports,
        private readonly View $view,
    ) {
    }

    public function show(Request $request): Response
    {
        $report = $this->reports->build($request->query('period'), $request->query('from'), $request->query('to'));

        return Response::html($this->view->render('studio/report', [
            'title' => 'Activity report',
            'r' => $report,
            'periods' => ActivityReportService::PERIODS,
            'inFrom' => $request->query('from'),
            'inTo' => $request->query('to'),
        ]));
    }

    public function csv(Request $request): Response
    {
        $report = $this->reports->build($request->query('period'), $request->query('from'), $request->query('to'));
        $out = fopen('php://temp', 'r+');
        foreach (ActivityReportService::csvRows($report) as $row) {
            // A leading = + - @ would run as a formula in a spreadsheet: make it plain text.
            fputcsv($out, array_map(static fn (string $c): string => preg_match('/^[=+\-@\t\r]/', $c) ? "'" . $c : $c, $row), ',', '"', '');
        }
        rewind($out);
        $csv = (string) stream_get_contents($out);

        return new Response("\u{FEFF}" . $csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="smart-circle-activity-' . $report['from'] . '.csv"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
