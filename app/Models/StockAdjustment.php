<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AdjustmentReason;
use Database\Factories\StockAdjustmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StockAdjustment extends Model
{
    /** @use HasFactory<StockAdjustmentFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['product_id', 'quantity_change', 'reason', 'notes', 'created_by'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity_change' => 'integer',
            'reason' => AdjustmentReason::class,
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
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasOne<StockMovement, $this>
     */
    public function movement(): HasOne
    {
        return $this->hasOne(StockMovement::class);
    }

    /**
     * @param  Builder<StockAdjustment>  $query
     * @return Builder<StockAdjustment>
     */
    public function scopeRecent(Builder $query): Builder
    {
        return $query->orderByDesc('id');
    }
}
