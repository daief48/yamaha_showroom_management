<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ReportCsvExport;
use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request)
    {
        $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date', 'tab' => 'nullable|in:'.implode(',', ReportService::TYPES)]);
        $tab = $request->input('tab', 'sales');
        [$from, $to] = $this->reports->range($request->input('from'), $request->input('to'));

        return view('admin.reports.index', [
            'tab' => $tab,
            'tabs' => ReportService::TYPES,
            'from' => $from,
            'to' => $to,
            'report' => $this->reports->build($tab, $from, $to),
        ]);
    }

    public function export(Request $request, string $type)
    {
        abort_unless(in_array($type, ReportService::TYPES, true), 404);
        $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date']);
        [$from, $to] = $this->reports->range($request->input('from'), $request->input('to'));
        $report = $this->reports->build($type, $from, $to);

        return ReportCsvExport::stream(
            "report-{$type}-{$from->toDateString()}-to-{$to->toDateString()}.csv",
            $report,
            ['Report' => ucfirst($type), 'From' => $from->toDateString(), 'To' => $to->toDateString()],
        );
    }
}
