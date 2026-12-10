<?php

namespace App\Exports;

use Symfony\Component\HttpFoundation\StreamedResponse;

/** Streams a ReportService result as CSV (all tables, each preceded by its title). No extra packages. */
class ReportCsvExport
{
    public static function stream(string $filename, array $report, array $meta = []): StreamedResponse
    {
        return response()->streamDownload(function () use ($report, $meta) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($meta as $k => $v) {
                fputcsv($out, [$k, $v]);
            }
            foreach ($report['kpis'] ?? [] as $k => $v) {
                fputcsv($out, [$k, $v]);
            }
            foreach ($report['tables'] ?? [] as $t) {
                fputcsv($out, []);
                fputcsv($out, [$t['title']]);
                fputcsv($out, $t['headers']);
                foreach ($t['rows'] as $row) {
                    fputcsv($out, array_map(fn ($c) => self::safe($c), $row));
                }
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Neutralise spreadsheet formula injection. */
    private static function safe(mixed $v): mixed
    {
        return is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) && ! is_numeric($v) ? "'".$v : $v;
    }
}
