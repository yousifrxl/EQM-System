@php($query = ['type' => $type->value, 'from' => $filter->from->toDateString(), 'to' => $filter->to->toDateString(), 'department' => $filter->departmentId, 'equipment' => $filter->equipmentId])
<x-layout title="Reports">
    <form class="filters" method="get">
        <x-field label="Report type" name="type" type="select" :value="$type" :options="App\Enums\ReportType::options()" />
        <x-field label="From" name="from" type="date" :value="$query['from']" required />
        <x-field label="To" name="to" type="date" :value="$query['to']" required />
        <x-field label="Department" name="department" type="select" :value="$filter->departmentId" :options="$departments" placeholder="All" />
        <x-field class="limit" label="Equipment" name="equipment" type="select" :value="$filter->equipmentId" :options="$devices" placeholder="All" />
        <button class="btn btn-primary" type="submit">Generate</button>
    </form>
    <section class="panel">
        <h2>{{ $type->label() }}, {{ $filter->from->format('j M Y') }} to {{ $filter->to->format('j M Y') }}</h2>
        <x-report-table :report="$report" />
        <p class="form-text">{{ $report['note'] }}</p>
        <div class="form-buttons">
            <a class="btn btn-quiet" href="{{ route('reports.print', $query) }}" target="_blank" rel="noopener">Export PDF</a>
            <a class="btn btn-quiet" href="{{ route('reports.csv', $query) }}">Export Excel (CSV)</a>
        </div>
    </section>
</x-layout>
