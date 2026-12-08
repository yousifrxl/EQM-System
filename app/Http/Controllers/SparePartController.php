<?php

namespace App\Http\Controllers;

use App\Models\SparePart;
use App\Services\AuditLogger;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SparePartController extends Controller
{
    public function __construct(private AuditLogger $audit, private StockService $stock) {}

    public function index(Request $request): View
    {
        return view('parts.index', [
            'parts' => SparePart::search($request->string('q')->trim()->value(), ['name', 'part_number'])
                ->when($request->boolean('low'), fn ($query) => $query->lowStock())
                ->orderBy('name')
                ->paginate(config('mems.per_page'))
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('parts.form', ['part' => new SparePart]);
    }

    public function store(Request $request): RedirectResponse
    {
        $part = new SparePart($this->validated($request, rules: ['opening_stock' => ['required', 'integer', 'min:0', 'max:1000000']]));
        $part->quantity_in_stock = $request->integer('opening_stock');
        DB::transaction(fn () => $this->audit->saveAndRecord('part.created', $part));

        return redirect()->route('parts.index')->with('status', "Added {$part->name}.");
    }

    public function edit(SparePart $part): View
    {
        return view('parts.form', compact('part'));
    }

    public function update(Request $request, SparePart $part): RedirectResponse
    {
        $part->fill($this->validated($request, $part));
        DB::transaction(fn () => $this->audit->saveAndRecord('part.updated', $part));

        return redirect()->route('parts.index')->with('status', "Saved {$part->name}.");
    }

    public function adjust(Request $request, SparePart $part): RedirectResponse
    {
        $data = $request->validate([
            'change' => ['required', 'integer', 'not_in:0', 'between:-1000000,1000000'],
            'reason' => ['required', 'string', 'max:200'],
        ], ['change.not_in' => 'Enter a number other than zero.']);
        $this->stock->adjust($part, (int) $data['change'], $data['reason']);

        return redirect()->route('parts.index')->with('status', "Stock of {$part->name} is now {$part->fresh()->quantity_in_stock}.");
    }

    /**
     * @param  array<string, mixed>  $rules  Extra rules, checked together but not returned.
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?SparePart $part = null, array $rules = []): array
    {
        $data = $request->validate([
            'part_number' => ['required', 'string', 'max:80', Rule::unique('spare_parts')->ignore($part)],
            'name' => ['required', 'string', 'max:150'],
            'reorder_level' => ['required', 'integer', 'min:0', 'max:1000000'],
            'unit_cost' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999'],
            ...$rules,
        ], ['part_number.unique' => 'This part number is already registered.']);

        return Arr::except($data, array_keys($rules));
    }
}
