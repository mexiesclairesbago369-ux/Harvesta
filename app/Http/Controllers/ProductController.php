<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ProductUnit;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Product::class);

        $isAdmin = (bool) $request->user()?->isAdmin();
        $status = $isAdmin && in_array($request->query('status'), ['active', 'inactive', 'all'], true)
            ? $request->query('status')
            : 'active';
        $stock = $request->query('stock');
        $categoryId = $request->query('category');

        $products = Product::query()
            ->with('category')
            ->search($request->query('q'))
            ->when(is_numeric($categoryId), fn ($q) => $q->where('category_id', (int) $categoryId))
            ->when($stock === 'low', fn ($q) => $q->lowStock())
            ->when($stock === 'out', fn ($q) => $q->outOfStock())
            ->when($status === 'inactive', fn ($q) => $q->inactive())
            ->when($status === 'active', fn ($q) => $q->active())
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'categories' => Category::ordered()->get(),
            'hasProducts' => Product::query()->exists(),
            'filtersActive' => $request->filled('q') || $request->filled('category') || $request->filled('stock')
                || ($isAdmin && $status !== 'active'),
        ]);
    }

    public function show(Product $product): View
    {
        $this->authorize('view', $product);

        return view('products.show', [
            'product' => $product->load('category'),
            'movements' => $product->stockCard(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Product::class);

        return view('products.create', $this->formData(new Product(['unit' => ProductUnit::Sack, 'reorder_level' => 0])));
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $product = Product::create($request->validated() + ['is_active' => true]);

        return redirect()->route('products.show', $product)->with('success', 'Product added.');
    }

    public function edit(Product $product): View
    {
        $this->authorize('update', $product);

        return view('products.edit', $this->formData($product));
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->validated());

        return redirect()->route('products.show', $product)->with('success', 'Changes saved.');
    }

    public function deactivate(Product $product): RedirectResponse
    {
        $this->authorize('deactivate', $product);
        $product->update(['is_active' => false]);

        return redirect()->route('products.show', $product)->with('success', 'Product deactivated.');
    }

    public function activate(Product $product): RedirectResponse
    {
        $this->authorize('deactivate', $product);
        $product->update(['is_active' => true]);

        return redirect()->route('products.show', $product)->with('success', 'Product reactivated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => Category::ordered()->pluck('name', 'id')->all(),
            'units' => ProductUnit::options(),
        ];
    }
}
