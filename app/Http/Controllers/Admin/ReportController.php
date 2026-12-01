<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\SalesReport;
use App\Services\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin → Reports: sales, refunds, best sellers, stock and search insights for a date range.
 */
class ReportController extends Controller
{
    public function __construct(private SalesReport $report) {}

    public function index(Request $request): View
    {
        [$from, $to, $range] = $this->range($request);

        return view('admin.reports.index', [
            'summary' => $this->report->summary($from, $to),
            'from' => $from,
            'to' => $to,
            'range' => $range,
        ]);
    }

    public function export(Request $request, string $type, AuditLogger $audit): StreamedResponse
    {
        abort_unless(in_array($type, ['orders', 'products'], true), 404);
        [$from, $to] = $this->range($request);
        $rows = $type === 'orders' ? $this->report->orderRows($from, $to) : $this->report->productRows($from, $to);
        $audit->log('reports.exported', null, "Exported {$type} report {$from->toDateString()} to {$to->toDateString()}.");

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');

            foreach ($rows as $row) {
                // Prevent spreadsheet formula injection from customer-entered text.
                fputcsv($handle, array_map(fn ($value) => is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value, $row));
            }

            fclose($handle);
        }, "{$type}-{$from->toDateString()}-to-{$to->toDateString()}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: string}
     */
    private function range(Request $request): array
    {
        $validated = $request->validate([
            'range' => ['nullable', Rule::in(['7d', '30d', '90d', 'month', 'year', 'custom'])],
            'from' => ['nullable', 'date', 'required_if:range,custom'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $range = $validated['range'] ?? '30d';
        $today = CarbonImmutable::today();

        [$from, $to] = match ($range) {
            '7d' => [$today->subDays(6), $today],
            '90d' => [$today->subDays(89), $today],
            'month' => [$today->startOfMonth(), $today],
            'year' => [$today->startOfYear(), $today],
            'custom' => [CarbonImmutable::parse($validated['from']), CarbonImmutable::parse($validated['to'] ?? $validated['from'])],
            default => [$today->subDays(29), $today],
        };

        return [$from->startOfDay(), $to->endOfDay(), $range];
    }
}
