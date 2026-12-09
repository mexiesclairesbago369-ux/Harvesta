<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\DeletionBlockedException;
use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;
use App\Models\Supplier;
use App\Services\ContactDeletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Supplier::class);

        $q = trim((string) $request->query('q', ''));
        $suppliers = Supplier::query()->search($q)->orderBy('name')->paginate(20)->withQueryString();

        return view('suppliers.index', [
            'suppliers' => $suppliers,
            'q' => $q,
            'hasAny' => $q !== '' ? Supplier::query()->exists() : $suppliers->total() > 0,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Supplier::class);

        return view('suppliers.create', ['supplier' => new Supplier]);
    }

    public function store(StoreSupplierRequest $request): RedirectResponse
    {
        $supplier = Supplier::create($request->validated());

        return redirect()->route('suppliers.show', $supplier)->with('success', 'Supplier added.');
    }

    public function show(Supplier $supplier): View
    {
        $this->authorize('view', $supplier);

        return view('suppliers.show', ['supplier' => $supplier]);
    }

    public function edit(Supplier $supplier): View
    {
        $this->authorize('update', $supplier);

        return view('suppliers.edit', ['supplier' => $supplier]);
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($request->validated());

        return redirect()->route('suppliers.show', $supplier)->with('success', 'Changes saved.');
    }

    public function destroy(Supplier $supplier, ContactDeletionService $service): RedirectResponse
    {
        $this->authorize('delete', $supplier);

        try {
            $service->delete($supplier);
        } catch (DeletionBlockedException $e) {
            return redirect()->route('suppliers.show', $supplier)->with('error', $e->getMessage());
        }

        return redirect()->route('suppliers.index')->with('success', 'Supplier deleted.');
    }
}
