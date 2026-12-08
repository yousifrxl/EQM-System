<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $type->label() }} {{ $filter->from->toDateString() }} to {{ $filter->to->toDateString() }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="print-page" data-print>
<p class="no-print notice notice-neutral">In the print window, choose <strong>Save as PDF</strong> as the printer. <button class="btn btn-sm btn-quiet" type="button" data-print-again>Print again</button></p>
<h1>{{ $type->label() }}</h1>
<p>{{ $filter->from->format('j M Y') }} to {{ $filter->to->format('j M Y') }} · {{ $department ?? 'All departments' }} · {{ $device ?? 'All equipment' }}</p>
<x-report-table :report="$report" />
<p class="form-text">{{ $report['note'] }}</p>
<p class="form-text">Medical Equipment Maintenance System · Printed {{ now()->format('j M Y H:i') }} by {{ auth()->user()->full_name }}</p>
</body>
</html>
