<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\InventoryException;
use App\Http\Requests\StoreDeliveryRequest;
use App\Models\Delivery;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\InventoryService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class DeliveryController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Delivery::class);

        $supplierId = is_numeric($request->query('supplier')) ? (int) $request->query('supplier') : null;
        $from = $this->parseDate($request->query('from'));
        $to = $this->parseDate($request->query('to'));

        $deliveries = Delivery::query()
            ->with(['supplier', 'receivedBy'])
            ->withCount('items')
            ->when($supplierId, fn ($q) => $q->where('supplier_id', $supplierId))
            ->when($from, fn ($q) => $q->whereDate('received_on', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('received_on', '<=', $to))
            ->orderByDesc('received_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('deliveries.index', [
            'deliveries' => $deliveries,
            'suppliers' => Supplier::query()->orderBy('name')->pluck('name', 'id')->all(),
            'hasAny' => Delivery::query()->exists(),
            'from' => $from,
            'to' => $to,
            'supplierId' => $supplierId,
            'filtersActive' => $supplierId !== null || $from !== null || $to !== null,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Delivery::class);

        $products = Product::query()->with('category')->active()->orderBy('name')->get();
        $catalog = $products->map(fn (Product $p) => [
            'id' => $p->id,
            'cost' => (float) $p->cost_price,
            'unit' => strtolower($p->unit->label()),
        ])->keyBy('id');

        $groups = $products->groupBy(fn (Product $p) => $p->category->name)->sortKeys();

        $preselect = is_numeric($request->query('product')) && $products->contains('id', (int) $request->query('product'))
            ? (int) $request->query('product')
            : null;

        return view('deliveries.create', [
            'suppliers' => Supplier::query()->orderBy('name')->pluck('name', 'id')->all(),
            'groups' => $groups,
            'catalog' => $catalog,
            'preselect' => $preselect,
            'today' => today()->toDateString(),
        ]);
    }

    public function store(StoreDeliveryRequest $request, InventoryService $inventory): RedirectResponse
    {
        $data = $request->validated();
        $supplier = Supplier::query()->findOrFail($data['supplier_id']);

        $lines = collect($data['lines'])->map(fn (array $line) => [
            'product_id' => (int) $line['product_id'],
            'quantity' => (int) $line['quantity'],
            'unit_cost' => $line['unit_cost'],
        ])->values()->all();

        try {
            $delivery = $inventory->receiveDelivery($supplier, [
                'reference' => $data['reference'],
                'received_on' => $data['received_on'],
                'notes' => $data['notes'] ?? null,
            ], $lines, $request->user());
        } catch (InventoryException $e) {
            return back()->withInput()->withErrors(['lines' => $e->getMessage()]);
        }

        $count = count($lines);

        return redirect()->route('deliveries.show', $delivery)
            ->with('success', 'Delivery saved. Stock updated for '.$count.' '.($count === 1 ? 'product' : 'products').'.');
    }

    public function show(Delivery $delivery): View
    {
        $this->authorize('view', $delivery);

        $delivery->load(['supplier', 'receivedBy', 'items.product']);

        return view('deliveries.show', ['delivery' => $delivery]);
    }

    private function parseDate(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->toDateString() === $value ? $value : null;
        } catch (Throwable) {
            return null;
        }
    }
}
