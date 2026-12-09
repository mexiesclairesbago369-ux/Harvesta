<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SaleItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of a sale. unit_price and unit_cost are snapshots taken at the time of sale.
 */
class SaleItem extends Model
{
    /** @use HasFactory<SaleItemFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['sale_id', 'product_id', 'quantity', 'unit_price', 'unit_cost', 'line_total'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'unit_cost' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Sale, $this>
     */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Profit on this line: (unit_price - unit_cost) x quantity.
     */
    public function lineProfit(): string
    {
        return bcmul(bcsub((string) $this->unit_price, (string) $this->unit_cost, 2), (string) $this->quantity, 2);
    }
}
