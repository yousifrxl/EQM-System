<?php

namespace App\Http\Controllers;

use App\Enums\ReportType;
use App\Models\Department;
use App\Models\Equipment;
use App\Services\ReportFilter;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request): View
    {
        return view('reports.index', $this->report($request) + [
            'departments' => Department::orderBy('name')->pluck('name', 'id')->all(),
            'devices' => Equipment::orderBy('asset_code')->get(['id', 'asset_code', 'name', 'model'])
                ->mapWithKeys(fn (Equipment $e) => [$e->id => "{$e->asset_code} — {$e->title()}"])->all(),
        ]);
    }

    /** A plain page for printing. "Save as PDF" in the browser's print window gives the PDF (FR-42). */
    public function print(Request $request): View
    {
        return view('reports.print', $this->report($request));
    }

    public function csv(Request $request): StreamedResponse
    {
        ['type' => $type, 'filter' => $filter, 'report' => $report] = $this->report($request);
        $name = "{$type->value}_{$filter->from->toDateString()}_{$filter->to->toDateString()}.csv";

        return response()->streamDownload(function () use ($report) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF"); // tells Excel the file is UTF-8, so Arabic names stay readable
            fputcsv($file, $report['columns'], escape: '');

            foreach ([...$report['rows'], $report['totals']] as $row) {
                fputcsv($file, array_map(fn (string $column) => $this->cell($row[$column] ?? ''), array_keys($report['columns'])), escape: '');
            }
            fclose($file);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Text that starts like a formula gets a leading apostrophe, so a spreadsheet will not run it. */
    private function cell(mixed $value): string|int|float
    {
        if (is_float($value)) {
            return round($value, 2);
        }

        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'$value" : $value;
    }

    /** @return array{type: ReportType, filter: ReportFilter, report: array<string, mixed>, department: ?string, device: ?string} */
    private function report(Request $request): array
    {
        $data = $request->validate([
            'type' => ['nullable', Rule::enum(ReportType::class)],
            'from' => ['nullable', 'date_format:Y-m-d', 'after:1999-12-31'],
            'to' => ['nullable', 'date_format:Y-m-d', 'before:2100-01-01', Rule::when($request->filled('from'), 'after_or_equal:from')],
            'department' => ['nullable', 'integer', 'exists:departments,id'],
            'equipment' => ['nullable', 'integer', 'exists:equipment,id'],
        ], ['to.after_or_equal' => 'The end date is before the start date.']);

        $type = ReportType::from($data['type'] ?? ReportType::FaultsByEquipment->value);
        $to = CarbonImmutable::parse($data['to'] ?? 'today');
        $filter = new ReportFilter(
            isset($data['from']) ? CarbonImmutable::parse($data['from']) : $to->subMonths(6),
            $to,
            isset($data['department']) ? (int) $data['department'] : null,
            isset($data['equipment']) ? (int) $data['equipment'] : null,
        );

        return [
            'type' => $type,
            'filter' => $filter,
            'report' => $this->reports->build($type, $filter),
            'department' => $filter->departmentId ? Department::find($filter->departmentId)->name : null,
            'device' => $filter->equipmentId ? Equipment::find($filter->equipmentId)->title() : null,
        ];
    }
}
