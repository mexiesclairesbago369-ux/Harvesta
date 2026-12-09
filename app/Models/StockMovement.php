<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MovementType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row of the stock ledger. Rows are only ever inserted.
 * A row links to its source: a delivery, a stock adjustment or a sale (sale and sale void).
 */
class StockMovement extends Model
{
    const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'product_id', 'type', 'quantity_change', 'balance_after',
        'delivery_id', 'stock_adjustment_id', 'sale_id', 'user_id',
    ];

    protected static function booted(): void
    {
        // The ledger is append-only: corrections are new movements, never edits.
        static::updating(fn () => throw new \LogicException('Stock movements cannot be changed. Record an adjustment instead.'));
        static::deleting(fn () => throw new \LogicException('Stock movements cannot be deleted. Record an adjustment instead.'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MovementType::class,
            'quantity_change' => 'integer',
            'balance_after' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<Delivery, $this>
     */
    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    /**
     * @return BelongsTo<StockAdjustment, $this>
     */
    public function stockAdjustment(): BelongsTo
    {
        return $this->belongsTo(StockAdjustment::class);
    }

    /**
     * @return BelongsTo<Sale, $this>
     */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<StockMovement>  $query
     * @return Builder<StockMovement>
     */
    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('id');
    }
}
