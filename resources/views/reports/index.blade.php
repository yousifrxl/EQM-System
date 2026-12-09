@php($query = ['type' => $type->value, 'from' => $filter->from->toDateString(), 'to' => $filter->to->toDateString(), 'department' => $filter->departmentId, 'equipment' => $filter->equipmentId])
<x-layout intro="Choose a report and a period, then export it as PDF or Excel if you need it." title="Reports">
    <x-slot:actions>
        <a class="button" href="{{ route('reports.print', $query) }}" target="_blank" rel="noopener">Export PDF</a>
        <a class="button" href="{{ route('reports.csv', $query) }}">Export Excel (CSV)</a>
    </x-slot>
    <form class="filters" method="get">
        <x-field label="Report" name="type" type="select" :value="$type" :options="App\Enums\ReportType::options()" />
        <x-field label="From" name="from" type="date" :value="$query['from']" required />
        <x-field label="To" name="to" type="date" :value="$query['to']" required />
        <x-field label="Department" name="department" type="select" :value="$filter->departmentId" :options="$departments" placeholder="All" />
        <x-field label="Device" name="equipment" type="select" :value="$filter->equipmentId" :options="$devices" placeholder="All" />
        <button class="main" type="submit">Show</button>
    </form>
    <section>
        <h2>{{ $type->label() }}, {{ $filter->from->format('j M Y') }} to {{ $filter->to->format('j M Y') }}</h2>
        <x-report-table :report="$report" />
        <p class="quiet mt-3">{{ $report['note'] }}</p>
    </section>
</x-layout>
