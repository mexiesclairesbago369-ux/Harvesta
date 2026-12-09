<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProductUnit;
use Database\Factories\ProductFactory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * stock_on_hand is deliberately not fillable: only InventoryService changes it.
     *
     * @var list<string>
     */
    protected $fillable = [
        'sku', 'name', 'category_id', 'brand', 'unit', 'unit_size',
        'cost_price', 'selling_price', 'reorder_level', 'is_active', 'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit' => ProductUnit::class,
            'cost_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'stock_on_hand' => 'integer',
            'reorder_level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * The stock card: this product's ledger, newest first, with what each row links to.
     *
     * @return LengthAwarePaginator<int, StockMovement>
     */
    public function stockCard(int $perPage = 20): LengthAwarePaginator
    {
        return $this->movements()
            ->with(['delivery', 'stockAdjustment', 'sale', 'user'])
            ->latestFirst()
            ->paginate($perPage, ['*'], 'movements_page');
    }

    /**
     * @return HasMany<DeliveryItem, $this>
     */
    public function deliveryItems(): HasMany
    {
        return $this->hasMany(DeliveryItem::class);
    }

    /**
     * @return HasMany<SaleItem, $this>
     */
    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /**
     * @return HasMany<StockAdjustment, $this>
     */
    public function adjustments(): HasMany
    {
        return $this->hasMany(StockAdjustment::class);
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeInactive(Builder $query): Builder
    {
        return $query->where('is_active', false);
    }

    /**
     * Low stock: at or below the reorder level (includes out of stock).
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('stock_on_hand', '<=', 'reorder_level');
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeOutOfStock(Builder $query): Builder
    {
        return $query->where('stock_on_hand', 0);
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term): void {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('sku', 'like', "%{$term}%")
                ->orWhere('brand', 'like', "%{$term}%");
        });
    }

    protected function sku(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => strtoupper(trim($value)));
    }

    /**
     * Margin per unit in pesos (selling minus cost).
     *
     * @return Attribute<string, never>
     */
    protected function margin(): Attribute
    {
        return Attribute::get(fn (): string => bcsub((string) $this->selling_price, (string) $this->cost_price, 2));
    }

    /**
     * Margin as a percentage of the selling price; null when there is no selling price.
     *
     * @return Attribute<float|null, never>
     */
    protected function marginPercent(): Attribute
    {
        return Attribute::get(function (): ?float {
            if ((float) $this->selling_price <= 0) {
                return null;
            }

            return round((float) $this->margin / (float) $this->selling_price * 100, 1);
        });
    }

    /**
     * One place for the stock badge: 'out', 'low' or 'in'.
     */
    public function stockStatus(): string
    {
        if ($this->stock_on_hand <= 0) {
            return 'out';
        }

        return $this->stock_on_hand <= $this->reorder_level ? 'low' : 'in';
    }
}
